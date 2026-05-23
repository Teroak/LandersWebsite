<?php
require_once '../config.php';
if (!isLoggedIn() || $_SESSION['user_type'] !== 'Member') {
    header('Location: /landers2/login.php'); exit;
}

$orderId = intval($_GET['id'] ?? 0);
$memId = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT o.*, p.Pay_ID, p.Pay_Status, p.Pay_Amount, p.Pay_TransRefNo, v.Vou_Code, v.Vou_DisValue, v.Vou_DisType FROM `ORDER` o LEFT JOIN PAYMENT p ON o.Order_ID = p.Order_ID LEFT JOIN VOUCHER v ON o.Vou_ID = v.Vou_ID WHERE o.Order_ID = ? AND o.Mem_ID = ?");
$stmt->execute([$orderId, $memId]);
$order = $stmt->fetch();
if (!$order) { header('Location: /landers2/member/dashboard.php'); exit; }

$items = $pdo->prepare("SELECT oi.*, p.Prod_Name, p.Prod_ImageURL, p.Prod_Brand FROM ORDER_ITEM oi JOIN PRODUCT p ON oi.Prod_ID = p.Prod_ID WHERE oi.Order_ID = ?");
$items->execute([$orderId]);
$orderItems = $items->fetchAll();

$delivery = $pdo->prepare("SELECT d.*, b.Branch_Name, e.Emp_FirstName, e.Emp_LastName, e.Emp_PhoneNumber FROM DELIVERY d LEFT JOIN BRANCH b ON d.Branch_ID = b.Branch_ID LEFT JOIN EMPLOYEE e ON d.Emp_ID = e.Emp_ID WHERE d.Order_ID = ?");
$delivery->execute([$orderId]);
$deliveryInfo = $delivery->fetch();

require_once '../includes/header.php';

$statusSteps = ['Pending', 'Processing', 'Out for Delivery', 'Delivered'];
$currentStep = array_search($order['Order_Status'], $statusSteps);
if ($currentStep === false) $currentStep = 0;
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6">
        <a href="/landers2/member/dashboard.php" class="text-sm text-gray-500 hover:text-landers-red">
            <i class="fa-solid fa-arrow-left mr-1"></i> Back to Dashboard
        </a>
    </div>

    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Order #<?= str_pad($orderId, 6, '0', STR_PAD_LEFT) ?></h1>
        <?php
        $sc = 'bg-gray-100 text-gray-800';
        switch($order['Order_Status']) {
            case 'Pending': $sc = 'bg-yellow-100 text-yellow-800'; break;
            case 'Processing': $sc = 'bg-blue-100 text-blue-800'; break;
            case 'Out for Delivery': $sc = 'bg-purple-100 text-purple-800'; break;
            case 'Delivered': $sc = 'bg-green-100 text-green-800'; break;
            case 'Cancelled': $sc = 'bg-red-100 text-red-800'; break;
        }
        ?>
        <?php 
            $st = $order['Order_Status'];
            if ($order['Order_DeliveryMethod'] === 'Pickup') {
                if ($st === 'Out for Delivery') $st = 'Ready for Pickup';
                if ($st === 'Delivered') $st = 'Picked Up';
            }
        ?>
        <span class="px-3 py-1 rounded-full text-sm font-semibold <?= $sc ?>"><?= $st ?></span>
    </div>

    <!-- Order Tracker -->
    <?php if ($order['Order_Status'] !== 'Cancelled'): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
        <h2 class="text-lg font-bold text-gray-900 mb-6">Order Tracking</h2>
        <div class="flex items-center justify-between relative">
            <div class="absolute top-5 left-0 right-0 h-1 bg-gray-200 z-0">
                <div class="bg-landers-red h-1 transition-all" style="width: <?= (($currentStep / (count($statusSteps)-1)) * 100) ?>%"></div>
            </div>
            <?php foreach ($statusSteps as $i => $step): 
                $label = $step;
                if ($order['Order_DeliveryMethod'] === 'Pickup') {
                    if ($step === 'Out for Delivery') $label = 'Ready for Pickup';
                    if ($step === 'Delivered') $label = 'Picked Up';
                }
            ?>
                <div class="flex flex-col items-center z-10">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm <?= $i <= $currentStep ? 'bg-landers-red text-white' : 'bg-gray-200 text-gray-500' ?>">
                        <?php if ($i < $currentStep): ?>
                            <i class="fa-solid fa-check text-sm"></i>
                        <?php else: ?>
                            <?= $i + 1 ?>
                        <?php endif; ?>
                    </div>
                    <span class="text-xs mt-2 text-center font-medium <?= $i <= $currentStep ? 'text-landers-red' : 'text-gray-400' ?> max-w-[70px]"><?= $label ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Items -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Items</h2>
            <div class="space-y-3">
                <?php foreach ($orderItems as $item): ?>
                    <div class="flex items-center gap-3 text-sm">
                        <div class="w-12 h-12 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                            <img src="<?= htmlspecialchars($item['Prod_ImageURL'] ?: '') ?>" class="w-full h-full object-cover">
                        </div>
                        <div class="flex-1">
                            <p class="font-medium text-gray-800"><?= htmlspecialchars($item['Prod_Name']) ?></p>
                            <p class="text-gray-500"><?= htmlspecialchars($item['Prod_Brand']) ?> · Qty: <?= $item['OrdItem_Qty'] ?></p>
                        </div>
                        <div class="font-bold text-gray-900"><?= formatPrice($item['OrdItem_Subtotal']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="border-t border-gray-100 mt-4 pt-4 space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-gray-500">Delivery Fee</span><span><?= formatPrice($order['Order_DeliveryFee']) ?></span></div>
                <div class="flex justify-between font-bold text-base"><span>Total</span><span class="text-landers-red"><?= formatPrice($order['Order_TotalAmount']) ?></span></div>
            </div>
        </div>

        <!-- Delivery + Payment -->
        <div class="space-y-4">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-bold text-gray-900 mb-3 flex items-center gap-2 text-sm uppercase tracking-wide text-gray-400">
                    <i class="fa-solid fa-truck"></i> Delivery
                </h3>
                <p class="text-sm font-medium text-gray-800"><?= $order['Order_DeliveryMethod'] ?></p>
                <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($order['Order_DeliveryAddr']) ?></p>
                <?php if ($deliveryInfo): ?>
                    <p class="text-xs text-gray-400 mt-2">Branch: <?= htmlspecialchars($deliveryInfo['Branch_Name']) ?></p>
                    <?php if ($deliveryInfo['Emp_FirstName']): ?>
                        <p class="text-xs text-gray-400">Driver: <?= htmlspecialchars($deliveryInfo['Emp_FirstName'] . ' ' . $deliveryInfo['Emp_LastName']) ?></p>
                        <p class="text-xs font-bold text-landers-red mt-1"><i class="fa-solid fa-phone"></i> <?= htmlspecialchars($deliveryInfo['Emp_PhoneNumber']) ?></p>
                    <?php endif; ?>

                    <!-- ETA Logic -->
                    <div class="mt-4 pt-4 border-t border-gray-50">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Expected Arrival</p>
                        <p class="text-sm font-bold text-green-600">
                            <?php 
                            if ($order['Order_DeliveryMethod'] === 'Same-Day') {
                                echo "Today before 9:00 PM";
                            } elseif ($order['Order_DeliveryMethod'] === 'Pickup') {
                                echo date('M d, Y g:i A', strtotime($order['Order_DeliverySched']));
                            } else {
                                // Standard: 3 days from order date
                                echo date('M d, Y', strtotime($order['Order_Date'] . ' + 3 days'));
                            }
                            ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-bold text-gray-900 mb-3 flex items-center gap-2 text-sm uppercase tracking-wide text-gray-400">
                    <i class="fa-solid fa-credit-card"></i> Payment
                </h3>
                <p class="text-sm font-medium"><?= $order['Order_PaymentMethod'] ?></p>
                <p class="text-sm text-gray-500"><?= $order['Pay_TransRefNo'] ?? 'N/A' ?></p>
                <span class="inline-block mt-2 px-2 py-0.5 rounded text-xs font-semibold <?= $order['Pay_Status'] === 'Completed' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' ?>">
                    <?= $order['Pay_Status'] ?>
                </span>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
