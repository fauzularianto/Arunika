<?php
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/controller/admin_access.php';
requireAdminRole(['super_admin']);
requireAdminCsrfToken();
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';
$order_id = (int)($_POST['order_id'] ?? 0);
$status_order = $_POST['status_order'] ?? '';
$alamat_pengiriman = $_POST['alamat_pengiriman'] ?? '';
$nama_penerima = $_POST['nama_penerima'] ?? '';
$no_hp_penerima = $_POST['no_hp_penerima'] ?? '';
$catatan = $_POST['catatan'] ?? '';
if (
    $order_id > 0
    && in_array($status_order, ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'], true)
    && $alamat_pengiriman !== ''
    && $nama_penerima !== ''
    && $no_hp_penerima !== ''
) {
    $stmt = $conn->prepare("UPDATE orders SET status_order=?, alamat_pengiriman=?, nama_penerima=?, no_hp_penerima=?, catatan=? WHERE order_id=?");
    $stmt->bind_param('sssssi', $status_order, $alamat_pengiriman, $nama_penerima, $no_hp_penerima, $catatan, $order_id);
    if ($stmt->execute()) {
        setOrderActionMessage('Order berhasil diupdate!');
    } else {
        setOrderActionMessage('Gagal update order.', 'danger');
    }
    $stmt->close();
} else {
    setOrderActionMessage('Data order tidak valid atau tidak lengkap.', 'danger');
}
header('Location: ../view/admin/data_order/index.php');
exit(); 