<?php
session_start();
// Hapus session admin
unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);
unset($_SESSION['admin_role']);
unset($_SESSION['admin_csrf_token']);
// Redirect ke halaman login admin
header('Location: /Arunika/view/admin/auth/signin.php');
exit();