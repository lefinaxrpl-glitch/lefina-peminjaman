
<?php
require_once 'config.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    exit('Hanya admin yang dapat membuat barcode.');
}

try {
    $pdo->beginTransaction();

    $barangList = $pdo->query("
        SELECT id_barang, kode_barang, stok
        FROM barang
        ORDER BY id_barang ASC
        FOR UPDATE
    ")->fetchAll(PDO::FETCH_ASSOC);

    $jumlahDibuat = 0;

    foreach ($barangList as $barang) {
        $idBarang = (int)$barang['id_barang'];
        $stok = (int)$barang['stok'];
        $kodeBarang = $barang['kode_barang'];

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM barcode_barang
            WHERE id_barang = ? AND status = 'tersedia'
        ");
        $stmt->execute([$idBarang]);

        $barcodeTersedia = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT kode_barcode
            FROM barcode_barang
            WHERE id_barang = ?
        ");
        $stmt->execute([$idBarang]);

        $nomorTerbesar = 0;

        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $kode) {
            if (preg_match('/-(\d{4})$/', $kode, $cocok)) {
                $nomorTerbesar = max($nomorTerbesar, (int)$cocok[1]);
            }
        }

        $kurang = max(0, $stok - $barcodeTersedia);

        for ($i = 1; $i <= $kurang; $i++) {
            $nomorTerbesar++;

            $kodeUnik = $kodeBarang . '-' .
                str_pad($nomorTerbesar, 4, '0', STR_PAD_LEFT);

            $insert = $pdo->prepare("
                INSERT INTO barcode_barang
                (id_barang, kode_barcode, status)
                VALUES (?, ?, 'tersedia')
            ");

            $insert->execute([$idBarang, $kodeUnik]);
            $jumlahDibuat++;
        }
    }

    $pdo->commit();

    echo "Berhasil! " . $jumlahDibuat .
         " barcode unik berhasil dibuat.";

    echo '<br><a href="barang.php">Kembali ke Data Barang</a>';

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    exit("Gagal membuat barcode: " .
        htmlspecialchars($e->getMessage()));
}
