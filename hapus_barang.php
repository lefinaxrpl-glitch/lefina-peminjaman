
<?php
require_once 'config.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

// Pastikan hanya admin dan petugas yang bisa menghapus
if (!in_array($_SESSION['role'], ['admin', 'petugas'], true)) {
    header('Location: barang.php');
    exit;
}

// Hapus menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: barang.php');
    exit;
}

$id = isset($_POST['id_barang']) ? (int) $_POST['id_barang'] : 0;

if ($id <= 0) {
    header('Location: barang.php?pesan=id_tidak_valid');
    exit;
}

try {
    // Cek apakah barang pernah digunakan dalam peminjaman
    $cek = $pdo->prepare("
        SELECT COUNT(*)
        FROM peminjaman
        WHERE id_barang = ?
    ");
    $cek->execute([$id]);

    if ($cek->fetchColumn() > 0) {
        header('Location: barang.php?pesan=barang_digunakan');
        exit;
    }

    // Hapus barang
    $stmt = $pdo->prepare("
        DELETE FROM barang
        WHERE id_barang = ?
    ");
    $stmt->execute([$id]);

    header('Location: barang.php?pesan=dihapus');
    exit;

} catch (PDOException $e) {
    header('Location: barang.php?pesan=gagal_hapus');
    exit;
}
