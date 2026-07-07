<?php
// modul/supplier/edit.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM supplier WHERE id = ?");
$stmt->execute([$id]);
$s = $stmt->fetch();

if (!$s) {
    setFlash('error', 'Supplier tidak ditemukan.');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode   = strtoupper(trim($_POST['kode_supplier']));
    $nama   = trim($_POST['nama_supplier']);
    $pic    = trim($_POST['nama_pic']);
    $telp   = trim($_POST['no_telepon']);
    $email  = trim($_POST['email']);
    $alamat = trim($_POST['alamat']);

    if (!$kode || !$nama) {
        setFlash('error', 'Kode dan Nama Supplier wajib diisi.');
    } else {
        $db->prepare("UPDATE supplier SET kode_supplier=?,nama_supplier=?,nama_pic=?,no_telepon=?,email=?,alamat=? WHERE id=?")
           ->execute([$kode, $nama, $pic, $telp, $email, $alamat, $id]);
        logActivity('edit_supplier', 'supplier', $id, "Edit supplier: $nama");
        setFlash('success', 'Data supplier berhasil diperbarui.');
        header('Location: index.php');
        exit;
    }
}

$pageTitle  = 'Edit Supplier';
$activePage = 'supplier';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Edit Supplier</h2>
  <div class="topbar-breadcrumb"><a href="index.php">Supplier</a> <span>/</span> Edit</div>
</div>

<div class="card" style="max-width:600px">
  <form method="POST" action="">
    <div class="form-row">
      <div class="form-group">
        <label>Kode Supplier <span class="text-error">*</span></label>
        <input type="text" name="kode_supplier" class="form-control" required style="text-transform:uppercase" value="<?= e($s['kode_supplier']) ?>">
      </div>
      <div class="form-group" style="flex:2">
        <label>Nama Supplier <span class="text-error">*</span></label>
        <input type="text" name="nama_supplier" class="form-control" required value="<?= e($s['nama_supplier']) ?>">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>Nama PIC</label>
        <input type="text" name="nama_pic" class="form-control" value="<?= e($s['nama_pic'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>No Telepon</label>
        <input type="text" name="no_telepon" class="form-control" value="<?= e($s['no_telepon'] ?? '') ?>">
      </div>
    </div>
    <div class="form-group">
      <label>Email</label>
      <input type="email" name="email" class="form-control" value="<?= e($s['email'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label>Alamat</label>
      <textarea name="alamat" class="form-control" rows="2"><?= e($s['alamat'] ?? '') ?></textarea>
    </div>
    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
