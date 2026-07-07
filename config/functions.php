<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/midtrans.php';

// ─── Session ───────────────────────────────────────────────
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function isLoggedIn(): bool {
    startSession();
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

function requireRole(array|string $roles): void {
    requireLogin();
    $roles = (array)$roles;
    if (!in_array($_SESSION['user_role'], $roles)) {
        header('Location: ' . BASE_URL . '/modul/dashboard/index.php?error=forbidden');
        exit;
    }
}

function currentUser(): array {
    startSession();
    return [
        'id'   => $_SESSION['user_id']   ?? null,
        'nama' => $_SESSION['user_nama'] ?? '',
        'role' => $_SESSION['user_role'] ?? '',
    ];
}

// ─── Flash Messages ─────────────────────────────────────────
function setFlash(string $type, string $msg): void {
    startSession();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    startSession();
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// ─── Format Helpers ─────────────────────────────────────────
function rupiah(float $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function tglIndo(string $date): string {
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];
    $d = date('j', strtotime($date));
    $m = (int)date('n', strtotime($date));
    $y = date('Y', strtotime($date));
    return "$d {$bulan[$m]} $y";
}

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// ─── Generator Kode ─────────────────────────────────────────
function generateInvoice(): string {
    return 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
}

function generatePO(): string {
    return 'PO-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
}

function generateBookingCode(): string {
    return 'BKG-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -3));
}

// ─── Settings Helper ────────────────────────────────────────
function getSetting(string $key, string $default = ''): string {
    static $cache = [];
    if (isset($cache[$key])) return $cache[$key];
    try {
        $db   = getDB();
        $stmt = $db->prepare("SELECT `value` FROM pengaturan WHERE `key` = ? LIMIT 1");
        $stmt->execute([$key]);
        $val  = $stmt->fetchColumn();
        $cache[$key] = ($val !== false) ? (string)$val : $default;
    } catch (\Throwable $e) {
        $cache[$key] = $default;
    }
    return $cache[$key];
}

function getAllSettings(): array {
    try {
        $db   = getDB();
        $rows = $db->query("SELECT `key`, `value` FROM pengaturan")->fetchAll(\PDO::FETCH_KEY_PAIR);
        return $rows ?: [];
    } catch (\Throwable $e) {
        return [];
    }
}

// ─── Audit Log ──────────────────────────────────────────────
function logActivity(string $action, string $targetTipe = '', int $targetId = 0, string $detail = ''): void {
    try {
        $user = currentUser();
        $db   = getDB();
        $db->prepare("
            INSERT INTO activity_log (user_id, user_nama, action, target_tipe, target_id, detail, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $user['id'],
            $user['nama'],
            $action,
            $targetTipe ?: null,
            $targetId ?: null,
            $detail ?: null,
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
        ]);
    } catch (\Throwable $e) {
        // Silent — jangan break alur utama
    }
}

// ─── Komisi Helper ──────────────────────────────────────────
function catatKomisi(int $transaksiId, int $mekanikId, float $totalJasa): void {
    try {
        $persen  = (float)getSetting('komisi_persen', '10');
        $nominal = round($totalJasa * ($persen / 100));
        $db      = getDB();
        $db->prepare("
            INSERT INTO komisi_mekanik (transaksi_id, mekanik_id, total_jasa, persen_komisi, nominal_komisi)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                total_jasa      = VALUES(total_jasa),
                persen_komisi   = VALUES(persen_komisi),
                nominal_komisi  = VALUES(nominal_komisi)
        ")->execute([$transaksiId, $mekanikId, $totalJasa, $persen, $nominal]);
    } catch (\Throwable $e) {}
}

// ─── BASE URL ────────────────────────────────────────────────
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('BASE_URL', $protocol . '://' . $host . '/kron-bengkel');
define('APP_NAME', 'KRON Bengkel');
