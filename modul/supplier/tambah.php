<?php
// modul/supplier/tambah.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode  = strtoupper(trim($_POST['kode_supplier']));
    $nama  = trim($_POST['nama_supplier']);
    $pic   = trim($_POST['nama_pic']);
    $telp  = trim($_POST['no_telepon']);
    $email = trim($_POST['email']);
    $alamat = trim($_POST['alamat']);

    if (!$kode || !$nama) {
        setFlash('error', 'Kode dan Nama Supplier wajib diisi.');
    } else {
        try {
            $db = getDB();
            $db->prepare("INSERT INTO supplier (kode_supplier, nama_supplier, nama_pic, no_telepon, email, alamat) VALUES (?,?,?,?,?,?)")
               ->execute([$kode, $nama, $pic, $telp, $email, $alamat]);
            logActivity('tambah_supplier', 'supplier', (int)$db->lastInsertId(), "Supplier $nama ditambahkan");
            setFlash('success', 'Supplier berhasil ditambahkan.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            setFlash('error', $e->getCode() == 23000 ? 'Kode supplier sudah digunakan.' : $e->getMessage());
        }
    }
}

$pageTitle  = 'Tambah Supplier';
$activePage = 'supplier';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Tambah Supplier</h2>
  <div class="topbar-breadcrumb"><a href="index.php">Supplier</a> <span>/</span> Tambah</div>
</div>

<div class="card" style="max-width:600px">
  <form method="POST" action="">
    <div class="form-row">
      <div class="form-group">
        <label>Kode Supplier <span class="text-error">*</span></label>
        <input type="text" name="kode_supplier" class="form-control" required style="text-transform:uppercase" autofocus placeholder="SUP001">
      </div>
      <div class="form-group" style="flex:2">
        <label>Nama Supplier <span class="text-error">*</span></label>
        <input type="text" name="nama_supplier" class="form-control" required placeholder="PT. Contoh Supplier">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>Nama PIC</label>
        <input type="text" name="nama_pic" class="form-control" placeholder="Nama contact person">
      </div>
      <div class="form-group">
        <label>No Telepon</label>
        <input type="text" name="no_telepon" class="form-control" placeholder="021-xxx-xxxx">
      </div>
    </div>
    <div class="form-group">
      <label>Email</label>
      <input type="email" name="email" class="form-control" placeholder="supplier@email.com">
    </div>
    <div class="form-group">
      <label>Alamat</label>
      <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap supplier..."></textarea>
    </div>
    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
