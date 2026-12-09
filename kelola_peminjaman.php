
<?php
require_once 'config.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

if (!in_array($_SESSION['role'], ['admin', 'petugas'], true)) {
    header('Location: dashboard.php');
    exit;
}

// Mengambil seluruh pengajuan
$stmt = $pdo->query("
    SELECT
        p.*,
        u.nama_lengkap,
        b.nama_barang,
        b.kode_barang
    FROM peminjaman p
    JOIN users u ON p.id_user = u.id_user
    JOIN barang b ON p.id_barang = b.id_barang
    ORDER BY p.id_peminjaman DESC
");

$daftar_peminjaman = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistik
$total = count($daftar_peminjaman);
$menunggu = 0;
$disetujui = 0;
$ditolak = 0;

foreach ($daftar_peminjaman as $p) {
    if ($p['status'] === 'menunggu') {
        $menunggu++;
    } elseif ($p['status'] === 'disetujui') {
        $disetujui++;
    } elseif ($p['status'] === 'ditolak') {
        $ditolak++;
    }
}

$pesan = $_GET['pesan'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Kelola Peminjaman | PinjamKu</title>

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

.stat-number {
    font-size: 27px;
    font-weight: 700;
    color: #216344;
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
    <a href="peminjaman.php">⇄ Peminjaman</a>
    <a href="kelola_peminjaman.php" class="active">✓ Kelola Peminjaman</a>
    <a href="laporan.php">📊 Laporan Peminjaman</a>
    <a href="riwayat.php">◷ Riwayat</a>
    <a href="logout.php">↪ Keluar</a>

</div>

<!-- KONTEN -->
<div class="col-md-10 main-content">

    <div class="mb-4">
        <h3 class="fw-bold mb-1">Kelola Peminjaman</h3>
        <p class="text-muted mb-0">
            Kelola dan pantau pengajuan peminjaman barang.
        </p>
    </div>

    <!-- NOTIFIKASI -->
    <?php if ($pesan === 'berhasil'): ?>
        <div class="alert alert-success">
            Status peminjaman berhasil diperbarui.
        </div>
    <?php elseif ($pesan === 'gagal'): ?>
        <div class="alert alert-danger">
            Status gagal diperbarui. Periksa kembali data dan stok barang.
        </div>
    <?php endif; ?>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card p-3">
                <div class="text-muted">Total Pengajuan</div>
                <div class="stat-number"><?= $total ?></div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card p-3">
                <div class="text-muted">Menunggu</div>
                <div class="stat-number"><?= $menunggu ?></div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card p-3">
                <div class="text-muted">Disetujui</div>
                <div class="stat-number"><?= $disetujui ?></div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card p-3">
                <div class="text-muted">Ditolak</div>
                <div class="stat-number"><?= $ditolak ?></div>
            </div>
        </div>

    </div>

    <!-- TABEL PEMINJAMAN -->
    <div class="card p-4">

        <h5 class="fw-bold mb-3">
            Daftar Pengajuan Peminjaman
        </h5>

        <div class="table-responsive">

            <table class="table table-hover">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Peminjam</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal Pinjam</th>
                        <th>Tanggal Kembali</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($daftar_peminjaman): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($daftar_peminjaman as $p): ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td>
                            <?= htmlspecialchars($p['nama_lengkap']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($p['nama_barang']) ?>
                        </td>

                        <td><?= (int) $p['jumlah'] ?></td>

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

                        <td>

                            <?php if ($status === 'menunggu'): ?>

                                <div class="d-flex gap-2">

                                    <form action="proses_status.php"
                                          method="POST"
                                          onsubmit="return confirm('Yakin ingin menyetujui peminjaman ini?')">

                                        <input type="hidden"
                                               name="id_peminjaman"
                                               value="<?= (int) $p['id_peminjaman'] ?>">

                                        <input type="hidden"
                                               name="status"
                                               value="disetujui">

                                        <button type="submit"
                                                class="btn btn-success btn-sm">
                                            Setujui
                                        </button>

                                    </form>

                                    <form action="proses_status.php"
                                          method="POST"
                                          onsubmit="return confirm('Yakin ingin menolak peminjaman ini?')">

                                        <input type="hidden"
                                               name="id_peminjaman"
                                               value="<?= (int) $p['id_peminjaman'] ?>">

                                        <input type="hidden"
                                               name="status"
                                               value="ditolak">

                                        <button type="submit"
                                                class="btn btn-danger btn-sm">
                                            Tolak
                                        </button>

                                    </form>

                                </div>

                            <?php else: ?>

                                <span class="text-muted small">
                                    Sudah diproses
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8"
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

</body>
</html>
