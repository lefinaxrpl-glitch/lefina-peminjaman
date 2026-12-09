
<?php
require_once 'config.php';

// Hanya admin yang boleh mengakses
if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Akses ditolak! Halaman ini khusus admin.');
}

// Token keamanan CSRF
if (empty($_SESSION['csrf_backup'])) {
    $_SESSION['csrf_backup'] = bin2hex(random_bytes(32));
}

$pesan = '';
$jenisPesan = 'success';

// Lokasi program MySQL XAMPP
$mysqldump = null;
$mysql = null;

$lokasiMySQL = [
    'C:/xampp/mysql/bin',
    'D:/xampp/mysql/bin',
    dirname(PHP_BINARY) . '/../mysql/bin'
];

foreach ($lokasiMySQL as $folder) {
    if (file_exists($folder . '/mysqldump.exe') &&
        file_exists($folder . '/mysql.exe')) {
        $mysqldump = $folder . '/mysqldump.exe';
        $mysql = $folder . '/mysql.exe';
        break;
    }
}

function jalankanBackup($program, $host, $user, $password, $database, $file)
{
    $command = [
        $program,
        '--host=' . $host,
        '--user=' . $user,
        '--default-character-set=utf8mb4',
        '--single-transaction',
        '--routines',
        '--triggers',
        '--events',
        '--no-tablespaces',
        $database
    ];

    if ($password !== '') {
        $command[] = '--password=' . $password;
    }

    $proses = proc_open(
        $command,
        [
            0 => ['pipe', 'r'],
            1 => ['file', $file, 'w'],
            2 => ['pipe', 'w']
        ],
        $pipes
    );

    if (!is_resource($proses)) {
        throw new Exception('Gagal menjalankan program backup.');
    }

    fclose($pipes[0]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[2]);

    $hasil = proc_close($proses);

    if ($hasil !== 0 || !file_exists($file) || filesize($file) === 0) {
        throw new Exception('Backup gagal: ' . $error);
    }
}

// Proses POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_backup'], $token)) {
        $pesan = 'Token keamanan tidak valid.';
        $jenisPesan = 'danger';

    } elseif (!$mysqldump || !$mysql) {
        $pesan = 'Program mysqldump.exe atau mysql.exe tidak ditemukan. Periksa lokasi XAMPP.';
        $jenisPesan = 'danger';

    } else {

        $aksi = $_POST['aksi'] ?? '';

        try {

            // ==========================
            // BACKUP DATABASE
            // ==========================
            if ($aksi === 'backup') {

                $file = tempnam(sys_get_temp_dir(), 'pinjamku_');

                if ($file === false) {
                    throw new Exception('Tidak dapat membuat file sementara.');
                }

                try {
                    jalankanBackup(
                        $mysqldump,
                        $host,
                        $username,
                        $password,
                        $dbname,
                        $file
                    );

                    $namaFile = 'backup_pinjamku_' . date('Ymd_His') . '.sql';

                    header('Content-Type: application/sql; charset=utf-8');
                    header('Content-Disposition: attachment; filename="' . $namaFile . '"');
                    header('Content-Length: ' . filesize($file));
                    header('Cache-Control: no-store');

                    readfile($file);
                    unlink($file);
                    exit;

                } catch (Throwable $e) {
                    if (file_exists($file)) {
                        unlink($file);
                    }
                    throw $e;
                }
            }

            // ==========================
            // RESTORE DATABASE
            // ==========================
            elseif ($aksi === 'restore') {

                if (!isset($_FILES['file_backup']) ||
                    $_FILES['file_backup']['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception('File backup gagal diunggah.');
                }

                $upload = $_FILES['file_backup'];

                if ($upload['size'] > 50 * 1024 * 1024) {
                    throw new Exception('Ukuran file maksimal 50 MB.');
                }

                if (strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)) !== 'sql') {
                    throw new Exception('Format file harus .sql.');
                }

                if (!is_uploaded_file($upload['tmp_name'])) {
                    throw new Exception('File upload tidak valid.');
                }

                // Buat backup pengaman sebelum restore
                $cadangan = tempnam(sys_get_temp_dir(), 'pinjamku_before_');

                if ($cadangan === false) {
                    throw new Exception('Gagal membuat backup pengaman.');
                }

                try {
                    jalankanBackup(
                        $mysqldump,
                        $host,
                        $username,
                        $password,
                        $dbname,
                        $cadangan
                    );

                    // Jalankan restore menggunakan MySQL CLI
                    $command = [
                        $mysql,
                        '--host=' . $host,
                        '--user=' . $username,
                        '--default-character-set=utf8mb4',
                        $dbname
                    ];

                    if ($password !== '') {
                        $command[] = '--password=' . $password;
                    }

                    $proses = proc_open(
                        $command,
                        [
                            0 => ['file', $upload['tmp_name'], 'r'],
                            1 => ['pipe', 'w'],
                            2 => ['pipe', 'w']
                        ],
                        $pipes
                    );

                    if (!is_resource($proses)) {
                        throw new Exception('Gagal menjalankan restore.');
                    }

                    $output = stream_get_contents($pipes[1]);
                    fclose($pipes[1]);

                    $error = stream_get_contents($pipes[2]);
                    fclose($pipes[2]);

                    $hasil = proc_close($proses);

                    if ($hasil !== 0) {
                        throw new Exception('Restore gagal: ' . $error);
                    }

                    $pdo->query("SELECT 1");

                    $pesan = 'Database berhasil dipulihkan dari file backup!';
                    $jenisPesan = 'success';

                } catch (Throwable $e) {

                    // Upaya mengembalikan kondisi sebelum restore
                    $command = [
                        $mysql,
                        '--host=' . $host,
                        '--user=' . $username,
                        '--default-character-set=utf8mb4',
                        $dbname
                    ];

                    if ($password !== '') {
                        $command[] = '--password=' . $password;
                    }

                    $proses = proc_open(
                        $command,
                        [
                            0 => ['file', $cadangan, 'r'],
                            1 => ['pipe', 'w'],
                            2 => ['pipe', 'w']
                        ],
                        $pipes
                    );

                    if (is_resource($proses)) {
                        stream_get_contents($pipes[1]);
                        fclose($pipes[1]);
                        stream_get_contents($pipes[2]);
                        fclose($pipes[2]);
                        $hasilRollback = proc_close($proses);
                    } else {
                        $hasilRollback = 1;
                    }

                    if ($hasilRollback !== 0) {
                        throw new Exception(
                            'Restore gagal dan pemulihan otomatis juga gagal. Segera gunakan backup pengaman: ' . $cadangan
                        );
                    }

                    throw new Exception(
                        'Restore gagal. Database dikembalikan dari backup pengaman. ' . $e->getMessage()
                    );

                } finally {
                    if (file_exists($cadangan)) {
                        unlink($cadangan);
                    }
                }
            }

            else {
                throw new Exception('Aksi tidak dikenal.');
            }

        } catch (Throwable $e) {
            $pesan = $e->getMessage();
            $jenisPesan = 'danger';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Backup & Restore | PinjamKu</title>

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
    font-weight: bold;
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
    box-shadow: 0 4px 18px rgba(0,0,0,.05);
}

.feature-card {
    padding: 30px;
    height: 100%;
}

.feature-icon {
    font-size: 45px;
    margin-bottom: 15px;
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
    <a href="kategori.php">📁 Kelola Kategori</a>
    <a href="laporan.php">📊 Laporan Peminjaman</a>
    <a href="backup_restore.php" class="active">💾 Backup & Restore</a>
    <a href="peminjaman.php">⇄ Peminjaman</a>
    <a href="riwayat.php">◷ Riwayat</a>
    <a href="logout.php">↪ Keluar</a>

</div>

<!-- KONTEN -->
<div class="col-md-10 main-content">

    <div class="mb-4">
        <h3 class="fw-bold">Backup & Restore Database</h3>
        <p class="text-muted">
            Kelola cadangan database aplikasi PinjamKu.
        </p>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= htmlspecialchars($jenisPesan) ?> alert-dismissible fade show">
            <?= htmlspecialchars($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card p-3 mb-4">
        <h6 class="fw-bold">Informasi Database</h6>
        <p class="mb-1">Nama Database:
            <strong><?= htmlspecialchars($dbname) ?></strong>
        </p>
        <p class="mb-0">Status:
            <span class="badge bg-success">Terhubung</span>
        </p>
    </div>

    <div class="row g-4">

        <!-- BACKUP -->
        <div class="col-md-6">
            <div class="card feature-card">

                <div class="feature-icon">💾</div>

                <h4 class="fw-bold">Backup Database</h4>

                <p class="text-muted">
                    Buat salinan database lengkap dalam format SQL
                    yang dapat disimpan di komputer.
                </p>

                <ul class="text-muted">
                    <li>Struktur tabel</li>
                    <li>Data barang dan peminjaman</li>
                    <li>Stored procedure dan trigger</li>
                    <li>Data pengguna</li>
                </ul>

                <form method="POST">
                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_backup']) ?>">

                    <input type="hidden" name="aksi" value="backup">

                    <button type="submit" class="btn btn-green w-100">
                        ⬇ Download Backup SQL
                    </button>
                </form>

            </div>
        </div>

        <!-- RESTORE -->
        <div class="col-md-6">
            <div class="card feature-card">

                <div class="feature-icon">♻️</div>

                <h4 class="fw-bold">Restore Database</h4>

                <p class="text-muted">
                    Pulihkan database menggunakan file backup
                    SQL yang sebelumnya sudah dibuat.
                </p>

                <div class="alert alert-warning small">
                    <strong>Perhatian!</strong>
                    Restore dapat mengganti tabel dan data yang ada.
                    Pastikan file backup benar.
                </div>

                <form method="POST"
                      enctype="multipart/form-data"
                      onsubmit="return confirm('PERINGATAN! Database akan dipulihkan dan data saat ini dapat terganti. Lanjutkan?')">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_backup']) ?>">

                    <input type="hidden" name="aksi" value="restore">

                    <label class="form-label fw-semibold">
                        Pilih File Backup (.sql)
                    </label>

                    <input type="file"
                           name="file_backup"
                           class="form-control mb-3"
                           accept=".sql"
                           required>

                    <button type="submit" class="btn btn-danger w-100">
                        ♻ Restore Database
                    </button>

                </form>

            </div>
        </div>

    </div>

    <div class="card p-4 mt-4">
        <h5 class="fw-bold">Petunjuk Penggunaan</h5>

        <ol class="text-muted mb-0">
            <li>Klik Download Backup SQL untuk membuat cadangan.</li>
            <li>Simpan file SQL di tempat yang aman.</li>
            <li>Untuk restore, pilih file backup yang tersedia.</li>
            <li>Pastikan file berasal dari database PinjamKu.</li>
            <li>Konfirmasi proses restore.</li>
        </ol>
    </div>

    <div class="text-center text-muted small mt-4">
        © 2026 PinjamKu - Backup & Restore Database
    </div>

</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
