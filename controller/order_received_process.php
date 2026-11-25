<?php
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/controller/admin_access.php';
requireAdminRole(['admin', 'super_admin']);
requireAdminCsrfToken();
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';

$orderId = (int)($_POST['order_id'] ?? 0);
if ($orderId <= 0) {
    setOrderActionMessage('Pesanan tidak valid.', 'danger');
    header('Location: /Arunika/view/admin/data_order/index.php');
    exit();
}

$stmt = $conn->prepare(
    "UPDATE orders
     SET status_order = 'delivered', tanggal_diterima = NOW()
     WHERE order_id = ?
       AND LOWER(status_order) IN ('shipped', 'sedang dikirim')"
);
$stmt->bind_param('i', $orderId);
$stmt->execute();
$updated = $stmt->affected_rows === 1;
$stmt->close();

if ($updated) {
    setOrderActionMessage('Pesanan telah diterima dan statusnya selesai.');
} else {
    setOrderActionMessage('Pesanan tidak ditemukan atau belum berstatus sedang dikirim.', 'warning');
}

header('Location: /Arunika/view/admin/data_order/index.php');
exit();
