<?php
$databaseTarget = strtolower(trim((string)(getenv('ARUNIKA_DB_CONNECTION') ?: '')));
if ($databaseTarget !== '' && !in_array($databaseTarget, ['local', 'hosting'], true)) {
    http_response_code(500);
    die('ARUNIKA_DB_CONNECTION harus bernilai local atau hosting.');
}

$requestHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
$requestHost = (string)preg_replace('/:\d+$/', '', $requestHost);
$isLocalHost = in_array($requestHost, ['localhost', '127.0.0.1'], true);
$isNgrokHost = preg_match('/(?:^|\.)ngrok(?:-free)?\.(?:app|dev|io)$/', $requestHost) === 1;

if ($databaseTarget === 'local' || ($databaseTarget === '' && ($isLocalHost || $isNgrokHost))) {
    include_once __DIR__ . '/connect_local.php';
} else {
    include_once __DIR__ . '/connect_hosting.php';
}

$skipDiscountSync = defined('ARUNIKA_SKIP_DISCOUNT_SYNC') && ARUNIKA_SKIP_DISCOUNT_SYNC;
if (!$skipDiscountSync && isset($conn) && $conn) {
    $result = $conn->query("CALL sinkronkan_harga_diskon()");
    if (!$result) {
        die("Gagal sinkronisasi harga diskon: " . $conn->error);
    }
    if (method_exists($conn, 'next_result')) {
        while ($conn->more_results() && $conn->next_result()) {
            if ($conn->store_result()) {
                $conn->free_result();
            }
        }
    }
}
?>