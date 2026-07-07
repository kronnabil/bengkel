<?php
// modul/kendaraan/tambah.php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin','kasir']);

$db = getDB();
$pelangganList = $db->query("SELECT id, nama_pelanggan FROM pelanggan ORDER BY nama_pelanggan ASC")->fetchAll();
$selPel = (int)($_GET['pelanggan_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pelanggan_id  = (int)$_POST['pelanggan_id'];
    $no_plat       = strtoupper(trim($_POST['no_plat']));
    $merk          = trim($_POST['merk_kendaraan']);
    $tipe          = trim($_POST['tipe_kendaraan']);
    $tahun         = (int)$_POST['tahun_kendaraan'];
    $warna         = trim($_POST['warna']);

    if (!$pelanggan_id || !$no_plat) {
        setFlash('error', 'Pelanggan dan No Plat wajib diisi.');
    } else {
        try {
            $db->prepare("
                INSERT INTO kendaraan (pelanggan_id, no_plat, merk_kendaraan, tipe_kendaraan, tahun_kendaraan, warna)
                VALUES (?, ?, ?, ?, ?, ?)
            ")->execute([$pelanggan_id, $no_plat, $merk, $tipe, $tahun ?: null, $warna]);
            logActivity('tambah_kendaraan', 'kendaraan', (int)$db->lastInsertId(), "Kendaraan $no_plat ditambahkan");
            setFlash('success', "Kendaraan $no_plat berhasil ditambahkan.");
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            setFlash('error', 'Gagal: ' . $e->getMessage());
        }
    }
}

$pageTitle  = 'Tambah Kendaraan';
$activePage = 'kendaraan';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Tambah Kendaraan</h2>
  <div class="topbar-breadcrumb">
    <a href="index.php">Data Kendaraan</a> <span>/</span> Tambah
  </div>
</div>

<div class="card" style="max-width:600px">
  <form method="POST" action="">
    <div class="form-group">
      <label>Pelanggan <span class="text-error">*</span></label>
      <select name="pelanggan_id" class="form-control" required>
        <option value="">Pilih Pelanggan...</option>
        <?php foreach ($pelangganList as $p): ?>
        <option value="<?= $p['id'] ?>" <?= $selPel == $p['id'] ? 'selected' : '' ?>><?= e($p['nama_pelanggan']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label>No Plat Kendaraan <span class="text-error">*</span></label>
      <input type="text" name="no_plat" class="form-control" required style="text-transform:uppercase" autofocus placeholder="B 1234 ABC">
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Merk Kendaraan</label>
        <input type="text" name="merk_kendaraan" class="form-control" placeholder="Honda, Yamaha, Toyota...">
      </div>
      <div class="form-group">
        <label>Tipe / Model</label>
        <input type="text" name="tipe_kendaraan" class="form-control" placeholder="Vario 150, NMAX, Avanza...">
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Tahun Kendaraan</label>
        <input type="number" name="tahun_kendaraan" class="form-control" min="1990" max="<?= date('Y') + 1 ?>" placeholder="<?= date('Y') ?>">
      </div>
      <div class="form-group">
        <label>Warna</label>
        <input type="text" name="warna" class="form-control" placeholder="Hitam, Putih, Merah...">
      </div>
    </div>

    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
