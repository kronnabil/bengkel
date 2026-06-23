<?php
require_once __DIR__ . '/../config/functions.php';
startSession();

// Jika sudah login, redirect ke dashboard
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/modul/dashboard/index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama'] ?? '');
    $telp     = trim($_POST['telp'] ?? '');
    $plat     = trim($_POST['plat'] ?? '');
    $merk     = trim($_POST['merk'] ?? '');
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!$nama || !$plat || !$username || !$password) {
        $error = 'Nama, Plat Kendaraan, Username, dan Password wajib diisi.';
    } else {
        $db = getDB();
        try {
            $db->beginTransaction();

            // Cek apakah username sudah dipakai
            $stmtCek = $db->prepare("SELECT id FROM users WHERE username = ?");
            $stmtCek->execute([$username]);
            if ($stmtCek->fetch()) {
                throw new Exception('Username sudah digunakan. Silakan pilih username lain.');
            }

            // Insert User
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmtUser = $db->prepare("INSERT INTO users (username, password, nama, role) VALUES (?, ?, ?, 'pelanggan')");
            $stmtUser->execute([$username, $hash, $nama]);
            $user_id = $db->lastInsertId();

            // Insert Pelanggan
            $stmtPel = $db->prepare("INSERT INTO pelanggan (user_id, nama_pelanggan, no_telepon, no_plat_kendaraan, merk_kendaraan) VALUES (?, ?, ?, ?, ?)");
            $stmtPel->execute([$user_id, $nama, $telp, $plat, $merk]);

            $db->commit();
            $success = 'Pendaftaran berhasil! Silakan masuk menggunakan akun Anda.';
            
            // Clear POST variables
            $_POST = [];
            
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Pelanggan — KRON Bengkel</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-bg-pattern"></div>

  <div class="login-card fade-in" style="max-width:500px">
    <div class="login-brand" style="margin-bottom:var(--sp-md)">
      <h1>Pendaftaran Pelanggan</h1>
      <p>Buat akun untuk pantau riwayat servis kendaraan Anda</p>
    </div>

    <div class="login-form-card">
      <?php if ($error): ?>
      <div class="alert alert-error" style="margin-bottom:var(--sp-md)">
        <?= e($error) ?>
      </div>
      <?php endif; ?>
      
      <?php if ($success): ?>
      <div class="alert alert-success" style="margin-bottom:var(--sp-md)">
        <?= e($success) ?>
      </div>
      <?php endif; ?>

      <form method="POST" action="">
        <!-- Data Kendaraan & Pemilik -->
        <div style="margin-bottom:var(--sp-sm);font-weight:600;font-size:14px;color:var(--muted);text-transform:uppercase;letter-spacing:1px">Profil Kendaraan</div>
        
        <div class="form-group">
          <label>Nama Lengkap Pemilik <span class="text-error">*</span></label>
          <input type="text" name="nama" class="form-control" value="<?= e($_POST['nama'] ?? '') ?>" required autofocus>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label>No. Plat Kendaraan <span class="text-error">*</span></label>
            <input type="text" name="plat" class="form-control font-mono" placeholder="B 1234 ABC" value="<?= e($_POST['plat'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label>Merk/Tipe Kendaraan</label>
            <input type="text" name="merk" class="form-control" placeholder="Honda Beat" value="<?= e($_POST['merk'] ?? '') ?>">
          </div>
        </div>
        
        <div class="form-group">
          <label>Nomor WhatsApp / HP</label>
          <input type="text" name="telp" class="form-control font-mono" value="<?= e($_POST['telp'] ?? '') ?>">
        </div>

        <div style="margin:var(--sp-xl) 0 var(--sp-sm);font-weight:600;font-size:14px;color:var(--muted);text-transform:uppercase;letter-spacing:1px">Informasi Akun</div>

        <div class="form-group">
          <label>Username Login <span class="text-error">*</span></label>
          <input type="text" name="username" class="form-control" placeholder="Gunakan huruf & angka" value="<?= e($_POST['username'] ?? '') ?>" required pattern="[a-zA-Z0-9_]+">
        </div>

        <div class="form-group">
          <label>Password <span class="text-error">*</span></label>
          <input type="password" name="password" class="form-control" required minlength="6">
        </div>

        <button type="submit" class="btn btn-primary w-full" style="justify-content:center;margin-top:var(--sp-xl)">
          Daftar Sekarang
        </button>
      </form>

      <div style="text-align:center;margin-top:var(--sp-md)">
        <span class="text-sm text-muted">Sudah punya akun? </span>
        <a href="login.php" class="text-sm" style="color:var(--primary);font-weight:600;text-decoration:none">Masuk di sini</a>
      </div>

    </div>
  </div>
</div>
</body>
</html>
