<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole('pelanggan');

$db = getDB();
$userId = currentUser()['id'];

// Get pelanggan IDs for this user (could be multiple if they registered multiple cars under same user, though usually one)
$stmt = $db->prepare("SELECT id, nama_pelanggan, no_plat_kendaraan, merk_kendaraan FROM pelanggan WHERE user_id = ?");
$stmt->execute([$userId]);
$kendaraanList = $stmt->fetchAll();

$pelangganIds = array_column($kendaraanList, 'id');

$riwayat = [];
if (!empty($pelangganIds)) {
    $inQuery = implode(',', array_fill(0, count($pelangganIds), '?'));
    $stmtHistory = $db->prepare("
        SELECT ts.*, p.no_plat_kendaraan, p.merk_kendaraan, u.nama as nama_mekanik
        FROM transaksi_servis ts
        JOIN pelanggan p ON p.id = ts.pelanggan_id
        LEFT JOIN users u ON u.id = ts.mekanik_id
        WHERE ts.pelanggan_id IN ($inQuery)
        ORDER BY ts.created_at DESC
    ");
    $stmtHistory->execute($pelangganIds);
    $riwayat = $stmtHistory->fetchAll();
}

$pageTitle  = 'Riwayat Servis';
$activePage = 'riwayat';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Riwayat Servis Kendaraan</h2>
  <p>Pantau status antrian dan riwayat servis kendaraan Anda di bengkel kami.</p>
</div>

<div style="display:flex;gap:var(--sp-lg);flex-wrap:wrap;align-items:flex-start">
  
  <!-- Kiri: Daftar Kendaraan -->
  <div style="flex:1;min-width:300px">
    <div class="card">
      <h3 style="margin-bottom:var(--sp-md)">Kendaraan Saya</h3>
      <?php if(empty($kendaraanList)): ?>
      <p class="text-muted">Belum ada kendaraan yang didaftarkan. Silakan hubungi kasir.</p>
      <?php else: ?>
        <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:12px">
        <?php foreach ($kendaraanList as $k): ?>
          <li style="padding:12px;border:1px solid var(--hairline-soft);border-radius:var(--r-md);background:var(--surface-soft)">
            <div style="font-weight:600;margin-bottom:4px"><?= e($k['merk_kendaraan'] ?: 'Kendaraan') ?></div>
            <div class="badge badge-dibayar font-mono"><?= e($k['no_plat_kendaraan']) ?></div>
          </li>
        <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>

  <!-- Kanan: Riwayat Servis -->
  <div style="flex:2;min-width:400px">
    <div class="card">
      <h3 style="margin-bottom:var(--sp-md)">Status & Riwayat</h3>
      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Kendaraan</th>
              <th>Keluhan</th>
              <th>Status</th>
              <th>Biaya</th>
            </tr>
          </thead>
          <tbody>
            <?php if(empty($riwayat)): ?>
            <tr><td colspan="5" style="text-align:center;padding:var(--sp-xl)">Belum ada riwayat servis.</td></tr>
            <?php else: ?>
              <?php foreach ($riwayat as $r): ?>
              <tr>
                <td class="text-sm text-muted"><?= tglIndo($r['tgl_servis']) ?></td>
                <td>
                  <strong><?= e($r['no_plat_kendaraan']) ?></strong><br>
                  <span class="text-xs text-muted">Mekanik: <?= e($r['nama_mekanik'] ?: '-') ?></span>
                </td>
                <td class="text-sm"><?= e($r['keluhan']) ?></td>
                <td>
                  <?php 
                    $badgeClass = $r['status'];
                    $statusText = ucfirst($r['status']);
                    if ($r['status'] === 'antri') $statusText = 'Dalam Antrian';
                    if ($r['status'] === 'proses') $statusText = 'Sedang Dikerjakan';
                    if ($r['status'] === 'selesai') $statusText = 'Selesai (Belum Lunas)';
                    if ($r['status'] === 'dibayar') $statusText = 'Lunas';
                  ?>
                  <span class="badge badge-<?= $badgeClass ?>"><?= $statusText ?></span>
                </td>
                <td class="font-mono text-sm"><?= rupiah($r['total_bayar']) ?></td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
