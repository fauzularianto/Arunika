<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false, 'message'=>'Silakan login terlebih dahulu!']);
    exit();
}
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';
$keranjang_id = (int)($_POST['keranjang_id'] ?? 0);
$action = strtolower(trim((string)($_POST['action'] ?? '')));
if (!$keranjang_id) {
    echo json_encode(['success'=>false, 'message'=>'ID barang keranjang tidak terkirim. Muat ulang halaman lalu coba lagi.']);
    exit();
}
if (!in_array($action, ['plus','minus'], true)) {
    echo json_encode(['success'=>false, 'message'=>'Aksi perubahan jumlah tidak valid!']);
    exit();
}
// Ambil data keranjang dan stok furniture
$stmt = $conn->prepare('SELECT k.jumlah, k.harga_satuan, f.stok FROM keranjang k JOIN furniture f ON k.furniture_id = f.furniture_id WHERE k.keranjang_id = ? AND k.user_id = ?');
$stmt->bind_param('ii', $keranjang_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows < 1) {
    $stmt->close();
    echo json_encode(['success'=>false, 'message'=>'Data keranjang tidak ditemukan!']);
    exit();
}
$row = $result->fetch_assoc();
$stmt->close();
$jumlah = (int)$row['jumlah'];
$stok = (int)$row['stok'];
if ($action == 'plus' && $jumlah < $stok) $jumlah++;
if ($action == 'minus' && $jumlah > 1) $jumlah--;
$subtotal = $jumlah * (float)$row['harga_satuan'];
$update = $conn->prepare('UPDATE keranjang SET jumlah = ?, subtotal = ?, updated_at = NOW() WHERE keranjang_id = ? AND user_id = ?');
$update->bind_param('idii', $jumlah, $subtotal, $keranjang_id, $_SESSION['user_id']);
$update->execute();
$update->close();
$stockLimitReached = $action === 'plus' && $jumlah >= $stok;
$message = $stockLimitReached ? 'Jumlah sudah mencapai stok tersedia.' : '';
echo json_encode(['success'=>true, 'message'=>$message, 'jumlah'=>$jumlah]);