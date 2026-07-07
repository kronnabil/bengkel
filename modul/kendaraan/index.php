<?php
// modul/kendaraan/index.php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin','kasir']);

$db = getDB();
$search  = $_GET['q'] ?? '';
$pelId   = (int)($_GET['pelanggan_id'] ?? 0);
$where   = 'WHERE 1=1';
$params  = [];

if ($search !== '') {
    $where  .= " AND (k.no_plat LIKE ? OR k.merk_kendaraan LIKE ? OR p.nama_pelanggan LIKE ?)";
    $params  = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($pelId > 0) {
    $where  .= " AND k.pelanggan_id = ?";
    $params[] = $pelId;
}

$stmt = $db->prepare("
    SELECT k.*, p.nama_pelanggan
    FROM kendaraan k
    JOIN pelanggan p ON p.id = k.pelanggan_id
    $where
    ORDER BY k.id DESC
");
$stmt->execute($params);
$kendaraan = $stmt->fetchAll();

$pelangganList = $db->query("SELECT id, nama_pelanggan FROM pelanggan ORDER BY nama_pelanggan ASC")->fetchAll();

$pageTitle  = 'Data Kendaraan';
$activePage = 'kendaraan';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Data Kendaraan</h2>
  <p>Multi-kendaraan per pelanggan — kelola semua armada</p>
</div>

<div class="card">
  <div class="card-header">
    <form method="GET" action="" class="toolbar" style="flex:1">
      <div class="search-input">
        <span class="search-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </span>
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari plat, merk, atau nama pelanggan...">
      </div>
      <select name="pelanggan_id" class="form-control" style="width:200px">
        <option value="">Semua Pelanggan</option>
        <?php foreach ($pelangganList as $p): ?>
        <option value="<?= $p['id'] ?>" <?= $pelId === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['nama_pelanggan']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-secondary">Filter</button>
      <?php if ($search || $pelId): ?>
      <a href="index.php" class="btn btn-ghost">Reset</a>
      <?php endif; ?>
    </form>

    <a href="tambah.php" class="btn btn-primary">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Tambah Kendaraan
    </a>
  </div>

  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>No Plat</th>
          <th>Pelanggan</th>
          <th>Merk / Tipe</th>
          <th>Tahun</th>
          <th>Warna</th>
          <th style="width:120px;text-align:center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($kendaraan)): ?>
        <tr><td colspan="6" style="text-align:center;padding:var(--sp-xl)">Tidak ada data kendaraan.</td></tr>
        <?php else: ?>
          <?php foreach ($kendaraan as $k): ?>
          <tr>
            <td><span class="badge badge-dibayar font-mono"><?= e($k['no_plat']) ?></span></td>
            <td><strong><?= e($k['nama_pelanggan']) ?></strong></td>
            <td><?= e(trim(($k['merk_kendaraan'] ?? '') . ' ' . ($k['tipe_kendaraan'] ?? ''))) ?: '-' ?></td>
            <td><?= $k['tahun_kendaraan'] ?? '-' ?></td>
            <td><?= e($k['warna'] ?? '-') ?></td>
            <td style="text-align:center">
              <div style="display:flex;gap:4px;justify-content:center">
                <a href="edit.php?id=<?= $k['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                <button type="button" class="btn btn-danger btn-sm"
                  onclick="confirmDelete('hapus.php?id=<?= $k['id'] ?>', '<?= e(addslashes($k['no_plat'])) ?>')">Hapus</button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
