
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT id_barang, nama_barang, kode_barang
    FROM barang
    WHERE id_barang = ?
");
$stmt->execute([$id]);
$barang = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$barang) {
    exit('Barang tidak ditemukan.');
}

$stmt = $pdo->prepare("
    SELECT kode_barcode
    FROM barcode_barang
    WHERE id_barang = ?
    ORDER BY id_barcode ASC
");
$stmt->execute([$id]);
$daftarBarcode = $stmt->fetchAll(PDO::FETCH_COLUMN);

if (!$daftarBarcode) {
    exit('Barcode belum tersedia. Jalankan buat_barcode.php terlebih dahulu.');
}

$generator = new Picqer\Barcode\BarcodeGeneratorPNG();

$options = new Options();
$options->set('isRemoteEnabled', false);

$dompdf = new Dompdf($options);

$stiker = '';

foreach ($daftarBarcode as $index => $kode) {
    $png = $generator->getBarcode(
        $kode,
        $generator::TYPE_CODE_128,
        2,
        55
    );

    $base64 = base64_encode($png);

    $stiker .= '
    <td class="label">
        <div class="brand">PINJAMKU</div>
        <div class="nama">' .
            htmlspecialchars($barang['nama_barang']) .
        '</div>
        <img src="data:image/png;base64,' . $base64 . '">
        <div class="kode">' .
            htmlspecialchars($kode) .
        '</div>
    </td>';

    if (($index + 1) % 3 === 0 && $index + 1 < count($daftarBarcode)) {
        $stiker .= '</tr><tr>';
    }
}

$sisa = count($daftarBarcode) % 3;

if ($sisa > 0) {
    for ($i = 0; $i < 3 - $sisa; $i++) {
        $stiker .= '<td class="kosong"></td>';
    }
}

$html = '
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
@page {
    size: A4 portrait;
    margin: 8mm;
}

body {
    font-family: DejaVu Sans, sans-serif;
    margin: 0;
}

table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}

tr {
    page-break-inside: avoid;
}

td {
    width: 33.33%;
    height: 34mm;
    padding: 3mm;
    box-sizing: border-box;
    text-align: center;
    vertical-align: middle;
}

.label {
    border: 1px dashed #888;
}

.kosong {
    border: none;
}

.brand {
    font-size: 10px;
    font-weight: bold;
}

.nama {
    font-size: 9px;
    font-weight: bold;
    margin: 3px 0;
}

img {
    width: 48mm;
    height: 11mm;
}

.kode {
    font-size: 8px;
    margin-top: 2px;
}
</style>
</head>
<body>
<table>
<tr>' . $stiker . '</tr>
</table>
</body>
</html>';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$dompdf->stream(
    'stiker-' . $barang['kode_barang'] . '.pdf',
    ['Attachment' => false]
);

exit;
