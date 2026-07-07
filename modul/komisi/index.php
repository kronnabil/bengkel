<?php
// modul/komisi/index.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db    = getDB();
$bulan = $_GET['bulan'] ?? date('Y-m');

$stmt = $db->prepare("
    SELECT k.*, ts.no_invoice, ts.tgl_servis, u.nama as nama_mekanik
    FROM komisi_mekanik k
    JOIN transaksi_servis ts ON ts.id = k.transaksi_id
    JOIN users u ON u.id = k.mekanik_id
    WHERE DATE_FORMAT(ts.tgl_servis, '%Y-%m') = ?
    ORDER BY ts.tgl_servis DESC, k.id DESC
");
$stmt->execute([$bulan]);
$komisi = $stmt->fetchAll();

// Group by mekanik for summary
$summary = [];
foreach ($komisi as $k) {
    if (!isset($summary[$k['mekanik_id']])) {
        $summary[$k['mekanik_id']] = [
            'nama' => $k['nama_mekanik'],
            'total_jasa' => 0,
            'total_komisi' => 0,
            'jumlah_servis' => 0
        ];
    }
    $summary[$k['mekanik_id']]['total_jasa'] += $k['total_jasa'];
    $summary[$k['mekanik_id']]['total_komisi'] += $k['nominal_komisi'];
    $summary[$k['mekanik_id']]['jumlah_servis']++;
}

$pageTitle  = 'Komisi Mekanik';
$activePage = 'komisi';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Komisi Mekanik</h2>
  <p>Laporan komisi jasa servis untuk setiap mekanik</p>
</div>

<!-- Filter Bulan -->
<div class="card" style="margin-bottom:var(--sp-lg)">
  <form method="GET" action="" class="toolbar">
    <label style="color:var(--muted);margin:0">Bulan:</label>
    <input type="month" name="bulan" class="form-control" value="<?= e($bulan) ?>" style="width:auto">
    <button type="submit" class="btn btn-secondary">Tampilkan</button>
  </form>
</div>

<!-- Summary Per Mekanik -->
<h3 style="margin-bottom:var(--sp-md)">Ringkasan Komisi (<?= e($bulan) ?>)</h3>
<div style="display:flex;gap:var(--sp-md);flex-wrap:wrap;margin-bottom:var(--sp-xl)">
  <?php if (empty($summary)): ?>
    <div class="card" style="width:100%;text-align:center;padding:var(--sp-xl);color:var(--muted)">Belum ada data komisi bulan ini.</div>
  <?php else: ?>
    <?php foreach ($summary as $s): ?>
    <div class="card" style="flex:1;min-width:250px">
      <div style="font-weight:600;font-size:16px;margin-bottom:var(--sp-sm)"><?= e($s['nama']) ?></div>
      <div style="display:flex;justify-content:space-between;margin-bottom:4px">
        <span class="text-muted text-sm">Jml Servis</span>
        <span class="font-mono"><?= $s['jumlah_servis'] ?>x</span>
      </div>
      <div style="display:flex;justify-content:space-between;margin-bottom:4px">
        <span class="text-muted text-sm">Total Jasa</span>
        <span class="font-mono"><?= rupiah($s['total_jasa']) ?></span>
      </div>
      <div style="margin-top:var(--sp-sm);padding-top:var(--sp-sm);border-top:1px solid var(--border);display:flex;justify-content:space-between">
        <strong>Total Komisi</strong>
        <strong style="color:var(--primary)" class="font-mono"><?= rupiah($s['total_komisi']) ?></strong>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Rincian Transaksi -->
<div class="card">
  <div class="card-header"><span class="card-title">Rincian Transaksi</span></div>
  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>No Invoice</th>
          <th>Mekanik</th>
          <th style="text-align:right">Total Jasa</th>
          <th style="text-align:center">Persen</th>
          <th style="text-align:right">Komisi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($komisi as $k): ?>
        <tr>
          <td class="text-sm text-muted"><?= tglIndo($k['tgl_servis']) ?></td>
          <td><code class="font-mono text-xs"><?= e($k['no_invoice']) ?></code></td>
          <td><strong><?= e($k['nama_mekanik']) ?></strong></td>
          <td style="text-align:right" class="font-mono text-sm"><?= rupiah($k['total_jasa']) ?></td>
          <td style="text-align:center"><?= (float)$k['persen_komisi'] ?>%</td>
          <td style="text-align:right;color:var(--primary)" class="font-mono text-sm"><strong><?= rupiah($k['nominal_komisi']) ?></strong></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($komisi)): ?>
        <tr><td colspan="6" style="text-align:center;padding:var(--sp-xl)">Tidak ada data transaksi.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
