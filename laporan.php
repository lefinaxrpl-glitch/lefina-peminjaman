
<?php
require_once 'config.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

if (!in_array($_SESSION['role'] ?? '', ['admin', 'petugas'], true)) {
    header('Location: dashboard.php');
    exit;
}

$tanggalAwal = $_GET['awal'] ?? '';
$tanggalAkhir = $_GET['akhir'] ?? '';
$status = $_GET['status'] ?? '';

$sql = "
    SELECT
        p.id_peminjaman,
        u.nama_lengkap,
        b.nama_barang,
        b.kode_barang,
        p.jumlah,
        p.tgl_pengajuan,
        p.tgl_pinjam,
        p.tgl_kembali_rencana,
        p.status,
        petugas.nama_lengkap AS nama_petugas
    FROM peminjaman p
    JOIN users u ON p.id_user = u.id_user
    JOIN barang b ON p.id_barang = b.id_barang
    LEFT JOIN users petugas ON p.id_petugas = petugas.id_user
    WHERE 1=1
";

$params = [];

if ($tanggalAwal !== '') {
    $sql .= " AND p.tgl_pengajuan >= ?";
    $params[] = $tanggalAwal;
}

if ($tanggalAkhir !== '') {
    $sql .= " AND p.tgl_pengajuan <= ?";
    $params[] = $tanggalAkhir;
}

if (in_array($status, ['menunggu', 'disetujui', 'ditolak', 'dikembalikan'], true)) {
    $sql .= " AND p.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY p.id_peminjaman DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$laporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalTransaksi = count($laporan);
$totalBarang = array_sum(array_column($laporan, 'jumlah'));

function e($nilai) {
    return htmlspecialchars((string)($nilai ?? '-'), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan Peminjaman - PinjamKu</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f3f7f4;
}

.header {
    background: #198754;
    color: white;
    padding: 22px;
    border-radius: 12px;
}

.card {
    border: none;
    border-radius: 12px;
}

.table th {
    background: #e8f3ec;
    white-space: nowrap;
}

@media print {
    .no-print {
        display: none !important;
    }

    body {
        background: white;
    }

    .card, .header {
        box-shadow: none !important;
    }

    table {
        font-size: 10px;
    }

    @page {
        size: landscape;
        margin: 10mm;
    }
}
</style>
</head>

<body>

<div class="container-fluid py-4 px-4">

    <div class="header mb-4">
        <h3 class="mb-1">Laporan Peminjaman</h3>
        <p class="mb-0">Sistem Informasi Peminjaman Barang - PinjamKu</p>
    </div>

    <div class="mb-3 no-print">
        <a href="dashboard.php" class="btn btn-secondary">Kembali</a>
    </div>

    <!-- FILTER -->
    <div class="card shadow-sm p-3 mb-4 no-print">
        <h5>Filter Laporan</h5>

        <form method="GET" class="row g-3">

            <div class="col-md-3">
                <label class="form-label">Tanggal Awal</label>
                <input type="date" name="awal" class="form-control"
                       value="<?= e($tanggalAwal) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label">Tanggal Akhir</label>
                <input type="date" name="akhir" class="form-control"
                       value="<?= e($tanggalAkhir) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <?php foreach (['menunggu', 'disetujui', 'ditolak', 'dikembalikan'] as $s): ?>
                        <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>>
                            <?= ucfirst($s) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-success">Filter</button>
                <a href="laporan.php" class="btn btn-outline-secondary">Reset</a>
            </div>

        </form>
    </div>

    <!-- RINGKASAN -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm p-3">
                <small class="text-muted">Total Transaksi</small>
                <h3><?= $totalTransaksi ?></h3>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm p-3">
                <small class="text-muted">Total Barang Dipinjam</small>
                <h3><?= $totalBarang ?> unit</h3>
            </div>
        </div>
    </div>

    <!-- TABEL LAPORAN -->
    <div class="card shadow-sm p-3">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h5 class="mb-0">Data Laporan</h5>

            <div class="no-print d-flex gap-2 flex-wrap">
                <button type="button" onclick="cetakPilihan()" class="btn btn-danger btn-sm">
                    Cetak Pilihan
                </button>

                <button type="button" onclick="cetakSemua()" class="btn btn-dark btn-sm">
                    Cetak Semua
                </button>

                <button type="button" onclick="exportCSV()" class="btn btn-success btn-sm">
                    Export CSV
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle" id="tabelLaporan">

                <thead>
                    <tr>
                        <th class="no-print text-center">
                            <input type="checkbox" id="pilihSemua"
                                   onchange="pilihSemuaData(this)">
                        </th>
                        <th>No</th>
                        <th>ID Peminjaman</th>
                        <th>Nama Peminjam</th>
                        <th>Barang</th>
                        <th>Kode Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Tanggal Pinjam</th>
                        <th>Rencana Kembali</th>
                        <th>Status</th>
                        <th>Diproses Oleh</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($laporan): ?>
                        <?php $no = 1; ?>
                        <?php foreach ($laporan as $row): ?>
                            <tr>
                                <td class="no-print text-center">
                                    <input type="checkbox"
                                           class="pilih-data"
                                           value="<?= (int)$row['id_peminjaman'] ?>">
                                </td>
                                <td><?= $no++ ?></td>
                                <td><?= (int)$row['id_peminjaman'] ?></td>
                                <td><?= e($row['nama_lengkap']) ?></td>
                                <td><?= e($row['nama_barang']) ?></td>
                                <td><?= e($row['kode_barang']) ?></td>
                                <td><?= (int)$row['jumlah'] ?></td>
                                <td><?= e($row['tgl_pengajuan']) ?></td>
                                <td><?= e($row['tgl_pinjam']) ?></td>
                                <td><?= e($row['tgl_kembali_rencana']) ?></td>
                                <td><?= e(ucfirst($row['status'])) ?></td>
                                <td><?= e($row['nama_petugas'] ?? 'Belum diproses') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="12" class="text-center">
                                Tidak ada data laporan.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>

            </table>
        </div>

        <div class="no-print text-muted small">
            Centang transaksi yang ingin dicetak satu per satu atau beberapa sekaligus.
        </div>

    </div>

</div>

<script>
function pilihSemuaData(checkbox) {
    document.querySelectorAll('.pilih-data').forEach(item => {
        item.checked = checkbox.checked;
    });
}

function cetakPilihan() {
    const terpilih = document.querySelectorAll('.pilih-data:checked');

    if (terpilih.length === 0) {
        alert('Pilih minimal satu transaksi terlebih dahulu!');
        return;
    }

    cetakBaris(Array.from(terpilih).map(item => item.closest('tr')));
}

function cetakSemua() {
    const baris = Array.from(
        document.querySelectorAll('#tabelLaporan tbody tr')
    ).filter(row => row.querySelector('.pilih-data'));

    if (baris.length === 0) {
        alert('Tidak ada data untuk dicetak!');
        return;
    }

    cetakBaris(baris);
}

function cetakBaris(baris) {
    const tabel = document.getElementById('tabelLaporan');
    const tabelBaru = tabel.cloneNode(true);

    const semuaBaris = Array.from(tabelBaru.querySelectorAll('tbody tr'));

    semuaBaris.forEach(row => {
        if (!baris.some(item =>
            item.cells[2].innerText === row.cells[2].innerText
        )) {
            row.remove();
        }
    });

    tabelBaru.querySelectorAll('.no-print').forEach(el => el.remove());

    const jendela = window.open('', '_blank');

    if (!jendela) {
        alert('Izinkan pop-up browser untuk mencetak laporan.');
        return;
    }

    jendela.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Laporan Peminjaman PinjamKu</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    padding: 20px;
                }

                h2, p {
                    text-align: center;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 11px;
                }

                th, td {
                    border: 1px solid #333;
                    padding: 7px;
                    text-align: left;
                }

                th {
                    background: #e8f3ec;
                }

                @page {
                    size: landscape;
                    margin: 10mm;
                }
            </style>
        </head>
        <body>
            <h2>PINJAMKU</h2>
            <p>LAPORAN PEMINJAMAN BARANG</p>
            <p>Tanggal Cetak: ${new Date().toLocaleDateString('id-ID')}</p>
            ${tabelBaru.outerHTML}
        </body>
        </html>
    `);

    jendela.document.close();
    jendela.focus();

    jendela.onload = function() {
        jendela.print();
    };
}

function exportCSV() {
    const terpilih = Array.from(
        document.querySelectorAll('.pilih-data:checked')
    );

    const semua = terpilih.length === 0;

    const tabel = document.getElementById('tabelLaporan');
    const baris = Array.from(tabel.querySelectorAll('tr'));

    const hasil = baris.filter((row, index) => {
        if (index === 0) return true;

        if (semua) return true;

        const checkbox = row.querySelector('.pilih-data');
        return checkbox && checkbox.checked;
    });

    const csv = hasil.map(row => {
        const cells = Array.from(row.querySelectorAll('th, td'))
            .filter(cell => !cell.classList.contains('no-print'));

        return cells.map(cell =>
            '"' + cell.innerText.replace(/"/g, '""') + '"'
        ).join(';');
    }).join('\n');

    const blob = new Blob(['\ufeff' + csv], {
        type: 'text/csv;charset=utf-8;'
    });

    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);

    link.href = url;
    link.download = 'laporan-peminjaman.csv';
    link.click();

    URL.revokeObjectURL(url);
}
</script>

</body>
</html>
