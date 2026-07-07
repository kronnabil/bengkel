<?php
// modul/transaksi/struk.php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin', 'kasir']);

$id = (int)($_GET['id'] ?? 0);
$db = getDB();

$stmt = $db->prepare("
    SELECT ts.*, p.nama_pelanggan, ken.no_plat as no_plat_kendaraan, p.no_telepon, u.nama as nama_mekanik, k.nama as nama_kasir
    FROM transaksi_servis ts
    JOIN pelanggan p ON p.id = ts.pelanggan_id
    LEFT JOIN kendaraan ken ON ken.id = ts.kendaraan_id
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

$totalJasa = array_sum(array_column($detJasa, 'subtotal'));
$totalPart = array_sum(array_column($detPart, 'subtotal'));
$subtotal = $totalJasa + $totalPart;

$bengkelNama   = getSetting('nama_bengkel', 'KRON Bengkel');
$bengkelAlamat = getSetting('alamat_bengkel', 'Jl. Otomotif Raya No. 1');
$bengkelTelp   = getSetting('telp_bengkel', '(021) 1234567');
$strukHeader   = getSetting('struk_header', 'Bengkel & Servis Profesional');
$strukFooter   = getSetting('struk_footer', 'Terima kasih atas kunjungan Anda. Garansi servis 1 minggu.');
$bengkelLogo   = getSetting('logo_bengkel', '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Struk <?= e($tx['no_invoice']) ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body style="background:var(--surface-soft);padding:var(--sp-xl)">

<div class="invoice-wrapper">
  <div class="no-print" style="text-align:right;margin-bottom:var(--sp-lg)">
    <button onclick="window.print()" class="btn btn-primary">Cetak Struk</button>
  </div>

  <div class="invoice-header">
    <div class="invoice-logo">
      <?php if ($bengkelLogo): ?>
      <img src="<?= BASE_URL . '/' . e($bengkelLogo) ?>" alt="Logo" style="max-height:40px;margin-bottom:8px;display:block">
      <?php endif; ?>
      <strong><?= e($bengkelNama) ?></strong>
      <div style="font-size:12px;letter-spacing:1px;text-transform:uppercase;color:var(--muted)"><?= e($strukHeader) ?></div>
      <div style="margin-top:8px;font-size:12px;color:var(--muted)">
        <?= nl2br(e($bengkelAlamat)) ?><br>
        Telp: <?= e($bengkelTelp) ?>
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
      <?php foreach ($detJasa as $dj): ?>
      <tr>
        <td>[Jasa] <?= e($dj['nama_jasa']) ?></td>
        <td style="text-align:center">1</td>
        <td style="text-align:right" class="font-mono"><?= rupiah($dj['subtotal']) ?></td>
        <td style="text-align:right" class="font-mono"><?= rupiah($dj['subtotal']) ?></td>
      </tr>
      <?php endforeach; ?>
      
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

  <!-- Kalkulasi Total -->
  <div style="margin-top:24px;border-top:1px solid var(--border);padding-top:16px;width:300px;margin-left:auto">
    <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:14px">
      <span>Subtotal</span>
      <span class="font-mono"><?= rupiah($subtotal) ?></span>
    </div>
    <?php if ($tx['diskon'] > 0): ?>
    <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:14px;color:var(--error)">
      <span>Diskon</span>
      <span class="font-mono">- <?= rupiah($tx['diskon']) ?></span>
    </div>
    <?php endif; ?>
    <?php if ($tx['pajak'] > 0): ?>
    <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:14px">
      <span>Pajak (Tax)</span>
      <span class="font-mono"><?= rupiah($tx['pajak']) ?></span>
    </div>
    <?php endif; ?>
  </div>

  <div class="invoice-total" style="margin-top:16px">
    <div style="color:var(--muted);font-size:12px;text-transform:uppercase;letter-spacing:1px;margin-bottom:8px">Total Pembayaran</div>
    <div class="amount"><?= rupiah($tx['total_bayar']) ?></div>
    <div style="margin-top:4px;font-size:14px;color:var(--success);font-weight:500">LUNAS</div>
  </div>

  <div style="margin-top:64px;text-align:center;font-size:12px;color:var(--muted)">
    <?= nl2br(e($strukFooter)) ?>
  </div>
</div>

<script>
  // Otomatis cetak
  window.onload = function() { window.print(); }
</script>
</body>
</html>
