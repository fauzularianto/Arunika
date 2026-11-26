<?php
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: /Arunika/view/auth/login.php');
    exit();
}
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$user_id = (int)$_SESSION['user_id'];
$rawCartIds = $_POST['keranjang_ids'] ?? '';
$submittedIds = is_array($rawCartIds)
    ? $rawCartIds
    : explode(',', (string)$rawCartIds);
$keranjang_ids = [];
foreach ($submittedIds as $submittedId) {
    if (!is_scalar($submittedId) || !ctype_digit((string)$submittedId)) {
        continue;
    }

    $cartId = (int)$submittedId;
    if ($cartId > 0 && !in_array($cartId, $keranjang_ids, true)) {
        $keranjang_ids[] = $cartId;
    }
}

if (empty($keranjang_ids)) {
    http_response_code(400);
    exit('Tidak ada barang yang dipilih.');
}

// Ambil data user
$stmt = $conn->prepare("SELECT nama, email, alamat, no_hp FROM user WHERE user_id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$stmt->bind_result($nama, $email_user, $alamat, $no_hp);
if (!$stmt->fetch()) {
    $stmt->close();
    http_response_code(404);
    exit('Data pengguna tidak ditemukan.');
}
$stmt->close();

// Ambil data keranjang
$placeholders = implode(',', array_fill(0, count($keranjang_ids), '?'));
$types = str_repeat('i', count($keranjang_ids)) . 'i';
$params = $keranjang_ids;
$params[] = $user_id;
$sql = "SELECT k.*, f.nama_furniture, f.harga FROM keranjang k JOIN furniture f ON k.furniture_id = f.furniture_id WHERE k.keranjang_id IN ($placeholders) AND k.user_id = ?";
$stmt = $conn->prepare($sql);
$bindParams = [$types];
foreach ($params as $key => $value) {
    $bindParams[] = &$params[$key];
}
call_user_func_array([$stmt, 'bind_param'], $bindParams);
$stmt->execute();
$res = $stmt->get_result();
$items = [];
$total = 0;
while ($row = $res->fetch_assoc()) {
    $row['harga'] = (int)$row['harga'];
    $row['subtotal'] = $row['harga'] * (int)$row['jumlah'];
    $items[] = $row;
    $total += $row['subtotal'];
}
$stmt->close();

if (empty($items) || count($items) !== count($keranjang_ids)) {
    http_response_code(400);
    exit('Sebagian barang tidak ditemukan atau bukan milik akun Anda.');
}

$metode_pembayaran = null;
$alamatInput = $_POST['alamat_pengiriman'] ?? $alamat;
$namaInput = $_POST['nama_penerima'] ?? $nama;
$phoneInput = $_POST['no_hp_penerima'] ?? $no_hp;
$noteInput = $_POST['catatan'] ?? '';
$alamat_pengiriman = is_scalar($alamatInput) ? trim((string)$alamatInput) : '';
$nama_penerima = is_scalar($namaInput) ? trim((string)$namaInput) : '';
$no_hp_penerima = is_scalar($phoneInput) ? trim((string)$phoneInput) : '';
$catatan = is_scalar($noteInput) ? trim((string)$noteInput) : '';

if ($alamat_pengiriman === '' || $nama_penerima === '' || $no_hp_penerima === '') {
    http_response_code(400);
    exit('Nama penerima, nomor HP, dan alamat pengiriman wajib diisi.');
}

$status_order = 'pending';
$new_id_order = 0;
$order_id = '';
$transactionStarted = false;

try {
    $conn->begin_transaction();
    $transactionStarted = true;

    $stmt = $conn->prepare(
        "INSERT INTO orders
            (user_id, total_harga, status_order, metode_pembayaran,
             alamat_pengiriman, nama_penerima, no_hp_penerima, catatan)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param(
        'idssssss',
        $user_id,
        $total,
        $status_order,
        $metode_pembayaran,
        $alamat_pengiriman,
        $nama_penerima,
        $no_hp_penerima,
        $catatan
    );
    $stmt->execute();
    $new_id_order = (int)$stmt->insert_id;
    $stmt->close();

    $stmt = $conn->prepare("SELECT nomor_order FROM orders WHERE order_id = ? LIMIT 1");
    $stmt->bind_param('i', $new_id_order);
    $stmt->execute();
    $stmt->bind_result($order_id);
    if (!$stmt->fetch()) {
        $stmt->close();
        throw new RuntimeException('Gagal mendapatkan nomor pesanan.');
    }
    $stmt->close();

    $detailStmt = $conn->prepare(
        "INSERT INTO detail_order
            (order_id, furniture_id, jumlah, harga_satuan, subtotal)
         VALUES (?, ?, ?, ?, ?)"
    );
    foreach ($items as $item) {
        $furniture_id = (int)$item['furniture_id'];
        $jumlah = (int)$item['jumlah'];
        $harga = (float)$item['harga'];
        $subtotal = (float)$item['subtotal'];
        $detailStmt->bind_param(
            'iiidd',
            $new_id_order,
            $furniture_id,
            $jumlah,
            $harga,
            $subtotal
        );
        $detailStmt->execute();
    }
    $detailStmt->close();

    $conn->commit();
    $transactionStarted = false;
} catch (Throwable $exception) {
    if ($transactionStarted) {
        try {
            $conn->rollback();
        } catch (Throwable $rollbackException) {
            error_log('Checkout rollback failed: ' . $rollbackException->getMessage());
        }
    }
    error_log('Checkout failed while creating order: ' . $exception->getMessage());
    http_response_code(500);
    exit('Gagal membuat pesanan. Silakan coba kembali.');
}

// Buat item_details untuk Midtrans
$item_details = array_map(function($item) {
    return [
        "id" => (string)$item['furniture_id'],
        "price" => (int)$item['harga'],
        "quantity" => (int)$item['jumlah'],
        "name" => substr((string)$item['nama_furniture'], 0, 50)
    ];
}, $items);

// Data untuk Payment Link API
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$app_base_path = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
$finish_url = $scheme . '://' . $_SERVER['HTTP_HOST'] . $app_base_path . '/view/user/order/index.php';

$data = [
    "transaction_details" => [
        "order_id" => $order_id,
        "gross_amount" => (int)$total
    ],
    "customer_details" => [
        "first_name" => $nama_penerima,
        "email" => $email_user,
        "phone" => $no_hp_penerima,
        "address" => $alamat_pengiriman
    ],
    "item_details" => $item_details,
    "usage_limit" => 1,
    "expiry" => [
        "duration" => 1,
        "unit" => "days"
    ],
    "shipping_address" => [
        "first_name" => $nama_penerima,
        "email" => $email_user,
        "phone" => $no_hp_penerima,
        "address" => $alamat_pengiriman
    ],
    "callbacks" => [
        "finish" => $finish_url
    ]
];

// GUNAKAN SERVER KEY SANDBOX MIDTRANS YANG BENAR!
$server_key = 'Mid-server-vxsYmfYmV9JC_bpbCM3cV_C7'; // Ganti dengan server key sandbox Anda dari dashboard Midtrans
$auth = base64_encode($server_key . ':');

$midtrans_url = 'https://api.sandbox.midtrans.com/v1/payment-links';
$ch = curl_init($midtrans_url);
$requestBody = json_encode($data);
if ($requestBody === false) {
    error_log('Checkout failed to encode the Midtrans request: ' . json_last_error_msg());
    http_response_code(500);
    exit('Data pembayaran tidak dapat diproses.');
}

if ($ch === false || !curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: Basic ' . $auth
    ],
    CURLOPT_POSTFIELDS => $requestBody,
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_TIMEOUT => 45
])) {
    if ($ch !== false) {
        unset($ch);
    }
    error_log('Checkout could not configure the Midtrans cURL request.');
    http_response_code(500);
    exit('Permintaan pembayaran tidak dapat disiapkan.');
}

$response = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false) {
    error_log('Midtrans cURL error: ' . $curlError);
    http_response_code(502);
    exit('Tidak dapat menghubungi layanan pembayaran. Pesanan tersimpan pending; hubungi admin sebelum mencoba checkout ulang.');
}

$result = json_decode($response, true);
if (
    $httpCode < 200 ||
    $httpCode >= 300 ||
    !is_array($result) ||
    empty($result['payment_url'])
) {
    $apiErrors = isset($result['error_messages']) && is_array($result['error_messages'])
        ? implode('; ', array_map('strval', $result['error_messages']))
        : 'Respons Payment Link tidak valid.';
    error_log('Midtrans Payment Link failed. HTTP ' . $httpCode . ': ' . substr($apiErrors, 0, 1000));
    http_response_code(502);
    exit(
        'Gagal membuat Payment Link (HTTP ' . $httpCode . '): ' .
        htmlspecialchars($apiErrors, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') .
        '. Pesanan tersimpan pending; hubungi admin sebelum mencoba checkout ulang.'
    );
}

$payment_link = (string)$result['payment_url'];

try {
    $stmt = $conn->prepare("UPDATE orders SET payment_link = ? WHERE order_id = ?");
    $stmt->bind_param('si', $payment_link, $new_id_order);
    $stmt->execute();
    $stmt->close();

    $deleteStmt = $conn->prepare(
        "DELETE FROM keranjang
         WHERE user_id = ? AND keranjang_id IN ($placeholders)"
    );
    $deleteParams = $keranjang_ids;
    array_unshift($deleteParams, $user_id);
    $deleteTypes = 'i' . str_repeat('i', count($keranjang_ids));
    $deleteBind = [$deleteTypes];
    foreach ($deleteParams as $key => $value) {
        $deleteBind[] = &$deleteParams[$key];
    }
    call_user_func_array([$deleteStmt, 'bind_param'], $deleteBind);
    $deleteStmt->execute();
    $deleteStmt->close();
} catch (Throwable $exception) {
    error_log('Payment Link created but order/cart persistence failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Payment Link dibuat tetapi pesanan perlu diperiksa admin. Jangan membuat pesanan baru.');
}

header('Location: ' . $payment_link, true, 303);
exit();