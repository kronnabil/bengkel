<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin', 'kasir']);

$id = (int)($_GET['id'] ?? 0);
$db = getDB();

$stmt = $db->prepare("
    SELECT ts.*, p.nama_pelanggan, p.no_plat_kendaraan, u.nama as nama_mekanik
    FROM transaksi_servis ts
    JOIN pelanggan p ON p.id = ts.pelanggan_id
    LEFT JOIN users u ON u.id = ts.mekanik_id
    WHERE ts.id = ?
");
$stmt->execute([$id]);
$tx = $stmt->fetch();

if (!$tx || $tx['status'] !== 'selesai') {
    setFlash('error', 'Transaksi tidak valid atau belum selesai dikerjakan mekanik.');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $uang = (float)str_replace(['Rp ', '.'], '', $_POST['uang_bayar']);
        $total = (float)$tx['total_bayar'];

        if ($uang < $total) {
            setFlash('error', 'Uang pembayaran kurang dari total tagihan.');
        } else {
            // Update status & TRIGGER akan jalan otomatis untuk kurangi stok
            $db->prepare("UPDATE transaksi_servis SET status = 'dibayar', kasir_id = ? WHERE id = ?")->execute([$_SESSION['user_id'], $id]);
            
            setFlash('success', 'Pembayaran berhasil. Transaksi selesai.');
            header("Location: index.php"); // Atau ke halaman struk
            exit;
        }
    } catch (PDOException $e) {
        setFlash('error', 'Gagal: ' . $e->getMessage());
    }
}

$detJasa = $db->prepare("SELECT dj.*, j.nama_jasa FROM detail_servis_jasa dj JOIN jasa_servis j ON j.id = dj.jasa_id WHERE dj.transaksi_id = ?");
$detJasa->execute([$id]);
$detJasa = $detJasa->fetchAll();

$detPart = $db->prepare("SELECT ds.*, s.nama_part FROM detail_servis_sparepart ds JOIN sparepart s ON s.id = ds.sparepart_id WHERE ds.transaksi_id = ?");
$detPart->execute([$id]);
$detPart = $detPart->fetchAll();

$pageTitle  = 'Pembayaran';
$activePage = 'transaksi';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Pembayaran Servis</h2>
  <div class="topbar-breadcrumb">
    <a href="index.php">Transaksi Servis</a> <span>/</span> Bayar
  </div>
</div>

<div style="display:flex;gap:var(--sp-lg);flex-wrap:wrap;align-items:flex-start">
  <!-- Kiri: Struk View -->
  <div class="card" style="flex:1;min-width:300px">
    <div style="text-align:center;margin-bottom:var(--sp-lg)">
      <h3 style="margin-bottom:4px">KRON Bengkel</h3>
      <p class="text-sm text-muted">Invoice: <?= e($tx['no_invoice']) ?></p>
    </div>

    <table style="width:100%;font-size:14px;margin-bottom:var(--sp-lg)">
      <tr><td style="color:var(--muted);width:80px">Pelanggan</td><td>: <?= e($tx['nama_pelanggan']) ?> (<?= e($tx['no_plat_kendaraan']) ?>)</td></tr>
      <tr><td style="color:var(--muted)">Mekanik</td><td>: <?= e($tx['nama_mekanik']) ?></td></tr>
      <tr><td style="color:var(--muted)">Tanggal</td><td>: <?= tglIndo($tx['tgl_servis']) ?></td></tr>
    </table>

    <table class="table" style="font-size:13px">
      <thead><tr><th>Item</th><th style="text-align:right">Subtotal</th></tr></thead>
      <tbody>
        <?php foreach ($detJasa as $dj): ?>
        <tr><td><?= e($dj['nama_jasa']) ?></td><td style="text-align:right" class="font-mono"><?= rupiah($dj['subtotal']) ?></td></tr>
        <?php endforeach; ?>
        <?php foreach ($detPart as $dp): ?>
        <tr><td><?= e($dp['nama_part']) ?> x<?= $dp['jumlah'] ?></td><td style="text-align:right" class="font-mono"><?= rupiah($dp['subtotal']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div style="margin-top:var(--sp-md);padding-top:var(--sp-sm);border-top:2px solid var(--ink);display:flex;justify-content:space-between">
      <strong>Total Tagihan</strong>
      <strong class="font-mono" style="font-size:20px"><?= rupiah($tx['total_bayar']) ?></strong>
    </div>
  </div>

  <!-- Kanan: Form Bayar -->
  <div class="card" style="flex:1;min-width:300px">
    <h3>Proses Pembayaran</h3>
    <form method="POST" action="" style="margin-top:var(--sp-md)">
      
      <div class="form-group">
        <label>Uang Pembayaran dari Pelanggan <span class="text-error">*</span></label>
        <div class="input-group">
          <span class="input-group-icon" style="font-weight:600;font-size:16px;top:14px">Rp</span>
          <input type="text" name="uang_bayar" id="uang_bayar" class="form-control font-display" 
                 oninput="formatRupiah(this);calcKembalian()" required autofocus 
                 style="font-size:24px;height:auto;padding:12px 14px 12px 40px;color:var(--primary)">
        </div>
      </div>

      <div class="form-group" style="margin-top:var(--sp-xl)">
        <label>Uang Kembali</label>
        <div class="font-display" id="uang_kembali" style="font-size:36px;color:var(--ink)">Rp 0</div>
      </div>

      <input type="hidden" id="total_tagihan" value="<?= $tx['total_bayar'] ?>">

      <div style="margin-top:var(--sp-xl);text-align:right">
        <button type="submit" class="btn btn-primary btn-lg w-full" style="justify-content:center" onclick="return confirm('Selesaikan transaksi? Stok part akan otomatis dikurangi.')">Selesaikan Pembayaran</button>
      </div>
    </form>

    <script>
    function calcKembalian() {
      const tagihan = parseInt(document.getElementById('total_tagihan').value) || 0;
      const bayarInput = document.getElementById('uang_bayar').value;
      const bayar = parseInt(bayarInput.replace(/\D/g, '')) || 0;
      
      const kembali = bayar - tagihan;
      const el = document.getElementById('uang_kembali');
      
      if (kembali >= 0) {
        el.textContent = 'Rp ' + kembali.toLocaleString('id-ID');
        el.style.color = 'var(--success)';
      } else {
        el.textContent = 'Kurang Rp ' + Math.abs(kembali).toLocaleString('id-ID');
        el.style.color = 'var(--error)';
      }
    }
    </script>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
