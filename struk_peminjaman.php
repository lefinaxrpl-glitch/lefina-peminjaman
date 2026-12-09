
<?php
require_once 'config.php';

// Cek login
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

// Ambil ID peminjaman
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    exit('Nomor peminjaman tidak valid.');
}

// Ambil data peminjaman
$stmt = $pdo->prepare("
    SELECT
        p.id_peminjaman,
        p.id_user,
        p.jumlah,
        p.tgl_pengajuan,
        p.tgl_pinjam,
        p.tgl_kembali_rencana,
        p.status,
        p.catatan,
        u.nama_lengkap,
        u.username,
        b.nama_barang,
        b.kode_barang
    FROM peminjaman p
    JOIN users u ON p.id_user = u.id_user
    JOIN barang b ON p.id_barang = b.id_barang
    WHERE p.id_peminjaman = ?
");

$stmt->execute([$id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    exit('Data peminjaman tidak ditemukan.');
}

// Hak akses: admin, petugas, atau pemilik peminjaman
$role = $_SESSION['role'] ?? '';

if (
    !in_array($role, ['admin', 'petugas'], true) &&
    (int)$data['id_user'] !== (int)$_SESSION['id_user']
) {
    http_response_code(403);
    exit('Kamu tidak memiliki akses ke struk ini.');
}

// Fungsi keamanan output
function e($value) {
    return htmlspecialchars((string)($value ?? '-'), ENT_QUOTES, 'UTF-8');
}

// Format tanggal Indonesia
function tanggalIndonesia($tanggal) {
    if (!$tanggal) return '-';

    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember'
    ];

    $waktu = strtotime($tanggal);

    return date('d', $waktu) . ' ' .
        $bulan[(int)date('m', $waktu)] . ' ' .
        date('Y', $waktu);
}

$status = [
    'menunggu' => 'MENUNGGU PERSETUJUAN',
    'disetujui' => 'DISETUJUI',
    'ditolak' => 'DITOLAK',
    'dikembalikan' => 'DIKEMBALIKAN'
];

$statusTampil = $status[$data['status']] ?? strtoupper($data['status']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Struk Peminjaman PinjamKu</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    background: #eeeeee;
    font-family: Arial, sans-serif;
    color: #222;
}

.struk {
    width: 80mm;
    max-width: 100%;
    margin: auto;
    padding: 6mm;
    background: white;
    font-size: 12px;
}

.header {
    text-align: center;
}

.logo {
    font-size: 24px;
    margin-bottom: 5px;
}

.header h2 {
    font-size: 20px;
    margin: 0;
    letter-spacing: 1px;
}

.header p {
    margin: 4px 0;
    font-size: 11px;
}

.garis {
    border-top: 1px dashed #333;
    margin: 12px 0;
}

.judul {
    text-align: center;
    font-weight: bold;
    font-size: 13px;
    margin: 10px 0;
}

.row-data {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    margin: 7px 0;
    line-height: 1.4;
}

.row-data span:first-child {
    color: #555;
    flex-shrink: 0;
}

.row-data strong {
    text-align: right;
    overflow-wrap: anywhere;
}

.barang {
    margin: 10px 0;
    line-height: 1.6;
}

.status {
    text-align: center;
    padding: 9px 5px;
    border: 1px solid #333;
    font-weight: bold;
    margin: 12px 0;
    font-size: 12px;
}

.catatan {
    font-size: 11px;
    line-height: 1.5;
}

.footer {
    text-align: center;
    line-height: 1.6;
    font-size: 11px;
    margin-top: 15px;
}

.tombol {
    width: 80mm;
    max-width: 100%;
    margin: 15px auto;
    display: flex;
    gap: 8px;
}

button {
    flex: 1;
    padding: 11px;
    border: none;
    border-radius: 6px;
    background: #216344;
    color: white;
    cursor: pointer;
}

button.kembali {
    background: #555;
}

@media print {
    @page {
        size: 80mm auto;
        margin: 0;
    }

    body {
        padding: 0;
        margin: 0;
        background: white;
    }

    .struk {
        width: 80mm;
        max-width: none;
        padding: 5mm;
        margin: 0;
    }

    .tombol {
        display: none;
    }
}
</style>
</head>

<body>

<div class="struk">

    <div class="header">
        <div class="logo">🌿</div>
        <h2>PINJAMKU</h2>
        <p>APLIKASI PEMINJAMAN BARANG</p>
        <p>Bukti Transaksi Peminjaman</p>
    </div>

    <div class="garis"></div>

    <div class="judul">
        STRUK PEMINJAMAN
    </div>

    <div class="row-data">
        <span>No. Peminjaman</span>
        <strong>#<?= e($data['id_peminjaman']) ?></strong>
    </div>

    <div class="row-data">
        <span>Tanggal Pengajuan</span>
        <strong><?= e(tanggalIndonesia($data['tgl_pengajuan'])) ?></strong>
    </div>

    <div class="garis"></div>

    <strong>DATA PEMINJAM</strong>

    <div class="row-data">
        <span>Nama</span>
        <strong><?= e($data['nama_lengkap']) ?></strong>
    </div>

    <div class="row-data">
        <span>Username</span>
        <strong><?= e($data['username']) ?></strong>
    </div>

    <div class="garis"></div>

    <strong>DETAIL BARANG</strong>

    <div class="barang">
        <strong><?= e($data['nama_barang']) ?></strong>
        <br>
        Kode: <?= e($data['kode_barang']) ?>
    </div>

    <div class="row-data">
        <span>Jumlah Barang</span>
        <strong><?= e($data['jumlah']) ?> unit</strong>
    </div>

    <div class="garis"></div>

    <strong>JADWAL PEMINJAMAN</strong>

    <div class="row-data">
        <span>Tanggal Pinjam</span>
        <strong><?= e(tanggalIndonesia($data['tgl_pinjam'])) ?></strong>
    </div>

    <div class="row-data">
        <span>Rencana Kembali</span>
        <strong><?= e(tanggalIndonesia($data['tgl_kembali_rencana'])) ?></strong>
    </div>

    <div class="garis"></div>

    <div class="status">
        <?= e($statusTampil) ?>
    </div>

    <?php if (!empty($data['catatan'])): ?>
        <div class="catatan">
            <strong>Catatan:</strong><br>
            <?= nl2br(e($data['catatan'])) ?>
        </div>
    <?php endif; ?>

    <div class="garis"></div>

    <div class="footer">
        Terima kasih telah menggunakan<br>
        <strong>PINJAMKU</strong>
        <br>
        Simpan struk ini sebagai bukti peminjaman.
        <br><br>
        *** TERIMA KASIH ***
    </div>

</div>

<div class="tombol">
    <button onclick="window.print()">🖨 Cetak Struk</button>

    <button class="kembali" onclick="history.back()">
        Kembali
    </button>
</div>

</body>
</html>
