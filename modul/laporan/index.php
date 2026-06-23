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
foreach ($laporan as $l) {
    $totalPendapatan += $l['total_bayar'];
}

$pageTitle  = 'Laporan Pendapatan';
$activePage = 'laporan';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Laporan Pendapatan</h2>
  <p>Rekapitulasi pendapatan dari transaksi servis yang telah lunas</p>
</div>

<div class="card">
  <div class="card-header">
    <form method="GET" action="" class="toolbar" style="flex:1">
      <div style="display:flex;gap:var(--sp-sm);align-items:center">
        <label style="margin:0;color:var(--muted)">Pilih Bulan:</label>
        <input type="month" name="bulan" class="form-control" value="<?= e($bulan) ?>" style="width:auto">
        <button type="submit" class="btn btn-primary">Tampilkan</button>
      </div>
    </form>
    
    <?php if (!empty($laporan)): ?>
    <a href="export.php?bulan=<?= e($bulan) ?>" target="_blank" class="btn btn-secondary">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
      Print / Export PDF
    </a>
    <?php endif; ?>
  </div>

  <div style="margin-bottom:var(--sp-lg);padding:var(--sp-lg);background:var(--surface-soft);border-radius:var(--r-md);display:flex;justify-content:space-between;align-items:center">
    <div>
      <div style="font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:1px">Total Pendapatan (Bulan <?= e($bulan) ?>)</div>
      <div class="font-display" style="font-size:28px;color:var(--ink)"><?= rupiah($totalPendapatan) ?></div>
    </div>
    <div style="text-align:right">
      <div style="font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:1px">Total Transaksi</div>
      <div class="font-display" style="font-size:28px;color:var(--ink)"><?= count($laporan) ?></div>
    </div>
  </div>

  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>No Invoice</th>
          <th>Pelanggan</th>
          <th>Kendaraan</th>
          <th style="text-align:right">Total Bayar</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($laporan)): ?>
        <tr><td colspan="5" style="text-align:center;padding:var(--sp-xl)">Tidak ada transaksi lunas di bulan ini.</td></tr>
        <?php else: ?>
          <?php foreach ($laporan as $l): ?>
          <tr>
            <td><?= tglIndo($l['tgl_servis']) ?></td>
            <td><code class="font-mono text-xs"><?= e($l['no_invoice']) ?></code></td>
            <td><strong><?= e($l['nama_pelanggan']) ?></strong></td>
            <td><span class="badge badge-dibayar font-mono"><?= e($l['no_plat_kendaraan']) ?></span></td>
            <td style="text-align:right" class="font-mono text-sm"><?= rupiah($l['total_bayar']) ?></td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
