<?php
// modul/pengaturan/index.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$db = getDB();
$settings = getAllSettings();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = [
        'nama_bengkel', 'alamat_bengkel', 'telp_bengkel', 'jam_operasional',
        'struk_header', 'struk_footer', 'pajak_persen', 'komisi_persen', 'stok_kritis'
    ];
    try {
        $stmt = $db->prepare("INSERT INTO pengaturan (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
        foreach ($fields as $field) {
            $val = trim($_POST[$field] ?? '');
            $stmt->execute([$field, $val]);
        }
        // Handle logo upload
        if (!empty($_FILES['logo_bengkel']['name'])) {
            $ext = strtolower(pathinfo($_FILES['logo_bengkel']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','svg'])) {
                $dir = __DIR__ . '/../../assets/img/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $filename = 'logo_bengkel.' . $ext;
                move_uploaded_file($_FILES['logo_bengkel']['tmp_name'], $dir . $filename);
                $stmt->execute(['logo_bengkel', 'assets/img/' . $filename]);
            }
        }
        logActivity('edit_pengaturan', 'pengaturan', 0, 'Update pengaturan aplikasi');
        setFlash('success', 'Pengaturan berhasil disimpan.');
        header('Location: index.php');
        exit;
    } catch (Exception $e) {
        setFlash('error', 'Gagal menyimpan: ' . $e->getMessage());
    }
}

$settings = getAllSettings();
$pageTitle  = 'Pengaturan Aplikasi';
$activePage = 'pengaturan';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Pengaturan Aplikasi</h2>
  <p>Kelola profil bengkel, struk, pajak, dan komisi</p>
</div>

<form method="POST" action="" enctype="multipart/form-data">
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--sp-lg);align-items:start">

    <!-- Profil Bengkel -->
    <div class="card">
      <h3 style="margin-bottom:var(--sp-md)">🏪 Profil Bengkel</h3>

      <div class="form-group">
        <label>Nama Bengkel</label>
        <input type="text" name="nama_bengkel" class="form-control" value="<?= e($settings['nama_bengkel'] ?? 'KRON Bengkel') ?>">
      </div>

      <div class="form-group">
        <label>Alamat</label>
        <textarea name="alamat_bengkel" class="form-control" rows="2"><?= e($settings['alamat_bengkel'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label>Nomor Telepon</label>
        <input type="text" name="telp_bengkel" class="form-control" value="<?= e($settings['telp_bengkel'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label>Jam Operasional</label>
        <input type="text" name="jam_operasional" class="form-control" value="<?= e($settings['jam_operasional'] ?? '') ?>" placeholder="Senin - Sabtu, 08.00 - 17.00">
      </div>

      <div class="form-group">
        <label>Logo Bengkel</label>
        <?php $logo = $settings['logo_bengkel'] ?? ''; ?>
        <?php if ($logo): ?>
        <div style="margin-bottom:8px">
          <img src="<?= BASE_URL . '/' . e($logo) ?>" alt="Logo" style="max-height:60px;border-radius:var(--r-md)">
        </div>
        <?php endif; ?>
        <input type="file" name="logo_bengkel" class="form-control" accept="image/*">
        <div class="form-hint">Format: JPG, PNG, SVG. Maks 2MB.</div>
      </div>
    </div>

    <!-- Keuangan & Struk -->
    <div style="display:flex;flex-direction:column;gap:var(--sp-md)">
      <div class="card">
        <h3 style="margin-bottom:var(--sp-md)">💰 Keuangan</h3>

        <div class="form-row">
          <div class="form-group">
            <label>Pajak Default (%)</label>
            <input type="number" name="pajak_persen" class="form-control" step="0.1" min="0" max="100"
                   value="<?= e($settings['pajak_persen'] ?? '0') ?>">
            <div class="form-hint">0 = tanpa pajak</div>
          </div>
          <div class="form-group">
            <label>Komisi Mekanik (%)</label>
            <input type="number" name="komisi_persen" class="form-control" step="0.1" min="0" max="100"
                   value="<?= e($settings['komisi_persen'] ?? '10') ?>">
          </div>
        </div>

        <div class="form-group">
          <label>Batas Stok Kritis</label>
          <input type="number" name="stok_kritis" class="form-control" min="0"
                 value="<?= e($settings['stok_kritis'] ?? '5') ?>">
          <div class="form-hint">Sparepart dengan stok di bawah nilai ini akan ditandai merah</div>
        </div>
      </div>

      <div class="card">
        <h3 style="margin-bottom:var(--sp-md)">🧾 Teks Struk</h3>

        <div class="form-group">
          <label>Header Struk (teks di atas)</label>
          <textarea name="struk_header" class="form-control" rows="3" placeholder="Teks sambutan di struk..."><?= e($settings['struk_header'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
          <label>Footer Struk (teks di bawah)</label>
          <textarea name="struk_footer" class="form-control" rows="3" placeholder="Syarat & ketentuan, ucapan terima kasih..."><?= e($settings['struk_footer'] ?? '') ?></textarea>
        </div>
      </div>
    </div>
  </div>

  <div style="margin-top:var(--sp-lg);display:flex;justify-content:flex-end;gap:var(--sp-sm)">
    <button type="submit" class="btn btn-primary">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
      Simpan Pengaturan
    </button>
  </div>
</form>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
