<?php
// modul/pembelian/detail.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT ps.*, s.nama_supplier, s.no_telepon as telp_supplier, u.nama as nama_user
    FROM pembelian_stok ps
    LEFT JOIN supplier s ON s.id = ps.supplier_id
    JOIN users u ON u.id = ps.user_id
    WHERE ps.id = ?
");
$stmt->execute([$id]);
$po = $stmt->fetch();

if (!$po) {
    setFlash('error', 'Data PO tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$detStmt = $db->prepare("
    SELECT dp.*, sp.nama_part, sp.kode_part
    FROM detail_pembelian_stok dp
    JOIN sparepart sp ON sp.id = dp.sparepart_id
    WHERE dp.pembelian_id = ?
");
$detStmt->execute([$id]);
$details = $detStmt->fetchAll();

$pageTitle  = 'Detail PO';
$activePage = 'pembelian';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Detail Purchase Order</h2>
  <div class="topbar-breadcrumb"><a href="index.php">Pembelian</a> <span>/</span> Detail</div>
</div>

<div style="display:flex;gap:var(--sp-lg);flex-wrap:wrap;align-items:flex-start">
  <div class="card" style="flex:1;min-width:260px">
    <h3 style="margin-bottom:var(--sp-md)">Info PO</h3>
    <table class="table">
      <tr><td style="color:var(--muted);width:110px">No PO</td><td><code class="font-mono text-xs"><?= e($po['no_po']) ?></code></td></tr>
      <tr><td style="color:var(--muted)">Tanggal</td><td><?= tglIndo($po['tgl_beli']) ?></td></tr>
      <tr><td style="color:var(--muted)">Supplier</td><td><strong><?= e($po['nama_supplier'] ?? 'Tanpa Supplier') ?></strong></td></tr>
      <?php if ($po['telp_supplier']): ?>
      <tr><td style="color:var(--muted)">Telepon</td><td><?= e($po['telp_supplier']) ?></td></tr>
      <?php endif; ?>
      <tr><td style="color:var(--muted)">Dibuat</td><td><?= e($po['nama_user']) ?></td></tr>
      <?php if ($po['catatan']): ?>
      <tr><td style="color:var(--muted)">Catatan</td><td><?= nl2br(e($po['catatan'])) ?></td></tr>
      <?php endif; ?>
    </table>
    <div class="card-dark" style="text-align:center;margin-top:var(--sp-md)">
      <div style="font-size:12px;color:var(--on-dark-soft)">Total Pembelian</div>
      <div class="font-display" style="font-size:26px;color:var(--on-dark)"><?= rupiah($po['total_beli']) ?></div>
    </div>
  </div>

  <div class="card" style="flex:2;min-width:400px">
    <h3 style="margin-bottom:var(--sp-md)">Item yang Dibeli</h3>
    <div class="table-wrapper">
      <table class="table">
        <thead>
          <tr>
            <th>#</th>
            <th>Sparepart</th>
            <th style="text-align:center">Qty</th>
            <th style="text-align:right">Harga/pcs</th>
            <th style="text-align:right">Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($details as $i => $d): ?>
          <tr>
            <td class="text-muted text-sm"><?= $i + 1 ?></td>
            <td>
              <strong><?= e($d['nama_part']) ?></strong>
              <div class="text-xs text-muted font-mono"><?= e($d['kode_part']) ?></div>
            </td>
            <td style="text-align:center"><?= $d['jumlah'] ?></td>
            <td style="text-align:right" class="font-mono text-sm"><?= rupiah($d['harga_satuan']) ?></td>
            <td style="text-align:right" class="font-mono text-sm"><?= rupiah($d['subtotal']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="4" style="text-align:right;font-weight:600;padding-top:12px">Total</td>
            <td style="text-align:right;font-weight:700" class="font-mono"><?= rupiah($po['total_beli']) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
