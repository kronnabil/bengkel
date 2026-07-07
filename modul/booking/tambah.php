<?php
// modul/booking/tambah.php
require_once __DIR__ . '/../../config/functions.php';
// Kasir & admin bisa buatkan, atau kedepannya fitur ini bisa di-bypass login untuk form publik

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama   = trim($_POST['nama_pemesan']);
    $telp   = trim($_POST['no_telepon']);
    $plat   = strtoupper(trim($_POST['no_plat']));
    $merk   = trim($_POST['merk_kendaraan']);
    $tgl    = $_POST['tgl_booking'];
    $jam    = $_POST['jam_booking'];
    $keluhan = trim($_POST['keluhan']);

    if (!$nama || !$plat || !$tgl || !$jam) {
        setFlash('error', 'Lengkapi kolom yang wajib diisi (*).');
    } else {
        try {
            $kode = generateBookingCode();
            $db->prepare("
                INSERT INTO booking (kode_booking, nama_pemesan, no_telepon, no_plat, merk_kendaraan, keluhan, tgl_booking, jam_booking)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([$kode, $nama, $telp, $plat, $merk, $keluhan, $tgl, $jam]);

            if (isLoggedIn() && in_array(currentUser()['role'], ['admin','kasir'])) {
                setFlash('success', "Booking baru dengan kode $kode berhasil ditambahkan.");
                header('Location: index.php');
            } else {
                setFlash('success', "Booking berhasil dikirim! Tunjukkan kode $kode ke kasir.");
                header('Location: ' . BASE_URL . '/auth/login.php');
            }
            exit;
        } catch (PDOException $e) {
            setFlash('error', 'Gagal: ' . $e->getMessage());
        }
    }
}

$pageTitle  = 'Buat Booking Servis';
$activePage = 'booking';

// Jika public (nanti), header ini bisa di-bypass. Sementara pakai template yg ada.
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Buat Booking Servis</h2>
  <div class="topbar-breadcrumb"><a href="index.php">Booking</a> <span>/</span> Buat</div>
</div>

<div class="card" style="max-width:600px">
  <form method="POST" action="">
    <h3 style="margin-bottom:var(--sp-md)">Data Pemesan</h3>
    <div class="form-row">
      <div class="form-group" style="flex:2">
        <label>Nama Lengkap <span class="text-error">*</span></label>
        <input type="text" name="nama_pemesan" class="form-control" required autofocus>
      </div>
      <div class="form-group">
        <label>No Telepon (WA)</label>
        <input type="text" name="no_telepon" class="form-control">
      </div>
    </div>

    <h3 style="margin:var(--sp-xl) 0 var(--sp-md)">Kendaraan & Jadwal</h3>
    <div class="form-row">
      <div class="form-group">
        <label>No Plat Kendaraan <span class="text-error">*</span></label>
        <input type="text" name="no_plat" class="form-control" required style="text-transform:uppercase" placeholder="B 1234 ABC">
      </div>
      <div class="form-group">
        <label>Merk Kendaraan</label>
        <input type="text" name="merk_kendaraan" class="form-control" placeholder="Honda Vario">
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Tanggal Booking <span class="text-error">*</span></label>
        <input type="date" name="tgl_booking" class="form-control" required min="<?= date('Y-m-d') ?>">
      </div>
      <div class="form-group">
        <label>Jam Servis <span class="text-error">*</span></label>
        <input type="time" name="jam_booking" class="form-control" required>
      </div>
    </div>

    <div class="form-group">
      <label>Keluhan / Request Servis</label>
      <textarea name="keluhan" class="form-control" rows="3"></textarea>
    </div>

    <div style="margin-top:var(--sp-xl);display:flex;gap:var(--sp-sm)">
      <button type="submit" class="btn btn-primary">Simpan Booking</button>
      <a href="index.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
