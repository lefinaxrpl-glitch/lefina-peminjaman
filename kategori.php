
<?php
require_once 'config.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$pesan = '';
$error = '';

// Tambah kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    $nama = trim($_POST['nama_kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($nama === '') {
        $error = 'Nama kategori wajib diisi.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO kategori (nama_kategori, deskripsi)
                 VALUES (?, ?)"
            );
            $stmt->execute([$nama, $deskripsi]);
            $pesan = 'Kategori berhasil ditambahkan.';
        } catch (PDOException $e) {
            $error = 'Gagal menambahkan kategori. Nama mungkin sudah digunakan.';
        }
    }
}

// Hapus kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    $id = (int) $_POST['id_kategori'];

    try {
        $stmt = $pdo->prepare(
            "DELETE FROM kategori WHERE id_kategori = ?"
        );
        $stmt->execute([$id]);
        $pesan = 'Kategori berhasil dihapus.';
    } catch (PDOException $e) {
        $error = 'Kategori tidak dapat dihapus karena masih digunakan oleh barang.';
    }
}

// Ambil data kategori
$stmt = $pdo->query("
    SELECT k.id_kategori, k.nama_kategori, k.deskripsi,
           COUNT(b.id_barang) AS jumlah_barang
    FROM kategori k
    LEFT JOIN barang b ON b.id_kategori = k.id_kategori
    GROUP BY k.id_kategori, k.nama_kategori, k.deskripsi
    ORDER BY k.id_kategori DESC
");
$kategori = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Kategori | PinjamKu</title>
<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}
body {
    margin: 0;
    background: #f4f7f5;
    color: #26352c;
}
header {
    background: #176b45;
    color: white;
    padding: 20px 7%;
}
header h2 {
    margin: 0;
}
.container {
    max-width: 1100px;
    margin: 30px auto;
    padding: 0 20px;
}
.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #176b45;
    text-decoration: none;
    font-weight: bold;
}
.card {
    background: white;
    padding: 24px;
    border-radius: 12px;
    margin-bottom: 22px;
    box-shadow: 0 3px 12px #0000000a;
}
h3 {
    margin-top: 0;
}
input, textarea {
    width: 100%;
    padding: 12px;
    margin: 8px 0 15px;
    border: 1px solid #d5dfd8;
    border-radius: 7px;
}
button {
    border: 0;
    padding: 10px 16px;
    border-radius: 7px;
    cursor: pointer;
    background: #176b45;
    color: white;
}
.delete {
    background: #dc4545;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    padding: 13px;
    border-bottom: 1px solid #e8eee9;
    text-align: left;
}
th {
    background: #edf5ef;
}
.alert {
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 15px;
}
.success {
    background: #e3f5e9;
    color: #176b45;
}
.error {
    background: #fde8e8;
    color: #a32626;
}
.empty {
    text-align: center;
    color: #78847c;
    padding: 25px;
}
@media(max-width:650px) {
    .table-wrap {
        overflow-x: auto;
    }
}
</style>
</head>
<body>

<header>
    <h2>PinjamKu | Kelola Kategori</h2>
</header>

<div class="container">

<a href="dashboard.php" class="back">← Kembali ke Dashboard</a>

<?php if ($pesan): ?>
    <div class="alert success">
        <?= htmlspecialchars($pesan) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert error">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="card">
    <h3>Tambah Kategori</h3>

    <form method="POST">
        <label>Nama Kategori</label>
        <input type="text" name="nama_kategori"
               placeholder="Contoh: Peralatan Komputer" required>

        <label>Deskripsi</label>
        <textarea name="deskripsi" rows="3"
                  placeholder="Keterangan kategori"></textarea>

        <button type="submit" name="tambah">
            + Tambah Kategori
        </button>
    </form>
</div>

<div class="card">
    <h3>Daftar Kategori</h3>

    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Kategori</th>
                <th>Deskripsi</th>
                <th>Jumlah Barang</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if (count($kategori) > 0): ?>
            <?php foreach ($kategori as $i => $item): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($item['nama_kategori']) ?></td>
                <td><?= htmlspecialchars($item['deskripsi'] ?? '-') ?></td>
                <td><?= (int) $item['jumlah_barang'] ?></td>
                <td>
                    <form method="POST"
                          onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                        <input type="hidden" name="id_kategori"
                               value="<?= (int) $item['id_kategori'] ?>">
                        <button type="submit" name="hapus" class="delete">
                            Hapus
                        </button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="5" class="empty">
                    Belum ada kategori.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

</div>
</body>
</html>
