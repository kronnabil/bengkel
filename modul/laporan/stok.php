<?php
// modul/laporan/stok.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();

$kritisLimit = (int)getSetting('stok_kritis', '5');

// Ambil sparepart kritis
$stmtKritis = $db->query("SELECT id, kode_part, nama_part, stok FROM sparepart WHERE stok <= $kritisLimit ORDER BY stok ASC");
$stokKritis = $stmtKritis->fetchAll();

// Ambil fast moving part (paling banyak terjual dalam 30 hari terakhir)
$stmtFast = $db->query("
    SELECT s.id, s.kode_part, s.nama_part, s.stok, SUM(ds.jumlah) as total_terjual
    FROM sparepart s
    JOIN detail_servis_sparepart ds ON ds.sparepart_id = s.id
    JOIN transaksi_servis ts ON ts.id = ds.transaksi_id
    WHERE ts.tgl_servis >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND ts.status = 'dibayar'
    GROUP BY s.id
    ORDER BY total_terjual DESC
    LIMIT 10
");
$fastMoving = $stmtFast->fetchAll();

$pageTitle  = 'Laporan Stok Barang';
$activePage = 'laporan';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Laporan Analisis Stok</h2>
  <p>Monitoring stok kritis dan barang paling laku (Fast Moving)</p>
</div>

<div style="display:flex;gap:var(--sp-lg);flex-wrap:wrap;align-items:flex-start">
  
  <div class="card" style="flex:1;min-width:300px;border-top:4px solid var(--error)">
    <div class="card-header" style="margin-bottom:0">
      <h3 style="margin:0;color:var(--error)">⚠️ Stok Kritis (≤ <?= $kritisLimit ?>)</h3>
    </div>
    <div class="table-wrapper">
      <table class="table">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama Part</th>
            <th style="text-align:center">Sisa Stok</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($stokKritis)): ?>
          <tr><td colspan="3" style="text-align:center;padding:var(--sp-md)">Tidak ada stok kritis.</td></tr>
          <?php else: ?>
            <?php foreach ($stokKritis as $s): ?>
            <tr>
              <td><code class="font-mono text-xs"><?= e($s['kode_part']) ?></code></td>
              <td><?= e($s['nama_part']) ?></td>
              <td style="text-align:center">
                <span class="badge" style="background:var(--error);color:white;font-weight:700"><?= $s['stok'] ?></span>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if (!empty($stokKritis)): ?>
    <div style="margin-top:var(--sp-md);text-align:right">
      <a href="../pembelian/buat.php" class="btn btn-primary btn-sm">Buat PO Restock</a>
    </div>
    <?php endif; ?>
  </div>

  <div class="card" style="flex:1;min-width:300px;border-top:4px solid var(--primary)">
    <div class="card-header" style="margin-bottom:0">
      <h3 style="margin:0;color:var(--primary)">🔥 Fast Moving (30 Hari)</h3>
    </div>
    <div class="table-wrapper">
      <table class="table">
        <thead>
          <tr>
            <th>Part</th>
            <th style="text-align:center">Stok</th>
            <th style="text-align:center">Terjual</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($fastMoving)): ?>
          <tr><td colspan="3" style="text-align:center;padding:var(--sp-md)">Belum ada data penjualan 30 hari terakhir.</td></tr>
          <?php else: ?>
            <?php foreach ($fastMoving as $f): ?>
            <tr>
              <td>
                <strong><?= e($f['nama_part']) ?></strong>
                <div class="text-xs text-muted font-mono"><?= e($f['kode_part']) ?></div>
              </td>
              <td style="text-align:center"><?= $f['stok'] ?></td>
              <td style="text-align:center">
                <span class="badge" style="background:rgba(58,155,139,0.15);color:var(--success);font-weight:700"><?= $f['total_terjual'] ?> unit</span>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
