<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole('pelanggan');

$db = getDB();
$userId = currentUser()['id'];

// Get pelanggan IDs for this user (could be multiple if they registered multiple cars under same user, though usually one)
$stmt = $db->prepare("SELECT id, nama_pelanggan, no_plat_kendaraan, merk_kendaraan FROM pelanggan WHERE user_id = ?");
$stmt->execute([$userId]);
$kendaraanList = $stmt->fetchAll();

$pelangganIds = array_column($kendaraanList, 'id');

$riwayat = [];
if (!empty($pelangganIds)) {
    $inQuery = implode(',', array_fill(0, count($pelangganIds), '?'));
    $stmtHistory = $db->prepare("
        SELECT ts.*, p.no_plat_kendaraan, p.merk_kendaraan, u.nama as nama_mekanik
        FROM transaksi_servis ts
        JOIN pelanggan p ON p.id = ts.pelanggan_id
        LEFT JOIN users u ON u.id = ts.mekanik_id
        WHERE ts.pelanggan_id IN ($inQuery)
        ORDER BY ts.created_at DESC
    ");
    $stmtHistory->execute($pelangganIds);
    $riwayat = $stmtHistory->fetchAll();
}

$pageTitle  = 'Riwayat Servis';
$activePage = 'riwayat';
require_once __DIR__ . '/../../views/layout/header.php';
?>

<div class="page-header">
  <h2>Riwayat Servis Kendaraan</h2>
  <p>Pantau status antrian dan riwayat servis kendaraan Anda di bengkel kami.</p>
</div>

<div style="display:flex;gap:var(--sp-lg);flex-wrap:wrap;align-items:flex-start">
  
  <!-- Kiri: Daftar Kendaraan -->
  <div style="flex:1;min-width:300px">
    <div class="card">
      <h3 style="margin-bottom:var(--sp-md)">Kendaraan Saya</h3>
      <?php if(empty($kendaraanList)): ?>
      <p class="text-muted">Belum ada kendaraan yang didaftarkan. Silakan hubungi kasir.</p>
      <?php else: ?>
        <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:12px">
        <?php foreach ($kendaraanList as $k): ?>
          <li style="padding:12px;border:1px solid var(--hairline-soft);border-radius:var(--r-md);background:var(--surface-soft)">
            <div style="font-weight:600;margin-bottom:4px"><?= e($k['merk_kendaraan'] ?: 'Kendaraan') ?></div>
            <div class="badge badge-dibayar font-mono"><?= e($k['no_plat_kendaraan']) ?></div>
          </li>
        <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>

  <!-- Kanan: Riwayat Servis -->
  <div style="flex:2;min-width:400px">
    <div class="card">
      <h3 style="margin-bottom:var(--sp-md)">Status & Riwayat</h3>
      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Kendaraan</th>
              <th>Keluhan</th>
              <th>Status</th>
              <th>Biaya</th>
              <th style="width:120px;text-align:center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if(empty($riwayat)): ?>
            <tr><td colspan="6" style="text-align:center;padding:var(--sp-xl)">Belum ada riwayat servis.</td></tr>
            <?php else: ?>
              <?php foreach ($riwayat as $r): ?>
              <tr>
                <td class="text-sm text-muted"><?= tglIndo($r['tgl_servis']) ?></td>
                <td>
                  <strong><?= e($r['no_plat_kendaraan']) ?></strong><br>
                  <span class="text-xs text-muted">Mekanik: <?= e($r['nama_mekanik'] ?: '-') ?></span>
                </td>
                <td class="text-sm"><?= e($r['keluhan']) ?></td>
                <td>
                  <?php 
                    $badgeClass = $r['status'];
                    $statusText = ucfirst($r['status']);
                    if ($r['status'] === 'antri') $statusText = 'Dalam Antrian';
                    if ($r['status'] === 'proses') $statusText = 'Sedang Dikerjakan';
                    if ($r['status'] === 'selesai') $statusText = 'Selesai (Belum Lunas)';
                    if ($r['status'] === 'dibayar') $statusText = 'Lunas';
                  ?>
                  <span class="badge badge-<?= $badgeClass ?>"><?= $statusText ?></span>
                </td>
                <td class="font-mono text-sm"><?= rupiah($r['total_bayar']) ?></td>
                <td style="text-align:center">
                  <?php if ($r['status'] === 'selesai'): ?>
                    <button class="btn btn-primary btn-sm btn-bayar-online" data-id="<?= $r['id'] ?>">Bayar Online</button>
                  <?php elseif ($r['status'] === 'dibayar'): ?>
                    <span class="text-xs text-success" style="font-weight:600">Terbayar</span>
                  <?php else: ?>
                    <span class="text-xs text-muted">-</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const payButtons = document.querySelectorAll('.btn-bayar-online');
    payButtons.forEach(button => {
        button.addEventListener('click', async function() {
            const txId = this.getAttribute('data-id');
            const originalText = this.textContent;
            
            // Set loading state
            this.disabled = true;
            this.textContent = 'Memuat...';
            
            try {
                const response = await fetch('../transaksi/ambil_token.php?id=' + txId);
                const data = await response.json();
                
                if (!response.ok) {
                    alert(data.error || 'Terjadi kesalahan saat memproses token.');
                    this.disabled = false;
                    this.textContent = originalText;
                    return;
                }
                
                if (data.simulation) {
                    // Tampilkan modal simulasi
                    showSimulationModal(data);
                } else {
                    // Jalankan Snap Midtrans
                    loadSnapJS(data.client_key, () => {
                        window.snap.pay(data.token, {
                            onSuccess: function(result) {
                                window.location.href = '../transaksi/sukses.php?order_id=' + result.order_id + '&status=success';
                            },
                            onPending: function(result) {
                                alert('Pembayaran tertunda. Silakan selesaikan pembayaran.');
                                window.location.reload();
                            },
                            onError: function(result) {
                                alert('Pembayaran gagal: ' + result.status_message);
                                window.location.reload();
                            },
                            onClose: function() {
                                alert('Anda menutup layar pembayaran.');
                            }
                        });
                    });
                }
            } catch (err) {
                alert('Gagal menghubungi server: ' + err.message);
            } finally {
                this.disabled = false;
                this.textContent = originalText;
            }
        });
    });

    function loadSnapJS(clientKey, callback) {
        if (window.snap) {
            callback();
            return;
        }
        const script = document.createElement('script');
        script.src = '<?= MIDTRANS_SNAP_JS ?>';
        script.setAttribute('data-client-key', clientKey);
        script.onload = () => callback();
        document.head.appendChild(script);
    }

    function showSimulationModal(data) {
        // Hapus modal lama jika ada
        const oldModal = document.getElementById('sim-overlay');
        if (oldModal) oldModal.remove();

        const overlay = document.createElement('div');
        overlay.id = 'sim-overlay';
        overlay.style.position = 'fixed';
        overlay.style.top = '0';
        overlay.style.left = '0';
        overlay.style.width = '100%';
        overlay.style.height = '100%';
        overlay.style.backgroundColor = 'rgba(0, 0, 0, 0.6)';
        overlay.style.backdropFilter = 'blur(4px)';
        overlay.style.zIndex = '9999';
        overlay.style.display = 'flex';
        overlay.style.alignItems = 'center';
        overlay.style.justifyContent = 'center';

        const card = document.createElement('div');
        card.style.background = '#ffffff';
        card.style.borderRadius = '12px';
        card.style.boxShadow = '0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04)';
        card.style.width = '90%';
        card.style.maxWidth = '400px';
        card.style.padding = '24px';
        card.style.position = 'relative';
        card.style.border = '1px solid #eaeaea';
        card.style.textAlign = 'center';
        card.style.color = '#1f2937';
        card.style.fontFamily = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif';

        card.innerHTML = `
            <h3 style="margin-top:0;margin-bottom:8px;font-size:18px;font-weight:700;">Simulasi Pembayaran</h3>
            <p style="font-size:13px;color:#6b7280;margin-bottom:20px;margin-top:0;">Mode Demo Tanpa API Key Midtrans</p>
            
            <div style="background:#f3f4f6;padding:16px;border-radius:8px;margin-bottom:20px;text-align:left;font-size:13px;line-height:1.6">
                <div style="display:flex;justify-content:space-between;margin-bottom:6px">
                    <span style="color:#6b7280">No. Invoice:</span>
                    <strong style="color:#1f2937">\${data.no_invoice}</strong>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:6px">
                    <span style="color:#6b7280">Pelanggan:</span>
                    <strong style="color:#1f2937">\${data.nama_pelanggan}</strong>
                </div>
                <div style="display:flex;justify-content:space-between;">
                    <span style="color:#6b7280">Total Bayar:</span>
                    <strong style="color:#10b981;font-size:15px;">Rp \${data.gross_amount.toLocaleString('id-ID')}</strong>
                </div>
            </div>

            <!-- QR Code Box -->
            <div style="margin:20px auto;width:160px;height:160px;background:#ffffff;border:2px dashed #d1d5db;display:flex;flex-direction:column;align-items:center;justify-content:center;border-radius:8px;padding:8px">
                <!-- QR Code Dummy SVG -->
                <svg style="width:100px;height:100px;color:#374151" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <rect x="2" y="2" width="6" height="6" rx="1"/>
                    <rect x="16" y="2" width="6" height="6" rx="1"/>
                    <rect x="2" y="16" width="6" height="6" rx="1"/>
                    <path d="M16 16h2v2h-2zm2 2h2v2h-2zm-2 2h2v2h-2zm4-4h2v2h-2zm-4-4h2v2h-2zm4 0h2v2h-2z"/>
                    <path d="M6 6h.01M18 6h.01M6 18h.01"/>
                </svg>
                <span style="font-size:11px;color:#4b5563;margin-top:8px;font-weight:600">SCAN QRIS SIMULASI</span>
            </div>

            <p style="font-size:12px;color:#6b7280;margin-bottom:24px;line-height:1.5;margin-top:0;">
                Klik tombol di bawah untuk mengirim data sukses bayar ke server (mensimulasikan webhook Midtrans).
            </p>

            <div style="display:flex;flex-direction:column;gap:8px">
                <button id="btn-confirm-sim-pay" style="background:#10b981;color:#ffffff;border:none;border-radius:6px;padding:12px;font-weight:600;font-size:14px;cursor:pointer;display:flex;justify-content:center;align-items:center;transition:background 0.2s;width:100%;">Simulasikan Bayar Sukses</button>
                <button id="btn-cancel-sim-pay" style="background:#f3f4f6;color:#4b5563;border:none;border-radius:6px;padding:10px;font-weight:500;font-size:13px;cursor:pointer;display:flex;justify-content:center;align-items:center;transition:background 0.2s;width:100%;">Batalkan</button>
            </div>
        `;

        overlay.appendChild(card);
        document.body.appendChild(overlay);

        // Event listener batal
        document.getElementById('btn-cancel-sim-pay').onclick = () => {
            overlay.remove();
        };

        // Event listener konfirmasi bayar sukses
        document.getElementById('btn-confirm-sim-pay').onclick = async () => {
            const btn = document.getElementById('btn-confirm-sim-pay');
            btn.disabled = true;
            btn.style.background = '#9ca3af';
            btn.textContent = 'Memproses...';
            
            try {
                const res = await fetch('../transaksi/notification.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ simulation: true, no_invoice: data.no_invoice })
                });
                const result = await res.json();
                
                if (res.ok && result.status === 'success') {
                    overlay.remove();
                    alert('Pembayaran sukses disimulasikan! Halaman akan dimuat ulang.');
                    window.location.reload();
                } else {
                    alert('Gagal memproses simulasi: ' + (result.message || 'Error'));
                    btn.disabled = false;
                    btn.style.background = '#10b981';
                    btn.textContent = 'Simulasikan Bayar Sukses';
                }
            } catch (err) {
                alert('Kesalahan jaringan: ' + err.message);
                btn.disabled = false;
                btn.style.background = '#10b981';
                btn.textContent = 'Simulasikan Bayar Sukses';
            }
        };
    }
});
</script>

<?php require_once __DIR__ . '/../../views/layout/footer.php'; ?>
