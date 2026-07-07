<?php
// modul/pembelian/index.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();

$stmt = $db->query("
    SELECT ps.*, s.nama_supplier, u.nama as nama_user
    FROM pembelian_stok ps
    LEFT JOIN supplier s ON s.id = ps.supplier_id
    JOIN users u ON u.id = ps.user_id
    ORDER BY ps.created_at DESC
");
$pembelian = $stmt->fetchAll();

$pageTitle  = 'Pembelian / Restock Stok';
$activePage = 'pembelian';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Pembelian / Restock Stok</h2>
  <p>Riwayat pembelian sparepart dan penambahan stok</p>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title">Riwayat Purchase Order</span>
    <a href="buat.php" class="btn btn-primary">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Buat PO Baru
    </a>
  </div>

  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>No PO</th>
          <th>Tanggal</th>
          <th>Supplier</th>
          <th>Dibuat Oleh</th>
          <th style="text-align:right">Total Beli</th>
          <th style="width:100px;text-align:center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pembelian)): ?>
        <tr><td colspan="6" style="text-align:center;padding:var(--sp-xl)">Belum ada riwayat pembelian.</td></tr>
        <?php else: ?>
          <?php foreach ($pembelian as $p): ?>
          <tr>
            <td><code class="font-mono text-xs"><?= e($p['no_po']) ?></code></td>
            <td class="text-sm text-muted"><?= tglIndo($p['tgl_beli']) ?></td>
            <td><?= e($p['nama_supplier'] ?? 'Tanpa Supplier') ?></td>
            <td><?= e($p['nama_user']) ?></td>
            <td style="text-align:right" class="font-mono text-sm"><?= rupiah($p['total_beli']) ?></td>
            <td style="text-align:center">
              <a href="detail.php?id=<?= $p['id'] ?>" class="btn btn-secondary btn-sm">Detail</a>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
