<?php
require_once '../config.php';
if (!isLoggedIn() || $_SESSION['user_type'] !== 'Member') {
    header('Location: /landers2/login.php'); exit;
}

$orderId = intval($_GET['id'] ?? 0);
$memId = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT o.*, p.Pay_TransRefNo, p.Pay_Status FROM `ORDER` o LEFT JOIN PAYMENT p ON o.Order_ID = p.Order_ID WHERE o.Order_ID = ? AND o.Mem_ID = ?");
$stmt->execute([$orderId, $memId]);
$order = $stmt->fetch();
if (!$order) { header('Location: /landers2/member/dashboard.php'); exit; }

$items = $pdo->prepare("SELECT oi.*, p.Prod_Name, p.Prod_ImageURL FROM ORDER_ITEM oi JOIN PRODUCT p ON oi.Prod_ID = p.Prod_ID WHERE oi.Order_ID = ?");
$items->execute([$orderId]);
$orderItems = $items->fetchAll();

require_once '../includes/header.php';
?>

<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 text-center mb-8">
        <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fa-solid fa-check text-green-500 text-4xl"></i>
        </div>
        <h1 class="text-3xl font-extrabold text-gray-900 mb-2">Order Confirmed!</h1>
        <p class="text-gray-500 mb-2">Thank you for your purchase! Your order has been received.</p>
        <div class="inline-block bg-gray-50 border border-gray-200 rounded-lg px-6 py-3 mt-2">
            <span class="text-sm text-gray-600">Order ID:</span>
            <span class="text-xl font-bold text-landers-red ml-2">#<?= str_pad($orderId, 6, '0', STR_PAD_LEFT) ?></span>
        </div>
    </div>

    <!-- Order Details -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
        <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
            <i class="fa-solid fa-receipt text-landers-red"></i> Order Details
        </h2>

        <div class="grid grid-cols-2 gap-4 text-sm mb-6">
            <div class="bg-gray-50 rounded-lg p-3">
                <div class="text-gray-500 text-xs mb-1">Order Date</div>
                <div class="font-semibold"><?= date('M d, Y g:i A', strtotime($order['Order_Date'])) ?></div>
            </div>
            <div class="bg-gray-50 rounded-lg p-3">
                <div class="text-gray-500 text-xs mb-1">Payment Method</div>
                <div class="font-semibold"><?= $order['Order_PaymentMethod'] ?></div>
            </div>
            <div class="bg-gray-50 rounded-lg p-3">
                <div class="text-gray-500 text-xs mb-1">Delivery Method</div>
                <div class="font-semibold"><?= $order['Order_DeliveryMethod'] ?></div>
            </div>
            <div class="bg-gray-50 rounded-lg p-3">
                <div class="text-gray-500 text-xs mb-1">Transaction Ref</div>
                <div class="font-semibold text-xs"><?= htmlspecialchars($order['Pay_TransRefNo'] ?? 'N/A') ?></div>
            </div>
        </div>

        <div class="mb-4">
            <h3 class="text-sm font-semibold text-gray-700 mb-2">Items Ordered:</h3>
            <div class="space-y-2">
                <?php foreach ($orderItems as $item): ?>
                    <div class="flex justify-between text-sm py-2 border-b border-gray-100">
                        <span class="text-gray-700"><?= htmlspecialchars($item['Prod_Name']) ?> <span class="text-gray-400">x<?= $item['OrdItem_Qty'] ?></span></span>
                        <span class="font-semibold"><?= formatPrice($item['OrdItem_Subtotal']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="text-sm space-y-1">
            <div class="flex justify-between"><span class="text-gray-600">Delivery Fee</span><span><?= formatPrice($order['Order_DeliveryFee']) ?></span></div>
            <div class="flex justify-between font-bold text-base pt-2 border-t border-gray-100">
                <span>Total Paid</span>
                <span class="text-landers-red"><?= formatPrice($order['Order_TotalAmount']) ?></span>
            </div>
        </div>
    </div>

    <!-- Delivery Address -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-8">
        <h2 class="text-lg font-bold text-gray-900 mb-3 flex items-center gap-2">
            <i class="fa-solid fa-location-dot text-landers-red"></i> Delivery Address
        </h2>
        <p class="text-gray-700"><?= htmlspecialchars($order['Order_DeliveryAddr']) ?></p>
        <p class="text-sm text-gray-500 mt-2">Scheduled: <?= date('M d, Y g:i A', strtotime($order['Order_DeliverySched'])) ?></p>
    </div>

    <div class="flex gap-4">
        <a href="/landers2/member/dashboard.php" class="flex-1 block text-center bg-landers-red text-white py-3 rounded-xl font-bold hover:bg-green-800 transition">
            View My Orders
        </a>
        <a href="/landers2/member/products.php" class="flex-1 block text-center border-2 border-gray-300 text-gray-700 py-3 rounded-xl font-bold hover:bg-gray-50 transition">
            Continue Shopping
        </a>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
