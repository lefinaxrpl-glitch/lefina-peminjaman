
<?php
require_once 'config.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'] ?? '';

if (!in_array($role, ['admin', 'petugas'])) {
    exit('Anda tidak memiliki akses.');
}

$id_peminjaman = (int)($_GET['id'] ?? 0);
$id_petugas = (int)$_SESSION['id_user'];

if ($id_peminjaman <= 0) {
    exit('ID peminjaman tidak valid.');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT p.*, b.nama_barang
        FROM peminjaman p
        JOIN barang b ON p.id_barang = b.id_barang
        WHERE p.id_peminjaman = ?
        FOR UPDATE
    ");
    $stmt->execute([$id_peminjaman]);
    $peminjaman = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$peminjaman || $peminjaman['status'] !== 'disetujui') {
        throw new Exception('Data peminjaman tidak ditemukan atau sudah diproses.');
    }

    $tanggal_sekarang = date('Y-m-d');
    $tanggal_rencana = $peminjaman['tgl_kembali_rencana'];

    $waktu_sekarang = new DateTime($tanggal_sekarang);
    $waktu_rencana = new DateTime($tanggal_rencana);

    $selisih = $waktu_rencana->diff($waktu_sekarang);
    $hari_terlambat = ($waktu_sekarang > $waktu_rencana)
        ? $selisih->days
        : 0;

    $denda = $hari_terlambat * 2000 * (int)$peminjaman['jumlah'];

    // Catat pengembalian
    $stmt = $pdo->prepare("
        INSERT INTO pengembalian
        (id_peminjaman, id_petugas, tgl_kembali,
         kondisi_kembali, hari_terlambat, denda, catatan)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $id_peminjaman,
        $id_petugas,
        $tanggal_sekarang,
        'baik',
        $hari_terlambat,
        $denda,
        'Pengembalian diproses oleh petugas'
    ]);

    // Tambahkan stok barang
    $stmt = $pdo->prepare("
        UPDATE barang
        SET stok = stok + ?
        WHERE id_barang = ?
    ");
    $stmt->execute([
        $peminjaman['jumlah'],
        $peminjaman['id_barang']
    ]);

    // Ubah status peminjaman
    $stmt = $pdo->prepare("
        UPDATE peminjaman
        SET status = 'dikembalikan'
        WHERE id_peminjaman = ?
    ");
    $stmt->execute([$id_peminjaman]);

    // Catat aktivitas
    $stmt = $pdo->prepare("
        INSERT INTO log_aktivitas
        (id_user, aktivitas, keterangan, waktu)
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([
        $id_petugas,
        'Pengembalian barang',
        'Memproses pengembalian ' . $peminjaman['nama_barang']
    ]);

    $pdo->commit();

    echo "<script>
        alert('Pengembalian berhasil diproses! Denda: Rp " .
        number_format($denda, 0, ',', '.') . "');
        window.location='pengembalian.php';
    </script>";
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "Pengembalian gagal: " .
        htmlspecialchars($e->getMessage());
}
