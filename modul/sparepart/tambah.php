<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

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
            $db = getDB();
            $stmt = $db->prepare("INSERT INTO sparepart (kode_part, nama_part, stok, harga_beli, harga_jual) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$kode, $nama, $stok, $hbeli, $hjual]);
            setFlash('success', 'Data sparepart berhasil ditambahkan.');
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

$pageTitle  = 'Tambah Sparepart';
$activePage = 'sparepart';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Tambah Sparepart</h2>
  <div class="topbar-breadcrumb">
    <a href="index.php">Data Sparepart</a> <span>/</span> Tambah
  </div>
</div>

<div class="card" style="max-width: 600px">
  <form method="POST" action="">
    <div class="form-row">
      <div class="form-group">
        <label>Kode Part <span class="text-error">*</span></label>
        <input type="text" name="kode_part" class="form-control" required style="text-transform:uppercase" autofocus>
      </div>
      <div class="form-group">
        <label>Stok Awal</label>
        <input type="number" name="stok" class="form-control" min="0" value="0">
      </div>
    </div>

    <div class="form-group">
      <label>Nama Sparepart <span class="text-error">*</span></label>
      <input type="text" name="nama_part" class="form-control" required>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Harga Beli</label>
        <div class="input-group">
          <span class="input-group-icon" style="font-weight:600;font-size:13px;top:10px">Rp</span>
          <input type="text" name="harga_beli" class="form-control font-mono" oninput="formatRupiah(this)" value="0" required style="padding-left:36px">
        </div>
      </div>
      <div class="form-group">
        <label>Harga Jual</label>
        <div class="input-group">
          <span class="input-group-icon" style="font-weight:600;font-size:13px;top:10px">Rp</span>
          <input type="text" name="harga_jual" class="form-control font-mono" oninput="formatRupiah(this)" value="0" required style="padding-left:36px;border-color:var(--primary)">
        </div>
      </div>
    </div>

    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
