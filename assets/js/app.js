// KRON Bengkel — app.js

// ─── Sidebar Toggle ─────────────────────────────────────────
function toggleSidebar() {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  if (sidebar) {
    sidebar.classList.toggle('open');
    overlay?.classList.toggle('show');
  }
}

function closeSidebar() {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  sidebar?.classList.remove('open');
  overlay?.classList.remove('show');
}

// ─── Modal Helpers ───────────────────────────────────────────
function openModal(id) {
  const modal = document.getElementById(id);
  if (modal) {
    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
  }
}

function closeModal(id) {
  const modal = document.getElementById(id);
  if (modal) {
    modal.classList.remove('show');
    document.body.style.overflow = '';
  }
}

// Close modal on overlay click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', (e) => {
    if (e.target === overlay) {
      overlay.classList.remove('show');
      document.body.style.overflow = '';
    }
  });
});

// ─── Auto-dismiss Alerts ─────────────────────────────────────
document.querySelectorAll('.alert').forEach(alert => {
  setTimeout(() => {
    alert.style.transition = 'opacity .4s, transform .4s';
    alert.style.opacity = '0';
    alert.style.transform = 'translateY(-6px)';
    setTimeout(() => alert.remove(), 400);
  }, 4000);
});

// ─── Confirm Delete ──────────────────────────────────────────
function confirmDelete(url, name) {
  if (confirm(`Hapus "${name}"?\n\nTindakan ini tidak dapat dibatalkan.`)) {
    window.location.href = url;
  }
}

// ─── Rupiah Format ───────────────────────────────────────────
function formatRupiah(input) {
  let val = input.value.replace(/\D/g, '');
  input.value = val;
}

// ─── Invoice Print ───────────────────────────────────────────
function printInvoice() {
  window.print();
}

// ─── Transaksi: Dynamic Item Rows ────────────────────────────
let jasaCount = 0;
let partCount = 0;

function addJasaRow() {
  const container = document.getElementById('jasa-rows');
  if (!container) return;
  const idx = jasaCount++;
  const row = document.createElement('div');
  row.className = 'item-row';
  row.id = `jasa-row-${idx}`;
  row.innerHTML = `
    <div class="form-row" style="margin-bottom:var(--sp-sm)">
      <div class="form-group" style="flex:2;margin-bottom:0">
        <select name="jasa_id[]" class="form-control" required onchange="updateJasaSubtotal(${idx})">
          <option value="">Pilih Jasa...</option>
          ${window.jasaOptions || ''}
        </select>
      </div>
      <div class="form-group" style="flex:1;margin-bottom:0">
        <input type="text" class="form-control font-mono" id="jasa-biaya-${idx}"
               placeholder="Biaya" readonly style="background:var(--surface-soft)">
      </div>
      <div style="display:flex;align-items:flex-end;padding-bottom:0">
        <button type="button" class="btn btn-danger btn-sm" onclick="removeRow('jasa-row-${idx}');calcTotal()">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
    </div>`;
  container.appendChild(row);
}

function addPartRow() {
  const container = document.getElementById('part-rows');
  if (!container) return;
  const idx = partCount++;
  const row = document.createElement('div');
  row.className = 'item-row';
  row.id = `part-row-${idx}`;
  row.innerHTML = `
    <div class="form-row" style="margin-bottom:var(--sp-sm)">
      <div class="form-group" style="flex:2;margin-bottom:0">
        <select name="part_id[]" class="form-control" required onchange="updatePartSubtotal(${idx})">
          <option value="">Pilih Sparepart...</option>
          ${window.partOptions || ''}
        </select>
      </div>
      <div class="form-group" style="flex:1;margin-bottom:0">
        <input type="number" name="part_qty[]" class="form-control" id="part-qty-${idx}"
               placeholder="Qty" min="1" value="1" onchange="updatePartSubtotal(${idx})" required>
      </div>
      <div class="form-group" style="flex:1;margin-bottom:0">
        <input type="text" class="form-control font-mono" id="part-sub-${idx}"
               placeholder="Subtotal" readonly style="background:var(--surface-soft)">
      </div>
      <div style="display:flex;align-items:flex-end">
        <button type="button" class="btn btn-danger btn-sm" onclick="removeRow('part-row-${idx}');calcTotal()">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
    </div>`;
  container.appendChild(row);
}

function removeRow(id) {
  document.getElementById(id)?.remove();
  calcTotal();
}

function updateJasaSubtotal(idx) {
  const sel    = document.querySelector(`#jasa-row-${idx} select`);
  const biayaEl = document.getElementById(`jasa-biaya-${idx}`);
  if (!sel || !biayaEl) return;
  const opt = sel.options[sel.selectedIndex];
  const biaya = parseInt(opt?.dataset?.biaya || 0);
  biayaEl.value = biaya ? 'Rp ' + biaya.toLocaleString('id-ID') : '';
  calcTotal();
}

function updatePartSubtotal(idx) {
  const sel  = document.querySelector(`#part-row-${idx} select`);
  const qtyEl = document.getElementById(`part-qty-${idx}`);
  const subEl = document.getElementById(`part-sub-${idx}`);
  if (!sel || !qtyEl || !subEl) return;
  const opt   = sel.options[sel.selectedIndex];
  const harga = parseInt(opt?.dataset?.harga || 0);
  const qty   = parseInt(qtyEl.value || 1);
  const sub   = harga * qty;
  subEl.value = sub ? 'Rp ' + sub.toLocaleString('id-ID') : '';
  calcTotal();
}

function calcTotal() {
  let total = 0;

  // Jasa
  document.querySelectorAll('#jasa-rows .item-row select').forEach(sel => {
    const opt = sel.options[sel.selectedIndex];
    total += parseInt(opt?.dataset?.biaya || 0);
  });

  // Parts
  document.querySelectorAll('#part-rows .item-row').forEach((row, i) => {
    const sel = row.querySelector('select');
    const qty = row.querySelector('input[type="number"]');
    const opt = sel?.options[sel.selectedIndex];
    const harga = parseInt(opt?.dataset?.harga || 0);
    const q = parseInt(qty?.value || 1);
    total += harga * q;
  });

  const el = document.getElementById('total-display');
  if (el) el.textContent = 'Rp ' + total.toLocaleString('id-ID');

  const hidden = document.getElementById('total-hidden');
  if (hidden) hidden.value = total;
}

// ─── Search Table ────────────────────────────────────────────
document.querySelectorAll('.search-input input').forEach(input => {
  input.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    const table = document.querySelector('.table tbody');
    if (!table) return;
    table.querySelectorAll('tr').forEach(row => {
      const text = row.textContent.toLowerCase();
      row.style.display = text.includes(q) ? '' : 'none';
    });
  });
});
