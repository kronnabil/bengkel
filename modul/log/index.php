<?php
// modul/log/index.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();

$search = $_GET['q'] ?? '';
$where = '';
$params = [];

if ($search !== '') {
    $where = "WHERE user_nama LIKE ? OR action LIKE ? OR detail LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%"];
}

$stmt = $db->prepare("SELECT * FROM activity_log $where ORDER BY created_at DESC LIMIT 500");
$stmt->execute($params);
$logs = $stmt->fetchAll();

$pageTitle  = 'Audit Log';
$activePage = 'log';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Audit Log / Log Aktivitas</h2>
  <p>Jejak rekam aktivitas user dalam sistem (maks. 500 log terakhir)</p>
</div>

<div class="card">
  <div class="card-header">
    <form method="GET" action="" class="toolbar" style="flex:1">
      <div class="search-input">
        <span class="search-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nama, aksi, atau detail...">
      </div>
      <button type="submit" class="btn btn-secondary">Cari</button>
      <?php if ($search): ?><a href="index.php" class="btn btn-ghost">Reset</a><?php endif; ?>
    </form>
  </div>

  <div class="table-wrapper">
    <table class="table" style="font-size:13px">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>User</th>
          <th>Aksi</th>
          <th>Target</th>
          <th>Detail</th>
          <th>IP Address</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($logs)): ?>
        <tr><td colspan="6" style="text-align:center;padding:var(--sp-xl)">Tidak ada log aktivitas.</td></tr>
        <?php else: ?>
          <?php foreach ($logs as $l): ?>
          <tr>
            <td style="color:var(--muted);white-space:nowrap"><?= $l['created_at'] ?></td>
            <td><strong><?= e($l['user_nama'] ?? 'System') ?></strong></td>
            <td><span class="badge" style="text-transform:lowercase"><?= e($l['action']) ?></span></td>
            <td><?= e($l['target_tipe']) ?> <span class="text-muted">#<?= $l['target_id'] ?></span></td>
            <td><?= e($l['detail']) ?></td>
            <td class="font-mono text-muted text-xs"><?= e($l['ip_address']) ?></td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
