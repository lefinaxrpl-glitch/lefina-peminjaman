
<?php
require_once 'config.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kategori = (int) $_POST['id_kategori'];
    $kode = trim($_POST['kode_barang']);
    $nama = trim($_POST['nama_barang']);
    $kondisi = $_POST['kondisi'];
    $stok = (int) $_POST['stok'];

    if ($kategori > 0 && $kode !== '' && $nama !== '' && $stok >= 0) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO barang
                (id_kategori, kode_barang, nama_barang, kondisi, stok)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$kategori, $kode, $nama, $kondisi, $stok]);

            header('Location: barang.php?pesan=berhasil');
            exit;
        } catch (PDOException $e) {
            $error = 'Gagal menyimpan. Periksa kode barang dan data yang dimasukkan.';
        }
    } else {
        $error = 'Lengkapi semua data dengan benar.';
    }
}

$kategori = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")
                ->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tambah Barang | PinjamKu</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#f5f7f2; font-family:'Segoe UI',sans-serif; }
.form-card { max-width:650px; margin:45px auto; border:0; border-radius:16px; }
.btn-green { background:#216344; color:white; }
.btn-green:hover { background:#174b35; color:white; }
</style>
</head>
<body>

<div class="container">
    <div class="card form-card shadow-sm p-4">
        <h3 class="fw-bold mb-1">Tambah Barang</h3>
        <p class="text-muted mb-4">Masukkan informasi barang baru.</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Kategori</label>
                <select name="id_kategori" class="form-select" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach ($kategori as $k): ?>
                        <option value="<?= $k['id_kategori'] ?>">
                            <?= htmlspecialchars($k['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Kode Barang</label>
                <input type="text" name="kode_barang" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Nama Barang</label>
                <input type="text" name="nama_barang" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Kondisi</label>
                <select name="kondisi" class="form-select" required>
                    <option value="baik">Baik</option>
                    <option value="rusak ringan">Rusak Ringan</option>
                    <option value="rusak berat">Rusak Berat</option>
                </select>
            </div>

            <div class="mb-4">
                <label class="form-label">Stok</label>
                <input type="number" name="stok" class="form-control" min="0" required>
            </div>

            <button type="submit" class="btn btn-green w-100">
                Simpan Barang
            </button>

            <a href="barang.php" class="btn btn-light w-100 mt-2">
                Kembali
            </a>
        </form>
    </div>
</div>

</body>
</html>
