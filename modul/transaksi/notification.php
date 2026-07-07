<?php
// modul/transaksi/notification.php
require_once __DIR__ . '/../../config/functions.php';

// Endpoint ini diakses secara asinkron oleh Midtrans (Webhook)
// Tidak menggunakan requireLogin/requireRole karena dipanggil dari server Midtrans.

header('Content-Type: application/json');

// Membaca payload raw JSON input
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON input.']);
    exit;
}

$db = getDB();

// 1. PENANGANAN UNTUK MODE SIMULASI
if (isset($input['simulation']) && $input['simulation'] === true) {
    if (!MIDTRANS_SIMULATION_MODE) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Simulation mode is disabled on server.']);
        exit;
    }

    $no_invoice = $input['no_invoice'] ?? '';
    if (empty($no_invoice)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invoice number is required for simulation.']);
        exit;
    }

    try {
        // Cari transaksi berstatus selesai
        $stmt = $db->prepare("SELECT id, status FROM transaksi_servis WHERE no_invoice = ?");
        $stmt->execute([$no_invoice]);
        $tx = $stmt->fetch();

        if (!$tx) {
            http_response_code(444);
            echo json_encode(['status' => 'error', 'message' => 'Transaksi tidak ditemukan.']);
            exit;
        }

        if ($tx['status'] === 'dibayar') {
            echo json_encode(['status' => 'success', 'message' => 'Transaksi sudah berstatus lunas (dibayar).']);
            exit;
        }

        // Update status menjadi dibayar
        $updateStmt = $db->prepare("UPDATE transaksi_servis SET status = 'dibayar', kasir_id = NULL WHERE no_invoice = ?");
        $updateStmt->execute([$no_invoice]);

        echo json_encode(['status' => 'success', 'message' => 'Simulasi pembayaran sukses diproses.']);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// 2. PENANGANAN UNTUK NOTIFIKASI REAL MIDTRANS
$order_id = $input['order_id'] ?? '';
$status_code = $input['status_code'] ?? '';
$gross_amount = $input['gross_amount'] ?? '';
$signature_key = $input['signature_key'] ?? '';
$transaction_status = $input['transaction_status'] ?? '';
$fraud_status = $input['fraud_status'] ?? '';

if (empty($order_id) || empty($status_code) || empty($gross_amount) || empty($signature_key)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing required notification fields.']);
    exit;
}

// Verifikasi Signature Key untuk keamanan
$calculated_signature = hash("sha512", $order_id . $status_code . $gross_amount . MIDTRANS_SERVER_KEY);

if ($signature_key !== $calculated_signature) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Signature key verification failed. Invalid request source.']);
    exit;
}

// Rekonstruksi No Invoice dari order_id (Format: INV-YYYYMMDD-XXXX-TIMESTAMP)
$parts = explode('-', $order_id);
if (count($parts) >= 3) {
    $no_invoice = implode('-', array_slice($parts, 0, 3));
} else {
    $no_invoice = $order_id;
}

try {
    // Cari data transaksi di database
    $stmt = $db->prepare("SELECT id, status FROM transaksi_servis WHERE no_invoice = ?");
    $stmt->execute([$no_invoice]);
    $tx = $stmt->fetch();

    if (!$tx) {
        http_response_code(444);
        echo json_encode(['status' => 'error', 'message' => 'Transaksi untuk invoice ' . $no_invoice . ' tidak ditemukan.']);
        exit;
    }

    $isPaid = false;

    // Logika Status Transaksi Midtrans
    if ($transaction_status === 'capture') {
        if ($fraud_status === 'accept') {
            $isPaid = true;
        }
    } elseif ($transaction_status === 'settlement') {
        $isPaid = true;
    }

    if ($isPaid) {
        if ($tx['status'] !== 'dibayar') {
            // Update status menjadi dibayar (Lunas)
            $updateStmt = $db->prepare("UPDATE transaksi_servis SET status = 'dibayar', kasir_id = NULL WHERE no_invoice = ?");
            $updateStmt->execute([$no_invoice]);
            echo json_encode(['status' => 'success', 'message' => 'Status pembayaran diperbarui menjadi lunas (dibayar).']);
        } else {
            echo json_encode(['status' => 'success', 'message' => 'Status transaksi sudah berstatus lunas (dibayar).']);
        }
    } else {
        // Jika status lainnya (pending, deny, expire, cancel)
        // Disini kita bisa mencatat log atau membiarkannya tetap 'selesai' agar pelanggan bisa mencoba bayar ulang.
        echo json_encode(['status' => 'success', 'message' => 'Notifikasi diterima dengan status: ' . $transaction_status]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'System/Database error: ' . $e->getMessage()]);
}
