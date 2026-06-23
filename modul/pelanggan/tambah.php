<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin','kasir']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama_pelanggan']);
    $telp  = trim($_POST['no_telepon']);
    $plat  = strtoupper(trim($_POST['no_plat_kendaraan']));
    $merk  = trim($_POST['merk_kendaraan']);

    if (!$nama || !$plat) {
        setFlash('error', 'Nama dan No Plat Kendaraan wajib diisi.');
    } else {
        try {
            $db = getDB();
            $db->beginTransaction();

            // 1. Buat akun user otomatis
            // Username menggunakan no plat (hilangkan spasi)
            $username = strtolower(str_replace(' ', '', $plat));
            $password = password_hash('pelanggan123', PASSWORD_DEFAULT);
            
            // Cek apakah username sudah ada, jika iya tambahkan random string
            $stmtCek = $db->prepare("SELECT id FROM users WHERE username = ?");
            $stmtCek->execute([$username]);
            if ($stmtCek->fetch()) {
                $username .= rand(10, 99);
            }

            $stmtUser = $db->prepare("INSERT INTO users (username, password, nama, role) VALUES (?, ?, ?, 'pelanggan')");
            $stmtUser->execute([$username, $password, $nama]);
            $user_id = $db->lastInsertId();

            // 2. Insert data pelanggan
            $stmtPel = $db->prepare("INSERT INTO pelanggan (user_id, nama_pelanggan, no_telepon, no_plat_kendaraan, merk_kendaraan) VALUES (?, ?, ?, ?, ?)");
            $stmtPel->execute([$user_id, $nama, $telp, $plat, $merk]);

            $db->commit();
            setFlash('success', "Pelanggan berhasil ditambahkan. Akun Login: (User: $username | Pass: pelanggan123)");
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            setFlash('error', 'Gagal: ' . $e->getMessage());
        }
    }
}

$pageTitle  = 'Tambah Pelanggan';
$activePage = 'pelanggan';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Tambah Pelanggan</h2>
  <div class="topbar-breadcrumb">
    <a href="index.php">Data Pelanggan</a> <span>/</span> Tambah
  </div>
</div>

<div class="card" style="max-width: 600px">
  <form method="POST" action="">
    <div class="form-group">
      <label>Nama Pelanggan <span class="text-error">*</span></label>
      <input type="text" name="nama_pelanggan" class="form-control" required autofocus>
    </div>

    <div class="form-group">
      <label>No Telepon</label>
      <input type="text" name="no_telepon" class="form-control">
    </div>

    <div class="form-group">
      <label>No Plat Kendaraan <span class="text-error">*</span></label>
      <input type="text" name="no_plat_kendaraan" class="form-control" required style="text-transform:uppercase">
      <div class="form-hint">Contoh: B 1234 ABC</div>
    </div>

    <div class="form-group">
      <label>Merk/Tipe Kendaraan</label>
      <input type="text" name="merk_kendaraan" class="form-control">
      <div class="form-hint">Contoh: Honda Vario 150</div>
    </div>

    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
