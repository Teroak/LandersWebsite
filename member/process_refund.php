<?php
require_once '../config.php';
if (!isLoggedIn() || $_SESSION['user_type'] !== 'Member') {
    header('Location: /landers2/login.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /landers2/member/dashboard.php'); exit;
}

$memId   = $_SESSION['user_id'];
$orderId = intval($_POST['order_id'] ?? 0);
$reason  = trim($_POST['reason'] ?? '');
$details = trim($_POST['details'] ?? '');

if (!$orderId || !$reason) {
    header('Location: /landers2/member/dashboard.php?error=Missing+refund+details');
    exit;
}

$order = $firebase->getOrder($orderId, $memId);
if (!$order || ($order['Order_Status'] ?? '') !== 'Delivered' || ($order['Pay_Status'] ?? '') !== 'Completed') {
    header('Location: /landers2/member/dashboard.php?error=Order+not+eligible+for+refund');
    exit;
}

if ($firebase->hasActiveRefund($orderId)) {
    header('Location: /landers2/member/dashboard.php?error=Refund+already+requested');
    exit;
}

$fullReason = $reason . ($details ? ': ' . $details : '');
$firebase->createRefund($orderId, (int)($order['Pay_ID'] ?? 0), $memId, (float)$order['Order_TotalAmount'], $fullReason);

header('Location: /landers2/member/dashboard.php?success=Refund+request+submitted+successfully');
exit;
