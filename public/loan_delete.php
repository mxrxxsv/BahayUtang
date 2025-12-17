<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/loan_service.php';

requireAuth();

if (!isset($_GET['id'])) {
    header('Location: ' . appUrl('dashboard.php'));
    exit;
}

$id = (int)$_GET['id'];
deleteLoan($id);
header('Location: ' . appUrl('dashboard.php'));
exit;
