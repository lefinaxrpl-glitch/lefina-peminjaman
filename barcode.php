
<?php
ob_start();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vendor/autoload.php';

if (!isset($_SESSION['id_user'])) {
    ob_end_clean();
    http_response_code(403);
    exit('Silakan login terlebih dahulu.');
}

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT kode_barang, nama_barang, barcode
     FROM barang
     WHERE id_barang = ?"
);
$stmt->execute([$id]);
$barang = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$barang || empty($barang['barcode'])) {
    ob_end_clean();
    http_response_code(404);
    exit('Barcode barang tidak ditemukan.');
}

$generator = new Picqer\Barcode\BarcodeGeneratorSVG();

$svg = $generator->getBarcode(
    $barang['barcode'],
    $generator::TYPE_CODE_128,
    2,
    60
);
// Menghapus deklarasi XML agar SVG bisa ditampilkan browser
$svg = preg_replace('/<\?xml.*?\?>/is', '', $svg);
$svg = ltrim($svg);
ob_end_clean();

header('Content-Type: image/svg+xml; charset=utf-8');
echo $svg;
exit;
