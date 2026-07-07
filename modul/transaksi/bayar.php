<?php
// modul/transaksi/bayar.php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin', 'kasir']);

$id = (int)($_GET['id'] ?? 0);
$db = getDB();

$stmt = $db->prepare("
    SELECT ts.*, p.nama_pelanggan, ken.no_plat as no_plat_kendaraan, u.nama as nama_mekanik
    FROM transaksi_servis ts
    JOIN pelanggan p ON p.id = ts.pelanggan_id
    LEFT JOIN kendaraan ken ON ken.id = ts.kendaraan_id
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

$detJasa = $db->prepare("SELECT dj.*, j.nama_jasa FROM detail_servis_jasa dj JOIN jasa_servis j ON j.id = dj.jasa_id WHERE dj.transaksi_id = ?");
$detJasa->execute([$id]);
$detJasa = $detJasa->fetchAll();

$detPart = $db->prepare("SELECT ds.*, s.nama_part FROM detail_servis_sparepart ds JOIN sparepart s ON s.id = ds.sparepart_id WHERE ds.transaksi_id = ?");
$detPart->execute([$id]);
$detPart = $detPart->fetchAll();

$totalJasa = array_sum(array_column($detJasa, 'subtotal'));
$totalPart = array_sum(array_column($detPart, 'subtotal'));
$subtotal = $totalJasa + $totalPart;
$pajakPersen = (float)getSetting('pajak_persen', '0');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $uang = (float)str_replace(['Rp ', '.'], '', $_POST['uang_bayar']);
        $diskon = (float)str_replace(['Rp ', '.'], '', $_POST['diskon'] ?? '0');
        
        $setelahDiskon = $subtotal - $diskon;
        $pajak = $setelahDiskon * ($pajakPersen / 100);
        $totalAkhir = $setelahDiskon + $pajak;

        if ($uang < $totalAkhir) {
            setFlash('error', 'Uang pembayaran kurang dari total tagihan.');
        } else {
            $db->beginTransaction();
            // Update transaksi
            $db->prepare("UPDATE transaksi_servis SET status = 'dibayar', kasir_id = ?, diskon = ?, pajak = ?, total_bayar = ? WHERE id = ?")
               ->execute([$_SESSION['user_id'], $diskon, $pajak, $totalAkhir, $id]);
            
            // Catat ke kas_operasional (Pemasukan Servis)
            $db->prepare("INSERT INTO kas_operasional (tgl_kas, jenis, kategori, keterangan, nominal, user_id) VALUES (CURDATE(), 'masuk', 'Pendapatan Servis', ?, ?, ?)")
               ->execute(["Invoice {$tx['no_invoice']}", $totalAkhir, $_SESSION['user_id']]);
            
            // Catat komisi mekanik
            if ($tx['mekanik_id']) {
                catatKomisi($id, $tx['mekanik_id'], $totalJasa);
            }

            $db->commit();
            logActivity('pembayaran', 'transaksi_servis', $id, "Pembayaran Invoice {$tx['no_invoice']} lunas");
            setFlash('success', 'Pembayaran berhasil. Transaksi selesai.');
            header("Location: struk.php?id=$id"); 
            exit;
        }
    } catch (PDOException $e) {
        if ($db->inTransaction()) $db->rollBack();
        setFlash('error', 'Gagal: ' . $e->getMessage());
    }
}

$pageTitle  = 'Pembayaran';
$activePage = 'transaksi';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Pembayaran Servis</h2>
  <div class="topbar-breadcrumb"><a href="index.php">Transaksi Servis</a> <span>/</span> Bayar</div>
</div>

<div style="display:flex;gap:var(--sp-lg);flex-wrap:wrap;align-items:flex-start">
  <!-- Kiri: Struk View -->
  <div class="card" style="flex:1;min-width:300px">
    <div style="text-align:center;margin-bottom:var(--sp-lg)">
      <h3 style="margin-bottom:4px"><?= e(getSetting('nama_bengkel', 'KRON Bengkel')) ?></h3>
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
      <tbody style="border-top:1px solid var(--border)">
        <tr>
          <td style="text-align:right">Subtotal</td>
          <td style="text-align:right" class="font-mono"><?= rupiah($subtotal) ?></td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- Kanan: Form Bayar -->
  <div class="card" style="flex:1;min-width:300px">
    <h3>Proses Pembayaran</h3>
    <form method="POST" action="" style="margin-top:var(--sp-md)">
      
      <div class="form-group">
        <label>Diskon (Rp)</label>
        <div class="input-group">
          <span class="input-group-icon" style="font-weight:600;font-size:16px;top:10px">Rp</span>
          <input type="text" name="diskon" id="diskon" class="form-control font-display" 
                 oninput="formatRupiah(this);calcTagihan()" style="padding-left:40px" value="0">
        </div>
      </div>

      <div class="form-group" style="margin-bottom:4px">
        <label style="display:flex;justify-content:space-between">
          <span>Pajak (<?= $pajakPersen ?>%)</span>
          <span id="label_pajak" class="font-mono">Rp 0</span>
        </label>
      </div>

      <div class="form-group">
        <label style="display:flex;justify-content:space-between;font-size:16px;font-weight:600">
          <span>Total Tagihan Akhir</span>
          <span id="label_total" class="font-mono" style="color:var(--primary)">Rp 0</span>
        </label>
      </div>

      <hr style="border:0;border-top:1px dashed var(--border);margin:var(--sp-lg) 0">

      <div class="form-group">
        <label>Uang Bayar dari Pelanggan <span class="text-error">*</span></label>
        <div class="input-group">
          <span class="input-group-icon" style="font-weight:600;font-size:16px;top:14px">Rp</span>
          <input type="text" name="uang_bayar" id="uang_bayar" class="form-control font-display" 
                 oninput="formatRupiah(this);calcTagihan()" required autofocus 
                 style="font-size:24px;height:auto;padding:12px 14px 12px 40px;color:var(--primary)">
        </div>
      </div>

      <div class="form-group" style="margin-top:var(--sp-xl)">
        <label>Uang Kembali</label>
        <div class="font-display" id="uang_kembali" style="font-size:36px;color:var(--ink)">Rp 0</div>
      </div>

      <input type="hidden" id="subtotal" value="<?= $subtotal ?>">
      <input type="hidden" id="pajak_persen" value="<?= $pajakPersen ?>">

      <div style="margin-top:var(--sp-xl);text-align:right">
        <button type="submit" class="btn btn-primary btn-lg w-full" style="justify-content:center">Selesaikan & Cetak Struk</button>
      </div>
    </form>

    <script>
    function calcTagihan() {
      const sub = parseFloat(document.getElementById('subtotal').value) || 0;
      const persen = parseFloat(document.getElementById('pajak_persen').value) || 0;
      const discInput = document.getElementById('diskon').value;
      const disc = parseFloat(discInput.replace(/\D/g, '')) || 0;
      
      const setelahDisc = sub - disc;
      const pajak = (setelahDisc * (persen / 100));
      const total = setelahDisc + pajak;

      document.getElementById('label_pajak').textContent = 'Rp ' + Math.round(pajak).toLocaleString('id-ID');
      document.getElementById('label_total').textContent = 'Rp ' + Math.round(total).toLocaleString('id-ID');

      const bayarInput = document.getElementById('uang_bayar').value;
      const bayar = parseFloat(bayarInput.replace(/\D/g, '')) || 0;
      
      const kembali = bayar - total;
      const el = document.getElementById('uang_kembali');
      
      if (kembali >= 0) {
        el.textContent = 'Rp ' + Math.round(kembali).toLocaleString('id-ID');
        el.style.color = 'var(--success)';
      } else {
        el.textContent = 'Kurang Rp ' + Math.round(Math.abs(kembali)).toLocaleString('id-ID');
        el.style.color = 'var(--error)';
      }
    }
    // Initialize
    calcTagihan();
    </script>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
