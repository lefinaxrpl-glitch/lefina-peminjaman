
<?php
require_once 'config.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: peminjaman.php');
    exit;
}

$id_user = $_SESSION['id_user'];
$id_barang = filter_input(INPUT_POST, 'id_barang', FILTER_VALIDATE_INT);
$jumlah = filter_input(INPUT_POST, 'jumlah', FILTER_VALIDATE_INT);

$tgl_pinjam = $_POST['tgl_pinjam'] ?? '';
$tgl_kembali = $_POST['tgl_kembali_rencana'] ?? '';

if (!$id_barang || !$jumlah || $jumlah < 1 || !$tgl_pinjam || !$tgl_kembali) {
    header('Location: peminjaman.php?pesan=data_tidak_valid');
    exit;
}

if ($tgl_kembali < $tgl_pinjam) {
    header('Location: peminjaman.php?pesan=tanggal_tidak_valid');
    exit;
}

try {
    $stmt = $pdo->prepare("
        CALL sp_ajukan_peminjaman(?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $id_user,
        $id_barang,
        $jumlah,
        $tgl_pinjam,
        $tgl_kembali
    ]);

    $stmt->closeCursor();

    header('Location: peminjaman.php?pesan=berhasil_diajukan');
    exit;

} catch (PDOException $e) {

    $sqlstate = $e->errorInfo[0] ?? $e->getCode();
    $pesan_error = $e->errorInfo[2] ?? $e->getMessage();

    if (
        $sqlstate === '45000' &&
        stripos($pesan_error, 'maksimal') !== false
    ) {
        $pesan = 'batas_peminjaman';

    } elseif (stripos($pesan_error, 'stok') !== false) {
        $pesan = 'stok_tidak_cukup';

    } elseif (stripos($pesan_error, 'maksimal') !== false) {
        $pesan = 'batas_peminjaman';

    } else {
        $pesan = 'gagal_diajukan';
    }

    header('Location: peminjaman.php?pesan=' . $pesan);
    exit;
}
?>
