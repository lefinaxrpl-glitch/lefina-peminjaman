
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

// Ambil data siswa/peminjam
$stmt = $pdo->query("
    SELECT id_user, nama_lengkap, username, no_telp, status, created_at
    FROM users
    WHERE role = 'peminjam'
    ORDER BY id_user DESC
");

$siswa = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pesan = $_GET['pesan'] ?? '';

$notifikasi = [
    'berhasil' => ['success', 'Data siswa berhasil ditambahkan.'],
    'diedit' => ['success', 'Data siswa berhasil diperbarui.'],
    'dihapus' => ['success', 'Data siswa berhasil dihapus.'],
    'gagal' => ['danger', 'Terjadi kesalahan. Silakan periksa kembali data.']
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Kelola Siswa | PinjamKu</title>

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

.form-control {
    border-radius: 9px;
    padding: 10px;
}

.btn-green {
    background: #216344;
    color: white;
}

.btn-green:hover {
    background: #174b35;
    color: white;
}

@media(max-width:767px) {
    .sidebar { min-height: auto; }
    .main-content { padding: 20px 12px; }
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
    <a href="kelola_peminjaman.php">✓ Kelola Peminjaman</a>
    <a href="kelola_siswa.php" class="active">♙ Kelola Siswa</a>
    <a href="riwayat.php">◷ Riwayat</a>
    <a href="logout.php">↪ Keluar</a>
</div>

<!-- KONTEN -->
<div class="col-md-10 main-content">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1">Kelola Data Siswa</h3>
            <p class="text-muted mb-0">Tambah dan kelola akun siswa peminjam.</p>
        </div>

        <button class="btn btn-green" data-bs-toggle="modal" data-bs-target="#modalTambah">
            + Tambah Siswa
        </button>
    </div>

    <!-- NOTIFIKASI -->
    <?php if (isset($notifikasi[$pesan])): ?>
        <div class="alert alert-<?= $notifikasi[$pesan][0] ?> alert-dismissible fade show">
            <?= htmlspecialchars($notifikasi[$pesan][1]) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- TABEL -->
    <div class="card p-4">
        <h5 class="fw-bold mb-3">Daftar Siswa</h5>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>No. Telepon</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($siswa): ?>
                    <?php $no = 1; ?>
                    <?php foreach ($siswa as $s): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($s['nama_lengkap']) ?></td>
                        <td><?= htmlspecialchars($s['username']) ?></td>
                        <td><?= htmlspecialchars($s['no_telp'] ?? '-') ?></td>
                        <td>
                            <span class="badge text-bg-<?= $s['status'] === 'aktif' ? 'success' : 'secondary' ?>">
                                <?= htmlspecialchars(ucfirst($s['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <button
                                    class="btn btn-warning btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEdit<?= (int)$s['id_user'] ?>">
                                    Edit
                                </button>

                                <form action="proses_siswa.php" method="POST"
                                      onsubmit="return confirm('Yakin ingin menghapus akun siswa ini?')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_user" value="<?= (int)$s['id_user'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>

                    <!-- MODAL EDIT -->
                    <div class="modal fade" id="modalEdit<?= (int)$s['id_user'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form action="proses_siswa.php" method="POST">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Data Siswa</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>

                                    <div class="modal-body">
                                        <input type="hidden" name="aksi" value="edit">
                                        <input type="hidden" name="id_user" value="<?= (int)$s['id_user'] ?>">

                                        <div class="mb-3">
                                            <label class="form-label">Nama Lengkap</label>
                                            <input type="text" name="nama_lengkap" class="form-control"
                                                   value="<?= htmlspecialchars($s['nama_lengkap']) ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Username</label>
                                            <input type="text" name="username" class="form-control"
                                                   value="<?= htmlspecialchars($s['username']) ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">No. Telepon</label>
                                            <input type="text" name="no_telp" class="form-control"
                                                   value="<?= htmlspecialchars($s['no_telp'] ?? '') ?>">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Status</label>
                                            <select name="status" class="form-select">
                                                <option value="aktif" <?= $s['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                                <option value="nonaktif" <?= $s['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Password Baru (opsional)</label>
                                            <input type="password" name="password" class="form-control"
                                                   minlength="8" placeholder="Kosongkan jika tidak diganti">
                                        </div>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-green">Simpan Perubahan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Belum ada data siswa.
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

<!-- MODAL TAMBAH -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="proses_siswa.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="aksi" value="tambah">

                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" name="no_telp" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" minlength="8" required>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-green">Tambah Siswa</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
