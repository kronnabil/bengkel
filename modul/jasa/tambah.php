<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama_jasa']);
    $biaya = (float)str_replace(['Rp ', '.'], '', $_POST['biaya']);

    if (!$nama) {
        setFlash('error', 'Nama Jasa wajib diisi.');
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare("INSERT INTO jasa_servis (nama_jasa, biaya) VALUES (?, ?)");
            $stmt->execute([$nama, $biaya]);
            setFlash('success', 'Data jasa berhasil ditambahkan.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            setFlash('error', 'Gagal: ' . $e->getMessage());
        }
    }
}

$pageTitle  = 'Tambah Jasa Servis';
$activePage = 'jasa';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Tambah Jasa Servis</h2>
  <div class="topbar-breadcrumb">
    <a href="index.php">Data Jasa Servis</a> <span>/</span> Tambah
  </div>
</div>

<div class="card" style="max-width: 600px">
  <form method="POST" action="">
    <div class="form-group">
      <label>Nama Jasa Servis <span class="text-error">*</span></label>
      <input type="text" name="nama_jasa" class="form-control" required autofocus>
    </div>

    <div class="form-group">
      <label>Biaya Jasa <span class="text-error">*</span></label>
      <div class="input-group">
        <span class="input-group-icon" style="font-weight:600;font-size:13px;top:10px">Rp</span>
        <input type="text" name="biaya" class="form-control font-mono" oninput="formatRupiah(this)" value="0" required style="padding-left:36px;border-color:var(--primary)">
      </div>
    </div>

    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
