<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: /Arunika/view/auth/login.php');
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';

$userId = (int)$_SESSION['user_id'];
$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$furnitureId = filter_input(INPUT_POST, 'furniture_id', FILTER_VALIDATE_INT);
$rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
$commentInput = $_POST['komentar'] ?? '';
$comment = is_string($commentInput) ? trim($commentInput) : '';

if (!$orderId || $orderId < 1 || !$furnitureId || $furnitureId < 1 || !$rating || $rating < 1 || $rating > 5 || !is_string($commentInput) || mb_strlen($comment) > 2000) {
    $_SESSION['message'] = 'Data ulasan tidak valid. Pastikan rating 1 sampai 5 dan komentar maksimal 2.000 karakter.';
    $_SESSION['message_type'] = 'danger';
    header('Location: /Arunika/view/user/review_pending.php');
    exit();
}

$purchase = $conn->prepare(
    "SELECT o.order_id
     FROM orders o
     JOIN detail_order d ON d.order_id = o.order_id
     WHERE o.order_id = ?
       AND o.user_id = ?
       AND LOWER(o.status_order) = 'delivered'
       AND d.furniture_id = ?
     LIMIT 1"
);
$purchase->bind_param('iii', $orderId, $userId, $furnitureId);
$purchase->execute();
$purchase->store_result();
if ($purchase->num_rows !== 1) {
    $purchase->close();
    $_SESSION['message'] = 'Produk ini belum dapat diulas.';
    $_SESSION['message_type'] = 'danger';
    header('Location: /Arunika/view/user/review_pending.php');
    exit();
}
$purchase->close();

$duplicate = $conn->prepare('SELECT review_id FROM review WHERE user_id = ? AND furniture_id = ? AND order_id = ?');
$duplicate->bind_param('iii', $userId, $furnitureId, $orderId);
$duplicate->execute();
$duplicate->store_result();
if ($duplicate->num_rows > 0) {
    $duplicate->close();
    $_SESSION['message'] = 'Anda sudah mengulas produk ini untuk pesanan tersebut.';
    $_SESSION['message_type'] = 'warning';
    header('Location: /Arunika/view/user/review_pending.php');
    exit();
}
$duplicate->close();

$stmt = $conn->prepare(
    'INSERT INTO review (user_id, furniture_id, order_id, rating, komentar, is_verified)
     VALUES (?, ?, ?, ?, ?, 1)'
);
$stmt->bind_param('iiiis', $userId, $furnitureId, $orderId, $rating, $comment);
$stmt->execute();
$stmt->close();

$_SESSION['message'] = 'Ulasan berhasil dikirim.';
$_SESSION['message_type'] = 'success';
header('Location: /Arunika/view/user/review_pending.php');
exit();
