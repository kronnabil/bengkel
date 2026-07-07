<?php
// modul/supplier/index.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db     = getDB();
$search = $_GET['q'] ?? '';
$where  = '';
$params = [];

if ($search !== '') {
    $where  = "WHERE kode_supplier LIKE ? OR nama_supplier LIKE ? OR no_telepon LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%"];
}

$stmt = $db->prepare("SELECT * FROM supplier $where ORDER BY nama_supplier ASC");
$stmt->execute($params);
$suppliers = $stmt->fetchAll();

$pageTitle  = 'Data Supplier';
$activePage = 'supplier';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Data Supplier</h2>
  <p>Kelola data pemasok sparepart bengkel</p>
</div>

<div class="card">
  <div class="card-header">
    <form method="GET" action="" class="toolbar" style="flex:1">
      <div class="search-input">
        <span class="search-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </span>
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari kode, nama, atau telepon...">
      </div>
      <button type="submit" class="btn btn-secondary">Cari</button>
      <?php if ($search): ?><a href="index.php" class="btn btn-ghost">Reset</a><?php endif; ?>
    </form>
    <a href="tambah.php" class="btn btn-primary">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Tambah Supplier
    </a>
  </div>

  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama Supplier</th>
          <th>Nama PIC</th>
          <th>Telepon</th>
          <th>Email</th>
          <th style="width:120px;text-align:center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($suppliers)): ?>
        <tr><td colspan="6" style="text-align:center;padding:var(--sp-xl)">Belum ada data supplier.</td></tr>
        <?php else: ?>
          <?php foreach ($suppliers as $s): ?>
          <tr>
            <td><code class="font-mono text-xs"><?= e($s['kode_supplier']) ?></code></td>
            <td><strong><?= e($s['nama_supplier']) ?></strong></td>
            <td><?= e($s['nama_pic'] ?? '-') ?></td>
            <td><?= e($s['no_telepon'] ?? '-') ?></td>
            <td><?= e($s['email'] ?? '-') ?></td>
            <td style="text-align:center">
              <div style="display:flex;gap:4px;justify-content:center">
                <a href="edit.php?id=<?= $s['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                <button type="button" class="btn btn-danger btn-sm"
                  onclick="confirmDelete('hapus.php?id=<?= $s['id'] ?>', '<?= e(addslashes($s['nama_supplier'])) ?>')">Hapus</button>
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
