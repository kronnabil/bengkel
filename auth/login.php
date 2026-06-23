<?php
require_once __DIR__ . '/../config/functions.php';
startSession();

// Jika sudah login, redirect ke dashboard
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/modul/dashboard/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id, username, password, nama, role FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['user_role'] = $user['role'];
            header('Location: ' . BASE_URL . '/modul/dashboard/index.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — KRON Bengkel</title>
  <meta name="description" content="Masuk ke Sistem Informasi Manajemen Bengkel KRON">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-bg-pattern"></div>

  <div class="login-card fade-in">
    <!-- Brand -->
    <div class="login-brand">
      <div class="login-mark">
        <svg viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg">
          <circle cx="15" cy="15" r="6" fill="#cc785c"/>
          <line x1="15" y1="2" x2="15" y2="10" stroke="#faf9f5" stroke-width="2" stroke-linecap="round"/>
          <line x1="15" y1="20" x2="15" y2="28" stroke="#faf9f5" stroke-width="2" stroke-linecap="round"/>
          <line x1="2" y1="15" x2="10" y2="15" stroke="#faf9f5" stroke-width="2" stroke-linecap="round"/>
          <line x1="20" y1="15" x2="28" y2="15" stroke="#faf9f5" stroke-width="2" stroke-linecap="round"/>
        </svg>
      </div>
      <h1>KRON Bengkel</h1>
      <p>Sistem Informasi Manajemen Bengkel</p>
    </div>

    <!-- Form Card -->
    <div class="login-form-card">
      <h4 style="margin-bottom:var(--sp-xs);color:var(--ink)">Selamat Datang</h4>
      <p class="text-sm text-muted" style="margin-bottom:var(--sp-lg)">Masuk menggunakan akun Anda</p>

      <?php if ($error): ?>
      <div class="alert alert-error" style="margin-bottom:var(--sp-md)">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <?= e($error) ?>
      </div>
      <?php endif; ?>

      <form method="POST" action="">
        <div class="form-group">
          <label for="username">Username</label>
          <div class="input-group">
            <span class="input-group-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </span>
            <input type="text" id="username" name="username" class="form-control"
                   placeholder="Masukkan username" value="<?= e($_POST['username'] ?? '') ?>" autocomplete="username" required>
          </div>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <div class="input-group">
            <span class="input-group-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </span>
            <input type="password" id="password" name="password" class="form-control"
                   placeholder="Masukkan password" autocomplete="current-password" required>
          </div>
        </div>

        <button type="submit" class="btn btn-primary w-full" style="justify-content:center;margin-top:var(--sp-lg)">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
          Masuk ke Sistem
        </button>
      </form>

      <div style="text-align:center;margin-top:var(--sp-md)">
        <span class="text-sm text-muted">Belum punya akun? </span>
        <a href="register.php" class="text-sm" style="color:var(--primary);font-weight:600;text-decoration:none">Daftar Pelanggan</a>
      </div>

      <div class="login-divider"><span>Akun Demo</span></div>

      <div class="login-demo">
        <h5>Akun Tersedia</h5>
        <div class="login-demo-item">
          <span>Admin</span>
          <code>admin / admin##@!123</code>
        </div>
        <div class="login-demo-item">
          <span>Kasir</span>
          <code>kasir1 / admin##@!123</code>
        </div>
        <div class="login-demo-item">
          <span>Mekanik</span>
          <code>mekanik1 / admin##@!123</code>
        </div>
      </div>
    </div>

    <p class="text-xs text-muted" style="text-align:center;margin-top:var(--sp-lg)">
      &copy; <?= date('Y') ?> KRON Bengkel. All rights reserved.
    </p>
  </div>
</div>
</body>
</html>
