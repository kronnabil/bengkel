<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin','kasir']);

$id = $_GET['id'] ?? 0;
$db = getDB();

$stmt = $db->prepare("SELECT * FROM pelanggan WHERE id = ?");
$stmt->execute([$id]);
$pelanggan = $stmt->fetch();

if (!$pelanggan) {
    setFlash('error', 'Pelanggan tidak ditemukan.');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama_pelanggan']);
    $telp  = trim($_POST['no_telepon']);
    $plat  = strtoupper(trim($_POST['no_plat_kendaraan']));
    $merk  = trim($_POST['merk_kendaraan']);

    if (!$nama || !$plat) {
        setFlash('error', 'Nama dan No Plat Kendaraan wajib diisi.');
    } else {
        try {
            $stmt = $db->prepare("UPDATE pelanggan SET nama_pelanggan=?, no_telepon=?, no_plat_kendaraan=?, merk_kendaraan=? WHERE id=?");
            $stmt->execute([$nama, $telp, $plat, $merk, $id]);
            setFlash('success', 'Data pelanggan berhasil diupdate.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            setFlash('error', 'Gagal: ' . $e->getMessage());
        }
    }
}

$pageTitle  = 'Edit Pelanggan';
$activePage = 'pelanggan';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Edit Pelanggan</h2>
  <div class="topbar-breadcrumb">
    <a href="index.php">Data Pelanggan</a> <span>/</span> Edit
  </div>
</div>

<div class="card" style="max-width: 600px">
  <form method="POST" action="">
    <div class="form-group">
      <label>Nama Pelanggan <span class="text-error">*</span></label>
      <input type="text" name="nama_pelanggan" class="form-control" value="<?= e($pelanggan['nama_pelanggan']) ?>" required>
    </div>

    <div class="form-group">
      <label>No Telepon</label>
      <input type="text" name="no_telepon" class="form-control" value="<?= e($pelanggan['no_telepon']) ?>">
    </div>

    <div class="form-group">
      <label>No Plat Kendaraan <span class="text-error">*</span></label>
      <input type="text" name="no_plat_kendaraan" class="form-control" value="<?= e($pelanggan['no_plat_kendaraan']) ?>" required style="text-transform:uppercase">
    </div>

    <div class="form-group">
      <label>Merk/Tipe Kendaraan</label>
      <input type="text" name="merk_kendaraan" class="form-control" value="<?= e($pelanggan['merk_kendaraan']) ?>">
    </div>

    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
