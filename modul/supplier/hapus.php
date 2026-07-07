<?php
// modul/supplier/hapus.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$id = (int)($_GET['id'] ?? 0);
$db = getDB();
$stmt = $db->prepare("SELECT * FROM supplier WHERE id = ?");
$stmt->execute([$id]);
$s = $stmt->fetch();

if (!$s) {
    setFlash('error', 'Supplier tidak ditemukan.');
} else {
    try {
        $db->prepare("DELETE FROM supplier WHERE id = ?")->execute([$id]);
        logActivity('hapus_supplier', 'supplier', $id, "Hapus supplier: {$s['nama_supplier']}");
        setFlash('success', "Supplier {$s['nama_supplier']} berhasil dihapus.");
    } catch (PDOException $e) {
        setFlash('error', 'Tidak bisa menghapus: ' . $e->getMessage());
    }
}

header('Location: index.php');
exit;
