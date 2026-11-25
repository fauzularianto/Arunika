<?php
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/controller/admin_access.php';
requireAdminRole(['super_admin']);
requireAdminCsrfToken();
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';

$order_id = (int)($_POST['order_id'] ?? 0);
if ($order_id <= 0) {
    setOrderActionMessage('Pesanan tidak valid.', 'danger');
    header('Location: /Arunika/view/admin/data_order/index.php');
    exit();
}

$stmt = $conn->prepare("DELETE FROM orders WHERE order_id = ?");
$stmt->bind_param('i', $order_id);
$stmt->execute();
$deleted = $stmt->affected_rows === 1;
$stmt->close();

if ($deleted) {
    setOrderActionMessage('Pesanan berhasil dihapus.');
} else {
    setOrderActionMessage('Pesanan tidak ditemukan.', 'warning');
}

header('Location: /Arunika/view/admin/data_order/index.php');
exit();
