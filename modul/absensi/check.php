<?php
// modul/absensi/check.php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin', 'kasir', 'mekanik']);

$db = getDB();
$user = currentUser();
$today = date('Y-m-d');
$timeNow = date('H:i:s');

// Cek absensi hari ini
$stmt = $db->prepare("SELECT * FROM absensi WHERE user_id = ? AND tgl_absensi = ?");
$stmt->execute([$user['id'], $today]);
$absenHariIni = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'masuk') {
            if (!$absenHariIni) {
                $db->prepare("INSERT INTO absensi (user_id, tgl_absensi, jam_masuk, status) VALUES (?, ?, ?, 'hadir')")
                   ->execute([$user['id'], $today, $timeNow]);
                setFlash('success', 'Berhasil Check-In jam ' . $timeNow);
            }
        } elseif ($action === 'keluar') {
            if ($absenHariIni && !$absenHariIni['jam_keluar']) {
                $db->prepare("UPDATE absensi SET jam_keluar = ? WHERE id = ?")
                   ->execute([$timeNow, $absenHariIni['id']]);
                setFlash('success', 'Berhasil Check-Out jam ' . $timeNow);
            }
        } elseif ($action === 'izin' || $action === 'sakit') {
            $ket = trim($_POST['keterangan'] ?? '');
            if (!$absenHariIni) {
                $db->prepare("INSERT INTO absensi (user_id, tgl_absensi, status, keterangan) VALUES (?, ?, ?, ?)")
                   ->execute([$user['id'], $today, $action, $ket]);
                setFlash('success', "Berhasil mencatat status: " . ucfirst($action));
            }
        }
        header('Location: check.php');
        exit;
    } catch (PDOException $e) {
        setFlash('error', 'Gagal: ' . $e->getMessage());
    }
}

$pageTitle  = 'Absensi Harian';
$activePage = 'absensi';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Absensi Harian</h2>
  <p>Catat kehadiran, jam masuk, dan jam pulang</p>
</div>

<div style="display:flex;gap:var(--sp-lg);flex-wrap:wrap">
  <div class="card" style="flex:1;min-width:300px;max-width:500px">
    <h3 style="margin-bottom:var(--sp-md)">Absen Hari Ini (<?= tglIndo($today) ?>)</h3>

    <?php if (!$absenHariIni): ?>
    <div style="display:flex;flex-direction:column;gap:var(--sp-md)">
      <form method="POST" action="">
        <input type="hidden" name="action" value="masuk">
        <button type="submit" class="btn btn-primary btn-lg w-full" style="justify-content:center;background:var(--success)">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
          Check-In (Hadir)
        </button>
      </form>

      <hr style="border:0;border-top:1px solid var(--border);margin:var(--sp-sm) 0">

      <form method="POST" action="">
        <div class="form-group">
          <label>Status Tidak Hadir</label>
          <div style="display:flex;gap:var(--sp-sm);margin-bottom:var(--sp-sm)">
            <label><input type="radio" name="action" value="izin" required> Izin</label>
            <label><input type="radio" name="action" value="sakit"> Sakit</label>
          </div>
          <textarea name="keterangan" class="form-control" rows="2" placeholder="Keterangan..." required></textarea>
        </div>
        <button type="submit" class="btn btn-secondary w-full" style="justify-content:center">Simpan Keterangan</button>
      </form>
    </div>
    <?php else: ?>

      <?php if ($absenHariIni['status'] === 'hadir'): ?>
        <div class="alert alert-success" style="margin-bottom:var(--sp-md)">
          Anda sudah Check-In pada jam <strong><?= $absenHariIni['jam_masuk'] ?></strong>.
        </div>
        
        <?php if (!$absenHariIni['jam_keluar']): ?>
        <form method="POST" action="">
          <input type="hidden" name="action" value="keluar">
          <button type="submit" class="btn btn-primary btn-lg w-full" style="justify-content:center;background:var(--error)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Check-Out (Pulang)
          </button>
        </form>
        <?php else: ?>
        <div class="alert" style="background:var(--surface-soft)">
          Anda sudah Check-Out pada jam <strong><?= $absenHariIni['jam_keluar'] ?></strong>. Terima kasih!
        </div>
        <?php endif; ?>

      <?php else: ?>
        <div class="alert alert-warning">
          Status hari ini: <strong><?= ucfirst($absenHariIni['status']) ?></strong><br>
          Keterangan: <?= e($absenHariIni['keterangan']) ?>
        </div>
      <?php endif; ?>

    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
