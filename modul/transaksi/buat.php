<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin','kasir']);

$db = getDB();

// Fetch Data Pelanggan
$stmt = $db->query("SELECT id, nama_pelanggan, no_plat_kendaraan FROM pelanggan ORDER BY nama_pelanggan ASC");
$pelanggan = $stmt->fetchAll();

// Fetch Mekanik
$stmt = $db->query("SELECT id, nama FROM users WHERE role = 'mekanik' ORDER BY nama ASC");
$mekanik = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pelanggan_id = (int)$_POST['pelanggan_id'];
    $mekanik_id   = (int)$_POST['mekanik_id'];
    $keluhan      = trim($_POST['keluhan']);

    if (!$pelanggan_id || !$mekanik_id || !$keluhan) {
        setFlash('error', 'Silakan isi Pelanggan, Mekanik, dan Keluhan.');
    } else {
        try {
            $db->beginTransaction();
            
            $no_invoice = generateInvoice();
            $stmt = $db->prepare("
                INSERT INTO transaksi_servis 
                (no_invoice, pelanggan_id, mekanik_id, tgl_servis, keluhan, status, kasir_id) 
                VALUES (?, ?, ?, CURDATE(), ?, 'antri', ?)
            ");
            $stmt->execute([$no_invoice, $pelanggan_id, $mekanik_id, $keluhan, $_SESSION['user_id']]);
            
            $db->commit();
            setFlash('success', 'Transaksi servis baru berhasil dibuat dengan nomor antrian.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $db->rollBack();
            setFlash('error', 'Gagal membuat transaksi: ' . $e->getMessage());
        }
    }
}

$pageTitle  = 'Transaksi Baru';
$activePage = 'transaksi';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Transaksi Servis Baru</h2>
  <div class="topbar-breadcrumb">
    <a href="index.php">Transaksi Servis</a> <span>/</span> Baru
  </div>
</div>

<div class="card" style="max-width: 600px">
  <form method="POST" action="">
    <div class="form-group">
      <label>Pelanggan <span class="text-error">*</span></label>
      <select name="pelanggan_id" class="form-control" required>
        <option value="">Pilih Pelanggan...</option>
        <?php foreach ($pelanggan as $p): ?>
        <option value="<?= $p['id'] ?>"><?= e($p['nama_pelanggan']) ?> (<?= e($p['no_plat_kendaraan']) ?>)</option>
        <?php endforeach; ?>
      </select>
      <div class="form-hint" style="margin-top:8px">Pelanggan baru? <a href="<?= BASE_URL ?>/modul/pelanggan/tambah.php">Daftarkan dulu di sini</a>.</div>
    </div>

    <div class="form-group">
      <label>Pilih Mekanik <span class="text-error">*</span></label>
      <select name="mekanik_id" class="form-control" required>
        <option value="">Pilih Mekanik...</option>
        <?php foreach ($mekanik as $m): ?>
        <option value="<?= $m['id'] ?>"><?= e($m['nama']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label>Keluhan Kendaraan <span class="text-error">*</span></label>
      <textarea name="keluhan" class="form-control" required placeholder="Jelaskan keluhan pelanggan..."></textarea>
    </div>

    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan ke Antrian</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
