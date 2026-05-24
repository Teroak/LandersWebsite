<?php
require_once '../config.php';
if (!isLoggedIn() || $_SESSION['user_type'] !== 'Member') {
    header('Location: /landers2/login.php'); exit;
}

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
$cart = $_SESSION['cart'];

// Calculate totals
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['qty'];
}

require_once '../includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <h1 class="text-3xl font-bold text-gray-900 mb-8">Shopping Cart</h1>

    <?php if (empty($cart)): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-16 text-center">
            <i class="fa-solid fa-cart-shopping text-gray-300 text-6xl mb-6"></i>
            <h2 class="text-2xl font-bold text-gray-700 mb-3">Your cart is empty</h2>
            <p class="text-gray-500 mb-6">Browse our products and add items to get started.</p>
            <a href="/landers2/member/products.php" class="inline-flex items-center gap-2 bg-landers-red text-white px-8 py-3 rounded-full font-semibold hover:bg-green-800 transition shadow-md">
                <i class="fa-solid fa-arrow-left"></i> Continue Shopping
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Cart Items -->
            <div class="lg:col-span-2 space-y-4" id="cart-items-container">
                <?php foreach ($cart as $prodId => $item): ?>
                    <div class="cart-item bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex gap-4 items-center" id="item-<?= $prodId ?>">
                        <div class="w-20 h-20 rounded-lg bg-gray-100 overflow-hidden flex-shrink-0">
                            <img src="<?= getProductImage($item['image']) ?>" class="w-full h-full object-cover" alt="">
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="font-semibold text-gray-900 truncate"><?= htmlspecialchars($item['name']) ?></h3>
                            <div class="text-landers-red font-bold mt-1"><?= formatPrice($item['price']) ?></div>
                        </div>
                        <div class="flex items-center gap-3 flex-shrink-0">
                            <!-- Qty control -->
                            <div class="flex items-center border border-gray-200 rounded-lg overflow-hidden">
                                <button onclick="updateQty(<?= $prodId ?>, <?= $item['qty'] - 1 ?>)" class="px-3 py-2 bg-gray-50 hover:bg-gray-100 text-gray-700 font-bold">-</button>
                                <span id="qty-<?= $prodId ?>" class="px-3 py-2 font-semibold text-sm"><?= $item['qty'] ?></span>
                                <button onclick="updateQty(<?= $prodId ?>, <?= $item['qty'] + 1 ?>)" class="px-3 py-2 bg-gray-50 hover:bg-gray-100 text-gray-700 font-bold">+</button>
                            </div>
                            <div class="text-right w-24">
                                <div id="subtotal-<?= $prodId ?>" class="font-bold text-gray-900"><?= formatPrice($item['price'] * $item['qty']) ?></div>
                            </div>
                            <button onclick="removeItem(<?= $prodId ?>)" class="text-gray-400 hover:text-landers-red transition ml-2">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Summary -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 sticky top-24">
                    <h3 class="text-xl font-bold text-gray-900 mb-6">Order Summary</h3>

                    <div class="space-y-3 text-sm mb-6">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Subtotal (<?= count($cart) ?> items)</span>
                            <span id="cart-total" class="font-semibold">₱<?= number_format($subtotal, 2) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Delivery Fee</span>
                            <span class="font-semibold text-gray-700">Calculated at checkout</span>
                        </div>
                    </div>

                    <div class="border-t border-gray-100 pt-4 mb-6">
                        <div class="flex justify-between font-bold text-lg">
                            <span>Estimated Total</span>
                            <span id="total-display" class="text-landers-red">₱<?= number_format($subtotal, 2) ?></span>
                        </div>
                    </div>

                    <a href="/landers2/member/checkout.php"
                       class="block w-full bg-landers-red text-white text-center py-3 rounded-xl font-bold hover:bg-green-800 transition shadow-md">
                        Proceed to Checkout <i class="fa-solid fa-arrow-right ml-2"></i>
                    </a>
                    <a href="/landers2/member/products.php" class="block text-center text-sm text-gray-500 hover:text-landers-red mt-4">
                        <i class="fa-solid fa-arrow-left mr-1"></i> Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function updateQty(prodId, newQty) {
    fetch('/landers2/member/cart_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ action: 'update', prod_id: prodId, qty: newQty })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            if (newQty <= 0) {
                document.getElementById('item-' + prodId)?.remove();
                if (document.querySelectorAll('.cart-item').length === 0) {
                    location.reload();
                }
            } else {
                document.getElementById('qty-' + prodId).textContent = newQty;
            }
            document.getElementById('cart-total').textContent = '₱' + data.total;
            document.getElementById('total-display').textContent = '₱' + data.total;
        }
    });
}

function removeItem(prodId) {
    fetch('/landers2/member/cart_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ action: 'remove', prod_id: prodId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            document.getElementById('item-' + prodId)?.remove();
            document.getElementById('cart-total').textContent = '₱' + data.total;
            document.getElementById('total-display').textContent = '₱' + data.total;
            showToast('Item removed from cart.', 'success');
            if (document.querySelectorAll('.cart-item').length === 0) {
                location.reload();
            }
        }
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
