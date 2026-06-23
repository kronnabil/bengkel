<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$id = $_GET['id'] ?? 0;

if ($id) {
    try {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM pelanggan WHERE id = ?");
        $stmt->execute([$id]);
        setFlash('success', 'Pelanggan berhasil dihapus.');
    } catch (PDOException $e) {
        setFlash('error', 'Gagal menghapus pelanggan. Pastikan tidak ada transaksi terkait.');
    }
}

header('Location: index.php');
exit;
