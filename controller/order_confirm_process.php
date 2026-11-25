<?php
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/controller/admin_access.php';
requireAdminRole(['admin', 'super_admin']);
requireAdminCsrfToken();
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';

$order_id = (int)($_POST['order_id'] ?? 0);
if ($order_id <= 0) {
    setOrderActionMessage('Pesanan tidak valid.', 'danger');
    header('Location: /Arunika/view/admin/data_order/index.php');
    exit();
}

$stmt = $conn->prepare("UPDATE orders SET status_order = 'processing', tanggal_konfirmasi = NOW() WHERE order_id = ? AND LOWER(status_order) = 'pending'");
$stmt->bind_param('i', $order_id);
$stmt->execute();

if ($stmt->affected_rows === 1) {
    setOrderActionMessage('Pesanan dikonfirmasi dan berstatus sedang diproses.');
} else {
    setOrderActionMessage('Pesanan tidak ditemukan atau statusnya sudah berubah.', 'warning');
}
$stmt->close();

header('Location: /Arunika/view/admin/data_order/index.php');
exit();
