<?php
// modul/sparepart/kartu_stok.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();
$sparepartId = (int)($_GET['id'] ?? 0);

$sparepart = null;
if ($sparepartId > 0) {
    $stmt = $db->prepare("SELECT * FROM sparepart WHERE id = ?");
    $stmt->execute([$sparepartId]);
    $sparepart = $stmt->fetch();
}

// Get all sparepart for dropdown
$sparepartList = $db->query("SELECT id, kode_part, nama_part FROM sparepart ORDER BY nama_part ASC")->fetchAll();

$mutasi = [];
if ($sparepart) {
    $bulan  = $_GET['bulan'] ?? date('Y-m');
    $stmt   = $db->prepare("
        SELECT ms.*, u.nama as nama_user
        FROM mutasi_stok ms
        LEFT JOIN users u ON u.id = ms.user_id
        WHERE ms.sparepart_id = ? AND DATE_FORMAT(ms.tgl_mutasi, '%Y-%m') = ?
        ORDER BY ms.created_at ASC
    ");
    $stmt->execute([$sparepartId, $bulan]);
    $mutasi = $stmt->fetchAll();
}

$pageTitle  = 'Kartu Stok';
$activePage = 'sparepart';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Kartu Stok Sparepart</h2>
  <p>Riwayat mutasi stok masuk, keluar, dan penyesuaian</p>
</div>

<!-- Filter -->
<div class="card" style="margin-bottom:var(--sp-lg)">
  <form method="GET" action="" class="toolbar" style="flex-wrap:wrap;gap:var(--sp-sm)">
    <div class="form-group" style="flex:2;margin-bottom:0;min-width:200px">
      <select name="id" class="form-control" onchange="this.form.submit()">
        <option value="">-- Pilih Sparepart --</option>
        <?php foreach ($sparepartList as $sp): ?>
        <option value="<?= $sp['id'] ?>" <?= $sparepartId == $sp['id'] ? 'selected' : '' ?>>
          <?= e($sp['nama_part']) ?> [<?= e($sp['kode_part']) ?>]
        </option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php if ($sparepart): ?>
    <div class="form-group" style="margin-bottom:0">
      <input type="month" name="bulan" class="form-control" value="<?= e($bulan ?? date('Y-m')) ?>" onchange="this.form.submit()">
    </div>
    <?php endif; ?>
  </form>
</div>

<?php if ($sparepart): ?>
<!-- Info Sparepart -->
<div style="display:flex;gap:var(--sp-md);margin-bottom:var(--sp-lg);flex-wrap:wrap">
  <div class="stat-card" style="flex:1;min-width:160px">
    <div class="stat-value"><?= $sparepart['stok'] ?></div>
    <div class="stat-label">Stok Saat Ini</div>
  </div>
  <div class="stat-card teal" style="flex:1;min-width:160px">
    <div class="stat-value"><?= rupiah($sparepart['harga_beli']) ?></div>
    <div class="stat-label">Harga Beli</div>
  </div>
  <div class="stat-card amber" style="flex:1;min-width:160px">
    <div class="stat-value"><?= rupiah($sparepart['harga_jual']) ?></div>
    <div class="stat-label">Harga Jual</div>
  </div>
  <?php if ($sparepart['lokasi_rak']): ?>
  <div class="stat-card" style="flex:1;min-width:160px">
    <div class="stat-value font-mono" style="font-size:24px"><?= e($sparepart['lokasi_rak']) ?></div>
    <div class="stat-label">Lokasi Rak</div>
  </div>
  <?php endif; ?>
</div>

<!-- Tabel Mutasi -->
<div class="card">
  <div class="card-header">
    <span class="card-title">Mutasi Stok — <?= e($sparepart['nama_part']) ?></span>
  </div>
  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Jenis</th>
          <th style="text-align:center">Qty</th>
          <th style="text-align:center">Stok Sebelum</th>
          <th style="text-align:center">Stok Sesudah</th>
          <th>Keterangan</th>
          <th>Oleh</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($mutasi)): ?>
        <tr><td colspan="7" style="text-align:center;padding:var(--sp-xl)">Tidak ada mutasi stok di bulan ini.</td></tr>
        <?php else: ?>
          <?php foreach ($mutasi as $m): ?>
          <tr>
            <td class="text-sm text-muted"><?= tglIndo($m['tgl_mutasi']) ?></td>
            <td>
              <?php if ($m['jenis'] === 'masuk'): ?>
                <span class="badge badge-dibayar" style="color:var(--success);background:rgba(74,163,107,0.15)">↑ Masuk</span>
              <?php elseif ($m['jenis'] === 'keluar'): ?>
                <span class="badge badge-antri" style="color:var(--error);background:rgba(198,69,69,0.1)">↓ Keluar</span>
              <?php else: ?>
                <span class="badge">≈ Penyesuaian</span>
              <?php endif; ?>
            </td>
            <td style="text-align:center;font-weight:600"><?= $m['jumlah'] ?></td>
            <td style="text-align:center" class="text-muted"><?= $m['stok_sebelum'] ?></td>
            <td style="text-align:center;font-weight:600"><?= $m['stok_sesudah'] ?></td>
            <td class="text-sm"><?= e($m['keterangan'] ?? '-') ?></td>
            <td class="text-sm text-muted"><?= e($m['nama_user'] ?? '-') ?></td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php else: ?>
<div class="empty-state" style="padding:var(--sp-xxl)">
  <div class="empty-state-icon">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
  </div>
  <p>Pilih sparepart untuk melihat kartu stok</p>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
