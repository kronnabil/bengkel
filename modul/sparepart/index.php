<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();

$search = $_GET['q'] ?? '';
$where = '';
$params = [];

if ($search !== '') {
    $where = "WHERE kode_part LIKE ? OR nama_part LIKE ?";
    $params = ["%$search%", "%$search%"];
}

$stmt = $db->prepare("SELECT * FROM sparepart $where ORDER BY nama_part ASC");
$stmt->execute($params);
$sparepart = $stmt->fetchAll();

$pageTitle  = 'Data Sparepart';
$activePage = 'sparepart';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Data Sparepart</h2>
  <p>Kelola inventaris dan harga sparepart</p>
</div>

<div class="card">
  <div class="card-header" style="flex-wrap:wrap;gap:var(--sp-md)">
    <form method="GET" action="" class="toolbar" style="flex:1;min-width:300px">
      <div class="search-input">
        <span class="search-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </span>
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari kode atau nama part...">
      </div>
      <button type="submit" class="btn btn-secondary">Cari</button>
      <?php if ($search): ?>
      <a href="index.php" class="btn btn-ghost">Reset</a>
      <?php endif; ?>
    </form>
    
    <div style="display:flex;gap:var(--sp-sm)">
      <a href="import.php" class="btn btn-secondary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        Import
      </a>
      <a href="export.php" class="btn btn-secondary" target="_blank">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Export
      </a>
      <a href="tambah.php" class="btn btn-primary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Tambah Sparepart
      </a>
    </div>
  </div>

  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama Sparepart</th>
          <th>Lokasi Rak</th>
          <th>Stok</th>
          <th>Harga Beli</th>
          <th>Harga Jual</th>
          <th style="width:220px;text-align:center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($sparepart)): ?>
        <tr><td colspan="7" style="text-align:center;padding:var(--sp-xl)">Tidak ada data sparepart.</td></tr>
        <?php else: ?>
          <?php foreach ($sparepart as $s): ?>
          <tr>
            <td><code class="font-mono text-xs"><?= e($s['kode_part']) ?></code></td>
            <td><strong><?= e($s['nama_part']) ?></strong></td>
            <td><?= e($s['lokasi_rak'] ?? '-') ?></td>
            <td>
              <?php if ($s['stok'] < 5): ?>
                <span class="badge badge-antri" style="color:var(--error);background:rgba(198,69,69,0.1)"><?= $s['stok'] ?></span>
              <?php else: ?>
                <span class="badge badge-dibayar"><?= $s['stok'] ?></span>
              <?php endif; ?>
            </td>
            <td class="font-mono text-sm"><?= rupiah($s['harga_beli']) ?></td>
            <td class="font-mono text-sm" style="color:var(--primary)"><?= rupiah($s['harga_jual']) ?></td>
            <td style="text-align:center">
              <div style="display:flex;gap:4px;justify-content:center">
                <a href="kartu_stok.php?id=<?= $s['id'] ?>" class="btn btn-secondary btn-sm" title="Kartu Stok">Stok</a>
                <a href="edit.php?id=<?= $s['id'] ?>" class="btn btn-secondary btn-sm" title="Edit">Edit</a>
                <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('hapus.php?id=<?= $s['id'] ?>', '<?= e(addslashes($s['nama_part'])) ?>')">Hapus</button>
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
