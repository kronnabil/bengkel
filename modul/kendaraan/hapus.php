<?php
// modul/kendaraan/hapus.php
require_once __DIR__ . '/../../config/functions.php';
requireRole('admin');

$id = (int)($_GET['id'] ?? 0);
$db = getDB();
$k  = $db->prepare("SELECT * FROM kendaraan WHERE id = ?");
$k->execute([$id]);
$kendaraan = $k->fetch();

if (!$kendaraan) {
    setFlash('error', 'Kendaraan tidak ditemukan.');
} else {
    try {
        $db->prepare("DELETE FROM kendaraan WHERE id = ?")->execute([$id]);
        logActivity('hapus_kendaraan', 'kendaraan', $id, "Hapus kendaraan: {$kendaraan['no_plat']}");
        setFlash('success', "Kendaraan {$kendaraan['no_plat']} berhasil dihapus.");
    } catch (PDOException $e) {
        setFlash('error', 'Tidak bisa menghapus: ' . $e->getMessage());
    }
}

header('Location: index.php');
exit;
