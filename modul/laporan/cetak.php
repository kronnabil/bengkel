<?php
// modul/laporan/cetak.php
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

$totalPendapatan = 0;
$totalDiskon = 0;
$totalPajak = 0;
foreach ($laporan as $l) {
    $totalPendapatan += $l['total_bayar'];
    $totalDiskon += $l['diskon'];
    $totalPajak += $l['pajak'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Cetak Laporan Pendapatan <?= e($bulan) ?></title>
  <style>
    body { font-family: sans-serif; font-size: 12px; }
    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    th, td { border: 1px solid #000; padding: 6px; text-align: left; }
    th { background: #f0f0f0; }
    .text-right { text-align: right; }
    .font-mono { font-family: monospace; }
  </style>
</head>
<body onload="window.print()">

<h2>Laporan Pendapatan Transaksi Servis</h2>
<p><strong>Bulan:</strong> <?= e($bulan) ?></p>

<table>
  <thead>
    <tr>
      <th>No</th>
      <th>Tanggal</th>
      <th>No Invoice</th>
      <th>Pelanggan</th>
      <th>Kendaraan</th>
      <th class="text-right">Diskon</th>
      <th class="text-right">Pajak</th>
      <th class="text-right">Total Pembayaran</th>
    </tr>
  </thead>
  <tbody>
    <?php if (empty($laporan)): ?>
    <tr><td colspan="8" style="text-align:center">Tidak ada transaksi di bulan ini.</td></tr>
    <?php else: ?>
      <?php $no=1; foreach ($laporan as $l): ?>
      <tr>
        <td><?= $no++ ?></td>
        <td><?= $l['tgl_servis'] ?></td>
        <td class="font-mono"><?= $l['no_invoice'] ?></td>
        <td><?= e($l['nama_pelanggan']) ?></td>
        <td class="font-mono"><?= e($l['no_plat_kendaraan']) ?></td>
        <td class="text-right font-mono"><?= rupiah($l['diskon']) ?></td>
        <td class="text-right font-mono"><?= rupiah($l['pajak']) ?></td>
        <td class="text-right font-mono"><strong><?= rupiah($l['total_bayar']) ?></strong></td>
      </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </tbody>
  <tfoot>
    <tr>
      <th colspan="5" class="text-right">TOTAL KESELURUHAN</th>
      <th class="text-right font-mono"><?= rupiah($totalDiskon) ?></th>
      <th class="text-right font-mono"><?= rupiah($totalPajak) ?></th>
      <th class="text-right font-mono" style="font-size:14px"><?= rupiah($totalPendapatan) ?></th>
    </tr>
  </tfoot>
</table>

</body>
</html>
