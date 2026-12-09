
<?php
require_once 'config.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'] ?? '';
$isAdmin = ($role === 'admin');

// Mengambil data barang
$stmt = $pdo->query("
    SELECT b.*, k.nama_kategori
    FROM barang b
    JOIN kategori k ON b.id_kategori = k.id_kategori
    ORDER BY b.id_barang DESC
");

$daftar_barang = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_barang = count($daftar_barang);
$total_stok = array_sum(array_column($daftar_barang, 'stok'));
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Data Barang | PinjamKu</title>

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

.stat-card {
    padding: 22px;
}

.stat-number {
    font-size: 28px;
    font-weight: 700;
    color: #216344;
}

.table thead th {
    background: #e7f1e8;
    color: #24583b;
    padding: 15px;
    white-space: nowrap;
}

.table tbody td {
    padding: 14px;
    vertical-align: middle;
}

.btn-green {
    background: #216344;
    color: white;
    border-radius: 9px;
    padding: 10px 18px;
    text-decoration: none;
}

.btn-green:hover {
    background: #174b35;
    color: white;
}

.search-box {
    max-width: 350px;
    min-width: 250px;
}

.badge-kondisi {
    background: #e2f2e7;
    color: #216344;
}

.barcode-img {
    width: 150px;
    height: 55px;
    object-fit: contain;
    display: block;
    margin-bottom: 5px;
}

.barcode-text {
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 1px;
}

.scan-info {
    color: #216344;
    font-size: 13px;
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
    <a href="barang.php" class="active">▦ Data Barang</a>
    <a href="peminjaman.php">⇄ Peminjaman</a>
    <a href="riwayat.php">◷ Riwayat</a>
    <a href="logout.php">↪ Keluar</a>
</div>

<!-- KONTEN -->
<div class="col-md-10 main-content">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold mb-1">Data Barang</h3>
            <p class="text-muted mb-0">
                Kelola dan lihat inventaris barang sekolah.
            </p>
        </div>

        <span class="badge rounded-pill text-bg-success p-2">
            <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>
        </span>
    </div>

    <!-- NOTIFIKASI -->
    <?php if (isset($_GET['pesan'])): ?>

        <?php
        $pesan = $_GET['pesan'];

        $notifikasi = [
            'berhasil' => ['success', 'Barang berhasil ditambahkan!'],
            'diubah' => ['success', 'Data barang berhasil diperbarui!'],
            'dihapus' => ['success', 'Barang berhasil dihapus!'],
            'barang_digunakan' => ['warning', 'Barang tidak dapat dihapus karena sudah memiliki riwayat peminjaman.'],
            'gagal_hapus' => ['danger', 'Barang gagal dihapus. Silakan periksa kembali.'],
            'id_tidak_valid' => ['danger', 'ID barang tidak valid.']
        ];
        ?>

        <?php if (isset($notifikasi[$pesan])): ?>
            <div class="alert alert-<?= $notifikasi[$pesan][0] ?> alert-dismissible fade show">
                <?= htmlspecialchars($notifikasi[$pesan][1]) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

    <?php endif; ?>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">

        <div class="col-md-6">
            <div class="card stat-card">
                <p class="text-muted mb-2">Total Jenis Barang</p>
                <div class="stat-number"><?= $total_barang ?></div>
                <small class="text-muted">Jenis barang terdaftar</small>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card stat-card">
                <p class="text-muted mb-2">Total Stok Tersedia</p>
                <div class="stat-number"><?= $total_stok ?></div>
                <small class="text-muted">Jumlah seluruh stok barang</small>
            </div>
        </div>

    </div>

    <!-- TABEL BARANG -->
    <div class="card p-3 p-md-4">

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">

            <div>
                <h5 class="fw-bold mb-1">Daftar Inventaris</h5>
                <small class="text-muted">Informasi seluruh barang</small>
            </div>

            <div class="d-flex gap-2 flex-wrap align-items-center">

                <?php if ($isAdmin): ?>

                    <div>
                        <input
                            type="text"
                            id="cariBarang"
                            class="form-control search-box"
                            placeholder="Ketik nama atau scan barcode..."
                            autocomplete="off"
                        >

                        <small class="scan-info">
                            Scan barcode menggunakan USB Scanner 2D
                        </small>
                    </div>

                <?php else: ?>

                    <input
                        type="text"
                        id="cariBarang"
                        class="form-control search-box"
                        placeholder="Cari nama atau kode barang..."
                        autocomplete="off"
                    >

                <?php endif; ?>

                <?php if ($isAdmin): ?>
                    <a href="tambah_barang.php" class="btn btn-green">
                        + Tambah Barang
                    </a>
                <?php endif; ?>

            </div>

        </div>

        <div class="table-responsive">

        <table class="table table-hover" id="tabelBarang">

            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Kondisi</th>
                    <th>Stok</th>
                    <th>Barcode</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($daftar_barang): ?>

                <?php $no = 1; ?>

                <?php foreach ($daftar_barang as $b): ?>

                <tr>
                    <td><?= $no++ ?></td>

                    <td>
                        <?= htmlspecialchars($b['kode_barang']) ?>
                    </td>

                    <td class="fw-semibold">
                        <?= htmlspecialchars($b['nama_barang']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($b['nama_kategori']) ?>
                    </td>

                    <td>
                        <span class="badge badge-kondisi rounded-pill">
                            <?= htmlspecialchars($b['kondisi']) ?>
                        </span>
                    </td>

                    <td>
                        <?= htmlspecialchars($b['stok']) ?>
                    </td>

                    <td>
                        <?php if (!empty($b['barcode'])): ?>

                            <img
                                src="barcode.php?id=<?= (int) $b['id_barang'] ?>"
                                alt="Barcode"
                                class="barcode-img"
                            >

                            <div class="barcode-text">
                                <?= htmlspecialchars($b['barcode']) ?>
                            </div>

                        <?php else: ?>

                            <span class="text-danger">
                                Belum ada barcode
                            </span>

                        <?php endif; ?>
                    </td>

                    <td>
                        <div class="d-flex flex-column gap-2">

                            <?php if (!empty($b['barcode'])): ?>
                                <a
                                    href="cetak_barcode.php?id=<?= (int) $b['id_barang'] ?>"
                                    target="_blank"
                                    class="btn btn-sm btn-success"
                                >
                                    Cetak Barcode
                                </a>
                            <?php endif; ?>

                            <?php if ($isAdmin): ?>

                                <a
                                    href="edit_barang.php?id=<?= (int) $b['id_barang'] ?>"
                                    class="btn btn-sm btn-warning"
                                >
                                    Edit
                                </a>

                                <form
                                    action="hapus_barang.php"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus barang ini?');"
                                >
                                    <input
                                        type="hidden"
                                        name="id_barang"
                                        value="<?= (int) $b['id_barang'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-danger w-100"
                                    >
                                        Hapus
                                    </button>
                                </form>

                            <?php endif; ?>

                        </div>
                    </td>
                </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8" class="text-center text-muted">
                        Belum ada data barang.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

        <div id="hasilPencarian" class="text-center text-muted py-3" style="display:none;">
            Barang tidak ditemukan.
        </div>

        </div>
    </div>

    <p class="text-center text-muted mt-4 small">
        © 2026 PinjamKu - Aplikasi Peminjaman Alat dan Barang
    </p>

</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
const cariBarang = document.getElementById('cariBarang');
const barisBarang = document.querySelectorAll('#tabelBarang tbody tr');
const hasilPencarian = document.getElementById('hasilPencarian');

function cariDataBarang() {

    const kata = cariBarang.value.trim().toLowerCase();
    let ditemukan = 0;

    barisBarang.forEach(function(row) {

        const isiBaris = row.textContent.toLowerCase();

        if (isiBaris.includes(kata)) {
            row.style.display = '';
            ditemukan++;
        } else {
            row.style.display = 'none';
        }

    });

    hasilPencarian.style.display =
        ditemukan === 0 ? 'block' : 'none';
}

// Pencarian otomatis saat mengetik atau scan barcode.
cariBarang.addEventListener('input', cariDataBarang);

// Mencegah Enter dari scanner menyebabkan halaman reload.
cariBarang.addEventListener('keydown', function(event) {

    if (event.key === 'Enter') {
        event.preventDefault();
        cariDataBarang();
    }

});

// Fokus otomatis khusus admin.
<?php if ($isAdmin): ?>
window.addEventListener('load', function() {
    cariBarang.focus();
});
<?php endif; ?>
</script>

</body>
</html>
