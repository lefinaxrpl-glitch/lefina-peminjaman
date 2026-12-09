
<?php
require_once 'config.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kelola_siswa.php');
    exit;
}

$aksi = $_POST['aksi'] ?? '';

try {

    if ($aksi === 'tambah') {

        $nama = trim($_POST['nama_lengkap'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $no_telp = trim($_POST['no_telp'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($nama === '' || $username === '' || strlen($password) < 8) {
            throw new Exception('Data tidak valid.');
        }

        // Periksa username
        $cek = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $cek->execute([$username]);

        if ($cek->fetchColumn() > 0) {
            throw new Exception('Username sudah digunakan.');
        }

        $hash = hash('sha256', $password);

        $stmt = $pdo->prepare("
            INSERT INTO users
            (nama_lengkap, username, password, role, no_telp, status, created_at)
            VALUES (?, ?, ?, 'peminjam', ?, 'aktif', NOW())
        ");

        $stmt->execute([$nama, $username, $hash, $no_telp]);

        header('Location: kelola_siswa.php?pesan=berhasil');
        exit;

    } elseif ($aksi === 'edit') {

        $id = (int)($_POST['id_user'] ?? 0);
        $nama = trim($_POST['nama_lengkap'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $no_telp = trim($_POST['no_telp'] ?? '');
        $status = $_POST['status'] ?? '';

        if ($id <= 0 || $nama === '' || $username === '' ||
            !in_array($status, ['aktif', 'nonaktif'], true)) {
            throw new Exception('Data tidak valid.');
        }

        $cek = $pdo->prepare("
            SELECT COUNT(*) FROM users
            WHERE username = ? AND id_user != ? AND role = 'peminjam'
        ");
        $cek->execute([$username, $id]);

        if ($cek->fetchColumn() > 0) {
            throw new Exception('Username sudah digunakan.');
        }

        $stmt = $pdo->prepare("
            UPDATE users
            SET nama_lengkap = ?, username = ?, no_telp = ?, status = ?
            WHERE id_user = ? AND role = 'peminjam'
        ");
        $stmt->execute([$nama, $username, $no_telp, $status, $id]);

        $password = $_POST['password'] ?? '';

        if ($password !== '') {
            if (strlen($password) < 8) {
                throw new Exception('Password minimal 8 karakter.');
            }

            $hash = hash('sha256', $password);

            $stmt = $pdo->prepare("
                UPDATE users SET password = ?
                WHERE id_user = ? AND role = 'peminjam'
            ");
            $stmt->execute([$hash, $id]);
        }

        header('Location: kelola_siswa.php?pesan=diedit');
        exit;

    } elseif ($aksi === 'hapus') {

        $id = (int)($_POST['id_user'] ?? 0);

        if ($id <= 0) {
            throw new Exception('ID siswa tidak valid.');
        }

        // Jangan hapus akun yang masih memiliki peminjaman aktif
        $cek = $pdo->prepare("
            SELECT COUNT(*) FROM peminjaman
            WHERE id_user = ?
            AND status IN ('menunggu', 'disetujui')
        ");
        $cek->execute([$id]);

        if ($cek->fetchColumn() > 0) {
            throw new Exception('Siswa masih memiliki peminjaman aktif.');
        }

        $stmt = $pdo->prepare("
            DELETE FROM users
            WHERE id_user = ? AND role = 'peminjam'
        ");
        $stmt->execute([$id]);

        header('Location: kelola_siswa.php?pesan=dihapus');
        exit;

    } else {
        throw new Exception('Aksi tidak dikenal.');
    }

} catch (Throwable $e) {
    header('Location: kelola_siswa.php?pesan=gagal');
    exit;
}
