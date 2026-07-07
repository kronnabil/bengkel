<?php
// modul/transaksi/ambil_token.php
require_once __DIR__ . '/../../config/functions.php';

// Validasi login
if (!isLoggedIn()) {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized. Silakan login terlebih dahulu.']);
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode(['error' => 'ID transaksi tidak valid.']);
    exit;
}

$db = getDB();

// Ambil data transaksi
try {
    $stmt = $db->prepare("
        SELECT ts.*, p.nama_pelanggan, p.no_telepon 
        FROM transaksi_servis ts
        JOIN pelanggan p ON p.id = ts.pelanggan_id
        WHERE ts.id = ?
    ");
    $stmt->execute([$id]);
    $tx = $stmt->fetch();

    if (!$tx) {
        header('Content-Type: application/json');
        http_response_code(444); // Not found
        echo json_encode(['error' => 'Transaksi tidak ditemukan.']);
        exit;
    }

    if ($tx['status'] === 'dibayar') {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['error' => 'Transaksi ini sudah lunas dibayar.']);
        exit;
    }

    if ($tx['status'] !== 'selesai') {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['error' => 'Transaksi belum selesai dikerjakan oleh mekanik.']);
        exit;
    }

    $orderId = $tx['no_invoice'] . '-' . time();
    $grossAmount = (int)$tx['total_bayar'];

    header('Content-Type: application/json');

    // JIKA MODE SIMULASI AKTIF
    if (MIDTRANS_SIMULATION_MODE) {
        echo json_encode([
            'simulation' => true,
            'token' => 'sim-token-' . uniqid(),
            'order_id' => $orderId,
            'gross_amount' => $grossAmount,
            'nama_pelanggan' => $tx['nama_pelanggan'],
            'no_invoice' => $tx['no_invoice'],
            'client_key' => MIDTRANS_CLIENT_KEY
        ]);
        exit;
    }

    // JIKA INTEGRASI MIDTRANS REAL
    $payload = [
        'transaction_details' => [
            'order_id' => $orderId,
            'gross_amount' => $grossAmount,
        ],
        'customer_details' => [
            'first_name' => $tx['nama_pelanggan'],
            'phone' => $tx['no_telepon'] ?? '',
        ],
        'credit_card' => [
            'secure' => true
        ]
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, MIDTRANS_API_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':')
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        $error_msg = curl_error($ch);
        http_response_code(500);
        echo json_encode(['error' => 'Gagal menghubungi server Midtrans: ' . $error_msg]);
        curl_close($ch);
        exit;
    }
    
    curl_close($ch);

    if ($httpCode !== 200 && $httpCode !== 201) {
        http_response_code($httpCode ?: 500);
        $errData = json_decode($response, true);
        echo json_encode([
            'error' => 'Midtrans API Error (' . $httpCode . ')',
            'details' => $errData['error_messages'] ?? $response
        ]);
        exit;
    }

    $resData = json_decode($response, true);
    echo json_encode([
        'simulation' => false,
        'token' => $resData['token'],
        'redirect_url' => $resData['redirect_url'],
        'order_id' => $orderId,
        'gross_amount' => $grossAmount,
        'client_key' => MIDTRANS_CLIENT_KEY
    ]);

} catch (Exception $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['error' => 'Database/System Error: ' . $e->getMessage()]);
    exit;
}
