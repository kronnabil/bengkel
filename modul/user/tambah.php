<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama']);
    $username = strtolower(trim($_POST['username']));
    $password = $_POST['password'];
    $role     = $_POST['role'];

    if (!$nama || !$username || !$password) {
        setFlash('error', 'Semua field wajib diisi.');
    } else {
        try {
            $db = getDB();
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, password, nama, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $hash, $nama, $role]);
            setFlash('success', 'User berhasil ditambahkan.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                setFlash('error', 'Username sudah digunakan.');
            } else {
                setFlash('error', 'Gagal: ' . $e->getMessage());
            }
        }
    }
}

$pageTitle  = 'Tambah User';
$activePage = 'user';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Tambah User</h2>
  <div class="topbar-breadcrumb">
    <a href="index.php">Manajemen User</a> <span>/</span> Tambah
  </div>
</div>

<div class="card" style="max-width: 500px">
  <form method="POST" action="">
    <div class="form-group">
      <label>Nama Lengkap <span class="text-error">*</span></label>
      <input type="text" name="nama" class="form-control" required autofocus>
    </div>

    <div class="form-group">
      <label>Username <span class="text-error">*</span></label>
      <input type="text" name="username" class="form-control" required pattern="[a-zA-Z0-9_]+" title="Hanya huruf, angka, dan underscore">
    </div>

    <div class="form-group">
      <label>Password <span class="text-error">*</span></label>
      <input type="password" name="password" class="form-control" required minlength="6">
    </div>

    <div class="form-group">
      <label>Role / Hak Akses <span class="text-error">*</span></label>
      <select name="role" class="form-control" required>
        <option value="kasir">Kasir</option>
        <option value="mekanik">Mekanik</option>
        <option value="admin">Admin</option>
      </select>
    </div>

    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan User</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
