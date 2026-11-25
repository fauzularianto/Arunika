<?php
function requireAdminRole(array $allowedRoles)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['admin_id'])) {
        header('Location: /Arunika/view/admin/auth/signin.php');
        exit();
    }

    if (!in_array($_SESSION['admin_role'] ?? '', $allowedRoles, true)) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}

function adminCsrfToken()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['admin_csrf_token'])) {
        $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['admin_csrf_token'];
}

function requireAdminCsrfToken()
{
    $submittedToken = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['admin_csrf_token'] ?? '';

    if (
        ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
        || !is_string($submittedToken)
        || !is_string($sessionToken)
        || $sessionToken === ''
        || !hash_equals($sessionToken, $submittedToken)
    ) {
        http_response_code(400);
        exit('Permintaan tidak valid.');
    }
}

function setOrderActionMessage($message, $type = 'success')
{
    $_SESSION['order_action_message'] = [
        'message' => $message,
        'type' => $type,
    ];
}
