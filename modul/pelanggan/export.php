<?php
// modul/pelanggan/export.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();
$stmt = $db->query("
    SELECT p.*, u.username
    FROM pelanggan p
    JOIN users u ON u.id = p.user_id
    ORDER BY p.nama_pelanggan ASC
");
$pelanggan = $stmt->fetchAll();

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="data_pelanggan_' . date('Ymd') . '.csv"');

// BOM for Excel
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');
fputcsv($out, ['ID', 'Username', 'Nama Pelanggan', 'No Telepon', 'Alamat', 'Tgl Daftar'], ';');

foreach ($pelanggan as $p) {
    fputcsv($out, [
        $p['id'],
        $p['username'],
        $p['nama_pelanggan'],
        $p['no_telepon'],
        $p['alamat'],
        $p['created_at']
    ], ';');
}

fclose($out);
exit;
