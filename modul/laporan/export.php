<?php
// modul/laporan/export.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();
$bulan = $_GET['bulan'] ?? date('Y-m');

$stmt = $db->prepare("
    SELECT ts.*, p.nama_pelanggan, ken.no_plat as no_plat_kendaraan
    FROM transaksi_servis ts
    JOIN pelanggan p ON p.id = ts.pelanggan_id
    LEFT JOIN kendaraan ken ON ken.id = ts.kendaraan_id
    WHERE DATE_FORMAT(ts.tgl_servis, '%Y-%m') = ? AND ts.status = 'dibayar'
    ORDER BY ts.tgl_servis ASC, ts.id ASC
");
$stmt->execute([$bulan]);
$laporan = $stmt->fetchAll();

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="laporan_pendapatan_' . e($bulan) . '.csv"');

// BOM for Excel
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');
fputcsv($out, ['Tanggal', 'No Invoice', 'Pelanggan', 'Kendaraan', 'Subtotal / Kotor', 'Diskon', 'Pajak', 'Total Bayar Bersih'], ';');

$totKotor = 0;
$totDisc = 0;
$totTax = 0;
$totBersih = 0;

foreach ($laporan as $l) {
    $kotor = $l['total_bayar'] + $l['diskon'] - $l['pajak']; // reverse math
    $totKotor += $kotor;
    $totDisc += $l['diskon'];
    $totTax += $l['pajak'];
    $totBersih += $l['total_bayar'];

    fputcsv($out, [
        $l['tgl_servis'],
        $l['no_invoice'],
        $l['nama_pelanggan'],
        $l['no_plat_kendaraan'],
        $kotor,
        $l['diskon'],
        $l['pajak'],
        $l['total_bayar']
    ], ';');
}

// Summary Row
fputcsv($out, ['', '', '', 'TOTAL KESELURUHAN:', $totKotor, $totDisc, $totTax, $totBersih], ';');

fclose($out);
exit;
