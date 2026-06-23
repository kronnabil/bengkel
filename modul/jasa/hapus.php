<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$id = $_GET['id'] ?? 0;

if ($id) {
    try {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM jasa_servis WHERE id = ?");
        $stmt->execute([$id]);
        setFlash('success', 'Jasa servis berhasil dihapus.');
    } catch (PDOException $e) {
        setFlash('error', 'Gagal menghapus jasa. Pastikan tidak ada transaksi terkait.');
    }
}

header('Location: index.php');
exit;
