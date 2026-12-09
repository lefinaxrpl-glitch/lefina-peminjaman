
<?php
require_once 'config.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

// Mengambil daftar barang yang tersedia
$stmt = $pdo->query("
    SELECT b.*, k.nama_kategori
    FROM barang b
    JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE b.stok > 0
    ORDER BY b.nama_barang ASC
");

$daftar_barang = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengambil data peminjaman milik pengguna
$stmt = $pdo->prepare("
    SELECT p.*, b.nama_barang, b.kode_barang
    FROM peminjaman p
    JOIN barang b ON p.id_barang = b.id_barang
    WHERE p.id_user = ?
    ORDER BY p.id_peminjaman DESC
");

$stmt->execute([$_SESSION['id_user']]);
$daftar_peminjaman = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Notifikasi
$pesan = $_GET['pesan'] ?? '';

$notifikasi = [
    'berhasil_diajukan' => [
        'success',
        'Pengajuan peminjaman berhasil dikirim!'
    ],
    'data_tidak_valid' => [
        'danger',
        'Data pengajuan tidak valid.'
    ],
    'tanggal_tidak_valid' => [
        'danger',
        'Tanggal kembali tidak boleh sebelum tanggal pinjam.'
    ],
    'stok_tidak_cukup' => [
        'danger',
        'Stok barang tidak mencukupi.'
    ],
    'batas_peminjaman' => [
        'warning',
        'Kamu sudah mencapai batas maksimal peminjaman aktif.'
    ],
    'gagal_diajukan' => [
        'danger',
        'Pengajuan gagal. Silakan periksa kembali data dan database.'
    ]
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Peminjaman | PinjamKu</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f5f7f2;
    font-family: 'Segoe UI', sans-serif;
    color: #26382d;
}

.sidebar {
    background: #174b35;
    min-height: 100vh;
    padding: 25px 18px;
}

.brand {
    color: white;
    font-size: 23px;
    font-weight: 700;
    margin-bottom: 35px;
}

.sidebar a {
    display: block;
    color: #d9e9dd;
    text-decoration: none;
    padding: 12px 15px;
    border-radius: 10px;
    margin-bottom: 8px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #347653;
    color: white;
}

.main-content {
    padding: 35px;
}

.card {
    border: none;
    border-radius: 16px;
    box-shadow: 0 4px 18px rgba(0,0,0,.04);
}

.btn-green {
    background: #216344;
    color: white;
    border-radius: 9px;
    padding: 11px;
}

.btn-green:hover {
    background: #174b35;
    color: white;
}

.table thead th {
    background: #e7f1e8;
    color: #24583b;
    padding: 14px;
    white-space: nowrap;
}

.table tbody td {
    padding: 14px;
    vertical-align: middle;
}

.form-control,
.form-select {
    border-radius: 9px;
    padding: 11px;
}

@media(max-width:767px) {
    .sidebar {
        min-height: auto;
    }

    .main-content {
        padding: 20px 12px;
    }
}
</style>
</head>

<body>

<div class="container-fluid">
<div class="row">

<!-- SIDEBAR -->
<div class="col-md-2 sidebar">

    <div class="brand">🌿 PinjamKu</div>

    <a href="dashboard.php">⌂ Dashboard</a>
    <a href="barang.php">▦ Data Barang</a>
    <a href="peminjaman.php" class="active">⇄ Peminjaman</a>
    <a href="riwayat.php">◷ Riwayat</a>
    <a href="logout.php">↪ Keluar</a>

</div>

<!-- KONTEN -->
<div class="col-md-10 main-content">

    <div class="mb-4">
        <h3 class="fw-bold mb-1">Peminjaman Barang</h3>
        <p class="text-muted mb-0">
            Ajukan peminjaman alat dan barang sekolah.
        </p>
    </div>

    <!-- NOTIFIKASI -->
    <?php if (isset($notifikasi[$pesan])): ?>

        <div class="alert alert-<?= $notifikasi[$pesan][0] ?> alert-dismissible fade show" role="alert">

            <?= htmlspecialchars($notifikasi[$pesan][1]) ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>

        </div>

    <?php endif; ?>

    <!-- FORM PEMINJAMAN -->
    <div class="card p-4 mb-4">

        <h5 class="fw-bold mb-3">
            Formulir Pengajuan
        </h5>

        <?php if (count($daftar_barang) > 0): ?>

        <form action="proses_peminjaman.php" method="POST">

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Pilih Barang
                </label>

                <select name="id_barang"
                        class="form-select"
                        required>

                    <option value="">
                        -- Pilih Barang --
                    </option>

                    <?php foreach ($daftar_barang as $b): ?>

                        <option value="<?= (int) $b['id_barang'] ?>">

                            <?= htmlspecialchars($b['nama_barang']) ?>
                            - Stok: <?= (int) $b['stok'] ?>

                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Jumlah Barang
                </label>

                <input
                    type="number"
                    name="jumlah"
                    class="form-control"
                    min="1"
                    placeholder="Masukkan jumlah barang"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Tanggal Pinjam
                </label>

                <input
                    type="date"
                    name="tgl_pinjam"
                    class="form-control"
                    value="<?= date('Y-m-d') ?>"
                    min="<?= date('Y-m-d') ?>"
                    required
                >
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold">
                    Rencana Tanggal Kembali
                </label>

                <input
                    type="date"
                    name="tgl_kembali_rencana"
                    class="form-control"
                    min="<?= date('Y-m-d') ?>"
                    required
                >
            </div>

            <button type="submit" class="btn btn-green w-100">
                Ajukan Peminjaman
            </button>

        </form>

        <?php else: ?>

            <div class="alert alert-warning mb-0">
                Belum ada barang yang tersedia untuk dipinjam.
            </div>

        <?php endif; ?>

    </div>

    <!-- RIWAYAT PENGAJUAN -->
    <div class="card p-4">

        <h5 class="fw-bold mb-3">
            Daftar Pengajuan Saya
        </h5>

        <div class="table-responsive">

            <table class="table table-hover">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal Pinjam</th>
                        <th>Tanggal Kembali</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($daftar_peminjaman) > 0): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($daftar_peminjaman as $p): ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td>
                            <?= htmlspecialchars($p['nama_barang']) ?>
                        </td>

                        <td>
                            <?= (int) $p['jumlah'] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($p['tgl_pinjam']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($p['tgl_kembali_rencana']) ?>
                        </td>

                        <td>

                            <?php
                            $warna = [
                                'menunggu' => 'warning',
                                'disetujui' => 'success',
                                'ditolak' => 'danger',
                                'dikembalikan' => 'secondary'
                            ];

                            $status = $p['status'];
                            $badge = $warna[$status] ?? 'secondary';
                            ?>

                            <span class="badge text-bg-<?= $badge ?>">
                                <?= htmlspecialchars(ucfirst($status)) ?>
                            </span>

                        </td>

                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6"
                            class="text-center text-muted py-4">

                            Belum ada pengajuan peminjaman.

                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>
    </div>

    <p class="text-center text-muted mt-4 small">
        © 2026 PinjamKu - Aplikasi Peminjaman Alat dan Barang
    </p>

</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
