<?php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$id = $_GET['id'] ?? 0;

if ($id && $id != currentUser()['id']) {
    try {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        setFlash('success', 'User berhasil dihapus.');
    } catch (PDOException $e) {
        setFlash('error', 'Gagal menghapus user. Pastikan tidak ada transaksi terkait.');
    }
} else {
    setFlash('error', 'Tidak dapat menghapus akun sendiri.');
}

header('Location: index.php');
exit;
