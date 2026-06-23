<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();
$stmt = $db->query("SELECT id, username, nama, role, created_at FROM users ORDER BY id DESC");
$users = $stmt->fetchAll();

$pageTitle  = 'Manajemen User';
$activePage = 'user';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Manajemen User</h2>
  <p>Kelola akun pengguna sistem</p>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title">Daftar Akun</span>
    <a href="tambah.php" class="btn btn-primary">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
      Tambah User
    </a>
  </div>

  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>Nama Lengkap</th>
          <th>Username</th>
          <th>Role</th>
          <th>Terdaftar</th>
          <th style="width:120px;text-align:center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td><strong><?= e($u['nama']) ?></strong></td>
          <td><code class="font-mono text-xs"><?= e($u['username']) ?></code></td>
          <td><span class="badge badge-role <?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
          <td class="text-sm text-muted"><?= tglIndo(substr($u['created_at'], 0, 10)) ?></td>
          <td style="text-align:center">
            <?php if ($u['id'] !== $_SESSION['user_id']): ?>
            <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('hapus.php?id=<?= $u['id'] ?>', '<?= e(addslashes($u['nama'])) ?>')">Hapus</button>
            <?php else: ?>
            <span class="badge">Anda</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
