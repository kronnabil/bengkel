<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();
$bulan = $_GET['bulan'] ?? date('Y-m');

$stmt = $db->prepare("
    SELECT ts.tgl_servis, ts.no_invoice, ts.total_bayar, p.nama_pelanggan, p.no_plat_kendaraan
    FROM transaksi_servis ts
    JOIN pelanggan p ON p.id = ts.pelanggan_id
    WHERE DATE_FORMAT(ts.tgl_servis, '%Y-%m') = ? AND ts.status = 'dibayar'
    ORDER BY ts.tgl_servis ASC, ts.id ASC
");
$stmt->execute([$bulan]);
$laporan = $stmt->fetchAll();

$totalPendapatan = 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan Pendapatan <?= e($bulan) ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <style>
    body { background: white; padding: 40px; }
    .report-header { text-align: center; margin-bottom: 40px; border-bottom: 2px solid var(--ink); padding-bottom: 20px; }
    .report-header h1 { font-family: var(--font-display); font-size: 28px; margin-bottom: 5px; }
    .report-header p { color: var(--muted); }
    .table th { background: var(--surface-soft); border: 1px solid var(--hairline); }
    .table td { border: 1px solid var(--hairline-soft); }
  </style>
</head>
<body>

<div class="no-print" style="margin-bottom: 20px; text-align: right;">
  <button onclick="window.print()" class="btn btn-primary">Cetak Laporan</button>
</div>

<div class="report-header">
  <h1>Laporan Pendapatan Bengkel</h1>
  <p>Periode: Bulan <?= e($bulan) ?></p>
</div>

<table class="table" style="width:100%; border-collapse:collapse; margin-bottom:30px">
  <thead>
    <tr>
      <th style="padding:10px">No</th>
      <th style="padding:10px">Tanggal</th>
      <th style="padding:10px">No Invoice</th>
      <th style="padding:10px">Pelanggan</th>
      <th style="padding:10px">Plat Nomor</th>
      <th style="padding:10px;text-align:right">Total Transaksi</th>
    </tr>
  </thead>
  <tbody>
    <?php if(empty($laporan)): ?>
    <tr><td colspan="6" style="text-align:center;padding:20px">Tidak ada data transaksi.</td></tr>
    <?php else: ?>
      <?php foreach ($laporan as $i => $l): $totalPendapatan += $l['total_bayar']; ?>
      <tr>
        <td style="padding:10px"><?= $i + 1 ?></td>
        <td style="padding:10px"><?= tglIndo($l['tgl_servis']) ?></td>
        <td style="padding:10px;font-family:monospace"><?= e($l['no_invoice']) ?></td>
        <td style="padding:10px"><?= e($l['nama_pelanggan']) ?></td>
        <td style="padding:10px"><?= e($l['no_plat_kendaraan']) ?></td>
        <td style="padding:10px;text-align:right;font-family:monospace"><?= rupiah($l['total_bayar']) ?></td>
      </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </tbody>
  <tfoot>
    <tr>
      <th colspan="5" style="text-align:right;padding:15px;font-size:16px">TOTAL PENDAPATAN BULAN INI</th>
      <th style="text-align:right;padding:15px;font-size:18px;font-family:var(--font-display)"><?= rupiah($totalPendapatan) ?></th>
    </tr>
  </tfoot>
</table>

<div style="text-align:right;margin-top:60px">
  <p style="margin-bottom:80px">Dicetak pada: <?= date('d M Y') ?></p>
  <p><strong>Administrator</strong></p>
</div>

<script>
  window.onload = function() { window.print(); }
</script>
</body>
</html>
