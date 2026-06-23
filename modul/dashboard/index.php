<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();

$db   = getDB();
$user = currentUser();

if ($user['role'] === 'pelanggan') {
    header('Location: ' . BASE_URL . '/modul/riwayat/index.php');
    exit;
}

// ─── Stats ────────────────────────────────────────────────────
$today = date('Y-m-d');

// Total pendapatan hari ini
$stmt = $db->prepare("SELECT COALESCE(SUM(total_bayar),0) as total FROM transaksi_servis WHERE DATE(tgl_servis) = ? AND status = 'dibayar'");
$stmt->execute([$today]);
$pendapatanHariIni = $stmt->fetchColumn();

// Total pendapatan bulan ini
$bulanIni = date('Y-m');
$stmt = $db->prepare("SELECT COALESCE(SUM(total_bayar),0) as total FROM transaksi_servis WHERE DATE_FORMAT(tgl_servis,'%Y-%m') = ? AND status = 'dibayar'");
$stmt->execute([$bulanIni]);
$pendapatanBulanIni = $stmt->fetchColumn();

// Servis hari ini (semua status)
$stmt = $db->prepare("SELECT COUNT(*) FROM transaksi_servis WHERE DATE(tgl_servis) = ?");
$stmt->execute([$today]);
$servisHariIni = $stmt->fetchColumn();

// Antrian aktif
$stmt = $db->query("SELECT COUNT(*) FROM transaksi_servis WHERE status IN ('antri','proses')");
$antrianAktif = $stmt->fetchColumn();

// Total pelanggan
$totalPelanggan = $db->query("SELECT COUNT(*) FROM pelanggan")->fetchColumn();

// Stok sparepart menipis (< 5)
$stokMenipis = $db->query("SELECT COUNT(*) FROM sparepart WHERE stok < 5")->fetchColumn();

// ─── Transaksi Terbaru (10) ───────────────────────────────────
$recentTx = $db->query("
    SELECT ts.no_invoice, ts.tgl_servis, ts.status, ts.total_bayar,
           p.nama_pelanggan, p.no_plat_kendaraan,
           u.nama as nama_mekanik
    FROM transaksi_servis ts
    JOIN pelanggan p ON p.id = ts.pelanggan_id
    LEFT JOIN users u ON u.id = ts.mekanik_id
    ORDER BY ts.created_at DESC
    LIMIT 10
")->fetchAll();

// ─── Antrian per Status ───────────────────────────────────────
$statusCount = $db->query("
    SELECT status, COUNT(*) as jumlah
    FROM transaksi_servis
    WHERE DATE(tgl_servis) = CURDATE() OR status IN ('antri','proses')
    GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Dashboard</h2>
  <p>Selamat datang, <strong><?= e($user['nama']) ?></strong> — <?= tglIndo($today) ?></p>
</div>

<!-- ─── Stat Cards ───────────────────────────────────────── -->
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
      </svg>
    </div>
    <div class="stat-value"><?= rupiah($pendapatanHariIni) ?></div>
    <div class="stat-label">Pendapatan Hari Ini</div>
  </div>

  <div class="stat-card teal">
    <div class="stat-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
        <line x1="1" y1="10" x2="23" y2="10"/>
      </svg>
    </div>
    <div class="stat-value"><?= rupiah($pendapatanBulanIni) ?></div>
    <div class="stat-label">Pendapatan Bulan Ini</div>
  </div>

  <div class="stat-card amber">
    <div class="stat-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
        <polyline points="14 2 14 8 20 8"/>
      </svg>
    </div>
    <div class="stat-value"><?= $servisHariIni ?></div>
    <div class="stat-label">Servis Hari Ini</div>
  </div>

  <div class="stat-card success">
    <div class="stat-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="12" cy="12" r="10"/>
        <polyline points="12 6 12 12 16 14"/>
      </svg>
    </div>
    <div class="stat-value"><?= $antrianAktif ?></div>
    <div class="stat-label">Antrian Aktif</div>
  </div>

  <div class="stat-card">
    <div class="stat-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
        <circle cx="9" cy="7" r="4"/>
        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
      </svg>
    </div>
    <div class="stat-value"><?= $totalPelanggan ?></div>
    <div class="stat-label">Total Pelanggan</div>
  </div>

  <?php if ($user['role'] === 'admin'): ?>
  <div class="stat-card <?= $stokMenipis > 0 ? '' : 'success' ?>">
    <div class="stat-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
      </svg>
    </div>
    <div class="stat-value" style="<?= $stokMenipis > 0 ? 'color:var(--error)' : '' ?>"><?= $stokMenipis ?></div>
    <div class="stat-label">Stok Menipis</div>
  </div>
  <?php endif; ?>
</div>

<!-- ─── Status Overview ──────────────────────────────────── -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--sp-md);margin-bottom:var(--sp-xl)">
  <!-- Antrian Hari Ini -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">Status Servis Hari Ini</span>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:var(--sp-md)">
      <?php
      $statuses = ['antri' => 'Antri', 'proses' => 'Proses', 'selesai' => 'Selesai', 'dibayar' => 'Dibayar'];
      foreach ($statuses as $key => $label):
        $count = $statusCount[$key] ?? 0;
      ?>
      <div style="flex:1;min-width:80px;text-align:center;padding:var(--sp-md);background:var(--surface-soft);border-radius:var(--r-lg)">
        <div style="font-family:var(--font-display);font-size:28px;font-weight:500;color:var(--ink)"><?= $count ?></div>
        <div><span class="badge badge-<?= $key ?>"><?= $label ?></span></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="card-soft">
    <div class="card-header">
      <span class="card-title" style="color:var(--ink)">Aksi Cepat</span>
    </div>
    <div style="display:flex;flex-direction:column;gap:var(--sp-sm)">
      <?php if (in_array($user['role'], ['admin','kasir'])): ?>
      <a href="<?= BASE_URL ?>/modul/transaksi/buat.php" class="btn btn-primary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Transaksi Baru
      </a>
      <a href="<?= BASE_URL ?>/modul/pelanggan/tambah.php" class="btn btn-secondary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
        Daftar Pelanggan Baru
      </a>
      <?php endif; ?>
      <?php if ($user['role'] === 'mekanik'): ?>
      <a href="<?= BASE_URL ?>/modul/transaksi/antrian.php" class="btn btn-primary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        Lihat Antrian Saya
      </a>
      <?php endif; ?>
      <?php if ($user['role'] === 'admin'): ?>
      <a href="<?= BASE_URL ?>/modul/laporan/index.php" class="btn btn-secondary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
        Lihat Laporan
      </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ─── Transaksi Terbaru ─────────────────────────────────── -->
<div class="card">
  <div class="card-header">
    <span class="card-title">Transaksi Terbaru</span>
    <?php if (in_array($user['role'], ['admin','kasir'])): ?>
    <a href="<?= BASE_URL ?>/modul/transaksi/index.php" class="btn btn-ghost btn-sm">Lihat Semua</a>
    <?php endif; ?>
  </div>

  <?php if (empty($recentTx)): ?>
  <div class="empty-state" style="padding:var(--sp-xxl)">
    <div class="empty-state-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
        <polyline points="14 2 14 8 20 8"/>
      </svg>
    </div>
    <p>Belum ada transaksi hari ini</p>
  </div>
  <?php else: ?>
  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>No. Invoice</th>
          <th>Pelanggan</th>
          <th>Kendaraan</th>
          <th>Mekanik</th>
          <th>Status</th>
          <th>Total</th>
          <th>Tanggal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recentTx as $tx): ?>
        <tr>
          <td><code class="font-mono text-xs"><?= e($tx['no_invoice']) ?></code></td>
          <td><strong><?= e($tx['nama_pelanggan']) ?></strong></td>
          <td><?= e($tx['no_plat_kendaraan']) ?></td>
          <td><?= e($tx['nama_mekanik'] ?? '-') ?></td>
          <td><span class="badge badge-<?= $tx['status'] ?>"><?= ucfirst($tx['status']) ?></span></td>
          <td class="font-mono text-sm"><?= rupiah($tx['total_bayar']) ?></td>
          <td class="text-sm text-muted"><?= tglIndo($tx['tgl_servis']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
