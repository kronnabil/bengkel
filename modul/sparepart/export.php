<?php
// modul/sparepart/export.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();
$sparepart = $db->query("SELECT kode_part, nama_part, stok, harga_beli, harga_jual, lokasi_rak, created_at FROM sparepart ORDER BY nama_part ASC")->fetchAll();

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="sparepart_' . date('Ymd') . '.csv"');

// BOM for Excel UTF-8
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');
fputcsv($out, ['Kode Part', 'Nama Sparepart', 'Stok', 'Harga Beli', 'Harga Jual', 'Lokasi Rak', 'Tanggal Ditambahkan'], ';');

foreach ($sparepart as $s) {
    fputcsv($out, [
        $s['kode_part'],
        $s['nama_part'],
        $s['stok'],
        $s['harga_beli'],
        $s['harga_jual'],
        $s['lokasi_rak'] ?? '',
        $s['created_at']
    ], ';');
}

fclose($out);
exit;
