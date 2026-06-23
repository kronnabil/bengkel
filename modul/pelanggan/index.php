<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin','kasir']);

$db = getDB();

$search = $_GET['q'] ?? '';
$where = '';
$params = [];

if ($search !== '') {
    $where = "WHERE nama_pelanggan LIKE ? OR no_plat_kendaraan LIKE ? OR no_telepon LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%"];
}

$stmt = $db->prepare("SELECT * FROM pelanggan $where ORDER BY id DESC");
$stmt->execute($params);
$pelanggan = $stmt->fetchAll();

$pageTitle  = 'Data Pelanggan';
$activePage = 'pelanggan';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Data Pelanggan</h2>
  <p>Kelola data pelanggan bengkel dan kendaraan</p>
</div>

<div class="card">
  <div class="card-header">
    <form method="GET" action="" class="toolbar" style="flex:1">
      <div class="search-input">
        <span class="search-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </span>
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nama, plat, atau no telp...">
      </div>
      <button type="submit" class="btn btn-secondary">Cari</button>
      <?php if ($search): ?>
      <a href="index.php" class="btn btn-ghost">Reset</a>
      <?php endif; ?>
    </form>
    
    <a href="tambah.php" class="btn btn-primary">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Tambah Pelanggan
    </a>
  </div>

  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>Nama Pelanggan</th>
          <th>No Telepon</th>
          <th>No Plat</th>
          <th>Merk Kendaraan</th>
          <th style="width:120px;text-align:center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pelanggan)): ?>
        <tr><td colspan="5" style="text-align:center;padding:var(--sp-xl)">Tidak ada data pelanggan.</td></tr>
        <?php else: ?>
          <?php foreach ($pelanggan as $p): ?>
          <tr>
            <td><strong><?= e($p['nama_pelanggan']) ?></strong></td>
            <td><?= e($p['no_telepon'] ?: '-') ?></td>
            <td><span class="badge badge-dibayar font-mono"><?= e($p['no_plat_kendaraan']) ?></span></td>
            <td><?= e($p['merk_kendaraan'] ?: '-') ?></td>
            <td style="text-align:center">
              <div style="display:flex;gap:4px;justify-content:center">
                <a href="edit.php?id=<?= $p['id'] ?>" class="btn btn-secondary btn-sm" title="Edit">Edit</a>
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('hapus.php?id=<?= $p['id'] ?>', '<?= e(addslashes($p['nama_pelanggan'])) ?>')">Hapus</button>
                <?php endif; ?>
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
