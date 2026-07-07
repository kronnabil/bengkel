<?php
// modul/pembelian/buat.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();
$suppliers  = $db->query("SELECT id, nama_supplier FROM supplier ORDER BY nama_supplier ASC")->fetchAll();
$partList   = $db->query("SELECT id, kode_part, nama_part, harga_beli, stok FROM sparepart ORDER BY nama_part ASC")->fetchAll();

$partOptions = '';
foreach ($partList as $p) {
    $partOptions .= "<option value='{$p['id']}' data-harga='{$p['harga_beli']}'>" . e($p['nama_part']) . " [{$p['kode_part']}] Stok: {$p['stok']}</option>";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier_id = (int)$_POST['supplier_id'] ?: null;
    $tgl_beli    = $_POST['tgl_beli'];
    $catatan     = trim($_POST['catatan']);
    $part_ids    = $_POST['part_id'] ?? [];
    $jumlah_arr  = $_POST['jumlah'] ?? [];
    $harga_arr   = $_POST['harga_satuan'] ?? [];

    if (empty($part_ids)) {
        setFlash('error', 'Minimal satu item sparepart harus ditambahkan.');
    } else {
        try {
            $db->beginTransaction();

            $no_po = generatePO();
            $totalBeli = 0;

            // Hitung total
            foreach ($part_ids as $i => $pid) {
                if (!$pid) continue;
                $qty   = (int)($jumlah_arr[$i] ?? 0);
                $harga = (float)str_replace(['.', ','], ['', '.'], $harga_arr[$i] ?? 0);
                $totalBeli += $qty * $harga;
            }

            // Insert header PO
            $db->prepare("
                INSERT INTO pembelian_stok (no_po, supplier_id, user_id, tgl_beli, total_beli, catatan, status)
                VALUES (?, ?, ?, ?, ?, ?, 'selesai')
            ")->execute([$no_po, $supplier_id, $_SESSION['user_id'], $tgl_beli, $totalBeli, $catatan]);
            $poId = (int)$db->lastInsertId();

            // Insert detail & update stok
            $stmtDet = $db->prepare("INSERT INTO detail_pembelian_stok (pembelian_id, sparepart_id, jumlah, harga_satuan, subtotal) VALUES (?,?,?,?,?)");
            $stmtMut = $db->prepare("INSERT INTO mutasi_stok (sparepart_id, tgl_mutasi, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan, referensi_id, referensi_tipe, user_id) VALUES (?,?,?,?,?,?,?,?,?,?)");

            foreach ($part_ids as $i => $pid) {
                if (!$pid) continue;
                $qty    = (int)($jumlah_arr[$i] ?? 0);
                $harga  = (float)str_replace(['.', ','], ['', '.'], $harga_arr[$i] ?? 0);
                if ($qty <= 0) continue;
                $subtotal = $qty * $harga;

                // Ambil stok sekarang
                $stokNow = (int)$db->query("SELECT stok FROM sparepart WHERE id = $pid")->fetchColumn();

                $stmtDet->execute([$poId, $pid, $qty, $harga, $subtotal]);

                // Mutasi stok
                $stmtMut->execute([$pid, $tgl_beli, 'masuk', $qty, $stokNow, $stokNow + $qty,
                    "Masuk: PO $no_po", $poId, 'pembelian_stok', $_SESSION['user_id']]);

                // Update stok sparepart
                $db->prepare("UPDATE sparepart SET stok = stok + ?, harga_beli = ? WHERE id = ?")
                   ->execute([$qty, $harga, $pid]);
            }

            $db->commit();
            logActivity('buat_po', 'pembelian_stok', $poId, "Buat PO: $no_po, Total: " . rupiah($totalBeli));
            setFlash('success', "Purchase Order $no_po berhasil dibuat. Stok sparepart telah diperbarui.");
            header('Location: index.php');
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            setFlash('error', 'Gagal: ' . $e->getMessage());
        }
    }
}

$pageTitle  = 'Buat Purchase Order';
$activePage = 'pembelian';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Buat Purchase Order</h2>
  <div class="topbar-breadcrumb"><a href="index.php">Pembelian</a> <span>/</span> Buat PO</div>
</div>

<form method="POST" action="">
  <div style="display:flex;gap:var(--sp-lg);flex-wrap:wrap;align-items:flex-start">

    <!-- Kiri: Header PO -->
    <div class="card" style="min-width:280px;flex:1">
      <h3 style="margin-bottom:var(--sp-md)">Informasi Pembelian</h3>

      <div class="form-group">
        <label>Supplier</label>
        <select name="supplier_id" class="form-control">
          <option value="">Tanpa Supplier</option>
          <?php foreach ($suppliers as $s): ?>
          <option value="<?= $s['id'] ?>"><?= e($s['nama_supplier']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label>Tanggal Beli <span class="text-error">*</span></label>
        <input type="date" name="tgl_beli" class="form-control" required value="<?= date('Y-m-d') ?>">
      </div>

      <div class="form-group">
        <label>Catatan</label>
        <textarea name="catatan" class="form-control" rows="2" placeholder="Keterangan tambahan..."></textarea>
      </div>

      <div class="card-dark" style="text-align:center;margin-top:var(--sp-md)">
        <div style="font-size:12px;color:var(--on-dark-soft);margin-bottom:6px">Total Pembelian</div>
        <div class="font-display" style="font-size:28px;color:var(--on-dark)" id="grand-total">Rp 0</div>
      </div>
    </div>

    <!-- Kanan: Detail Item -->
    <div class="card" style="flex:2;min-width:400px">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:var(--sp-md)">
        <h3 style="margin:0">Item Sparepart</h3>
        <button type="button" class="btn btn-primary btn-sm" onclick="addPartRow()">+ Tambah Item</button>
      </div>

      <div id="part-rows"></div>

      <div style="margin-top:var(--sp-md)">
        <button type="submit" class="btn btn-primary w-full" style="justify-content:center">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/></svg>
          Simpan & Update Stok
        </button>
      </div>
    </div>
  </div>
</form>

<script>
const partOptions = `<?= $partOptions ?>`;
let rowCount = 0;

function addPartRow() {
    rowCount++;
    const id = `row-${rowCount}`;
    const div = document.createElement('div');
    div.className = 'item-row';
    div.id = id;
    div.innerHTML = `
      <div class="form-row" style="margin-bottom:var(--sp-sm);align-items:flex-end">
        <div class="form-group" style="flex:3;margin-bottom:0">
          <label style="font-size:12px">Sparepart</label>
          <select name="part_id[]" class="form-control" onchange="updateSubtotal('${id}')">
            <option value="">Pilih Sparepart...</option>
            ${partOptions}
          </select>
        </div>
        <div class="form-group" style="flex:1;margin-bottom:0">
          <label style="font-size:12px">Qty</label>
          <input type="number" name="jumlah[]" class="form-control" min="1" value="1" id="qty-${id}" onchange="updateSubtotal('${id}')">
        </div>
        <div class="form-group" style="flex:2;margin-bottom:0">
          <label style="font-size:12px">Harga Beli/pcs</label>
          <input type="text" name="harga_satuan[]" class="form-control font-mono" id="harga-${id}" oninput="formatRupiah(this);updateSubtotal('${id}')">
        </div>
        <div class="form-group" style="flex:2;margin-bottom:0">
          <label style="font-size:12px">Subtotal</label>
          <input type="text" class="form-control font-mono" id="sub-${id}" readonly style="background:var(--surface-soft)" value="Rp 0">
        </div>
        <div>
          <button type="button" class="btn btn-danger btn-sm" onclick="document.getElementById('${id}').remove();calcGrandTotal()">✕</button>
        </div>
      </div>
    `;
    document.getElementById('part-rows').appendChild(div);
}

function updateSubtotal(rowId) {
    const sel = document.querySelector(`#${rowId} select`);
    const opt = sel.options[sel.selectedIndex];
    const harga = parseFloat(opt.dataset.harga || 0);
    const hargaInput = document.getElementById(`harga-${rowId}`);
    if (harga > 0 && !hargaInput.value) {
        hargaInput.value = harga.toLocaleString('id-ID');
    }
    const h = parseFloat(hargaInput.value.replace(/\./g, '') || 0);
    const q = parseInt(document.getElementById(`qty-${rowId}`).value || 0);
    const sub = h * q;
    document.getElementById(`sub-${rowId}`).value = 'Rp ' + sub.toLocaleString('id-ID');
    calcGrandTotal();
}

function calcGrandTotal() {
    let total = 0;
    document.querySelectorAll('[id^="sub-row-"]').forEach(el => {
        total += parseFloat(el.value.replace(/[^0-9]/g, '') || 0);
    });
    // Also check non-row-X format
    let allSubs = document.querySelectorAll('[id^="sub-"]');
    total = 0;
    allSubs.forEach(el => {
        total += parseFloat(el.value.replace(/[^0-9]/g, '') || 0);
    });
    document.getElementById('grand-total').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

// Add first row by default
addPartRow();
</script>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
