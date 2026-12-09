
<?php
require_once 'config.php';

// Cek login
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

// Khusus admin
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

// Ambil seluruh riwayat peminjaman
$sql = "
    SELECT
        p.id_peminjaman,
        u.nama_lengkap,
        b.kode_barang,
        b.nama_barang,
        p.jumlah,
        p.tgl_pinjam,
        p.tgl_kembali_rencana,
        p.status,
        p.catatan
    FROM peminjaman p
    JOIN users u ON p.id_user = u.id_user
    JOIN barang b ON p.id_barang = b.id_barang
    ORDER BY p.id_peminjaman DESC
";

$stmt = $pdo->query($sql);
$riwayat = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fungsi keamanan output
function e($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Warna status
function warnaStatus($status) {
    $warna = [
        'menunggu' => 'warning',
        'disetujui' => 'success',
        'ditolak' => 'danger',
        'dikembalikan' => 'primary'
    ];

    return $warna[$status] ?? 'secondary';
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Riwayat Peminjaman - PinjamKu</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body {
    background: #f4f7f5;
    font-family: Arial, sans-serif;
    color: #26382d;
}

.navbar {
    background: #176b4d;
}

.navbar-brand {
    font-weight: bold;
}

.card {
    border: none;
    border-radius: 14px;
}

.table thead th {
    background: #e8f2ed;
    color: #176b4d;
    white-space: nowrap;
    font-size: 13px;
}

.table tbody td {
    font-size: 13px;
    vertical-align: middle;
}

.judul {
    color: #176b4d;
    font-weight: bold;
}

.btn-struk {
    background: #216344;
    color: white;
    border: none;
}

.btn-struk:hover {
    background: #174b35;
    color: white;
}

.empty-data {
    padding: 35px;
    text-align: center;
    color: #777;
}

@media print {
    .navbar,
    .no-print {
        display: none !important;
    }
}

</style>

</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-dark px-4 py-3">

    <a class="navbar-brand" href="dashboard.php">
        🌿 PinjamKu Admin
    </a>

    <a href="logout.php" class="btn btn-outline-light btn-sm">
        Keluar
    </a>

</nav>


<div class="container py-4">

    <!-- JUDUL -->
    <div class="mb-4">

        <h3 class="judul">
            📋 Riwayat Peminjaman
        </h3>

        <p class="text-muted mb-0">
            Daftar seluruh transaksi peminjaman barang.
        </p>

    </div>


    <!-- TABEL RIWAYAT -->
    <div class="card shadow-sm">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">

                <h5 class="mb-0 fw-bold">
                    Data Peminjaman
                </h5>

                <span class="badge text-bg-success p-2">
                    Total: <?= count($riwayat) ?> transaksi
                </span>

            </div>


            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead>

                        <tr>
                            <th>No.</th>
                            <th>ID</th>
                            <th>Nama Peminjam</th>
                            <th>Kode Barang</th>
                            <th>Nama Barang</th>
                            <th>Jumlah</th>
                            <th>Tanggal Pinjam</th>
                            <th>Rencana Kembali</th>
                            <th>Status</th>
                            <th>Catatan</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>


                    <tbody>

                    <?php if (empty($riwayat)): ?>

                        <tr>
                            <td colspan="11" class="empty-data">
                                Belum ada riwayat peminjaman.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($riwayat as $i => $row): ?>

                            <tr>

                                <td>
                                    <?= $i + 1 ?>
                                </td>

                                <td>
                                    #<?= e($row['id_peminjaman']) ?>
                                </td>

                                <td>
                                    <?= e($row['nama_lengkap']) ?>
                                </td>

                                <td>
                                    <?= e($row['kode_barang']) ?>
                                </td>

                                <td>
                                    <?= e($row['nama_barang']) ?>
                                </td>

                                <td>
                                    <?= e($row['jumlah']) ?> unit
                                </td>

                                <td>
                                    <?= e($row['tgl_pinjam']) ?>
                                </td>

                                <td>
                                    <?= e($row['tgl_kembali_rencana']) ?>
                                </td>

                                <td>

                                    <span class="badge text-bg-<?= warnaStatus($row['status']) ?>">
                                        <?= e(ucfirst($row['status'])) ?>
                                    </span>

                                </td>

                                <td>
                                    <?= e($row['catatan'] ?: '-') ?>
                                </td>

                                <!-- TOMBOL CETAK STRUK -->
                                <td>

                                    <a
                                        href="struk_peminjaman.php?id=<?= (int)$row['id_peminjaman'] ?>"
                                        target="_blank"
                                        class="btn btn-struk btn-sm text-nowrap"
                                    >
                                        🖨 Cetak Struk
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>


            <!-- TOMBOL KEMBALI -->
            <div class="no-print mt-3">

                <a href="dashboard.php" class="btn btn-secondary">
                    ← Kembali ke Dashboard
                </a>

            </div>

        </div>

    </div>


    <p class="text-center text-muted small mt-4">
        © 2026 PinjamKu - Aplikasi Peminjaman Alat dan Barang
    </p>

</div>

</body>
</html>
