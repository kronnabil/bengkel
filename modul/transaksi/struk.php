<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin', 'kasir']);

$id = (int)($_GET['id'] ?? 0);
$db = getDB();

$stmt = $db->prepare("
    SELECT ts.*, p.nama_pelanggan, p.no_plat_kendaraan, p.no_telepon, u.nama as nama_mekanik, k.nama as nama_kasir
    FROM transaksi_servis ts
    JOIN pelanggan p ON p.id = ts.pelanggan_id
    LEFT JOIN users u ON u.id = ts.mekanik_id
    LEFT JOIN users k ON k.id = ts.kasir_id
    WHERE ts.id = ? AND ts.status = 'dibayar'
");
$stmt->execute([$id]);
$tx = $stmt->fetch();

if (!$tx) {
    die("Transaksi tidak valid atau belum dibayar.");
}

$detJasa = $db->prepare("SELECT dj.*, j.nama_jasa FROM detail_servis_jasa dj JOIN jasa_servis j ON j.id = dj.jasa_id WHERE dj.transaksi_id = ?");
$detJasa->execute([$id]);
$detJasa = $detJasa->fetchAll();

$detPart = $db->prepare("SELECT ds.*, s.nama_part FROM detail_servis_sparepart ds JOIN sparepart s ON s.id = ds.sparepart_id WHERE ds.transaksi_id = ?");
$detPart->execute([$id]);
$detPart = $detPart->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Struk Pembayaran <?= e($tx['no_invoice']) ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body style="background:var(--surface-soft);padding:var(--sp-xl)">

<div class="invoice-wrapper">
  <!-- Tombol Print -->
  <div class="no-print" style="text-align:right;margin-bottom:var(--sp-lg)">
    <button onclick="window.print()" class="btn btn-primary">Cetak Struk</button>
  </div>

  <div class="invoice-header">
    <div class="invoice-logo">
      <strong>KRON</strong>
      <div style="font-size:12px;letter-spacing:1px;text-transform:uppercase;color:var(--muted)">Bengkel & Servis</div>
      <div style="margin-top:8px;font-size:12px;color:var(--muted)">
        Jl. Otomotif Raya No. 1<br>
        Telp: (021) 1234567
      </div>
    </div>
    <div class="invoice-no">
      <strong><?= e($tx['no_invoice']) ?></strong>
      <div>Tanggal: <?= tglIndo($tx['tgl_servis']) ?></div>
      <div>Kasir: <?= e($tx['nama_kasir'] ?: '-') ?></div>
    </div>
  </div>

  <div style="display:flex;justify-content:space-between;margin-bottom:32px;font-size:14px">
    <div>
      <div style="color:var(--muted);font-size:11px;text-transform:uppercase;margin-bottom:4px">Pelanggan</div>
      <strong><?= e($tx['nama_pelanggan']) ?></strong><br>
      <?= e($tx['no_telepon']) ?>
    </div>
    <div style="text-align:right">
      <div style="color:var(--muted);font-size:11px;text-transform:uppercase;margin-bottom:4px">Kendaraan</div>
      <strong><?= e($tx['no_plat_kendaraan']) ?></strong><br>
      Mekanik: <?= e($tx['nama_mekanik']) ?>
    </div>
  </div>

  <table class="invoice-table">
    <thead>
      <tr>
        <th>Deskripsi Item</th>
        <th style="text-align:center">Qty</th>
        <th style="text-align:right">Harga Satuan</th>
        <th style="text-align:right">Subtotal</th>
      </tr>
    </thead>
    <tbody>
      <!-- Jasa -->
      <?php foreach ($detJasa as $dj): ?>
      <tr>
        <td>[Jasa] <?= e($dj['nama_jasa']) ?></td>
        <td style="text-align:center">1</td>
        <td style="text-align:right" class="font-mono"><?= rupiah($dj['subtotal']) ?></td>
        <td style="text-align:right" class="font-mono"><?= rupiah($dj['subtotal']) ?></td>
      </tr>
      <?php endforeach; ?>
      
      <!-- Sparepart -->
      <?php foreach ($detPart as $dp): ?>
      <tr>
        <td>[Part] <?= e($dp['nama_part']) ?></td>
        <td style="text-align:center"><?= $dp['jumlah'] ?></td>
        <td style="text-align:right" class="font-mono"><?= rupiah($dp['harga_satuan']) ?></td>
        <td style="text-align:right" class="font-mono"><?= rupiah($dp['subtotal']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="invoice-total">
    <div style="color:var(--muted);font-size:12px;text-transform:uppercase;letter-spacing:1px;margin-bottom:8px">Total Pembayaran</div>
    <div class="amount"><?= rupiah($tx['total_bayar']) ?></div>
    <div style="margin-top:4px;font-size:14px;color:var(--success);font-weight:500">LUNAS</div>
  </div>

  <div style="margin-top:64px;text-align:center;font-size:12px;color:var(--muted)">
    <p>Terima kasih atas kepercayaan Anda menservis kendaraan di bengkel kami.</p>
    <p>Mohon simpan struk ini sebagai bukti pembayaran yang sah.</p>
  </div>
</div>

<script>
  // Otomatis cetak saat halaman dibuka (opsional)
  // window.onload = function() { window.print(); }
</script>
</body>
</html>
