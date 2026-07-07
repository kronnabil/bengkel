<?php
// modul/booking/index.php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin', 'kasir']);

$db = getDB();
$status = $_GET['status'] ?? 'pending';

$stmt = $db->prepare("SELECT * FROM booking WHERE status = ? ORDER BY tgl_booking ASC, jam_booking ASC");
$stmt->execute([$status]);
$bookings = $stmt->fetchAll();

$pageTitle  = 'Data Booking Servis';
$activePage = 'booking';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Data Booking Servis</h2>
  <p>Kelola reservasi / booking masuk dari pelanggan</p>
</div>

<div class="card">
  <div class="card-header">
    <div class="toolbar" style="flex:1">
      <div style="display:flex;gap:4px">
        <a href="index.php?status=pending" class="btn <?= $status === 'pending' ? 'btn-primary' : 'btn-ghost' ?> btn-sm">Pending</a>
        <a href="index.php?status=dikonfirmasi" class="btn <?= $status === 'dikonfirmasi' ? 'btn-primary' : 'btn-ghost' ?> btn-sm">Dikonfirmasi</a>
        <a href="index.php?status=dibatalkan" class="btn <?= $status === 'dibatalkan' ? 'btn-primary' : 'btn-ghost' ?> btn-sm">Dibatalkan</a>
      </div>
    </div>
    
    <a href="tambah.php" class="btn btn-primary">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Buat Booking (Admin)
    </a>
  </div>

  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>Kode Booking</th>
          <th>Waktu Booking</th>
          <th>Nama Pemesan</th>
          <th>Plat & Kendaraan</th>
          <th>Keluhan</th>
          <th style="width:140px;text-align:center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($bookings)): ?>
        <tr><td colspan="6" style="text-align:center;padding:var(--sp-xl)">Tidak ada data booking dengan status ini.</td></tr>
        <?php else: ?>
          <?php foreach ($bookings as $b): ?>
          <tr>
            <td><code class="font-mono text-xs"><?= e($b['kode_booking']) ?></code></td>
            <td>
              <div style="font-weight:600"><?= tglIndo($b['tgl_booking']) ?></div>
              <div class="text-sm text-muted">Jam: <?= substr($b['jam_booking'], 0, 5) ?></div>
            </td>
            <td>
              <strong><?= e($b['nama_pemesan']) ?></strong>
              <div class="text-sm text-muted"><?= e($b['no_telepon']) ?></div>
            </td>
            <td>
              <span class="badge badge-dibayar font-mono"><?= e($b['no_plat']) ?></span>
              <div class="text-sm"><?= e($b['merk_kendaraan']) ?></div>
            </td>
            <td class="text-sm"><?= nl2br(e($b['keluhan'])) ?></td>
            <td style="text-align:center">
              <?php if ($b['status'] === 'pending'): ?>
                <a href="konfirmasi.php?id=<?= $b['id'] ?>" class="btn btn-primary btn-sm">Konfirmasi</a>
              <?php elseif ($b['status'] === 'dikonfirmasi' && !$b['transaksi_id']): ?>
                <!-- Sudah dikonfirmasi, tapi belum dijadikan transaksi karena pelanggan belum datang -->
                <a href="konfirmasi.php?id=<?= $b['id'] ?>" class="btn btn-secondary btn-sm">Proses ke Servis</a>
              <?php elseif ($b['transaksi_id']): ?>
                <a href="../transaksi/proses.php?id=<?= $b['transaksi_id'] ?>" class="btn btn-ghost btn-sm">Lihat Servis</a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
