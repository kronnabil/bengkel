<?php
// modul/sparepart/import.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$errors   = [];
$imported = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['csv_file']['name'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    if (($handle = fopen($file, 'r')) !== false) {
        $db   = getDB();
        $stmt = $db->prepare("
            INSERT INTO sparepart (kode_part, nama_part, stok, harga_beli, harga_jual, lokasi_rak)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                nama_part   = VALUES(nama_part),
                stok        = VALUES(stok),
                harga_beli  = VALUES(harga_beli),
                harga_jual  = VALUES(harga_jual),
                lokasi_rak  = VALUES(lokasi_rak)
        ");

        $row = 0;
        while (($data = fgetcsv($handle, 1000, ';')) !== false) {
            $row++;
            if ($row === 1) continue; // Skip header

            // Minimal: kode_part, nama_part
            if (empty($data[0]) || empty($data[1])) {
                $errors[] = "Baris $row: Kode Part dan Nama wajib diisi.";
                continue;
            }

            try {
                $stmt->execute([
                    strtoupper(trim($data[0])),
                    trim($data[1]),
                    (int)($data[2] ?? 0),
                    (float)($data[3] ?? 0),
                    (float)($data[4] ?? 0),
                    trim($data[5] ?? '')
                ]);
                $imported++;
            } catch (PDOException $e) {
                $errors[] = "Baris $row: " . $e->getMessage();
            }
        }
        fclose($handle);

        if ($imported > 0) {
            logActivity('import_sparepart', 'sparepart', 0, "Import $imported baris data sparepart");
            setFlash('success', "$imported data sparepart berhasil diimport/diperbarui." . (!empty($errors) ? ' Beberapa baris gagal.' : ''));
        }
        if (!empty($errors) && $imported === 0) {
            setFlash('error', 'Import gagal: ' . implode('; ', array_slice($errors, 0, 3)));
        }

        if ($imported > 0) {
            header('Location: index.php');
            exit;
        }
    }
}

$pageTitle  = 'Import Sparepart';
$activePage = 'sparepart';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Import Sparepart dari CSV</h2>
  <div class="topbar-breadcrumb"><a href="index.php">Sparepart</a> <span>/</span> Import</div>
</div>

<div style="display:flex;gap:var(--sp-lg);flex-wrap:wrap;align-items:flex-start">
  <div class="card" style="flex:1;min-width:300px">
    <h3 style="margin-bottom:var(--sp-md)">Upload File CSV</h3>

    <form method="POST" action="" enctype="multipart/form-data">
      <div class="form-group">
        <label>File CSV <span class="text-error">*</span></label>
        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
        <div class="form-hint">Gunakan pemisah titik koma (;). Ukuran max 5MB.</div>
      </div>
      <div style="margin-top:var(--sp-lg);display:flex;gap:var(--sp-sm)">
        <button type="submit" class="btn btn-primary">Import Sekarang</button>
        <a href="index.php" class="btn btn-secondary">Batal</a>
      </div>
    </form>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-error" style="margin-top:var(--sp-md)">
      <strong>Error di beberapa baris:</strong>
      <ul style="margin:8px 0 0 16px;font-size:13px">
        <?php foreach (array_slice($errors, 0, 5) as $err): ?>
        <li><?= e($err) ?></li>
        <?php endforeach; ?>
        <?php if (count($errors) > 5): ?>
        <li>... dan <?= count($errors) - 5 ?> error lainnya</li>
        <?php endif; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>

  <div class="card" style="flex:1;min-width:300px">
    <h3 style="margin-bottom:var(--sp-md)">Format CSV</h3>
    <p style="font-size:13px;color:var(--muted);margin-bottom:var(--sp-md)">File CSV harus menggunakan pemisah titik koma (;) dengan kolom berikut:</p>
    <div class="table-wrapper">
      <table class="table" style="font-size:13px">
        <thead><tr><th>#</th><th>Kolom</th><th>Wajib</th><th>Contoh</th></tr></thead>
        <tbody>
          <tr><td>1</td><td>Kode Part</td><td><span style="color:var(--error)">Ya</span></td><td class="font-mono">SP001</td></tr>
          <tr><td>2</td><td>Nama Sparepart</td><td><span style="color:var(--error)">Ya</span></td><td>Oli Mesin 1L</td></tr>
          <tr><td>3</td><td>Stok</td><td>Tidak</td><td>50</td></tr>
          <tr><td>4</td><td>Harga Beli</td><td>Tidak</td><td>45000</td></tr>
          <tr><td>5</td><td>Harga Jual</td><td>Tidak</td><td>65000</td></tr>
          <tr><td>6</td><td>Lokasi Rak</td><td>Tidak</td><td>A1-R3</td></tr>
        </tbody>
      </table>
    </div>
    <div style="margin-top:var(--sp-md)">
      <a href="export.php" class="btn btn-ghost btn-sm">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="8 17 12 21 16 17"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.88 18.09A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.29"/></svg>
        Download Template (Export data saat ini)
      </a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
