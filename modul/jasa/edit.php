<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$id = $_GET['id'] ?? 0;
$db = getDB();

$stmt = $db->prepare("SELECT * FROM jasa_servis WHERE id = ?");
$stmt->execute([$id]);
$jasa = $stmt->fetch();

if (!$jasa) {
    setFlash('error', 'Jasa tidak ditemukan.');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama_jasa']);
    $biaya = (float)str_replace(['Rp ', '.'], '', $_POST['biaya']);

    if (!$nama) {
        setFlash('error', 'Nama Jasa wajib diisi.');
    } else {
        try {
            $stmt = $db->prepare("UPDATE jasa_servis SET nama_jasa=?, biaya=? WHERE id=?");
            $stmt->execute([$nama, $biaya, $id]);
            setFlash('success', 'Data jasa berhasil diupdate.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            setFlash('error', 'Gagal: ' . $e->getMessage());
        }
    }
}

$pageTitle  = 'Edit Jasa Servis';
$activePage = 'jasa';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Edit Jasa Servis</h2>
  <div class="topbar-breadcrumb">
    <a href="index.php">Data Jasa Servis</a> <span>/</span> Edit
  </div>
</div>

<div class="card" style="max-width: 600px">
  <form method="POST" action="">
    <div class="form-group">
      <label>Nama Jasa Servis <span class="text-error">*</span></label>
      <input type="text" name="nama_jasa" class="form-control" value="<?= e($jasa['nama_jasa']) ?>" required>
    </div>

    <div class="form-group">
      <label>Biaya Jasa <span class="text-error">*</span></label>
      <div class="input-group">
        <span class="input-group-icon" style="font-weight:600;font-size:13px;top:10px">Rp</span>
        <input type="text" name="biaya" class="form-control font-mono" oninput="formatRupiah(this)" value="<?= number_format($jasa['biaya'], 0, '', '.') ?>" required style="padding-left:36px;border-color:var(--primary)">
      </div>
    </div>

    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
