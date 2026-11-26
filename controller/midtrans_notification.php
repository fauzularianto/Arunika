<?php
// Midtrans Webhook Notification Handler
error_log('Midtrans notification endpoint reached.');
define('ARUNIKA_SKIP_DISCOUNT_SYNC', true);
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';
error_log('Midtrans notification database connection initialized.');

if (!isset($conn) || !($conn instanceof mysqli)) {
    error_log('Midtrans notification database connection is unavailable.');
    http_response_code(500);
    exit('Database connection unavailable');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function recordMidtransNotificationLog($conn, $event, $outcome, $httpStatus, $message, $signatureValid, $matchedOrderId)
{
    try {
        $orderId = isset($event['order_id']) ? substr($event['order_id'], 0, 255) : null;
        $transactionId = isset($event['transaction_id']) ? substr($event['transaction_id'], 0, 100) : null;
        $transactionStatus = isset($event['transaction_status']) ? substr($event['transaction_status'], 0, 50) : null;
        $paymentType = isset($event['payment_type']) ? substr($event['payment_type'], 0, 50) : null;
        $signatureValid = $signatureValid === null ? null : (int)$signatureValid;
        $matchedOrderId = $matchedOrderId === null ? null : (int)$matchedOrderId;
        $message = substr($message, 0, 500);

        $stmt = $conn->prepare(
            "INSERT INTO midtrans_log
                (order_id, transaction_id, transaction_status, payment_type, signature_valid, matched_order_id, outcome, http_status, message)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'ssssiisis',
            $orderId,
            $transactionId,
            $transactionStatus,
            $paymentType,
            $signatureValid,
            $matchedOrderId,
            $outcome,
            $httpStatus,
            $message
        );
        $stmt->execute();
        $stmt->close();
        return true;
    } catch (Throwable $exception) {
        error_log('Midtrans notification could not be written to midtrans_log: ' . $exception->getMessage());
        return false;
    }
}

function finishMidtransNotification($conn, $event, $outcome, $httpStatus, $message, $signatureValid = null, $matchedOrderId = null, $responseMessage = null)
{
    if (!recordMidtransNotificationLog($conn, $event, $outcome, $httpStatus, $message, $signatureValid, $matchedOrderId)) {
        http_response_code(500);
        echo 'Unable to record notification';
        exit();
    }

    http_response_code($httpStatus);
    echo $httpStatus >= 200 && $httpStatus < 300 ? 'OK' : ($responseMessage === null ? $message : $responseMessage);
    exit();
}

// Konfigurasi server key Midtrans (sandbox/production)
$server_key = 'Mid-server-vxsYmfYmV9JC_bpbCM3cV_C7'; // Ganti dengan server key kamu

$event = [
    'order_id' => null,
    'transaction_id' => null,
    'transaction_status' => null,
    'payment_type' => null,
];

// Ambil raw input
$raw = file_get_contents('php://input');

$notif = json_decode($raw, true);
if (!is_array($notif)) {
    error_log('Midtrans webhook received invalid JSON: ' . json_last_error_msg());
    finishMidtransNotification($conn, $event, 'error', 400, 'Invalid JSON');
}

$order_id = $notif['order_id'] ?? null;
$status = $notif['transaction_status'] ?? null;
$type = $notif['payment_type'] ?? null;
$event['order_id'] = is_scalar($order_id) ? substr((string)$order_id, 0, 255) : null;
$event['transaction_id'] = isset($notif['transaction_id']) && is_scalar($notif['transaction_id'])
    ? substr((string)$notif['transaction_id'], 0, 100)
    : null;
$event['transaction_status'] = is_scalar($status) ? substr((string)$status, 0, 50) : null;
$event['payment_type'] = is_scalar($type) ? substr((string)$type, 0, 50) : null;
$fraud = $notif['fraud_status'] ?? null;
$payment_link_id = $notif['metadata']['extra_info']['payment_link_id'] ?? null;
$status_code = $notif['status_code'] ?? null;
$gross_amount = $notif['gross_amount'] ?? null;
$signature_key = $notif['signature_key'] ?? null;

if (!is_scalar($order_id) || (string)$order_id === ''
    || !is_scalar($status_code) || !is_scalar($gross_amount)
    || !is_string($signature_key) || $signature_key === '') {
    error_log('Midtrans webhook is missing signature fields or order ID.');
    finishMidtransNotification($conn, $event, 'error', 400, 'Missing notification fields');
}

$order_id = (string)$order_id;
$status = is_scalar($status) ? (string)$status : '';

// Validasi signature_key
$expected_signature = hash('sha512', $order_id . $status_code . $gross_amount . $server_key);
if (!hash_equals($expected_signature, $signature_key)) {
    error_log('Midtrans webhook signature validation failed for order ' . (string)$order_id);
    finishMidtransNotification($conn, $event, 'error', 403, 'Invalid signature', 0);
}
$signature_valid = 1;

if ($status === '') {
    error_log('Midtrans webhook is missing transaction_status for order ' . $order_id);
    finishMidtransNotification($conn, $event, 'error', 400, 'Missing transaction status', $signature_valid);
}
error_log(sprintf(
    'Midtrans webhook received order %s: status=%s payment_type=%s',
    $order_id,
    $status,
    is_string($type) ? $type : ''
));

if ($order_id && $status) {
    $database_order_id = null;
    try {

    $payment_status = null;

    if ($status === 'capture') {

        $payment_status = (
            $type === 'credit_card' && $fraud === 'challenge'
        ) ? 'challenge' : 'settlement';

    } elseif (in_array($status, [
        'settlement',
        'pending',
        'deny',
        'expire',
        'cancel'
    ], true)) {

        $payment_status = $status;
    }

    if ($payment_status === null) {
        finishMidtransNotification(
            $conn,
            $event,
            'error',
            422,
            'Unsupported transaction status',
            $signature_valid
        );
    }


    if ($payment_status !== null) {
        $stmt = $conn->prepare("SELECT order_id FROM orders WHERE nomor_order = ? LIMIT 1");
        $stmt->bind_param('s', $order_id);
        $stmt->execute();
        $stmt->bind_result($database_order_id);
        $stmt->fetch();
        $stmt->close();

        if ($database_order_id === null) {
            $prefix_order_ids = [];
            $stmt = $conn->prepare("SELECT order_id FROM orders WHERE ? LIKE CONCAT(nomor_order, '-%') LIMIT 2");
            $stmt->bind_param('s', $order_id);
            $stmt->execute();
            $stmt->bind_result($matching_order_id);
            while ($stmt->fetch()) {
                $prefix_order_ids[] = (int)$matching_order_id;
            }
            $stmt->close();

            if (count($prefix_order_ids) === 1) {
                $database_order_id = $prefix_order_ids[0];
            } elseif (count($prefix_order_ids) > 1) {
                error_log('Midtrans webhook order ID prefix matched multiple local orders: ' . $order_id);
                finishMidtransNotification($conn, $event, 'error', 409, 'Ambiguous order ID', $signature_valid);
            }
        }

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
                finishMidtransNotification($conn, $event, 'error', 409, 'Ambiguous payment link', $signature_valid);
            }
        }

        if ($database_order_id === null) {
            error_log('Midtrans webhook order was not found in the selected database: ' . $order_id);
            finishMidtransNotification($conn, $event, 'error', 404, 'Order not found', $signature_valid);
        } else {
            $database_order_id = (int)$database_order_id;
            if (is_string($type) && $type !== '') {
                $stmt = $conn->prepare(
                    "UPDATE orders
                     SET status_pembayaran = CASE
                            WHEN status_pembayaran = 'settlement' AND ? <> 'settlement'
                            THEN status_pembayaran
                            ELSE ?
                         END,
                         payment_simulated = CASE
                            WHEN ? = 'settlement' THEN 0
                            ELSE payment_simulated
                         END,
                         metode_pembayaran = ?
                     WHERE order_id = ?"
                );
                $stmt->bind_param(
                    'ssssi',
                    $payment_status,
                    $payment_status,
                    $payment_status,
                    $type,
                    $database_order_id
                );
            } else {
                $stmt = $conn->prepare(
                    "UPDATE orders
                     SET status_pembayaran = CASE
                            WHEN status_pembayaran = 'settlement' AND ? <> 'settlement'
                            THEN status_pembayaran
                            ELSE ?
                         END,
                         payment_simulated = CASE
                            WHEN ? = 'settlement' THEN 0
                            ELSE payment_simulated
                         END
                     WHERE order_id = ?"
                );
                $stmt->bind_param('sssi', $payment_status, $payment_status, $payment_status, $database_order_id);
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

            finishMidtransNotification(
                $conn,
                $event,
                'success',
                200,
                $updatedRows > 0 ? 'Order updated' : 'Notification processed with no database changes',
                $signature_valid,
                $database_order_id
            );
        }
    }
    } catch (Throwable $exception) {
        error_log('Midtrans notification database operation failed: ' . $exception->getMessage());
        finishMidtransNotification(
            $conn,
            $event,
            'error',
            500,
            'Database operation failed: ' . $exception->getMessage(),
            $signature_valid,
            $database_order_id,
            'Internal server error'
        );
    }
}

finishMidtransNotification($conn, $event, 'error', 400, 'Missing order ID or transaction status', $signature_valid);