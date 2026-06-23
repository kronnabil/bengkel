<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$id = $_GET['id'] ?? 0;
$db = getDB();

$stmt = $db->prepare("SELECT * FROM sparepart WHERE id = ?");
$stmt->execute([$id]);
$sparepart = $stmt->fetch();

if (!$sparepart) {
    setFlash('error', 'Sparepart tidak ditemukan.');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode  = strtoupper(trim($_POST['kode_part']));
    $nama  = trim($_POST['nama_part']);
    $stok  = (int)$_POST['stok'];
    $hbeli = (float)str_replace(['Rp ', '.'], '', $_POST['harga_beli']);
    $hjual = (float)str_replace(['Rp ', '.'], '', $_POST['harga_jual']);

    if (!$kode || !$nama) {
        setFlash('error', 'Kode dan Nama Sparepart wajib diisi.');
    } else {
        try {
            $stmt = $db->prepare("UPDATE sparepart SET kode_part=?, nama_part=?, stok=?, harga_beli=?, harga_jual=? WHERE id=?");
            $stmt->execute([$kode, $nama, $stok, $hbeli, $hjual, $id]);
            setFlash('success', 'Data sparepart berhasil diupdate.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                setFlash('error', 'Kode part sudah digunakan.');
            } else {
                setFlash('error', 'Gagal: ' . $e->getMessage());
            }
        }
    }
}

$pageTitle  = 'Edit Sparepart';
$activePage = 'sparepart';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Edit Sparepart</h2>
  <div class="topbar-breadcrumb">
    <a href="index.php">Data Sparepart</a> <span>/</span> Edit
  </div>
</div>

<div class="card" style="max-width: 600px">
  <form method="POST" action="">
    <div class="form-row">
      <div class="form-group">
        <label>Kode Part <span class="text-error">*</span></label>
        <input type="text" name="kode_part" class="form-control" value="<?= e($sparepart['kode_part']) ?>" required style="text-transform:uppercase">
      </div>
      <div class="form-group">
        <label>Stok</label>
        <input type="number" name="stok" class="form-control" min="0" value="<?= $sparepart['stok'] ?>">
      </div>
    </div>

    <div class="form-group">
      <label>Nama Sparepart <span class="text-error">*</span></label>
      <input type="text" name="nama_part" class="form-control" value="<?= e($sparepart['nama_part']) ?>" required>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Harga Beli</label>
        <div class="input-group">
          <span class="input-group-icon" style="font-weight:600;font-size:13px;top:10px">Rp</span>
          <input type="text" name="harga_beli" class="form-control font-mono" oninput="formatRupiah(this)" value="<?= number_format($sparepart['harga_beli'], 0, '', '.') ?>" required style="padding-left:36px">
        </div>
      </div>
      <div class="form-group">
        <label>Harga Jual</label>
        <div class="input-group">
          <span class="input-group-icon" style="font-weight:600;font-size:13px;top:10px">Rp</span>
          <input type="text" name="harga_jual" class="form-control font-mono" oninput="formatRupiah(this)" value="<?= number_format($sparepart['harga_jual'], 0, '', '.') ?>" required style="padding-left:36px;border-color:var(--primary)">
        </div>
      </div>
    </div>

    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
