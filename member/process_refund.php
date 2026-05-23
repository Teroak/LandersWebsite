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

// Verify order belongs to member AND is delivered with a completed payment
$stmt = $pdo->prepare("
    SELECT o.Order_ID, o.Order_TotalAmount, p.Pay_ID 
    FROM `ORDER` o 
    JOIN PAYMENT p ON o.Order_ID = p.Order_ID 
    WHERE o.Order_ID = ? 
      AND o.Mem_ID = ? 
      AND o.Order_Status = 'Delivered' 
      AND p.Pay_Status = 'Completed'
    LIMIT 1
");
$stmt->execute([$orderId, $memId]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: /landers2/member/dashboard.php?error=Order+not+eligible+for+refund');
    exit;
}

// Check no existing pending/approved refund
$check = $pdo->prepare("SELECT Ref_ID FROM REFUND WHERE Order_ID = ? AND Ref_Status IN ('Requested','Approved')");
$check->execute([$orderId]);
if ($check->rowCount() > 0) {
    header('Location: /landers2/member/dashboard.php?error=Refund+already+requested');
    exit;
}

$fullReason = $reason . ($details ? ': ' . $details : '');

$stmt = $pdo->prepare("
    INSERT INTO REFUND (Order_ID, Pay_ID, Ref_Amount, Ref_Reason, Ref_Status) 
    VALUES (?, ?, ?, ?, 'Requested')
");
$stmt->execute([$orderId, $order['Pay_ID'], $order['Order_TotalAmount'], $fullReason]);

header('Location: /landers2/member/dashboard.php?success=Refund+request+submitted+successfully');
exit;
