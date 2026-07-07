<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole(['admin', 'kasir', 'mekanik']);

$id = (int)($_GET['id'] ?? 0);
$db = getDB();

$stmt = $db->prepare("
    SELECT ts.*, p.nama_pelanggan, ken.no_plat as no_plat_kendaraan, ken.merk_kendaraan, u.nama as nama_mekanik
    FROM transaksi_servis ts
    JOIN pelanggan p ON p.id = ts.pelanggan_id
    LEFT JOIN kendaraan ken ON ken.id = ts.kendaraan_id
    LEFT JOIN users u ON u.id = ts.mekanik_id
    WHERE ts.id = ?
");
$stmt->execute([$id]);
$tx = $stmt->fetch();

if (!$tx) {
    setFlash('error', 'Transaksi tidak ditemukan.');
    header('Location: ' . BASE_URL . '/modul/dashboard/index.php');
    exit;
}

$isMekanik = currentUser()['role'] === 'mekanik';
if ($isMekanik && $tx['mekanik_id'] != currentUser()['id']) {
    setFlash('error', 'Anda tidak berhak mengakses transaksi ini.');
    header('Location: antrian.php');
    exit;
}

// Update Status (Mekanik bisa set ke 'proses' / 'selesai')
if (isset($_GET['action']) && $_GET['action'] === 'status' && $isMekanik) {
    $newStatus = $_GET['status'];
    if (in_array($newStatus, ['proses', 'selesai'])) {
        $db->prepare("UPDATE transaksi_servis SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
        setFlash('success', "Status berhasil diubah menjadi: $newStatus");
    }
    header("Location: proses.php?id=$id");
    exit;
}

// Proses Penambahan Jasa & Sparepart
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db->beginTransaction();

        $catatan = trim($_POST['catatan_mekanik'] ?? '');
        $db->prepare("UPDATE transaksi_servis SET catatan_mekanik = ? WHERE id = ?")->execute([$catatan, $id]);

        $totalJasa = 0;
        $totalPart = 0;

        // Clear existing details first
        $db->prepare("DELETE FROM detail_servis_jasa WHERE transaksi_id = ?")->execute([$id]);
        $db->prepare("DELETE FROM detail_servis_sparepart WHERE transaksi_id = ?")->execute([$id]);

        // Insert Jasa
        if (!empty($_POST['jasa_id'])) {
            $stmtJasa = $db->prepare("INSERT INTO detail_servis_jasa (transaksi_id, jasa_id, subtotal) VALUES (?, ?, ?)");
            foreach ($_POST['jasa_id'] as $jasa_id) {
                if (!$jasa_id) continue;
                // Get biaya
                $b = $db->prepare("SELECT biaya FROM jasa_servis WHERE id = ?");
                $b->execute([$jasa_id]);
                $biaya = $b->fetchColumn();
                if ($biaya !== false) {
                    $stmtJasa->execute([$id, $jasa_id, $biaya]);
                    $totalJasa += $biaya;
                }
            }
        }

        // Insert Sparepart
        if (!empty($_POST['part_id'])) {
            $stmtPart = $db->prepare("INSERT INTO detail_servis_sparepart (transaksi_id, sparepart_id, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
            foreach ($_POST['part_id'] as $i => $part_id) {
                if (!$part_id) continue;
                $qty = (int)$_POST['part_qty'][$i];
                if ($qty <= 0) continue;
                
                // Get harga & cek stok
                $p = $db->prepare("SELECT harga_jual, stok, nama_part FROM sparepart WHERE id = ?");
                $p->execute([$part_id]);
                $partData = $p->fetch();
                
                if ($partData) {
                    if ($partData['stok'] < $qty) {
                        throw new Exception("Stok {$partData['nama_part']} tidak mencukupi. (Sisa: {$partData['stok']})");
                    }
                    $subtotal = $partData['harga_jual'] * $qty;
                    $stmtPart->execute([$id, $part_id, $qty, $partData['harga_jual'], $subtotal]);
                    $totalPart += $subtotal;
                }
            }
        }

        // Update Total
        $totalBayar = $totalJasa + $totalPart;
        $db->prepare("UPDATE transaksi_servis SET total_bayar = ? WHERE id = ?")->execute([$totalBayar, $id]);

        $db->commit();
        setFlash('success', 'Rincian servis berhasil disimpan.');
        header("Location: proses.php?id=$id");
        exit;
    } catch (Exception $e) {
        $db->rollBack();
        setFlash('error', $e->getMessage());
    }
}

// Fetch Master Options
$jasaList = $db->query("SELECT id, nama_jasa, biaya FROM jasa_servis ORDER BY nama_jasa")->fetchAll();
$partList = $db->query("SELECT id, nama_part, harga_jual, stok FROM sparepart WHERE stok > 0 ORDER BY nama_part")->fetchAll();

// Construct Options HTML for JS
$jasaOptions = '';
foreach ($jasaList as $j) $jasaOptions .= "<option value='{$j['id']}' data-biaya='{$j['biaya']}'>" . e($j['nama_jasa']) . "</option>";

$partOptions = '';
foreach ($partList as $p) $partOptions .= "<option value='{$p['id']}' data-harga='{$p['harga_jual']}'>" . e($p['nama_part']) . " (Stok: {$p['stok']})</option>";

// Fetch existing details
$detJasa = $db->prepare("SELECT dj.*, j.nama_jasa, j.biaya FROM detail_servis_jasa dj JOIN jasa_servis j ON j.id = dj.jasa_id WHERE dj.transaksi_id = ?");
$detJasa->execute([$id]);
$detJasa = $detJasa->fetchAll();

$detPart = $db->prepare("SELECT ds.*, s.nama_part, s.harga_jual FROM detail_servis_sparepart ds JOIN sparepart s ON s.id = ds.sparepart_id WHERE ds.transaksi_id = ?");
$detPart->execute([$id]);
$detPart = $detPart->fetchAll();

$pageTitle  = 'Proses Servis';
$activePage = $isMekanik ? 'antrian' : 'transaksi';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Proses Servis</h2>
  <div class="topbar-breadcrumb">
    <a href="<?= $isMekanik ? 'antrian.php' : 'index.php' ?>">Kembali</a> <span>/</span> Proses
  </div>
</div>

<div style="display:flex;gap:var(--sp-lg);flex-wrap:wrap">
  <!-- Kiri: Info Transaksi -->
  <div style="flex:1;min-width:300px;display:flex;flex-direction:column;gap:var(--sp-md)">
    <div class="card">
      <div class="card-header" style="margin-bottom:var(--sp-sm)">
        <h4 style="margin:0">Informasi Kendaraan</h4>
        <span class="badge badge-<?= $tx['status'] ?>"><?= ucfirst($tx['status']) ?></span>
      </div>
      <table class="table">
        <tr><td style="color:var(--muted);width:120px">No Invoice</td><td><code class="font-mono text-xs"><?= e($tx['no_invoice']) ?></code></td></tr>
        <tr><td style="color:var(--muted)">Pelanggan</td><td><strong><?= e($tx['nama_pelanggan']) ?></strong></td></tr>
        <tr><td style="color:var(--muted)">No Plat</td><td><span class="badge badge-dibayar font-mono"><?= e($tx['no_plat_kendaraan']) ?></span></td></tr>
        <tr><td style="color:var(--muted)">Kendaraan</td><td><?= e($tx['merk_kendaraan'] ?: '-') ?></td></tr>
        <tr><td style="color:var(--muted)">Keluhan</td><td><?= nl2br(e($tx['keluhan'])) ?></td></tr>
      </table>

      <?php if ($isMekanik && in_array($tx['status'], ['antri','proses'])): ?>
      <div style="margin-top:var(--sp-md);display:flex;gap:var(--sp-sm)">
        <?php if ($tx['status'] === 'antri'): ?>
          <a href="?id=<?= $id ?>&action=status&status=proses" class="btn btn-primary w-full" style="justify-content:center">Mulai Kerjakan</a>
        <?php elseif ($tx['status'] === 'proses'): ?>
          <a href="?id=<?= $id ?>&action=status&status=selesai" class="btn btn-success w-full" style="justify-content:center;background:var(--success);color:white">Tandai Selesai</a>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Total Bayar -->
    <div class="card-dark" style="text-align:center">
      <div class="text-sm" style="color:var(--on-dark-soft);margin-bottom:8px">Total Estimasi Biaya</div>
      <div class="font-display" style="font-size:36px;letter-spacing:-1px;color:var(--on-dark)" id="total-display">
        <?= rupiah($tx['total_bayar']) ?>
      </div>
    </div>
  </div>

  <!-- Kanan: Form Input (Hanya jika status proses/antri) -->
  <div style="flex:2;min-width:400px">
    <div class="card">
      <h3 style="margin-bottom:var(--sp-md)">Rincian Servis</h3>
      
      <?php if ($tx['status'] === 'selesai' || $tx['status'] === 'dibayar'): ?>
        <!-- View Only Mode -->
        <table class="table" style="margin-bottom:var(--sp-md)">
          <thead><tr><th>Item</th><th>Qty</th><th style="text-align:right">Subtotal</th></tr></thead>
          <tbody>
            <?php foreach ($detJasa as $dj): ?>
            <tr><td>[Jasa] <?= e($dj['nama_jasa']) ?></td><td>1</td><td style="text-align:right" class="font-mono"><?= rupiah($dj['subtotal']) ?></td></tr>
            <?php endforeach; ?>
            <?php foreach ($detPart as $dp): ?>
            <tr><td>[Part] <?= e($dp['nama_part']) ?> @ <?= rupiah($dp['harga_satuan']) ?></td><td><?= $dp['jumlah'] ?></td><td style="text-align:right" class="font-mono"><?= rupiah($dp['subtotal']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <div class="form-group">
          <label>Catatan Mekanik</label>
          <div style="padding:12px;background:var(--surface-soft);border-radius:var(--r-md);font-size:14px"><?= nl2br(e($tx['catatan_mekanik'] ?: '-')) ?></div>
        </div>

      <?php else: ?>
        <!-- Edit Mode -->
        <form method="POST" action="">
          <div class="form-group">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
              <label style="margin:0">Jasa Servis</label>
              <button type="button" class="btn btn-ghost btn-sm" onclick="addJasaRow()">+ Tambah Jasa</button>
            </div>
            <div id="jasa-rows">
              <?php foreach ($detJasa as $i => $dj): ?>
              <div class="item-row" id="jasa-row-init-<?= $i ?>">
                <div class="form-row" style="margin-bottom:var(--sp-sm)">
                  <div class="form-group" style="flex:2;margin-bottom:0">
                    <select name="jasa_id[]" class="form-control" required onchange="updateJasaSubtotal('init-<?= $i ?>')">
                      <?php foreach ($jasaList as $j): ?>
                      <option value="<?= $j['id'] ?>" data-biaya="<?= $j['biaya'] ?>" <?= $j['id'] == $dj['jasa_id'] ? 'selected' : '' ?>><?= e($j['nama_jasa']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group" style="flex:1;margin-bottom:0">
                    <input type="text" class="form-control font-mono" id="jasa-biaya-init-<?= $i ?>" value="<?= rupiah($dj['subtotal']) ?>" readonly style="background:var(--surface-soft)">
                  </div>
                  <div style="display:flex;align-items:flex-end">
                    <button type="button" class="btn btn-danger btn-sm" onclick="removeRow('jasa-row-init-<?= $i ?>')">X</button>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="form-group" style="margin-top:var(--sp-xl)">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
              <label style="margin:0">Sparepart</label>
              <button type="button" class="btn btn-ghost btn-sm" onclick="addPartRow()">+ Tambah Part</button>
            </div>
            <div id="part-rows">
              <?php foreach ($detPart as $i => $dp): ?>
              <div class="item-row" id="part-row-init-<?= $i ?>">
                <div class="form-row" style="margin-bottom:var(--sp-sm)">
                  <div class="form-group" style="flex:2;margin-bottom:0">
                    <select name="part_id[]" class="form-control" required onchange="updatePartSubtotal('init-<?= $i ?>')">
                      <?php foreach ($partList as $p): ?>
                      <option value="<?= $p['id'] ?>" data-harga="<?= $p['harga_jual'] ?>" <?= $p['id'] == $dp['sparepart_id'] ? 'selected' : '' ?>><?= e($p['nama_part']) ?></option>
                      <?php endforeach; ?>
                      <!-- if selected part is now out of stock -->
                      <?php if(!array_search($dp['sparepart_id'], array_column($partList, 'id'))): ?>
                      <option value="<?= $dp['sparepart_id'] ?>" data-harga="<?= $dp['harga_satuan'] ?>" selected><?= e($dp['nama_part']) ?> (Stok habis/terbatas)</option>
                      <?php endif; ?>
                    </select>
                  </div>
                  <div class="form-group" style="flex:1;margin-bottom:0">
                    <input type="number" name="part_qty[]" class="form-control" id="part-qty-init-<?= $i ?>" value="<?= $dp['jumlah'] ?>" min="1" required onchange="updatePartSubtotal('init-<?= $i ?>')">
                  </div>
                  <div class="form-group" style="flex:1;margin-bottom:0">
                    <input type="text" class="form-control font-mono" id="part-sub-init-<?= $i ?>" value="<?= rupiah($dp['subtotal']) ?>" readonly style="background:var(--surface-soft)">
                  </div>
                  <div style="display:flex;align-items:flex-end">
                    <button type="button" class="btn btn-danger btn-sm" onclick="removeRow('part-row-init-<?= $i ?>')">X</button>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="form-group" style="margin-top:var(--sp-xl)">
            <label>Catatan Mekanik</label>
            <textarea name="catatan_mekanik" class="form-control" placeholder="Catatan servis..."><?= e($tx['catatan_mekanik']) ?></textarea>
          </div>

          <input type="hidden" id="total-hidden" name="total_bayar" value="<?= $tx['total_bayar'] ?>">
          
          <div style="margin-top:var(--sp-xl);text-align:right">
            <button type="submit" class="btn btn-primary">Simpan Rincian</button>
          </div>
        </form>

        <script>
        window.jasaOptions = `<?= $jasaOptions ?>`;
        window.partOptions = `<?= $partOptions ?>`;
        </script>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
