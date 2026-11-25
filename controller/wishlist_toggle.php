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
$furnitureId = filter_input(INPUT_POST, 'furniture_id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';

if (!$furnitureId || $furnitureId < 1 || !in_array($action, ['add', 'remove'], true)) {
    $_SESSION['message'] = 'Permintaan wishlist tidak valid.';
    $_SESSION['message_type'] = 'danger';
    header('Location: /Arunika/view/user/wishlist.php');
    exit();
}

if ($action === 'add') {
    $check = $conn->prepare('SELECT furniture_id FROM furniture WHERE furniture_id = ? AND is_active = 1');
    $check->bind_param('i', $furnitureId);
    $check->execute();
    $check->store_result();
    if ($check->num_rows === 0) {
        $check->close();
        $_SESSION['message'] = 'Produk tidak tersedia.';
        $_SESSION['message_type'] = 'danger';
        header('Location: /Arunika/view/user/product/furniture.php');
        exit();
    }
    $check->close();

    $stmt = $conn->prepare('INSERT IGNORE INTO wishlist (user_id, furniture_id) VALUES (?, ?)');
    $stmt->bind_param('ii', $userId, $furnitureId);
    $stmt->execute();
    $_SESSION['message'] = $stmt->affected_rows === 1
        ? 'Produk ditambahkan ke wishlist.'
        : 'Produk sudah ada di wishlist.';
    $_SESSION['message_type'] = 'success';
    $stmt->close();
    header('Location: /Arunika/view/user/product/detail.php?id=' . $furnitureId);
    exit();
}

$stmt = $conn->prepare('DELETE FROM wishlist WHERE user_id = ? AND furniture_id = ?');
$stmt->bind_param('ii', $userId, $furnitureId);
$stmt->execute();
$_SESSION['message'] = $stmt->affected_rows > 0 ? 'Produk dihapus dari wishlist.' : 'Produk tidak ditemukan di wishlist.';
$_SESSION['message_type'] = $stmt->affected_rows > 0 ? 'success' : 'warning';
$stmt->close();
header('Location: /Arunika/view/user/wishlist.php');
exit();
