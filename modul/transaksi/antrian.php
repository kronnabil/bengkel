<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['mekanik']);

$db = getDB();
$mekanik_id = currentUser()['id'];

$stmt = $db->prepare("
    SELECT ts.*, p.nama_pelanggan, p.no_plat_kendaraan, p.merk_kendaraan
    FROM transaksi_servis ts
    JOIN pelanggan p ON p.id = ts.pelanggan_id
    WHERE ts.mekanik_id = ? AND ts.status IN ('antri', 'proses')
    ORDER BY ts.status ASC, ts.created_at ASC
");
$stmt->execute([$mekanik_id]);
$antrian = $stmt->fetchAll();

$pageTitle  = 'Antrian Servis Saya';
$activePage = 'antrian';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Antrian Servis Saya</h2>
  <p>Daftar kendaraan yang ditugaskan kepada Anda</p>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title">Daftar Tugas</span>
  </div>

  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>No Invoice</th>
          <th>Kendaraan</th>
          <th>Keluhan</th>
          <th>Status</th>
          <th style="width:120px;text-align:center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($antrian)): ?>
        <tr><td colspan="5" style="text-align:center;padding:var(--sp-xl)">Hore! Tidak ada antrian servis untuk Anda saat ini.</td></tr>
        <?php else: ?>
          <?php foreach ($antrian as $tx): ?>
          <tr>
            <td><code class="font-mono text-xs"><?= e($tx['no_invoice']) ?></code></td>
            <td>
              <strong><?= e($tx['no_plat_kendaraan']) ?></strong><br>
              <span class="text-sm text-muted"><?= e($tx['merk_kendaraan'] ?: 'Tidak diketahui') ?> (<?= e($tx['nama_pelanggan']) ?>)</span>
            </td>
            <td><?= e($tx['keluhan']) ?></td>
            <td><span class="badge badge-<?= $tx['status'] ?>"><?= ucfirst($tx['status']) ?></span></td>
            <td style="text-align:center">
              <a href="proses.php?id=<?= $tx['id'] ?>" class="btn btn-primary btn-sm">Kerjakan</a>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
