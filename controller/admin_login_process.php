<?php
session_start();
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
if (!is_string($username) || !is_string($password) || $username === '' || $password === '') {
    header('Location: /Arunika/view/admin/auth/signin.php?error=1');
    exit();
}

$stmt = $conn->prepare("SELECT admin_id, username, password, role FROM admin WHERE username = ? LIMIT 1");
$stmt->bind_param('s', $username);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (
    !$admin
    || !in_array($admin['role'], ['admin', 'super_admin'], true)
    || !password_verify($password, $admin['password'])
) {
    header('Location: /Arunika/view/admin/auth/signin.php?error=1');
    exit();
}

session_regenerate_id(true);
$_SESSION['admin_id'] = (int)$admin['admin_id'];
$_SESSION['admin_username'] = $admin['username'];
$_SESSION['admin_role'] = $admin['role'];

$stmt = $conn->prepare("UPDATE admin SET last_login = NOW() WHERE admin_id = ?");
$stmt->bind_param('i', $_SESSION['admin_id']);
$stmt->execute();
$stmt->close();

header('Location: /Arunika/view/admin/home/index.php');
exit();
