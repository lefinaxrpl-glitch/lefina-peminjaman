
<?php
require_once 'config.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'] ?? '';

if (!in_array($role, ['admin', 'petugas'])) {
    exit('Anda tidak memiliki akses.');
}

$stmt = $pdo->query("
    SELECT
        p.id_peminjaman,
        p.jumlah,
        p.tgl_pinjam,
        p.tgl_kembali_rencana,
        u.nama_lengkap,
        b.nama_barang,
        b.kode_barang
    FROM peminjaman p
    JOIN users u ON p.id_user = u.id_user
    JOIN barang b ON p.id_barang = b.id_barang
    WHERE p.status = 'disetujui'
    ORDER BY p.tgl_kembali_rencana ASC
");

$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pengembalian Barang - PinjamKu</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3>Pengembalian Barang</h3>
            <p class="text-muted mb-0">Daftar peminjaman yang belum dikembalikan.</p>
        </div>
        <a href="dashboard.php" class="btn btn-secondary">Kembali</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-success">
                        <tr>
                            <th>No</th>
                            <th>Peminjam</th>
                            <th>Barang</th>
                            <th>Kode</th>
                            <th>Jumlah</th>
                            <th>Tanggal Pinjam</th>
                            <th>Rencana Kembali</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (count($data) > 0): ?>
                        <?php foreach ($data as $i => $row): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                            <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                            <td><?= htmlspecialchars($row['kode_barang']) ?></td>
                            <td><?= (int)$row['jumlah'] ?></td>
                            <td><?= htmlspecialchars($row['tgl_pinjam'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['tgl_kembali_rencana'] ?? '-') ?></td>
                            <td>
                                <a
                                    href="proses_pengembalian.php?id=<?= (int)$row['id_peminjaman'] ?>"
                                    class="btn btn-success btn-sm"
                                    onclick="return confirm('Proses pengembalian barang ini?')"
                                >
                                    Proses Kembali
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted">
                                Belum ada barang yang menunggu pengembalian.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>

                </table>
            </div>

        </div>
    </div>

</div>

</body>
</html>
