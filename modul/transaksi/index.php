<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin','kasir']);

$db = getDB();

$statusFilter = $_GET['status'] ?? '';
$where = '';
$params = [];

if ($statusFilter !== '') {
    $where = "WHERE ts.status = ?";
    $params = [$statusFilter];
}

$stmt = $db->prepare("
    SELECT ts.*, p.nama_pelanggan, ken.no_plat as no_plat_kendaraan, ken.merk_kendaraan, u.nama as nama_mekanik, k.nama as nama_kasir
    FROM transaksi_servis ts
    JOIN pelanggan p ON p.id = ts.pelanggan_id
    LEFT JOIN kendaraan ken ON ken.id = ts.kendaraan_id
    LEFT JOIN users u ON u.id = ts.mekanik_id
    LEFT JOIN users k ON k.id = ts.kasir_id
    $where
    ORDER BY ts.created_at DESC
");
$stmt->execute($params);
$transaksi = $stmt->fetchAll();

$pageTitle  = 'Transaksi Servis';
$activePage = 'transaksi';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Transaksi Servis</h2>
  <p>Kelola pendaftaran servis dan antrian pelanggan</p>
</div>

<div class="card">
  <div class="card-header">
    <div class="toolbar" style="flex:1">
      <div style="display:flex;gap:4px">
        <a href="index.php" class="btn <?= $statusFilter === '' ? 'btn-dark' : 'btn-ghost' ?> btn-sm">Semua</a>
        <a href="index.php?status=antri" class="btn <?= $statusFilter === 'antri' ? 'btn-primary' : 'btn-ghost' ?> btn-sm">Antri</a>
        <a href="index.php?status=proses" class="btn <?= $statusFilter === 'proses' ? 'btn-primary' : 'btn-ghost' ?> btn-sm">Proses</a>
        <a href="index.php?status=selesai" class="btn <?= $statusFilter === 'selesai' ? 'btn-primary' : 'btn-ghost' ?> btn-sm">Selesai</a>
        <a href="index.php?status=dibayar" class="btn <?= $statusFilter === 'dibayar' ? 'btn-primary' : 'btn-ghost' ?> btn-sm">Dibayar</a>
      </div>
    </div>
    
    <a href="buat.php" class="btn btn-primary">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Transaksi Baru
    </a>
  </div>

  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>No Invoice</th>
          <th>Tanggal</th>
          <th>Pelanggan</th>
          <th>Plat</th>
          <th>Mekanik</th>
          <th>Status</th>
          <th>Total</th>
          <th style="width:140px;text-align:center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($transaksi)): ?>
        <tr><td colspan="8" style="text-align:center;padding:var(--sp-xl)">Tidak ada transaksi.</td></tr>
        <?php else: ?>
          <?php foreach ($transaksi as $tx): ?>
          <tr>
            <td><code class="font-mono text-xs"><?= e($tx['no_invoice']) ?></code></td>
            <td class="text-sm text-muted"><?= tglIndo($tx['tgl_servis']) ?></td>
            <td><strong><?= e($tx['nama_pelanggan']) ?></strong></td>
            <td><span class="badge badge-dibayar font-mono"><?= e($tx['no_plat_kendaraan']) ?></span></td>
            <td><?= e($tx['nama_mekanik'] ?: '-') ?></td>
            <td><span class="badge badge-<?= $tx['status'] ?>"><?= ucfirst($tx['status']) ?></span></td>
            <td class="font-mono text-sm"><?= rupiah($tx['total_bayar']) ?></td>
            <td style="text-align:center">
              <div style="display:flex;gap:4px;justify-content:center">
                <?php if ($tx['status'] === 'selesai'): ?>
                  <a href="bayar.php?id=<?= $tx['id'] ?>" class="btn btn-primary btn-sm">Bayar</a>
                <?php elseif ($tx['status'] === 'dibayar'): ?>
                  <a href="struk.php?id=<?= $tx['id'] ?>" target="_blank" class="btn btn-secondary btn-sm" title="Cetak Struk">Struk</a>
                <?php else: ?>
                  <a href="proses.php?id=<?= $tx['id'] ?>" class="btn btn-secondary btn-sm">Detail</a>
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
