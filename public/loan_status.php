<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/loan_service.php';

requireAuth();

if (!isset($_GET['id'], $_GET['status'])) {
    header('Location: ' . appUrl('dashboard.php'));
    exit;
}

$id = (int)$_GET['id'];
$status = $_GET['status'];
setLoanStatus($id, $status);

header('Location: ' . appUrl('dashboard.php'));
exit;
