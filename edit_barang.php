
<?php
require_once 'config.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

// Mengambil ID barang
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM barang WHERE id_barang = ?");
$stmt->execute([$id]);
$barang = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$barang) {
    die("Data barang tidak ditemukan.");
}

$error = '';

// Proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kategori = (int) $_POST['id_kategori'];
    $kode = trim($_POST['kode_barang']);
    $nama = trim($_POST['nama_barang']);
    $kondisi = $_POST['kondisi'];
    $stok = (int) $_POST['stok'];

    if ($kategori > 0 && $kode !== '' && $nama !== '' && $stok >= 0) {
        try {
            $stmt = $pdo->prepare("
                UPDATE barang
                SET id_kategori = ?,
                    kode_barang = ?,
                    nama_barang = ?,
                    kondisi = ?,
                    stok = ?
                WHERE id_barang = ?
            ");

            $stmt->execute([
                $kategori,
                $kode,
                $nama,
                $kondisi,
                $stok,
                $id
            ]);

            header('Location: barang.php?pesan=diubah');
            exit;

        } catch (PDOException $e) {
            $error = 'Gagal mengubah barang. Pastikan kode barang tidak sama.';
        }
    } else {
        $error = 'Lengkapi semua data dengan benar.';
    }
}

// Mengambil kategori
$kategori = $pdo->query("
    SELECT * FROM kategori ORDER BY nama_kategori
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit Barang | PinjamKu</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f5f7f2;
    font-family: 'Segoe UI', sans-serif;
}

.form-card {
    max-width: 650px;
    margin: 45px auto;
    border: none;
    border-radius: 16px;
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
</style>
</head>

<body>

<div class="container">
    <div class="card form-card shadow-sm p-4">

        <h3 class="fw-bold mb-1">Edit Barang</h3>
        <p class="text-muted mb-4">
            Perbarui informasi barang inventaris.
        </p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">Kategori</label>
                <select name="id_kategori" class="form-select" required>
                    <?php foreach ($kategori as $k): ?>
                        <option
                            value="<?= $k['id_kategori'] ?>"
                            <?= $barang['id_kategori'] == $k['id_kategori'] ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($k['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Kode Barang</label>
                <input
                    type="text"
                    name="kode_barang"
                    class="form-control"
                    value="<?= htmlspecialchars($barang['kode_barang']) ?>"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label">Nama Barang</label>
                <input
                    type="text"
                    name="nama_barang"
                    class="form-control"
                    value="<?= htmlspecialchars($barang['nama_barang']) ?>"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label">Kondisi</label>
                <select name="kondisi" class="form-select" required>
                    <option value="baik" <?= $barang['kondisi'] == 'baik' ? 'selected' : '' ?>>
                        Baik
                    </option>
                    <option value="rusak ringan" <?= $barang['kondisi'] == 'rusak ringan' ? 'selected' : '' ?>>
                        Rusak Ringan
                    </option>
                    <option value="rusak berat" <?= $barang['kondisi'] == 'rusak berat' ? 'selected' : '' ?>>
                        Rusak Berat
                    </option>
                </select>
            </div>

            <div class="mb-4">
                <label class="form-label">Stok</label>
                <input
                    type="number"
                    name="stok"
                    class="form-control"
                    min="0"
                    value="<?= htmlspecialchars($barang['stok']) ?>"
                    required
                >
            </div>

            <button type="submit" class="btn btn-green w-100">
                Simpan Perubahan
            </button>

            <a href="barang.php" class="btn btn-light w-100 mt-2">
                Kembali
            </a>

        </form>
    </div>
</div>

</body>
</html>
