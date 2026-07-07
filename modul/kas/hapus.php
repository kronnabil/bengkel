<?php
// modul/kas/hapus.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$id = (int)($_GET['id'] ?? 0);
$db = getDB();
$stmt = $db->prepare("SELECT * FROM kas_operasional WHERE id = ? AND jenis = 'keluar'");
$stmt->execute([$id]);
$k = $stmt->fetch();

if (!$k) {
    setFlash('error', 'Pengeluaran tidak ditemukan.');
} else {
    try {
        $db->prepare("DELETE FROM kas_operasional WHERE id = ?")->execute([$id]);
        logActivity('hapus_kas_keluar', 'kas_operasional', $id, "Hapus pengeluaran: {$k['kategori']} (" . rupiah($k['nominal']) . ")");
        setFlash('success', 'Pengeluaran berhasil dihapus.');
    } catch (PDOException $e) {
        setFlash('error', 'Tidak bisa menghapus: ' . $e->getMessage());
    }
}

header('Location: index.php');
exit;
