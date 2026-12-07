<?php require_once __DIR__ . '/../includes/auth.php';
unset($_SESSION['admin_id'], $_SESSION['admin_name']); session_regenerate_id(true);
header('Location: ' . BASE_URL . '/admin/index.php'); exit;
