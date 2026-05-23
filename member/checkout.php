<?php
require_once '../config.php';
require_once '../includes/routing_logic.php';
if (!isLoggedIn() || $_SESSION['user_type'] !== 'Member') {
    header('Location: /landers2/login.php'); exit;
}
if (empty($_SESSION['cart'])) {
    header('Location: /landers2/member/cart.php'); exit;
}

$memId = $_SESSION['user_id'];
$cart = $_SESSION['cart'];

// Get member info
$stmt = $pdo->prepare("SELECT * FROM MEMBER WHERE Mem_ID = ?");
$stmt->execute([$memId]);
$member = $stmt->fetch();

// Get branches
$branches = $pdo->query("SELECT * FROM BRANCH WHERE Branch_IsActive = 'Yes' ORDER BY Branch_Name")->fetchAll();

// Calculate subtotal
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['qty'];
}

$error = '';
$voucherDiscount = 0;
$appliedVoucher = null;
$deliveryFee = 150; // default Standard

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Apply voucher
    if ($action === 'apply_voucher') {
        $code = trim($_POST['voucher_code'] ?? '');
        if ($code) {
            $vStmt = $pdo->prepare("SELECT * FROM VOUCHER WHERE Vou_Code = ? AND Vou_IsActive = 'Yes' AND Vou_ExpiryDate >= CURDATE()");
            $vStmt->execute([$code]);
            $voucher = $vStmt->fetch();
            if (!$voucher) {
                $error = 'Invalid or expired voucher code.';
            } elseif ($subtotal < $voucher['Vou_MinOrderAmt']) {
                $error = 'Minimum order amount is ' . formatPrice($voucher['Vou_MinOrderAmt']) . ' to use this voucher.';
            } else {
                $_SESSION['voucher'] = $voucher;
                $appliedVoucher = $voucher;
                if ($voucher['Vou_DisType'] === 'Percentage') {
                    $voucherDiscount = $subtotal * ($voucher['Vou_DisValue'] / 100);
                } else {
                    $voucherDiscount = $voucher['Vou_DisValue'];
                }
            }
        }
    }

    // Place order
    if ($action === 'place_order') {
        $deliveryAddr = trim($_POST['delivery_address'] ?? '');
        $deliveryMethod = $_POST['delivery_method'] ?? 'Standard';
        $paymentMethod = $_POST['payment_method'] ?? 'Cash';
        $branchId = intval($_POST['pickup_branch_id'] ?? 0);
        
        if ($deliveryMethod === 'Pickup' && $branchId > 0) {
            // For pickup, we use the selected branch and set a placeholder address
            $bStmt = $pdo->prepare("SELECT * FROM BRANCH WHERE Branch_ID = ?");
            $bStmt->execute([$branchId]);
            $bData = $bStmt->fetch();
            $deliveryAddr = "Pickup from: " . ($bData['Branch_Name'] ?? 'Branch') . " (" . ($bData['Branch_Address'] ?? '') . ")";
        } else {
            // AUTO-ROUTING: Automatically based on address keywords
            $branchId = assignBranchByAddress($deliveryAddr);
        }
        
        $deliverySched = $_POST['delivery_sched'] ?? '';

        $deliveryFee = ($deliveryMethod === 'Same-Day') ? 250 : 150;
        if ($deliveryMethod === 'Pickup') $deliveryFee = 0;

        $voucherData = $_SESSION['voucher'] ?? null;
        $vouDiscount = 0;
        $vouId = null;
        if ($voucherData) {
            $vouId = $voucherData['Vou_ID'];
            if ($voucherData['Vou_DisType'] === 'Percentage') {
                $vouDiscount = $subtotal * ($voucherData['Vou_DisValue'] / 100);
            } else {
                $vouDiscount = $voucherData['Vou_DisValue'];
            }
        }

        $totalAmount = $subtotal - $vouDiscount + $deliveryFee;

        try {
            $pdo->beginTransaction();

            // Insert ORDER
            $stmt = $pdo->prepare("INSERT INTO `ORDER` (Mem_ID, Vou_ID, Order_DeliveryAddr, Order_DeliverySched, Order_DeliveryMethod, Order_Status, Order_TotalAmount, Order_DeliveryFee, Order_PaymentMethod) VALUES (?,?,?,?,?,'Pending',?,?,?)");
            $stmt->execute([$memId, $vouId, $deliveryAddr, $deliverySched, $deliveryMethod, $totalAmount, $deliveryFee, $paymentMethod]);
            $orderId = $pdo->lastInsertId();

            // Insert ORDER_ITEMs
            foreach ($cart as $prodId => $item) {
                $subtotalItem = $item['price'] * $item['qty'];
                $stmt = $pdo->prepare("INSERT INTO ORDER_ITEM (Order_ID, Prod_ID, OrdItem_Qty, OrdItem_UnitPrice, OrdItem_Subtotal) VALUES (?,?,?,?,?)");
                $stmt->execute([$orderId, $prodId, $item['qty'], $item['price'], $subtotalItem]);

                // Reduce stock
                $pdo->prepare("UPDATE PRODUCT SET Prod_StockQty = Prod_StockQty - ? WHERE Prod_ID = ?")->execute([$item['qty'], $prodId]);
            }

            // Insert PAYMENT
            $transRef = 'TXN-' . strtoupper(uniqid());
            $stmt = $pdo->prepare("INSERT INTO PAYMENT (Order_ID, Pay_Method, Pay_Amount, Pay_Status, Pay_TransRefNo) VALUES (?,?,?,'Pending',?)");
            $stmt->execute([$orderId, $paymentMethod, $totalAmount, $transRef]);

            // Insert DELIVERY / Fulfillment Record
            $schedParts = explode('T', $deliverySched);
            $dDate = $schedParts[0] ?: date('Y-m-d');
            $dTime = $schedParts[1] ?? date('H:i:s');
            
            $stmt = $pdo->prepare("INSERT INTO DELIVERY (Order_ID, Branch_ID, Del_Type, Del_SchedDate, Del_SchedTime, Del_Status, Del_FeeCharged) VALUES (?,?,?,?,?,'Pending',?)");
            $stmt->execute([$orderId, $branchId, $deliveryMethod, $dDate, $dTime, $deliveryFee]);

            $pdo->commit();

            // Clear cart and voucher
            $_SESSION['cart'] = [];
            unset($_SESSION['voucher']);

            header("Location: /landers2/member/order_confirmation.php?id=$orderId");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to place order: ' . $e->getMessage();
        }
    }
}

// Restore session voucher if set
if (isset($_SESSION['voucher'])) {
    $v = $_SESSION['voucher'];
    $appliedVoucher = $v;
    if ($v['Vou_DisType'] === 'Percentage') {
        $voucherDiscount = $subtotal * ($v['Vou_DisValue'] / 100);
    } else {
        $voucherDiscount = $v['Vou_DisValue'];
    }
}

$grandTotal = $subtotal - $voucherDiscount + $deliveryFee;

require_once '../includes/header.php';
?>

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <h1 class="text-3xl font-bold text-gray-900 mb-8">Checkout</h1>

    <?php if ($error): ?>
        <div class="mb-6 bg-red-50 border-l-4 border-landers-red p-4 rounded">
            <p class="text-sm text-red-700 font-medium"><?= htmlspecialchars($error) ?></p>
        </div>
    <?php endif; ?>

    <form method="POST" id="checkout-form">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            <!-- Left: Delivery + Payment -->
            <div class="lg:col-span-2 space-y-6">

                <!-- Delivery Info -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-5 flex items-center gap-2">
                        <i class="fa-solid fa-location-dot text-landers-red"></i> Delivery Information
                    </h2>
                    <div class="space-y-4">
                    <div id="address-section">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Delivery Address</label>
                        <textarea name="delivery_address" id="delivery_address" rows="3" oninput="updatePickupLocation(this.value)" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-1 focus:ring-landers-red focus:border-landers-red text-sm"><?= htmlspecialchars($member['Mem_Address']) ?></textarea>
                    </div>

                    <div id="branch-section" class="hidden">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Select Pickup Branch</label>
                        <select name="pickup_branch_id" id="pickup_branch_id" onchange="syncBranchDetails(this)" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-1 focus:ring-landers-red focus:border-landers-red text-sm">
                            <?php foreach ($branches as $b): ?>
                                <option value="<?= $b['Branch_ID'] ?>" data-name="<?= htmlspecialchars($b['Branch_Name']) ?>" data-addr="<?= htmlspecialchars($b['Branch_Address']) ?>">
                                    <?= htmlspecialchars($b['Branch_Name']) ?> (<?= htmlspecialchars($b['Branch_City']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Delivery Method</label>
                                <select name="delivery_method" id="delivery_method" onchange="updateDeliveryFee(this.value)" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-1 focus:ring-landers-red focus:border-landers-red text-sm">
                                    <option value="Standard">Standard (2-3 days) — ₱150</option>
                                    <option value="Same-Day">Same-Day — ₱250</option>
                                    <option value="Pickup">Pickup (Free)</option>
                                </select>
                            </div>
                            <!-- Branch is now automatically assigned based on address -->
                            <div id="schedule-section" class="hidden">
                                <div class="bg-blue-50 border border-blue-100 rounded-lg p-3 mb-3">
                                    <p class="text-xs font-bold text-blue-800 uppercase tracking-tight">Pickup Location</p>
                                    <p class="text-sm font-bold text-gray-900" id="pickup-branch-name">Detecting branch...</p>
                                    <p class="text-[11px] text-blue-600" id="pickup-branch-address"></p>
                                </div>
                                <label class="block text-sm font-medium text-gray-700 mb-1" id="schedule-label">Pickup Schedule</label>
                                <input type="datetime-local" name="delivery_sched" id="delivery_sched" required 
                                    min="<?= date('Y-m-d\TH:i') ?>" 
                                    value="<?= date('Y-m-d\TH:i') ?>" 
                                    onchange="validatePickupTime(this)"
                                    class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-1 focus:ring-landers-red focus:border-landers-red text-sm">
                                <p class="text-[10px] text-gray-500 mt-1"><i class="fa-solid fa-circle-info"></i> Pickup hours: 9:00 AM - 9:00 PM</p>
                            </div>

                            <script>
                            function validatePickupTime(input) {
                                if (!input.value) return;
                                const date = new Date(input.value);
                                const hours = date.getHours();
                                
                                if (hours < 9 || hours >= 21) {
                                    alert('Please select a pickup time between 9:00 AM and 9:00 PM.');
                                    // Reset to 9 AM of the selected day
                                    date.setHours(9, 0, 0);
                                    
                                    // Format back to YYYY-MM-DDTHH:mm
                                    const y = date.getFullYear();
                                    const m = String(date.getMonth() + 1).padStart(2, '0');
                                    const d = String(date.getDate()).padStart(2, '0');
                                    const h = String(date.getHours()).padStart(2, '0');
                                    const min = String(date.getMinutes()).padStart(2, '0');
                                    input.value = `${y}-${m}-${d}T${h}:${min}`;
                                }
                            }
                            </script>
                        </div>
                    </div>
                </div>

                <!-- Voucher -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-5 flex items-center gap-2">
                        <i class="fa-solid fa-ticket text-landers-red"></i> Apply Voucher
                    </h2>
                    <?php if ($appliedVoucher): ?>
                        <div class="flex items-center justify-between bg-green-50 border border-green-200 rounded-lg p-4">
                            <div>
                                <div class="font-bold text-green-700"><?= htmlspecialchars($appliedVoucher['Vou_Code']) ?> applied!</div>
                                <div class="text-sm text-green-600">Saving <?= formatPrice($voucherDiscount) ?></div>
                            </div>
                            <form method="POST"><input type="hidden" name="action" value="remove_voucher">
                                <button type="submit" class="text-sm text-red-500 hover:text-red-700">Remove</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="flex gap-2">
                            <input type="text" name="voucher_code" placeholder="Enter voucher code" class="flex-1 border border-gray-300 rounded-lg px-3 py-2 focus:ring-1 focus:ring-landers-red focus:border-landers-red text-sm">
                            <button type="submit" name="action" value="apply_voucher" class="bg-landers-red text-white px-5 py-2 rounded-lg font-medium hover:bg-green-800 transition text-sm">Apply</button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Payment -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-5 flex items-center gap-2">
                        <i class="fa-solid fa-credit-card text-landers-red"></i> Payment Method
                    </h2>
                    <div class="grid grid-cols-3 gap-4">
                        <?php foreach (['Cash', 'Card', 'GCash'] as $method): ?>
                            <label class="cursor-pointer">
                                <input type="radio" name="payment_method" value="<?= $method ?>" <?= $method === 'Cash' ? 'checked' : '' ?> class="sr-only peer">
                                <div class="border-2 border-gray-200 peer-checked:border-landers-red peer-checked:bg-red-50 rounded-xl p-4 text-center transition">
                                    <i class="<?= $method === 'Cash' ? 'fa-solid fa-money-bill-wave' : ($method === 'Card' ? 'fa-solid fa-credit-card' : 'fa-solid fa-mobile-screen') ?> text-2xl text-gray-600 peer-checked:text-landers-red mb-2 block"></i>
                                    <span class="font-semibold text-gray-700 text-sm"><?= $method ?></span>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Right: Order Summary -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 sticky top-24">
                    <h3 class="text-xl font-bold text-gray-900 mb-5">Order Summary</h3>

                    <div class="space-y-3 max-h-56 overflow-y-auto mb-4">
                        <?php foreach ($cart as $item): ?>
                            <div class="flex items-center gap-3 text-sm">
                                <div class="w-10 h-10 bg-gray-100 rounded overflow-hidden flex-shrink-0">
                                    <img src="<?= getProductImage($item['image'] ?: '') ?>" class="w-full h-full object-cover">
                                </div>
                                <div class="flex-1 truncate"><?= htmlspecialchars($item['name']) ?> <span class="text-gray-400">x<?= $item['qty'] ?></span></div>
                                <div class="font-semibold flex-shrink-0"><?= formatPrice($item['price'] * $item['qty']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="border-t border-gray-100 pt-4 space-y-2 text-sm">
                        <div class="flex justify-between"><span class="text-gray-600">Subtotal</span><span class="font-medium">₱<?= number_format($subtotal, 2) ?></span></div>
                        <?php if ($voucherDiscount > 0): ?>
                            <div class="flex justify-between text-green-600"><span>Voucher Discount</span><span>-₱<?= number_format($voucherDiscount, 2) ?></span></div>
                        <?php endif; ?>
                        <div class="flex justify-between"><span class="text-gray-600">Delivery Fee</span><span id="delivery-fee-display" class="font-medium">₱<?= number_format($deliveryFee, 2) ?></span></div>
                        <div class="border-t border-gray-100 pt-3 flex justify-between font-bold text-lg">
                            <span>Total</span>
                            <span id="grand-total-display" class="text-landers-red">₱<?= number_format($grandTotal, 2) ?></span>
                        </div>
                    </div>

                    <button type="submit" name="action" value="place_order" class="mt-6 w-full bg-landers-red text-white py-3 rounded-xl font-bold hover:bg-green-800 transition shadow-md flex items-center justify-center gap-2">
                        <i class="fa-solid fa-check-circle"></i> Place Order
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
const subtotal = <?= $subtotal ?>;
const voucherDiscount = <?= $voucherDiscount ?>;

function updateDeliveryFee(method) {
    let fee = 150;
    if (method === 'Same-Day') fee = 250;
    if (method === 'Pickup') fee = 0;

    // Show/Hide Sections
    const scheduleSection = document.getElementById('schedule-section');
    const addressSection = document.getElementById('address-section');
    const branchSection = document.getElementById('branch-section');
    const addrInput = document.getElementById('delivery_address');

    if (method === 'Pickup') {
        scheduleSection.classList.remove('hidden');
        addressSection.classList.add('hidden');
        branchSection.classList.remove('hidden');
        addrInput.removeAttribute('required');
        syncBranchDetails(document.getElementById('pickup_branch_id'));
    } else {
        scheduleSection.classList.add('hidden');
        addressSection.classList.remove('hidden');
        branchSection.classList.add('hidden');
        addrInput.setAttribute('required', 'required');
    }

    document.getElementById('delivery-fee-display').textContent = '₱' + fee.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const total = subtotal - voucherDiscount + fee;
    document.getElementById('grand-total-display').textContent = '₱' + total.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    // Run pickup location detection immediately if method is pickup
    if (method === 'Pickup') {
        updatePickupLocation(document.getElementById('delivery_address').value);
    }
}

function updatePickupLocation(address) {
    if (document.getElementById('delivery_method').value !== 'Pickup') return;
    // (This part is for delivery-based detection, kept for fallback)
}

function syncBranchDetails(select) {
    const option = select.options[select.selectedIndex];
    const name = option.getAttribute('data-name');
    const addr = option.getAttribute('data-addr');
    
    document.getElementById('pickup-branch-name').textContent = name;
    document.getElementById('pickup-branch-address').textContent = addr;
}
</script>

<?php require_once '../includes/footer.php'; ?>
