<?php
// views/layout/header.php
// Variabel yang diharapkan: $pageTitle, $activePage
$user = currentUser();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Dashboard') ?> — <?= APP_NAME ?></title>
  <meta name="description" content="Sistem Informasi Manajemen Bengkel KRON">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <style>
    .nav-item.active { background: rgba(255,255,255,0.1); font-weight: 600; color: #fff; }
    .nav-section-label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: rgba(255,255,255,0.4); margin: 24px 16px 8px; }
  </style>
</head>
<body>
<div class="app-shell">

  <!-- Sidebar Overlay (mobile) -->
  <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

  <!-- ─── Sidebar ─────────────────────────────────────── -->
  <aside class="sidebar" id="sidebar">
    <!-- Brand -->
    <div class="sidebar-brand">
      <div class="sidebar-brand-mark">
        <svg viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
          <circle cx="10" cy="10" r="4" fill="white"/>
          <line x1="10" y1="1" x2="10" y2="6" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
          <line x1="10" y1="14" x2="10" y2="19" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
          <line x1="1" y1="10" x2="6" y2="10" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
          <line x1="14" y1="10" x2="19" y2="10" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
      </div>
      <div class="sidebar-brand-text">
        <strong>KRON</strong>
        <span>Bengkel</span>
      </div>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">

      <!-- Dashboard -->
      <a href="<?= BASE_URL ?>/modul/dashboard/index.php"
         class="nav-item <?= ($activePage ?? '') === 'dashboard' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
          <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
        </svg>
        Dashboard
      </a>

      <!-- ─── OPERASIONAL ─── -->
      <?php if (in_array($user['role'], ['admin','kasir','mekanik'])): ?>
      <div class="nav-section-label">Operasional</div>

      <?php if (in_array($user['role'], ['admin','kasir'])): ?>
      <a href="<?= BASE_URL ?>/modul/booking/index.php"
         class="nav-item <?= ($activePage ?? '') === 'booking' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
        </svg>
        Booking Servis
      </a>
      
      <a href="<?= BASE_URL ?>/modul/transaksi/index.php"
         class="nav-item <?= ($activePage ?? '') === 'transaksi' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
          <polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/>
          <line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
        </svg>
        Transaksi Servis
      </a>
      <?php endif; ?>

      <?php if ($user['role'] === 'mekanik'): ?>
      <a href="<?= BASE_URL ?>/modul/transaksi/antrian.php"
         class="nav-item <?= ($activePage ?? '') === 'antrian' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
        </svg>
        Antrian Saya
      </a>
      <?php endif; ?>
      <?php endif; ?>

      <!-- ─── DATA MASTER ─── -->
      <?php if (in_array($user['role'], ['admin','kasir'])): ?>
      <div class="nav-section-label">Data Master</div>

      <a href="<?= BASE_URL ?>/modul/pelanggan/index.php"
         class="nav-item <?= ($activePage ?? '') === 'pelanggan' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
        </svg>
        Pelanggan
      </a>

      <a href="<?= BASE_URL ?>/modul/kendaraan/index.php"
         class="nav-item <?= ($activePage ?? '') === 'kendaraan' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="2" y="6" width="20" height="12" rx="2"/>
        </svg>
        Kendaraan
      </a>

      <?php if ($user['role'] === 'admin'): ?>
      <a href="<?= BASE_URL ?>/modul/sparepart/index.php"
         class="nav-item <?= ($activePage ?? '') === 'sparepart' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="3"/><path d="M19.07 4.93A10 10 0 0 0 12 2a10 10 0 0 0-7.07 2.93M4.93 19.07A10 10 0 0 0 12 22a10 10 0 0 0 7.07-2.93"/><path d="M12 2v4M12 18v4M2 12h4M18 12h4"/>
        </svg>
        Stok Sparepart
      </a>

      <a href="<?= BASE_URL ?>/modul/jasa/index.php"
         class="nav-item <?= ($activePage ?? '') === 'jasa' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
        </svg>
        Jasa Servis
      </a>
      
      <a href="<?= BASE_URL ?>/modul/supplier/index.php"
         class="nav-item <?= ($activePage ?? '') === 'supplier' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
        Supplier
      </a>

      <a href="<?= BASE_URL ?>/modul/pembelian/index.php"
         class="nav-item <?= ($activePage ?? '') === 'pembelian' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
        </svg>
        Pembelian Stok
      </a>
      <?php endif; ?>
      <?php endif; ?>

      <!-- ─── HR & KEUANGAN ─── -->
      <?php if (in_array($user['role'], ['admin','kasir','mekanik'])): ?>
      <div class="nav-section-label">SDM & Kas</div>
      
      <a href="<?= BASE_URL ?>/modul/absensi/check.php"
         class="nav-item <?= ($activePage ?? '') === 'absensi' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
        </svg>
        Absen Harian
      </a>
      
      <?php if ($user['role'] === 'admin'): ?>
      <a href="<?= BASE_URL ?>/modul/kas/index.php"
         class="nav-item <?= ($activePage ?? '') === 'kas' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="2" y="4" width="20" height="16" rx="2" ry="2"/><line x1="2" y1="10" x2="22" y2="10"/>
        </svg>
        Kas Operasional
      </a>

      <a href="<?= BASE_URL ?>/modul/komisi/index.php"
         class="nav-item <?= ($activePage ?? '') === 'komisi' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
        </svg>
        Komisi Mekanik
      </a>
      <?php endif; ?>
      <?php endif; ?>

      <!-- ─── LAPORAN & PENGATURAN ─── -->
      <?php if ($user['role'] === 'admin'): ?>
      <div class="nav-section-label">Manajemen</div>

      <a href="<?= BASE_URL ?>/modul/laporan/index.php"
         class="nav-item <?= ($activePage ?? '') === 'laporan' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6"  y1="20" x2="6"  y2="14"/>
        </svg>
        Laporan Pendapatan
      </a>

      <a href="<?= BASE_URL ?>/modul/user/index.php"
         class="nav-item <?= ($activePage ?? '') === 'user' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
        Manajemen User
      </a>

      <a href="<?= BASE_URL ?>/modul/pengaturan/index.php"
         class="nav-item <?= ($activePage ?? '') === 'pengaturan' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
        </svg>
        Pengaturan
      </a>

      <a href="<?= BASE_URL ?>/modul/log/index.php"
         class="nav-item <?= ($activePage ?? '') === 'log' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <polyline points="4 17 10 11 4 5"/><line x1="12" y1="19" x2="20" y2="19"/>
        </svg>
        Audit Log
      </a>
      <?php endif; ?>

      <!-- ─── PELANGGAN AREA ─── -->
      <?php if ($user['role'] === 'pelanggan'): ?>
      <div class="nav-section-label">Aktivitas Saya</div>

      <a href="<?= BASE_URL ?>/modul/riwayat/index.php"
         class="nav-item <?= ($activePage ?? '') === 'riwayat' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
          <polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/>
        </svg>
        Riwayat Servis
      </a>
      <?php endif; ?>

    </nav>

    <!-- Footer User -->
    <div class="sidebar-footer">
      <div class="sidebar-user">
        <div class="sidebar-user-avatar">
          <?= strtoupper(substr($user['nama'], 0, 1)) ?>
        </div>
        <div class="sidebar-user-info">
          <strong><?= e($user['nama']) ?></strong>
          <span><?= e($user['role']) ?></span>
        </div>
        <a href="<?= BASE_URL ?>/auth/logout.php" class="sidebar-logout" title="Keluar">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
            <polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
          </svg>
        </a>
      </div>
    </div>
  </aside>

  <!-- ─── Main Content ─────────────────────────────────── -->
  <div class="main-content">
    <!-- Top Bar -->
    <header class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" onclick="toggleSidebar()" id="sidebarToggle">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="3" y1="6" x2="21" y2="6"/>
            <line x1="3" y1="12" x2="21" y2="12"/>
            <line x1="3" y1="18" x2="21" y2="18"/>
          </svg>
        </button>
        <span class="topbar-title"><?= e($pageTitle ?? 'Dashboard') ?></span>
      </div>
      <div class="topbar-right">
        <?php
          $bg = ''; $col = '';
          if ($user['role'] === 'admin') { $bg = 'rgba(93,184,166,0.15)'; $col = '#3a9b8b'; }
          elseif ($user['role'] === 'kasir') { $bg = 'rgba(232,165,90,0.15)'; $col = '#b57c2e'; }
          elseif ($user['role'] === 'mekanik') { $bg = 'rgba(204,120,92,0.15)'; $col = 'var(--primary-active)'; }
          elseif ($user['role'] === 'pelanggan') { $bg = 'rgba(20,20,19,0.08)'; $col = 'var(--muted)'; }
        ?>
        <span class="badge-role" style="background:<?= $bg ?>;color:<?= $col ?>"><?= ucfirst($user['role']) ?></span>
      </div>
    </header>

    <!-- Page Body -->
    <div class="page-body">
      <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] ?> fade-in">
        <?php if ($flash['type'] === 'success'): ?>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <?php else: ?>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <?php endif; ?>
        <?= e($flash['msg']) ?>
      </div>
      <?php endif; ?>
