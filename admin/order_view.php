<?php
require_once '../config.php';
requireEmployee();

$orderId  = intval($_GET['id'] ?? 0);
$branchId = getBranchId(); // null = Head Admin, int = Branch Admin

if (!$orderId) { header('Location: /landers2/admin/orders.php'); exit; }

// ── Security: verify Branch Admin can only view their branch's orders ──────
if ($branchId) {
    $guard = $pdo->prepare("SELECT o.Order_ID FROM `ORDER` o JOIN DELIVERY d ON o.Order_ID = d.Order_ID WHERE o.Order_ID = ? AND d.Branch_ID = ? LIMIT 1");
    $guard->execute([$orderId, $branchId]);
    if (!$guard->fetch()) {
        // This order does not belong to this Branch Admin's branch
        http_response_code(403);
        require_once 'layout.php';
        ?>
        <div class="flex flex-col items-center justify-center py-24">
            <div class="w-20 h-20 bg-red-100 rounded-full flex items-center justify-center mb-5">
                <i class="fa-solid fa-lock text-4xl text-red-400"></i>
            </div>
            <h2 class="text-xl font-bold text-gray-900 mb-2">Order Not Found</h2>
            <p class="text-gray-500 mb-6 text-sm text-center max-w-sm">
                This order does not belong to your branch, or it does not exist.
            </p>
            <a href="/landers2/admin/orders.php"
               class="inline-flex items-center gap-2 bg-green-600 text-white px-5 py-2.5 rounded-xl font-semibold hover:bg-green-700 transition text-sm">
                <i class="fa-solid fa-arrow-left"></i> Back to Orders
            </a>
        </div>
        <?php
        require_once 'layout_footer.php';
        exit;
    }
}

// ── Update Order Status (Branch Admin only — Head Admin is read-only) ──────
if (isBranchAdmin() && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_status'])) {
    $newStatus = $_POST['new_status'];
    $allowed = ['Pending','Processing','Out for Delivery','Delivered','Cancelled'];
    if (in_array($newStatus, $allowed)) {
        // Double-check branch ownership before updating
        if ($branchId) {
            $chk = $pdo->prepare("SELECT d.Del_ID FROM DELIVERY d WHERE d.Order_ID=? AND d.Branch_ID=? LIMIT 1");
            $chk->execute([$orderId, $branchId]);
            $owns = $chk->fetch();
        } else {
            $owns = true;
        }
        if ($owns) {
            $pdo->prepare("UPDATE `ORDER` SET Order_Status=? WHERE Order_ID=?")->execute([$newStatus, $orderId]);
            if ($newStatus === 'Delivered') {
                $pdo->prepare("UPDATE PAYMENT SET Pay_Status='Completed' WHERE Order_ID=?")->execute([$orderId]);
                $pdo->prepare("UPDATE DELIVERY SET Del_Status='Delivered', Del_ActualDate=NOW() WHERE Order_ID=?")->execute([$orderId]);
            }
        }
        header("Location: /landers2/admin/order_view.php?id=$orderId&success=Status+updated"); exit;
    }
}

// ── Fetch order data ───────────────────────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT o.*, m.Mem_FirstName, m.Mem_LastName, m.Mem_Email, m.Mem_PhoneNumber,
           p.Pay_ID, p.Pay_Status, p.Pay_Amount, p.Pay_TransRefNo, p.Pay_Method AS Pay_MethodUsed,
           v.Vou_Code
    FROM `ORDER` o
    JOIN MEMBER m ON o.Mem_ID = m.Mem_ID
    LEFT JOIN PAYMENT p ON o.Order_ID = p.Order_ID
    LEFT JOIN VOUCHER v ON o.Vou_ID = v.Vou_ID
    WHERE o.Order_ID = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();
if (!$order) { header('Location: /landers2/admin/orders.php'); exit; }

$items = $pdo->prepare("SELECT oi.*, p.Prod_Name, p.Prod_Brand, p.Prod_ImageURL FROM ORDER_ITEM oi JOIN PRODUCT p ON oi.Prod_ID = p.Prod_ID WHERE oi.Order_ID=?");
$items->execute([$orderId]);
$orderItems = $items->fetchAll();

$delivery = $pdo->prepare("SELECT d.*, b.Branch_Name, b.Branch_City, e.Emp_FirstName, e.Emp_LastName FROM DELIVERY d LEFT JOIN BRANCH b ON d.Branch_ID = b.Branch_ID LEFT JOIN EMPLOYEE e ON d.Emp_ID = e.Emp_ID WHERE d.Order_ID=?");
$delivery->execute([$orderId]);
$del = $delivery->fetch();

require_once 'layout.php';

$isPickup  = $order['Order_DeliveryMethod'] === 'Pickup';
$statusText = $order['Order_Status'];
if ($isPickup) {
    if ($statusText === 'Out for Delivery') $statusText = 'Ready for Pickup';
    if ($statusText === 'Delivered')        $statusText = 'Picked Up';
}
$sc = match($order['Order_Status']) {
    'Pending'         => 'bg-yellow-100 text-yellow-700 border-yellow-200',
    'Processing'      => 'bg-blue-100 text-blue-700 border-blue-200',
    'Out for Delivery'=> 'bg-purple-100 text-purple-700 border-purple-200',
    'Delivered'       => 'bg-green-100 text-green-700 border-green-200',
    'Cancelled'       => 'bg-red-100 text-red-700 border-red-200',
    default           => 'bg-gray-100 text-gray-700 border-gray-200'
};
?>

<div class="mb-5 flex items-center justify-between">
    <a href="/landers2/admin/orders.php" class="text-sm text-gray-500 hover:text-green-600 flex items-center gap-1.5 transition">
        <i class="fa-solid fa-arrow-left"></i> Back to Orders
    </a>
    <span class="text-sm text-gray-400">
        <i class="fa-regular fa-clock mr-1"></i>
        <?= date('M d, Y g:i A', strtotime($order['Order_Date'])) ?>
    </span>
</div>

<div class="flex flex-wrap items-center gap-4 mb-6">
    <h2 class="text-xl font-bold text-gray-900">Order #<?= str_pad($orderId, 6, '0', STR_PAD_LEFT) ?></h2>
    <span class="px-3 py-1 rounded-full text-sm font-semibold border <?= $sc ?>"><?= $statusText ?></span>
    <?php if (isHeadAdmin()): ?>
    <span class="inline-flex items-center gap-1.5 bg-amber-50 border border-amber-200 text-amber-700 text-xs font-semibold px-3 py-1 rounded-full">
        <i class="fa-solid fa-eye text-xs"></i> View Only
    </span>
    <?php endif; ?>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Left: Items + Status Update + Delivery -->
    <div class="lg:col-span-2 space-y-5">

        <!-- Update Status — Branch Admin ONLY -->
        <?php if (isBranchAdmin()): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-pen-to-square text-green-600"></i> Update Order Status
            </h3>
            <form method="POST" class="flex gap-3 items-center flex-wrap">
                <select name="new_status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-green-500 flex-1 min-w-[180px]">
                    <?php foreach (['Pending','Processing','Out for Delivery','Delivered','Cancelled'] as $s):
                        $label = $s;
                        if ($isPickup) {
                            if ($s === 'Out for Delivery') $label = 'Ready for Pickup';
                            if ($s === 'Delivered')        $label = 'Picked Up';
                        }
                    ?>
                    <option value="<?= $s ?>" <?= $order['Order_Status'] === $s ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit"
                        class="bg-green-600 text-white px-5 py-2 rounded-lg font-medium hover:bg-green-700 transition text-sm shadow-sm">
                    Update Status
                </button>
            </form>
        </div>
        <?php else: ?>
        <!-- Head Admin read-only notice -->
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 flex items-start gap-3 text-sm text-amber-800">
            <i class="fa-solid fa-circle-info mt-0.5 flex-shrink-0"></i>
            <div>
                <p class="font-semibold">Read-Only Mode</p>
                <p class="text-xs text-amber-700 mt-0.5">As Head Admin you can monitor this order but cannot modify its status. The assigned Branch Admin manages updates.</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Order Items -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-boxes-stacked text-blue-500"></i> Items Ordered
            </h3>
            <div class="space-y-3">
                <?php foreach ($orderItems as $item): ?>
                <div class="flex items-center gap-3 py-2.5 border-b border-gray-50 last:border-0">
                    <div class="w-12 h-12 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                        <img src="<?= getProductImage($item['Prod_ImageURL']) ?>" class="w-full h-full object-cover" alt="">
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-gray-800 text-sm truncate"><?= htmlspecialchars($item['Prod_Name']) ?></p>
                        <p class="text-xs text-gray-400"><?= htmlspecialchars($item['Prod_Brand']) ?></p>
                    </div>
                    <div class="text-right text-sm flex-shrink-0">
                        <p class="text-gray-500">x<?= $item['OrdItem_Qty'] ?> @ ₱<?= number_format($item['OrdItem_UnitPrice'], 2) ?></p>
                        <p class="font-bold text-gray-900">₱<?= number_format($item['OrdItem_Subtotal'], 2) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-4 pt-4 border-t border-gray-100 space-y-2 text-sm">
                <?php if ($order['Vou_Code']): ?>
                <div class="flex justify-between text-green-600">
                    <span>Voucher (<?= htmlspecialchars($order['Vou_Code']) ?>)</span>
                    <span>Applied</span>
                </div>
                <?php endif; ?>
                <div class="flex justify-between"><span class="text-gray-500">Delivery Fee</span><span class="font-medium">₱<?= number_format($order['Order_DeliveryFee'], 2) ?></span></div>
                <div class="flex justify-between font-bold text-base border-t border-gray-100 pt-2 mt-2">
                    <span>Total</span>
                    <span class="text-green-700">₱<?= number_format($order['Order_TotalAmount'], 2) ?></span>
                </div>
            </div>
        </div>

        <!-- Delivery Info -->
        <?php if ($del): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-truck text-green-600"></i> Delivery Details
            </h3>
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div>
                    <span class="text-gray-500 text-xs block mb-0.5">Branch</span>
                    <p class="font-medium"><?= htmlspecialchars($del['Branch_Name']) ?>, <?= htmlspecialchars($del['Branch_City']) ?></p>
                </div>
                <div>
                    <span class="text-gray-500 text-xs block mb-0.5">Delivery Status</span>
                    <p class="font-medium"><?= $del['Del_Status'] ?></p>
                </div>
                <div>
                    <span class="text-gray-500 text-xs block mb-0.5">Scheduled</span>
                    <p class="font-medium"><?= date('M d, Y g:i A', strtotime($del['Del_SchedDate'].' '.$del['Del_SchedTime'])) ?></p>
                </div>
                <div>
                    <span class="text-gray-500 text-xs block mb-0.5">Fee Charged</span>
                    <p class="font-medium">₱<?= number_format($del['Del_FeeCharged'], 2) ?></p>
                </div>
                <?php if ($del['Emp_FirstName']): ?>
                <div class="col-span-2">
                    <span class="text-gray-500 text-xs block mb-0.5">Assigned Driver</span>
                    <p class="font-medium flex items-center gap-2">
                        <i class="fa-solid fa-motorcycle text-orange-500"></i>
                        <?= htmlspecialchars($del['Emp_FirstName'].' '.$del['Emp_LastName']) ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Right: Member + Payment -->
    <div class="space-y-5">
        <!-- Member Info -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-user text-purple-500"></i> Member
            </h3>
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-full bg-green-600 text-white flex items-center justify-center font-bold text-sm flex-shrink-0">
                    <?= strtoupper(substr($order['Mem_FirstName'],0,1).substr($order['Mem_LastName'],0,1)) ?>
                </div>
                <div>
                    <p class="font-semibold text-gray-900"><?= htmlspecialchars($order['Mem_FirstName'].' '.$order['Mem_LastName']) ?></p>
                    <p class="text-xs text-gray-400"><?= htmlspecialchars($order['Mem_Email']) ?></p>
                </div>
            </div>
            <div class="space-y-2 text-sm">
                <div class="flex items-start gap-2">
                    <i class="fa-solid fa-phone text-gray-400 mt-0.5 text-xs w-4"></i>
                    <span class="text-gray-600"><?= htmlspecialchars($order['Mem_PhoneNumber']) ?></span>
                </div>
                <div class="flex items-start gap-2">
                    <i class="fa-solid fa-location-dot text-gray-400 mt-0.5 text-xs w-4"></i>
                    <span class="text-gray-600 text-xs"><?= htmlspecialchars($order['Order_DeliveryAddr']) ?></span>
                </div>
                <div class="flex items-start gap-2">
                    <i class="fa-solid fa-truck text-gray-400 mt-0.5 text-xs w-4"></i>
                    <span class="text-gray-600"><?= htmlspecialchars($order['Order_DeliveryMethod']) ?></span>
                </div>
            </div>
        </div>

        <!-- Payment -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-credit-card text-blue-500"></i> Payment
            </h3>
            <div class="space-y-2.5 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500">Method</span>
                    <span class="font-medium"><?= $order['Pay_MethodUsed'] ?? $order['Order_PaymentMethod'] ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Amount</span>
                    <span class="font-bold text-gray-900">₱<?= number_format($order['Pay_Amount'] ?? $order['Order_TotalAmount'], 2) ?></span>
                </div>
                <?php if (!empty($order['Pay_TransRefNo'])): ?>
                <div class="flex justify-between">
                    <span class="text-gray-500">Ref #</span>
                    <span class="font-medium text-xs font-mono"><?= htmlspecialchars($order['Pay_TransRefNo']) ?></span>
                </div>
                <?php endif; ?>
                <div class="flex justify-between items-center pt-1">
                    <span class="text-gray-500">Status</span>
                    <?php
                    $ps = $order['Pay_Status'] ?? 'Pending';
                    $psClass = match($ps) {
                        'Completed' => 'bg-green-100 text-green-700',
                        'Refunded'  => 'bg-blue-100 text-blue-700',
                        'Failed'    => 'bg-red-100 text-red-700',
                        default     => 'bg-yellow-100 text-yellow-700'
                    };
                    ?>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold <?= $psClass ?>"><?= $ps ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'layout_footer.php'; ?>
