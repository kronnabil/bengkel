<?php
// modul/booking/konfirmasi.php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin', 'kasir']);

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM booking WHERE id = ?");
$stmt->execute([$id]);
$b = $stmt->fetch();

if (!$b) {
    setFlash('error', 'Booking tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$mekanikList = $db->query("SELECT id, nama FROM users WHERE role = 'mekanik' ORDER BY nama")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    $catatan = trim($_POST['catatan_admin'] ?? '');

    try {
        $db->beginTransaction();

        if ($action === 'tolak') {
            $db->prepare("UPDATE booking SET status = 'dibatalkan', catatan_admin = ? WHERE id = ?")->execute([$catatan, $id]);
            setFlash('success', 'Booking berhasil dibatalkan/ditolak.');
        } 
        elseif ($action === 'konfirmasi') {
            $db->prepare("UPDATE booking SET status = 'dikonfirmasi', catatan_admin = ? WHERE id = ?")->execute([$catatan, $id]);
            setFlash('success', 'Booking berhasil dikonfirmasi. Tunggu pelanggan datang.');
        }
        elseif ($action === 'proses') {
            $mekanik_id = (int)$_POST['mekanik_id'];
            if (!$mekanik_id) throw new Exception("Pilih mekanik untuk mengerjakan servis.");

            // Cek apakah pelanggan sudah terdaftar berdasarkan no plat (jika belum, daftarkan cepat)
            $pelanggan_id = 0;
            $kendaraan_id = 0;

            // 1. Cari via tabel kendaraan
            $k = $db->prepare("SELECT id, pelanggan_id FROM kendaraan WHERE no_plat = ?");
            $k->execute([$b['no_plat']]);
            $kendaraan = $k->fetch();

            if ($kendaraan) {
                $pelanggan_id = $kendaraan['pelanggan_id'];
                $kendaraan_id = $kendaraan['id'];
            } else {
                // 2. Jika tidak ada, buat user + pelanggan + kendaraan
                $uname = strtolower(str_replace(' ', '', $b['no_plat']));
                $upass = password_hash('pelanggan123', PASSWORD_DEFAULT);
                $db->prepare("INSERT INTO users (username, password, nama, role) VALUES (?, ?, ?, 'pelanggan')")->execute([$uname, $upass, $b['nama_pemesan']]);
                $user_id = $db->lastInsertId();

                $db->prepare("INSERT INTO pelanggan (user_id, nama_pelanggan, no_telepon) VALUES (?, ?, ?)")->execute([$user_id, $b['nama_pemesan'], $b['no_telepon']]);
                $pelanggan_id = $db->lastInsertId();

                $db->prepare("INSERT INTO kendaraan (pelanggan_id, no_plat, merk_kendaraan) VALUES (?, ?, ?)")->execute([$pelanggan_id, $b['no_plat'], $b['merk_kendaraan']]);
                $kendaraan_id = $db->lastInsertId();
            }

            // Buat Transaksi Servis
            $no_invoice = generateInvoice();
            $db->prepare("
                INSERT INTO transaksi_servis (no_invoice, pelanggan_id, kendaraan_id, mekanik_id, kasir_id, tgl_servis, keluhan, status)
                VALUES (?, ?, ?, ?, ?, CURDATE(), ?, 'antri')
            ")->execute([$no_invoice, $pelanggan_id, $kendaraan_id, $mekanik_id, $_SESSION['user_id'], $b['keluhan']]);
            $tx_id = $db->lastInsertId();

            // Update Booking status to selesai and link transaction
            $db->prepare("UPDATE booking SET status = 'selesai', transaksi_id = ? WHERE id = ?")->execute([$tx_id, $id]);

            logActivity('booking_to_transaksi', 'transaksi_servis', $tx_id, "Booking {$b['kode_booking']} diproses jadi transaksi");
            setFlash('success', "Kendaraan telah masuk antrian dengan invoice $no_invoice.");
            $db->commit();
            header('Location: ../transaksi/index.php');
            exit;
        }

        $db->commit();
        header('Location: index.php');
        exit;
    } catch (Exception $e) {
        $db->rollBack();
        setFlash('error', $e->getMessage());
    }
}

$pageTitle  = 'Konfirmasi Booking';
$activePage = 'booking';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Konfirmasi Booking</h2>
  <div class="topbar-breadcrumb"><a href="index.php">Booking</a> <span>/</span> Konfirmasi</div>
</div>

<div class="card" style="max-width:500px">
  <table class="table" style="margin-bottom:var(--sp-md)">
    <tr><td style="color:var(--muted);width:130px">Kode Booking</td><td><code class="font-mono text-xs"><?= e($b['kode_booking']) ?></code></td></tr>
    <tr><td style="color:var(--muted)">Waktu Reservasi</td><td><strong><?= tglIndo($b['tgl_booking']) ?> — <?= substr($b['jam_booking'], 0, 5) ?></strong></td></tr>
    <tr><td style="color:var(--muted)">Nama Pemesan</td><td><?= e($b['nama_pemesan']) ?> (<?= e($b['no_telepon']) ?>)</td></tr>
    <tr><td style="color:var(--muted)">Plat & Kendaraan</td><td><span class="badge badge-dibayar font-mono"><?= e($b['no_plat']) ?></span> <?= e($b['merk_kendaraan']) ?></td></tr>
    <tr><td style="color:var(--muted)">Keluhan/Request</td><td><?= nl2br(e($b['keluhan'])) ?></td></tr>
    <tr><td style="color:var(--muted)">Status Saat Ini</td><td><span class="badge badge-<?= $b['status'] ?>"><?= ucfirst($b['status']) ?></span></td></tr>
  </table>

  <form method="POST" action="">
    
    <?php if ($b['status'] === 'pending'): ?>
    <div class="form-group">
      <label>Catatan Admin (Opsional)</label>
      <input type="text" name="catatan_admin" class="form-control" placeholder="Misal: Harap datang tepat waktu">
    </div>
    <div style="display:flex;gap:var(--sp-sm)">
      <button type="submit" name="action" value="konfirmasi" class="btn btn-primary" style="flex:1;justify-content:center">Setujui Booking</button>
      <button type="submit" name="action" value="tolak" class="btn btn-danger" style="flex:1;justify-content:center" onclick="return confirm('Tolak booking ini?')">Tolak Booking</button>
    </div>
    
    <?php elseif ($b['status'] === 'dikonfirmasi'): ?>
    <div class="alert alert-success" style="margin-bottom:var(--sp-md)">
      Booking ini sudah disetujui. Jika pelanggan sudah datang, konversi ke Transaksi Servis (Antrian).
    </div>
    <div class="form-group">
      <label>Pilih Mekanik <span class="text-error">*</span></label>
      <select name="mekanik_id" class="form-control" required>
        <option value="">-- Pilih Mekanik --</option>
        <?php foreach ($mekanikList as $m): ?>
        <option value="<?= $m['id'] ?>"><?= e($m['nama']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="display:flex;gap:var(--sp-sm)">
      <button type="submit" name="action" value="proses" class="btn btn-primary w-full" style="justify-content:center">Jadikan Antrian Servis</button>
    </div>
    <?php endif; ?>

  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
