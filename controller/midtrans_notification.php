<?php
// Midtrans Webhook Notification Handler
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';

// Konfigurasi server key Midtrans (sandbox/production)
$server_key = 'Mid-server-vxsYmfYmV9JC_bpbCM3cV_C7'; // Ganti dengan server key kamu

// Ambil raw input
$raw = file_get_contents('php://input');

$notif = json_decode($raw, true);
if (!$notif) {
    error_log('Midtrans webhook received invalid JSON: ' . json_last_error_msg());
    http_response_code(400);
    echo 'Invalid JSON';
    exit();
}

$order_id = $notif['order_id'] ?? null;
$status = $notif['transaction_status'] ?? null;
$type = $notif['payment_type'] ?? null;
$fraud = $notif['fraud_status'] ?? null;
$payment_link_id = $notif['metadata']['extra_info']['payment_link_id'] ?? null;
$status_code = $notif['status_code'] ?? null;
$gross_amount = $notif['gross_amount'] ?? null;
$signature_key = $notif['signature_key'] ?? null;

// Validasi signature_key
$expected_signature = hash('sha512', $order_id . $status_code . $gross_amount . $server_key);
if ($signature_key !== $expected_signature) {
    error_log('Midtrans webhook signature validation failed for order ' . (string)$order_id);
    http_response_code(403);
    echo 'Invalid signature';
    exit();
}

if ($order_id && $status) {
    $payment_status = null;
    if ($status === 'capture') {
        $payment_status = $type === 'credit_card' && $fraud === 'challenge' ? 'challenge' : 'settlement';
    } elseif (in_array($status, ['settlement', 'pending', 'deny', 'expire', 'cancel'], true)) {
        $payment_status = $status;
    }

    if ($payment_status !== null) {
        $database_order_id = null;
        $stmt = $conn->prepare("SELECT order_id FROM orders WHERE nomor_order = ? LIMIT 1");
        $stmt->bind_param('s', $order_id);
        $stmt->execute();
        $stmt->bind_result($database_order_id);
        $stmt->fetch();
        $stmt->close();

        if ($database_order_id === null && is_string($payment_link_id) && $payment_link_id !== '') {
            $matching_order_ids = [];
            $stmt = $conn->prepare("SELECT order_id FROM orders WHERE LOCATE(?, payment_link) > 0 LIMIT 2");
            $stmt->bind_param('s', $payment_link_id);
            $stmt->execute();
            $stmt->bind_result($matching_order_id);
            while ($stmt->fetch()) {
                $matching_order_ids[] = (int)$matching_order_id;
            }
            $stmt->close();

            if (count($matching_order_ids) === 1) {
                $database_order_id = $matching_order_ids[0];
            } elseif (count($matching_order_ids) > 1) {
                error_log('Midtrans webhook payment link matched multiple local orders: ' . $payment_link_id);
            }
        }

        if ($database_order_id === null) {
            error_log('Midtrans webhook order was not found in the selected database: ' . $order_id);
        } else {
            $database_order_id = (int)$database_order_id;
            if (is_string($type) && $type !== '') {
                $stmt = $conn->prepare("UPDATE orders SET status_pembayaran = ?, metode_pembayaran = ? WHERE order_id = ?");
                $stmt->bind_param('ssi', $payment_status, $type, $database_order_id);
            } else {
                $stmt = $conn->prepare("UPDATE orders SET status_pembayaran = ? WHERE order_id = ?");
                $stmt->bind_param('si', $payment_status, $database_order_id);
            }
            $stmt->execute();
            $updatedRows = $stmt->affected_rows;
            $stmt->close();

            if ($updatedRows > 0) {
                error_log(sprintf(
                    'Midtrans webhook updated order %s: status=%s payment_type=%s',
                    $order_id,
                    $payment_status,
                    is_string($type) ? $type : ''
                ));
            } else {
                error_log('Midtrans webhook had no changes for order ' . $order_id);
            }
        }
    }
}

http_response_code(200);
echo 'OK';