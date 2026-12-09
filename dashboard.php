
<?php
require_once 'config.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

$nama = htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Pengguna');
$role = $_SESSION['role'] ?? '';
$roleTampil = htmlspecialchars($role);

// Statistik
$totalBarang = $pdo->query("SELECT COUNT(*) FROM barang")->fetchColumn();
$totalStok = $pdo->query("SELECT COALESCE(SUM(stok),0) FROM barang")->fetchColumn();
$totalPeminjaman = $pdo->query("SELECT COUNT(*) FROM peminjaman")->fetchColumn();
$menunggu = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status='menunggu'")->fetchColumn();

// Grafik 6 bulan terakhir
$labelBulan = [];
$dataPeminjaman = [];

if ($role === 'admin') {
    $stmtGrafik = $pdo->query("
        SELECT
            DATE_FORMAT(tgl_pengajuan, '%Y-%m') AS bulan,
            COUNT(*) AS jumlah
        FROM peminjaman
        WHERE tgl_pengajuan >= DATE_FORMAT(
            DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01'
        )
        AND tgl_pengajuan < DATE_ADD(
            LAST_DAY(CURDATE()), INTERVAL 1 DAY
        )
        GROUP BY DATE_FORMAT(tgl_pengajuan, '%Y-%m')
        ORDER BY bulan ASC
    ");

    $hasilGrafik = $stmtGrafik->fetchAll(PDO::FETCH_KEY_PAIR);

    $namaBulan = [
        '01' => 'Januari',
        '02' => 'Februari',
        '03' => 'Maret',
        '04' => 'April',
        '05' => 'Mei',
        '06' => 'Juni',
        '07' => 'Juli',
        '08' => 'Agustus',
        '09' => 'September',
        '10' => 'Oktober',
        '11' => 'November',
        '12' => 'Desember'
    ];

    for ($i = 5; $i >= 0; $i--) {
        $tanggal = new DateTime('first day of this month');
        $tanggal->modify("-$i months");

        $kodeBulan = $tanggal->format('Y-m');

        $labelBulan[] = $namaBulan[$tanggal->format('m')]
            . ' ' . $tanggal->format('Y');

        $dataPeminjaman[] = (int)($hasilGrafik[$kodeBulan] ?? 0);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Dashboard | PinjamKu</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f5f7f2;
    color: #26382d;
    font-family: 'Segoe UI', sans-serif;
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
    padding: 24px;
}

.stat-number {
    font-size: 30px;
    font-weight: 700;
    color: #216344;
}

.menu-card {
    padding: 25px;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.menu-icon {
    font-size: 30px;
    margin-bottom: 12px;
}

.btn-green {
    background: #216344;
    color: white;
    border-radius: 9px;
}

.btn-green:hover {
    background: #174b35;
    color: white;
}

.chart-card {
    padding: 25px;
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

    <a href="dashboard.php" class="active">⌂ Dashboard</a>
    <a href="barang.php">▦ Data Barang</a>

    <?php if ($role === 'admin'): ?>
        <a href="kategori.php">📁 Kelola Kategori</a>
        <a href="backup_restore.php">💾 Backup & Restore</a>
        <a href="kelola_siswa.php">👥 Kelola Siswa</a>
    <?php endif; ?>

    <?php if (in_array($role, ['admin', 'petugas'], true)): ?>
        <a href="kelola_peminjaman.php">✓ Kelola Peminjaman</a>
        <a href="laporan.php">📊 Laporan Peminjaman</a>
    <?php endif; ?>

    <a href="peminjaman.php">⇄ Peminjaman</a>
    <a href="riwayat.php">◷ Riwayat</a>
    <a href="logout.php">↪ Keluar</a>

</div>

<!-- KONTEN -->
<div class="col-md-10 main-content">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">

        <div>
            <h3 class="fw-bold mb-1">Dashboard</h3>
            <p class="text-muted mb-0">
                Selamat datang di aplikasi PinjamKu.
            </p>
        </div>

        <span class="badge rounded-pill text-bg-success p-2">
            <?= $nama ?> · <?= $roleTampil ?>
        </span>

    </div>

    <!-- SAPAAN -->
    <div class="card p-4 mb-4">

        <h4 class="fw-bold">
            Halo, <?= $nama ?>! 👋
        </h4>

        <p class="text-muted mb-0">
            Selamat datang. Silakan gunakan menu untuk mengelola
            peminjaman alat dan barang.
        </p>

    </div>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">

        <div class="col-md-3 col-6">
            <div class="card stat-card">
                <p class="text-muted mb-2">Jenis Barang</p>
                <div class="stat-number"><?= $totalBarang ?></div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card stat-card">
                <p class="text-muted mb-2">Total Stok</p>
                <div class="stat-number"><?= $totalStok ?></div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card stat-card">
                <p class="text-muted mb-2">Peminjaman</p>
                <div class="stat-number"><?= $totalPeminjaman ?></div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card stat-card">
                <p class="text-muted mb-2">Menunggu</p>
                <div class="stat-number"><?= $menunggu ?></div>
            </div>
        </div>

    </div>

    <!-- GRAFIK ADMIN -->
    <?php if ($role === 'admin'): ?>

    <div class="card chart-card mb-4">

        <h5 class="fw-bold mb-1">
            📈 Grafik Peminjaman Bulanan
        </h5>

        <p class="text-muted small mb-3">
            Jumlah transaksi peminjaman selama 6 bulan terakhir.
        </p>

        <canvas id="grafikPeminjaman" height="100"></canvas>

    </div>

    <?php endif; ?>

    <!-- MENU UTAMA -->
    <h5 class="fw-bold mb-3">Menu Utama</h5>

    <div class="row g-3">

        <!-- DATA BARANG -->
        <div class="col-md-4">
            <div class="card menu-card">

                <div class="menu-icon">📦</div>
                <h5 class="fw-bold">Data Barang</h5>

                <p class="text-muted">
                    Lihat daftar inventaris dan stok barang.
                </p>

                <a href="barang.php" class="btn btn-green mt-auto">
                    Lihat Barang
                </a>

            </div>
        </div>

        <?php if ($role === 'admin'): ?>

        <!-- KATEGORI -->
        <div class="col-md-4">
            <div class="card menu-card">

                <div class="menu-icon">📁</div>
                <h5 class="fw-bold">Kelola Kategori</h5>

                <p class="text-muted">
                    Tambah dan lihat kategori barang.
                </p>

                <a href="kategori.php" class="btn btn-green mt-auto">
                    Kelola Kategori
                </a>

            </div>
        </div>

        <!-- LAPORAN -->
        <div class="col-md-4">
            <div class="card menu-card">

                <div class="menu-icon">📊</div>
                <h5 class="fw-bold">Laporan Peminjaman</h5>

                <p class="text-muted">
                    Lihat, filter, cetak, dan export laporan peminjaman.
                </p>

                <a href="laporan.php" class="btn btn-green mt-auto">
                    Buka Laporan
                </a>

            </div>
        </div>

        <!-- BACKUP RESTORE -->
        <div class="col-md-4">
            <div class="card menu-card">

                <div class="menu-icon">💾</div>
                <h5 class="fw-bold">Backup & Restore</h5>

                <p class="text-muted">
                    Cadangkan dan pulihkan database aplikasi PinjamKu.
                </p>

                <a href="backup_restore.php" class="btn btn-green mt-auto">
                    Kelola Database
                </a>

            </div>
        </div>

        <!-- KELOLA SISWA -->
        <div class="col-md-4">
            <div class="card menu-card">

                <div class="menu-icon">👥</div>
                <h5 class="fw-bold">Kelola Data Siswa</h5>

                <p class="text-muted">
                    Tambah, edit, dan hapus akun siswa peminjam.
                </p>

                <a href="kelola_siswa.php" class="btn btn-green mt-auto">
                    Kelola Siswa
                </a>

            </div>
        </div>

        <!-- KELOLA PEMINJAMAN -->
        <div class="col-md-4">
            <div class="card menu-card">

                <div class="menu-icon">✓</div>
                <h5 class="fw-bold">Kelola Peminjaman</h5>

                <p class="text-muted">
                    Setujui, tolak, dan pantau pengajuan peminjaman.
                </p>

                <a href="kelola_peminjaman.php" class="btn btn-green mt-auto">
                    Kelola Peminjaman
                </a>

            </div>
        </div>

        <?php endif; ?>

        <?php if ($role === 'petugas'): ?>

        <!-- KELOLA PEMINJAMAN -->
        <div class="col-md-4">
            <div class="card menu-card">

                <div class="menu-icon">✓</div>
                <h5 class="fw-bold">Kelola Peminjaman</h5>

                <p class="text-muted">
                    Periksa pengajuan yang masuk, lalu setujui atau tolak.
                </p>

                <a href="kelola_peminjaman.php" class="btn btn-green mt-auto">
                    Kelola Peminjaman
                </a>

            </div>
        </div>

        <!-- LAPORAN -->
        <div class="col-md-4">
            <div class="card menu-card">

                <div class="menu-icon">📊</div>
                <h5 class="fw-bold">Laporan Peminjaman</h5>

                <p class="text-muted">
                    Lihat, filter, cetak, dan export laporan peminjaman.
                </p>

                <a href="laporan.php" class="btn btn-green mt-auto">
                    Buka Laporan
                </a>

            </div>
        </div>

        <?php endif; ?>

        <!-- PEMINJAMAN -->
        <div class="col-md-4">
            <div class="card menu-card">

                <div class="menu-icon">📝</div>
                <h5 class="fw-bold">Peminjaman</h5>

                <p class="text-muted">
                    Ajukan dan lihat peminjaman barang.
                </p>

                <a href="peminjaman.php" class="btn btn-green mt-auto">
                    Peminjaman
                </a>

            </div>
        </div>

        <!-- RIWAYAT -->
        <div class="col-md-4">
            <div class="card menu-card">

                <div class="menu-icon">📋</div>
                <h5 class="fw-bold">Riwayat</h5>

                <p class="text-muted">
                    Lihat catatan peminjaman barang.
                </p>

                <a href="riwayat.php" class="btn btn-green mt-auto">
                    Lihat Riwayat
                </a>

            </div>
        </div>

    </div>

    <p class="text-center text-muted mt-4 small">
        © 2026 PinjamKu - Aplikasi Peminjaman Alat dan Barang
    </p>

</div>
</div>
</div>

<!-- GRAFIK -->
<?php if ($role === 'admin'): ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const labelBulan = <?= json_encode($labelBulan) ?>;
const dataPeminjaman = <?= json_encode($dataPeminjaman) ?>;

new Chart(document.getElementById('grafikPeminjaman'), {
    type: 'bar',

    data: {
        labels: labelBulan,

        datasets: [{
            label: 'Jumlah Peminjaman',
            data: dataPeminjaman,
            backgroundColor: '#347653',
            borderRadius: 7,
            maxBarThickness: 55
        }]
    },

    options: {
        responsive: true,

        plugins: {
            legend: {
                display: false
            }
        },

        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }
    }
});
</script>

<?php endif; ?>

</body>
</html>
