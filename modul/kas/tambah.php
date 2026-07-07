<?php
// modul/kas/tambah.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$kategori_list = ['Listrik', 'Air', 'Gaji', 'Kebersihan', 'Peralatan', 'Konsumsi', 'Transport', 'Sewa', 'Pajak', 'Lain-lain'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tgl       = $_POST['tgl_kas'];
    $kategori  = trim($_POST['kategori']);
    $ket       = trim($_POST['keterangan']);
    $nominal   = (float)str_replace(['.', ','], ['', '.'], $_POST['nominal']);

    if (!$tgl || $nominal <= 0) {
        setFlash('error', 'Tanggal dan Nominal wajib diisi.');
    } else {
        $db = getDB();
        $db->prepare("INSERT INTO kas_operasional (tgl_kas, jenis, kategori, keterangan, nominal, user_id) VALUES (?, 'keluar', ?, ?, ?, ?)")
           ->execute([$tgl, $kategori, $ket, $nominal, $_SESSION['user_id']]);
        logActivity('tambah_kas_keluar', 'kas_operasional', (int)$db->lastInsertId(), "Catat pengeluaran $kategori: " . rupiah($nominal));
        setFlash('success', 'Pengeluaran berhasil dicatat.');
        header('Location: index.php');
        exit;
    }
}

$pageTitle  = 'Catat Pengeluaran';
$activePage = 'kas';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Catat Pengeluaran</h2>
  <div class="topbar-breadcrumb"><a href="index.php">Kas Operasional</a> <span>/</span> Tambah</div>
</div>

<div class="card" style="max-width:500px">
  <form method="POST" action="">
    <div class="form-group">
      <label>Tanggal <span class="text-error">*</span></label>
      <input type="date" name="tgl_kas" class="form-control" required value="<?= date('Y-m-d') ?>">
    </div>

    <div class="form-group">
      <label>Kategori</label>
      <select name="kategori" class="form-control">
        <?php foreach ($kategori_list as $k): ?>
        <option><?= e($k) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label>Keterangan</label>
      <textarea name="keterangan" class="form-control" rows="2" placeholder="Detail pengeluaran..."></textarea>
    </div>

    <div class="form-group">
      <label>Nominal <span class="text-error">*</span></label>
      <div class="input-group">
        <span class="input-group-icon" style="font-weight:600;font-size:13px;top:10px">Rp</span>
        <input type="text" name="nominal" class="form-control font-mono" oninput="formatRupiah(this)" required style="padding-left:36px" autofocus placeholder="0">
      </div>
    </div>

    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
