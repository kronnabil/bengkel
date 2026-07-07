<?php
// modul/kendaraan/edit.php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin','kasir']);

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT k.*, p.nama_pelanggan FROM kendaraan k JOIN pelanggan p ON p.id = k.pelanggan_id WHERE k.id = ?");
$stmt->execute([$id]);
$k = $stmt->fetch();

if (!$k) {
    setFlash('error', 'Kendaraan tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$pelangganList = $db->query("SELECT id, nama_pelanggan FROM pelanggan ORDER BY nama_pelanggan ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pelanggan_id = (int)$_POST['pelanggan_id'];
    $no_plat      = strtoupper(trim($_POST['no_plat']));
    $merk         = trim($_POST['merk_kendaraan']);
    $tipe         = trim($_POST['tipe_kendaraan']);
    $tahun        = (int)$_POST['tahun_kendaraan'];
    $warna        = trim($_POST['warna']);

    if (!$pelanggan_id || !$no_plat) {
        setFlash('error', 'Pelanggan dan No Plat wajib diisi.');
    } else {
        $db->prepare("
            UPDATE kendaraan SET pelanggan_id=?, no_plat=?, merk_kendaraan=?, tipe_kendaraan=?, tahun_kendaraan=?, warna=?
            WHERE id=?
        ")->execute([$pelanggan_id, $no_plat, $merk, $tipe, $tahun ?: null, $warna, $id]);
        logActivity('edit_kendaraan', 'kendaraan', $id, "Kendaraan $no_plat diedit");
        setFlash('success', 'Data kendaraan berhasil diperbarui.');
        header('Location: index.php');
        exit;
    }
}

$pageTitle  = 'Edit Kendaraan';
$activePage = 'kendaraan';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Edit Kendaraan</h2>
  <div class="topbar-breadcrumb">
    <a href="index.php">Data Kendaraan</a> <span>/</span> Edit
  </div>
</div>

<div class="card" style="max-width:600px">
  <form method="POST" action="">
    <div class="form-group">
      <label>Pelanggan <span class="text-error">*</span></label>
      <select name="pelanggan_id" class="form-control" required>
        <?php foreach ($pelangganList as $p): ?>
        <option value="<?= $p['id'] ?>" <?= $p['id'] == $k['pelanggan_id'] ? 'selected' : '' ?>><?= e($p['nama_pelanggan']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label>No Plat Kendaraan <span class="text-error">*</span></label>
      <input type="text" name="no_plat" class="form-control" required style="text-transform:uppercase" value="<?= e($k['no_plat']) ?>">
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Merk Kendaraan</label>
        <input type="text" name="merk_kendaraan" class="form-control" value="<?= e($k['merk_kendaraan'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Tipe / Model</label>
        <input type="text" name="tipe_kendaraan" class="form-control" value="<?= e($k['tipe_kendaraan'] ?? '') ?>">
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Tahun Kendaraan</label>
        <input type="number" name="tahun_kendaraan" class="form-control" min="1990" max="<?= date('Y') + 1 ?>" value="<?= $k['tahun_kendaraan'] ?? '' ?>">
      </div>
      <div class="form-group">
        <label>Warna</label>
        <input type="text" name="warna" class="form-control" value="<?= e($k['warna'] ?? '') ?>">
      </div>
    </div>

    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
