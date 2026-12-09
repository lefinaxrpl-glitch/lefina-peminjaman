
<?php
require_once 'config.php';

// Memastikan pengguna sudah login
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

// Hanya admin dan petugas yang boleh mengubah status
if (!in_array($_SESSION['role'], ['admin', 'petugas'], true)) {
    header('Location: dashboard.php');
    exit;
}

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kelola_peminjaman.php');
    exit;
}

$id_peminjaman = filter_input(
    INPUT_POST,
    'id_peminjaman',
    FILTER_VALIDATE_INT
);

$status_baru = $_POST['status'] ?? '';

if (
    !$id_peminjaman ||
    !in_array($status_baru, ['disetujui', 'ditolak'], true)
) {
    header('Location: kelola_peminjaman.php?pesan=gagal');
    exit;
}

try {
    if ($status_baru === 'disetujui') {

        // Menyetujui peminjaman dan mengurangi stok
        $stmt = $pdo->prepare(
            "CALL sp_setujui_peminjaman(?, ?)"
        );

        $stmt->execute([
            $id_peminjaman,
            $_SESSION['id_user']
        ]);

    } else {

        // Menolak peminjaman dengan catatan
        $catatan = 'Pengajuan peminjaman ditolak oleh petugas.';

        $stmt = $pdo->prepare(
            "CALL sp_tolak_peminjaman(?, ?, ?)"
        );

        $stmt->execute([
            $id_peminjaman,
            $_SESSION['id_user'],
            $catatan
        ]);
    }

    $stmt->closeCursor();

    header('Location: kelola_peminjaman.php?pesan=berhasil');
    exit;

} catch (PDOException $e) {
    header('Location: kelola_peminjaman.php?pesan=gagal');
    exit;
}
?>
