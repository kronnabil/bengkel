<?php
// config/midtrans.php

// Konfigurasi Kunci API Midtrans (Default Sandbox)
define('MIDTRANS_SERVER_KEY', 'SB-Mid-server-YOUR_SERVER_KEY_HERE');
define('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-YOUR_CLIENT_KEY_HERE');
define('MIDTRANS_IS_PRODUCTION', false);

// Deteksi otomatis jika masih menggunakan nilai default untuk mengaktifkan Mode Simulasi
$isDefaultKey = (MIDTRANS_SERVER_KEY === 'SB-Mid-server-YOUR_SERVER_KEY_HERE' || MIDTRANS_CLIENT_KEY === 'SB-Mid-client-YOUR_CLIENT_KEY_HERE');
define('MIDTRANS_SIMULATION_MODE', $isDefaultKey);

// URL Endpoint API Midtrans
define('MIDTRANS_API_URL', MIDTRANS_IS_PRODUCTION 
    ? 'https://app.midtrans.com/snap/v1/transactions' 
    : 'https://app.sandbox.midtrans.com/snap/v1/transactions'
);

// URL Client JS Midtrans
define('MIDTRANS_SNAP_JS', MIDTRANS_IS_PRODUCTION 
    ? 'https://app.midtrans.com/snap/snap.js' 
    : 'https://app.sandbox.midtrans.com/snap/snap.js'
);
