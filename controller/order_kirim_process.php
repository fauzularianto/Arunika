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

$conn->begin_transaction();
$stmt = $conn->prepare("UPDATE orders SET status_order = 'shipped', tanggal_pengiriman = NOW() WHERE order_id = ? AND LOWER(status_order) IN ('processing', 'confirmed', 'sedang diproses')");
$stmt->bind_param('i', $order_id);
$stmt->execute();
$orderUpdated = $stmt->affected_rows === 1;
$stmt->close();

if (!$orderUpdated) {
    $conn->rollback();
    setOrderActionMessage('Pesanan tidak ditemukan atau belum berstatus sedang diproses.', 'warning');
    header('Location: /Arunika/view/admin/data_order/index.php');
    exit();
}

$stmt = $conn->prepare("SELECT furniture_id, jumlah FROM detail_order WHERE order_id = ?");
$stmt->bind_param('i', $order_id);
$stmt->execute();
$stmt->bind_result($furniture_id, $jumlah);
$details = [];
while ($stmt->fetch()) {
    $details[] = ['furniture_id' => (int)$furniture_id, 'jumlah' => (int)$jumlah];
}
$stmt->close();

if (empty($details)) {
    $conn->rollback();
    setOrderActionMessage('Pesanan tidak memiliki detail produk.', 'danger');
    header('Location: /Arunika/view/admin/data_order/index.php');
    exit();
}

foreach ($details as $item) {
    $stmt = $conn->prepare("UPDATE furniture SET stok = stok - ? WHERE furniture_id = ? AND stok >= ?");
    $stmt->bind_param('iii', $item['jumlah'], $item['furniture_id'], $item['jumlah']);
    $stmt->execute();
    $stockUpdated = $stmt->affected_rows === 1;
    $stmt->close();

    if (!$stockUpdated) {
        $conn->rollback();
        setOrderActionMessage('Stok produk tidak mencukupi; pesanan belum dapat dikirim.', 'danger');
        header('Location: /Arunika/view/admin/data_order/index.php');
        exit();
    }
}

$conn->commit();
setOrderActionMessage('Pesanan berstatus sedang dikirim.');
header('Location: /Arunika/view/admin/data_order/index.php');
exit();
