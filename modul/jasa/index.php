<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();
$search = $_GET['q'] ?? '';
$where = '';
$params = [];

if ($search !== '') {
    $where = "WHERE nama_jasa LIKE ?";
    $params = ["%$search%"];
}

$stmt = $db->prepare("SELECT * FROM jasa_servis $where ORDER BY nama_jasa ASC");
$stmt->execute($params);
$jasa = $stmt->fetchAll();

$pageTitle  = 'Data Jasa Servis';
$activePage = 'jasa';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Data Jasa Servis</h2>
  <p>Kelola daftar layanan dan biaya jasa servis bengkel</p>
</div>

<div class="card">
  <div class="card-header">
    <form method="GET" action="" class="toolbar" style="flex:1">
      <div class="search-input">
        <span class="search-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </span>
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nama jasa...">
      </div>
      <button type="submit" class="btn btn-secondary">Cari</button>
      <?php if ($search): ?>
      <a href="index.php" class="btn btn-ghost">Reset</a>
      <?php endif; ?>
    </form>
    
    <a href="tambah.php" class="btn btn-primary">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Tambah Jasa
    </a>
  </div>

  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>Nama Jasa Servis</th>
          <th>Biaya Jasa</th>
          <th style="width:120px;text-align:center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($jasa)): ?>
        <tr><td colspan="3" style="text-align:center;padding:var(--sp-xl)">Tidak ada data jasa servis.</td></tr>
        <?php else: ?>
          <?php foreach ($jasa as $j): ?>
          <tr>
            <td><strong><?= e($j['nama_jasa']) ?></strong></td>
            <td class="font-mono text-sm" style="color:var(--primary)"><?= rupiah($j['biaya']) ?></td>
            <td style="text-align:center">
              <div style="display:flex;gap:4px;justify-content:center">
                <a href="edit.php?id=<?= $j['id'] ?>" class="btn btn-secondary btn-sm" title="Edit">Edit</a>
                <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('hapus.php?id=<?= $j['id'] ?>', '<?= e(addslashes($j['nama_jasa'])) ?>')">Hapus</button>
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
