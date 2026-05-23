<?php
require_once '../config.php';
if (!isLoggedIn() || $_SESSION['user_type'] !== 'Member') {
    header('Location: /landers2/login.php');
    exit;
}

$memId = $_SESSION['user_id'];

// Get member profile (Mocked with Firebase Session Data)
$member = [
    'Mem_FirstName' => $_SESSION['first_name'] ?? 'Member',
    'Mem_LastName' => $_SESSION['last_name'] ?? '',
    'Mem_Type' => $_SESSION['mem_type'] ?? 'Premium',
    'Mem_Email' => $_SESSION['email'] ?? '',
    'Mem_PhoneNumber' => 'N/A (From Firebase)',
    'Mem_Address' => 'N/A (From Firebase)',
    'Mem_ExpiryDate' => date('Y-m-d', strtotime('+1 year'))
];

// Get order history
$stmt = $pdo->prepare("SELECT o.*, p.Pay_Status FROM `ORDER` o LEFT JOIN PAYMENT p ON o.Order_ID = p.Order_ID WHERE o.Mem_ID = ? ORDER BY o.Order_Date DESC");
$stmt->execute([$memId]);
$orders = $stmt->fetchAll();

// Get active vouchers
$stmt = $pdo->prepare("SELECT * FROM VOUCHER WHERE Vou_IsActive = 'Yes' AND Vou_ExpiryDate >= CURDATE()");
$stmt->execute();
$vouchers = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8 flex items-center justify-between">
        <h1 class="text-3xl font-bold text-gray-900">My Dashboard</h1>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Sidebar / Profile -->
        <div class="space-y-6">
            <!-- Profile Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center space-x-4 mb-6">
                    <div class="h-16 w-16 bg-landers-red text-white rounded-full flex items-center justify-center text-2xl font-bold">
                        <?= substr($member['Mem_FirstName'], 0, 1) . substr($member['Mem_LastName'], 0, 1) ?>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900"><?= htmlspecialchars($member['Mem_FirstName'] . ' ' . $member['Mem_LastName']) ?></h2>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                            <?= htmlspecialchars($member['Mem_Type']) ?> Member
                        </span>
                    </div>
                </div>
                
                <div class="space-y-3 text-sm text-gray-600">
                    <p class="flex items-center"><i class="fa-solid fa-envelope w-5"></i> <?= htmlspecialchars($member['Mem_Email']) ?></p>
                    <p class="flex items-center"><i class="fa-solid fa-phone w-5"></i> <?= htmlspecialchars($member['Mem_PhoneNumber']) ?></p>
                    <p class="flex items-center"><i class="fa-solid fa-location-dot w-5"></i> <?= htmlspecialchars($member['Mem_Address']) ?></p>
                </div>

                <div class="mt-6 pt-6 border-t border-gray-100">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm font-medium text-gray-500">Membership Expiry</span>
                        <span class="text-sm font-bold text-gray-900"><?= date('M d, Y', strtotime($member['Mem_ExpiryDate'])) ?></span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <?php 
                        $daysLeft = (strtotime($member['Mem_ExpiryDate']) - time()) / (60 * 60 * 24);
                        $percent = max(0, min(100, ($daysLeft / 365) * 100));
                        $colorClass = $percent < 10 ? 'bg-red-500' : 'bg-green-500';
                        ?>
                        <div class="<?= $colorClass ?> h-2 rounded-full" style="width: <?= $percent ?>%"></div>
                    </div>
                </div>
            </div>

            <!-- Active Vouchers -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-ticket text-landers-red"></i> Available Vouchers
                </h3>
                <div class="space-y-3">
                    <?php foreach ($vouchers as $vou): ?>
                    <div class="border border-dashed border-landers-red rounded-lg p-3 bg-red-50 flex justify-between items-center">
                        <div>
                            <div class="font-bold text-landers-red"><?= htmlspecialchars($vou['Vou_Code']) ?></div>
                            <div class="text-xs text-gray-600">
                                <?= $vou['Vou_DisType'] == 'Percentage' ? $vou['Vou_DisValue'].'%' : formatPrice($vou['Vou_DisValue']) ?> off
                            </div>
                        </div>
                        <div class="text-xs text-gray-500 text-right">
                            Min: <?= formatPrice($vou['Vou_MinOrderAmt']) ?><br>
                            Ends: <?= date('M d', strtotime($vou['Vou_ExpiryDate'])) ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($vouchers)): ?>
                        <p class="text-sm text-gray-500 text-center py-2">No active vouchers at the moment.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Main Content area (Orders) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-xl font-bold text-gray-900 mb-6">Recent Orders</h3>
                
                <?php if (empty($orders)): ?>
                    <div class="text-center py-8">
                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fa-solid fa-box-open text-gray-400 text-2xl"></i>
                        </div>
                        <h4 class="text-lg font-medium text-gray-900">No orders yet</h4>
                        <p class="text-gray-500 mt-1 mb-4">Looks like you haven't made your first purchase.</p>
                        <a href="/landers2/member/products.php" class="inline-flex items-center px-4 py-2 bg-landers-red text-white rounded-md font-medium hover:bg-green-800 transition">
                            Start Shopping
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($orders as $order): ?>
                            <?php 
                            $statusColor = 'bg-gray-100 text-gray-800';
                            switch($order['Order_Status']) {
                                case 'Pending': $statusColor = 'bg-yellow-100 text-yellow-800'; break;
                                case 'Processing': $statusColor = 'bg-blue-100 text-blue-800'; break;
                                case 'Out for Delivery': $statusColor = 'bg-purple-100 text-purple-800'; break;
                                case 'Delivered': $statusColor = 'bg-green-100 text-green-800'; break;
                                case 'Cancelled': $statusColor = 'bg-red-100 text-red-800'; break;
                            }
                            ?>
                            <div class="border border-gray-200 rounded-lg p-4 flex flex-col md:flex-row md:items-center justify-between hover:shadow-md transition">
                                <div>
                                    <div class="flex items-center gap-3 mb-1">
                                        <span class="font-bold text-gray-900">Order #<?= str_pad($order['Order_ID'], 6, '0', STR_PAD_LEFT) ?></span>
                                        <span class="px-2 py-0.5 rounded text-xs font-medium <?= $statusColor ?>">
                                            <?php 
                                                $st = $order['Order_Status'];
                                                if ($order['Order_DeliveryMethod'] === 'Pickup') {
                                                    if ($st === 'Out for Delivery') $st = 'Ready for Pickup';
                                                    if ($st === 'Delivered') $st = 'Picked Up';
                                                }
                                                echo $st;
                                            ?>
                                        </span>
                                    </div>
                                    <div class="text-sm text-gray-500 flex gap-4">
                                        <span><i class="fa-regular fa-calendar mr-1"></i> <?= date('M d, Y', strtotime($order['Order_Date'])) ?></span>
                                        <span><i class="fa-solid fa-money-bill mr-1"></i> <?= formatPrice($order['Order_TotalAmount']) ?></span>
                                    </div>
                                </div>
                                <div class="mt-4 md:mt-0 flex gap-2">
                                    <a href="/landers2/member/order_details.php?id=<?= $order['Order_ID'] ?>" class="px-3 py-1.5 border border-gray-300 text-gray-700 text-sm font-medium rounded hover:bg-gray-50 transition">View Details</a>
                                    
                                    <!-- Refund button for delivered items -->
                                    <?php if ($order['Order_Status'] === 'Delivered' && $order['Pay_Status'] === 'Completed'): ?>
                                        <button onclick="openRefundModal(<?= $order['Order_ID'] ?>)" class="px-3 py-1.5 border border-landers-red text-landers-red text-sm font-medium rounded hover:bg-red-50 transition">Request Refund</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Refund Modal -->
<div id="refundModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6 relative">
        <button onclick="closeRefundModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
            <i class="fa-solid fa-xmark text-xl"></i>
        </button>
        <h3 class="text-xl font-bold text-gray-900 mb-4">Request Refund</h3>
        <form action="/landers2/member/process_refund.php" method="POST">
            <input type="hidden" name="order_id" id="refundOrderId">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Reason for refund</label>
                <select name="reason" class="w-full border border-gray-300 rounded-md p-2 focus:ring-landers-red focus:border-landers-red" required>
                    <option value="">Select a reason</option>
                    <option value="Damaged Item">Damaged/Defective Item</option>
                    <option value="Wrong Item">Received Wrong Item</option>
                    <option value="Missing Item">Missing Item in Order</option>
                    <option value="Expired Product">Expired Product</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Additional Details</label>
                <textarea name="details" rows="3" class="w-full border border-gray-300 rounded-md p-2 focus:ring-landers-red focus:border-landers-red" placeholder="Please provide more details..." required></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeRefundModal()" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-landers-red text-white rounded-md hover:bg-green-800 shadow-sm">Submit Request</button>
            </div>
        </form>
    </div>
</div>

<script>
function openRefundModal(orderId) {
    document.getElementById('refundOrderId').value = orderId;
    document.getElementById('refundModal').classList.remove('hidden');
}
function closeRefundModal() {
    document.getElementById('refundModal').classList.add('hidden');
}
</script>

<?php require_once '../includes/footer.php'; ?>
