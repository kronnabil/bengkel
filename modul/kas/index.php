<?php
// modul/kas/index.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db    = getDB();
$bulan = $_GET['bulan'] ?? date('Y-m');

// Kas keluar
$kasKeluar = $db->prepare("
    SELECT * FROM kas_operasional
    WHERE jenis = 'keluar' AND DATE_FORMAT(tgl_kas, '%Y-%m') = ?
    ORDER BY tgl_kas DESC
");
$kasKeluar->execute([$bulan]);
$pengeluaran = $kasKeluar->fetchAll();

// Pendapatan servis (kas masuk dari transaksi)
$pendapatan = $db->prepare("
    SELECT SUM(total_bayar) as total FROM transaksi_servis
    WHERE status = 'dibayar' AND DATE_FORMAT(tgl_servis, '%Y-%m') = ?
");
$pendapatan->execute([$bulan]);
$totalMasuk = (float)$pendapatan->fetchColumn();

$totalKeluar = array_sum(array_column($pengeluaran, 'nominal'));
$saldo = $totalMasuk - $totalKeluar;

$pageTitle  = 'Kas Operasional';
$activePage = 'kas';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Kas Operasional</h2>
  <p>Monitor arus kas bengkel — pemasukan servis vs pengeluaran operasional</p>
</div>

<!-- Filter Bulan -->
<div class="card" style="margin-bottom:var(--sp-lg)">
  <form method="GET" action="" class="toolbar">
    <label style="color:var(--muted);margin:0">Bulan:</label>
    <input type="month" name="bulan" class="form-control" value="<?= e($bulan) ?>" style="width:auto">
    <button type="submit" class="btn btn-secondary">Tampilkan</button>
  </form>
</div>

<!-- Summary Cards -->
<div class="stat-grid" style="margin-bottom:var(--sp-lg)">
  <div class="stat-card teal">
    <div class="stat-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
    </div>
    <div class="stat-value"><?= rupiah($totalMasuk) ?></div>
    <div class="stat-label">Pendapatan Servis</div>
  </div>
  <div class="stat-card" style="--accent-card:var(--error)">
    <div class="stat-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 18 13.5 8.5 8.5 13.5 1 6"/><polyline points="17 18 23 18 23 12"/></svg>
    </div>
    <div class="stat-value" style="color:var(--error)"><?= rupiah($totalKeluar) ?></div>
    <div class="stat-label">Total Pengeluaran</div>
  </div>
  <div class="stat-card <?= $saldo >= 0 ? 'success' : '' ?>">
    <div class="stat-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
    </div>
    <div class="stat-value" style="<?= $saldo < 0 ? 'color:var(--error)' : '' ?>"><?= rupiah(abs($saldo)) ?></div>
    <div class="stat-label">Saldo Bersih <?= $saldo < 0 ? '(Defisit)' : '' ?></div>
  </div>
</div>

<!-- Tabel Pengeluaran -->
<div class="card">
  <div class="card-header">
    <span class="card-title">Pengeluaran Operasional</span>
    <a href="tambah.php" class="btn btn-primary">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Catat Pengeluaran
    </a>
  </div>

  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Kategori</th>
          <th>Keterangan</th>
          <th style="text-align:right">Nominal</th>
          <th style="width:80px;text-align:center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pengeluaran)): ?>
        <tr><td colspan="5" style="text-align:center;padding:var(--sp-xl)">Belum ada catatan pengeluaran bulan ini.</td></tr>
        <?php else: ?>
          <?php foreach ($pengeluaran as $k): ?>
          <tr>
            <td class="text-sm text-muted"><?= tglIndo($k['tgl_kas']) ?></td>
            <td><span class="badge"><?= e($k['kategori'] ?? 'Umum') ?></span></td>
            <td><?= e($k['keterangan'] ?? '-') ?></td>
            <td style="text-align:right;color:var(--error)" class="font-mono text-sm"><?= rupiah($k['nominal']) ?></td>
            <td style="text-align:center">
              <button type="button" class="btn btn-danger btn-sm"
                onclick="confirmDelete('hapus.php?id=<?= $k['id'] ?>', '<?= e(addslashes($k['keterangan'] ?? $k['kategori'])) ?>')">Hapus</button>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <?php if (!empty($pengeluaran)): ?>
      <tfoot>
        <tr>
          <td colspan="3" style="text-align:right;font-weight:600">Total Pengeluaran</td>
          <td style="text-align:right;font-weight:700;color:var(--error)" class="font-mono"><?= rupiah($totalKeluar) ?></td>
          <td></td>
        </tr>
      </tfoot>
      <?php endif; ?>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
