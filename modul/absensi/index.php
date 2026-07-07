<?php
// modul/absensi/index.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db    = getDB();
$bulan = $_GET['bulan'] ?? date('Y-m');

// Ambil semua staff (selain pelanggan)
$stmtUsers = $db->query("SELECT id, nama, role FROM users WHERE role != 'pelanggan' ORDER BY role, nama");
$users = $stmtUsers->fetchAll();

// Ambil absensi bulan terpilih
$stmtAbsen = $db->prepare("
    SELECT * FROM absensi 
    WHERE DATE_FORMAT(tgl_absensi, '%Y-%m') = ?
");
$stmtAbsen->execute([$bulan]);
$absenRaw = $stmtAbsen->fetchAll();

$absen = [];
foreach ($absenRaw as $a) {
    $absen[$a['user_id']][$a['tgl_absensi']] = $a;
}

$pageTitle  = 'Laporan Absensi';
$activePage = 'absensi';
require_once __DIR__ . '/../../views/layout/header.php';

// Generate tanggal dalam bulan tsb
$daysInMonth = date('t', strtotime($bulan . '-01'));
?>
<style>
.absen-box { width:28px; height:28px; border-radius:4px; display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:600; color:white; }
.absen-hadir { background:var(--success); }
.absen-izin { background:var(--warning); }
.absen-sakit { background:var(--primary); }
.absen-alpha { background:var(--error); }
.absen-none { background:var(--surface-soft); color:var(--muted); border:1px solid var(--border); }
</style>

<div class="page-header">
  <h2>Laporan Absensi Karyawan</h2>
</div>

<div class="card" style="margin-bottom:var(--sp-lg)">
  <form method="GET" action="" class="toolbar">
    <label style="color:var(--muted);margin:0">Bulan:</label>
    <input type="month" name="bulan" class="form-control" value="<?= e($bulan) ?>" style="width:auto">
    <button type="submit" class="btn btn-secondary">Tampilkan</button>
  </form>
</div>

<div class="card" style="overflow-x:auto">
  <table class="table" style="min-width: max-content">
    <thead>
      <tr>
        <th style="position:sticky;left:0;background:var(--surface);z-index:2;min-width:150px">Nama Karyawan</th>
        <th>Role</th>
        <?php for ($d = 1; $d <= $daysInMonth; $d++): ?>
        <th style="text-align:center;padding:8px 4px;min-width:40px"><?= str_pad($d, 2, '0', STR_PAD_LEFT) ?></th>
        <?php endfor; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u): ?>
      <tr>
        <td style="position:sticky;left:0;background:var(--surface);z-index:1"><strong><?= e($u['nama']) ?></strong></td>
        <td><span class="badge badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
        
        <?php for ($d = 1; $d <= $daysInMonth; $d++): 
            $dateStr = $bulan . '-' . str_pad($d, 2, '0', STR_PAD_LEFT);
            $absenData = $absen[$u['id']][$dateStr] ?? null;
            $class = 'absen-none'; $text = '-'; $title = '';
            
            if ($absenData) {
                $status = $absenData['status'];
                if ($status === 'hadir') { $class = 'absen-hadir'; $text = 'H'; $title = 'Jam Masuk: ' . $absenData['jam_masuk'] . ($absenData['jam_keluar'] ? " | Keluar: " . $absenData['jam_keluar'] : ''); }
                elseif ($status === 'izin') { $class = 'absen-izin'; $text = 'I'; $title = 'Izin: ' . $absenData['keterangan']; }
                elseif ($status === 'sakit') { $class = 'absen-sakit'; $text = 'S'; $title = 'Sakit: ' . $absenData['keterangan']; }
                elseif ($status === 'alpha') { $class = 'absen-alpha'; $text = 'A'; $title = 'Alpha'; }
            }
        ?>
        <td style="padding:4px"><div class="absen-box <?= $class ?>" title="<?= e($title) ?>"><?= $text ?></div></td>
        <?php endfor; ?>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  
  <div style="margin-top:var(--sp-md);display:flex;gap:var(--sp-md);font-size:13px">
    <div style="display:flex;align-items:center;gap:4px"><div class="absen-box absen-hadir">H</div> Hadir</div>
    <div style="display:flex;align-items:center;gap:4px"><div class="absen-box absen-izin">I</div> Izin</div>
    <div style="display:flex;align-items:center;gap:4px"><div class="absen-box absen-sakit">S</div> Sakit</div>
    <div style="display:flex;align-items:center;gap:4px"><div class="absen-box absen-alpha">A</div> Alpha</div>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
