<?php
// modul/transaksi/buat.php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin','kasir']);

$db = getDB();

// Fetch Pelanggan + Kendaraannya (dikirim ke frontend via JSON)
$stmt = $db->query("
    SELECT p.id as pel_id, p.nama_pelanggan, k.id as ken_id, k.no_plat, k.merk_kendaraan 
    FROM pelanggan p
    JOIN kendaraan k ON k.pelanggan_id = p.id
    ORDER BY p.nama_pelanggan ASC
");
$kendaraanRaw = $stmt->fetchAll();

$pelanggan = [];
$kendaraanMap = [];
foreach ($kendaraanRaw as $row) {
    if (!isset($pelanggan[$row['pel_id']])) {
        $pelanggan[$row['pel_id']] = $row['nama_pelanggan'];
    }
    $kendaraanMap[$row['pel_id']][] = [
        'id' => $row['ken_id'],
        'plat' => $row['no_plat'],
        'merk' => $row['merk_kendaraan']
    ];
}

// Fetch Mekanik
$mekanik = $db->query("SELECT id, nama FROM users WHERE role = 'mekanik' ORDER BY nama ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pelanggan_id = (int)$_POST['pelanggan_id'];
    $kendaraan_id = (int)$_POST['kendaraan_id'];
    $mekanik_id   = (int)$_POST['mekanik_id'];
    $keluhan      = trim($_POST['keluhan']);

    if (!$pelanggan_id || !$kendaraan_id || !$mekanik_id || !$keluhan) {
        setFlash('error', 'Semua kolom wajib diisi.');
    } else {
        try {
            $db->beginTransaction();
            
            $no_invoice = generateInvoice();
            $stmt = $db->prepare("
                INSERT INTO transaksi_servis 
                (no_invoice, pelanggan_id, kendaraan_id, mekanik_id, tgl_servis, keluhan, status, kasir_id) 
                VALUES (?, ?, ?, ?, CURDATE(), ?, 'antri', ?)
            ");
            $stmt->execute([$no_invoice, $pelanggan_id, $kendaraan_id, $mekanik_id, $keluhan, $_SESSION['user_id']]);
            $txId = $db->lastInsertId();
            
            logActivity('buat_transaksi', 'transaksi_servis', $txId, "Buat transaksi antrian: $no_invoice");
            $db->commit();
            setFlash('success', 'Transaksi servis baru berhasil dibuat (Masuk Antrian).');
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
  <div class="topbar-breadcrumb"><a href="index.php">Transaksi Servis</a> <span>/</span> Baru</div>
</div>

<div class="card" style="max-width: 600px">
  <form method="POST" action="">
    <div class="form-group">
      <label>Pelanggan <span class="text-error">*</span></label>
      <select name="pelanggan_id" id="pelanggan_id" class="form-control" required onchange="updateKendaraan()">
        <option value="">Pilih Pelanggan...</option>
        <?php foreach ($pelanggan as $id => $nama): ?>
        <option value="<?= $id ?>"><?= e($nama) ?></option>
        <?php endforeach; ?>
      </select>
      <div class="form-hint" style="margin-top:8px">Pelanggan baru? <a href="<?= BASE_URL ?>/modul/pelanggan/tambah.php">Daftarkan di sini</a>.</div>
    </div>

    <div class="form-group">
      <label>Kendaraan <span class="text-error">*</span></label>
      <select name="kendaraan_id" id="kendaraan_id" class="form-control" required disabled>
        <option value="">Pilih Kendaraan...</option>
      </select>
      <div class="form-hint" style="margin-top:8px">Tambah armada/kendaraan? <a href="<?= BASE_URL ?>/modul/kendaraan/tambah.php">Di sini</a>.</div>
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
      <textarea name="keluhan" class="form-control" required rows="3" placeholder="Jelaskan keluhan..."></textarea>
    </div>

    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan ke Antrian</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<script>
const kMap = <?= json_encode($kendaraanMap) ?>;
function updateKendaraan() {
    const pelId = document.getElementById('pelanggan_id').value;
    const kSel = document.getElementById('kendaraan_id');
    kSel.innerHTML = '<option value="">Pilih Kendaraan...</option>';
    if (pelId && kMap[pelId]) {
        kMap[pelId].forEach(k => {
            const opt = document.createElement('option');
            opt.value = k.id;
            opt.textContent = k.plat + (k.merk ? ' - ' + k.merk : '');
            kSel.appendChild(opt);
        });
        kSel.disabled = false;
    } else {
        kSel.disabled = true;
    }
}
</script>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
