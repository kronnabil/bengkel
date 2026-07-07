<?php
// modul/laporan/index.php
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
    <a href="export.php?bulan=<?= e($bulan) ?>" class="btn btn-secondary" title="Export CSV">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      Export CSV
    </a>
    <a href="cetak.php?bulan=<?= e($bulan) ?>" target="_blank" class="btn btn-secondary">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
      Cetak / PDF
    </a>
    <?php endif; ?>
  </div>

  <div class="stat-grid" style="margin-bottom:var(--sp-lg)">
    <div class="stat-card" style="--accent-card:var(--ink)">
      <div class="stat-value"><?= count($laporan) ?></div>
      <div class="stat-label">Total Transaksi</div>
    </div>
    <div class="stat-card" style="--accent-card:var(--error)">
      <div class="stat-value" style="color:var(--error)"><?= rupiah($totalDiskon) ?></div>
      <div class="stat-label">Total Diskon</div>
    </div>
    <div class="stat-card" style="--accent-card:var(--info)">
      <div class="stat-value" style="color:var(--info)"><?= rupiah($totalPajak) ?></div>
      <div class="stat-label">Total Pajak</div>
    </div>
    <div class="stat-card teal">
      <div class="stat-value" style="color:var(--success)"><?= rupiah($totalPendapatan) ?></div>
      <div class="stat-label">Total Pendapatan Bersih</div>
    </div>
  </div>

  <div class="table-wrapper">
    <table class="table" style="font-size:13px">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>No Invoice</th>
          <th>Pelanggan</th>
          <th>Plat & Kendaraan</th>
          <th style="text-align:right">Diskon</th>
          <th style="text-align:right">Pajak</th>
          <th style="text-align:right">Total Bayar</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($laporan)): ?>
        <tr><td colspan="7" style="text-align:center;padding:var(--sp-xl)">Tidak ada transaksi lunas di bulan ini.</td></tr>
        <?php else: ?>
          <?php foreach ($laporan as $l): ?>
          <tr>
            <td style="color:var(--muted)"><?= tglIndo($l['tgl_servis']) ?></td>
            <td><code class="font-mono text-xs"><?= e($l['no_invoice']) ?></code></td>
            <td><strong><?= e($l['nama_pelanggan']) ?></strong></td>
            <td><span class="badge badge-dibayar font-mono"><?= e($l['no_plat_kendaraan']) ?></span></td>
            <td style="text-align:right;color:var(--error)" class="font-mono text-xs"><?= rupiah($l['diskon']) ?></td>
            <td style="text-align:right;color:var(--muted)" class="font-mono text-xs"><?= rupiah($l['pajak']) ?></td>
            <td style="text-align:right" class="font-mono"><strong><?= rupiah($l['total_bayar']) ?></strong></td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
