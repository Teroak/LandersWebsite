<?php
require_once '../config.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: /landers2/member/products.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM PRODUCT WHERE Prod_ID = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { header('Location: /landers2/member/products.php'); exit; }

// Related products
$relStmt = $pdo->prepare("SELECT * FROM PRODUCT WHERE Prod_Category = ? AND Prod_ID != ? AND Prod_IsAvailable='Yes' LIMIT 4");
$relStmt->execute([$product['Prod_Category'], $id]);
$related = $relStmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Breadcrumb -->
    <nav class="text-sm text-gray-500 mb-6">
        <a href="/landers2/index.php" class="hover:text-landers-red">Home</a>
        <span class="mx-2">/</span>
        <a href="/landers2/member/products.php" class="hover:text-landers-red">Shop</a>
        <span class="mx-2">/</span>
        <a href="/landers2/member/products.php?category=<?= urlencode($product['Prod_Category']) ?>" class="hover:text-landers-red"><?= htmlspecialchars($product['Prod_Category']) ?></a>
        <span class="mx-2">/</span>
        <span class="text-gray-800 font-medium"><?= htmlspecialchars($product['Prod_Name']) ?></span>
    </nav>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 md:p-8">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
            <!-- Image -->
            <div class="rounded-xl overflow-hidden bg-gray-100 max-h-96">
                <img src="<?= getProductImage($product['Prod_ImageURL']) ?>"
                     alt="<?= htmlspecialchars($product['Prod_Name']) ?>"
                     class="w-full h-full object-cover">
            </div>

            <!-- Details -->
            <div class="flex flex-col">
                <span class="text-sm font-semibold text-landers-red uppercase tracking-wider mb-1"><?= htmlspecialchars($product['Prod_Category']) ?></span>
                <h1 class="text-3xl font-extrabold text-gray-900 leading-tight mb-2"><?= htmlspecialchars($product['Prod_Name']) ?></h1>
                <p class="text-gray-500 text-sm mb-4">by <span class="font-semibold"><?= htmlspecialchars($product['Prod_Brand']) ?></span></p>
                
                <p class="text-gray-600 mb-6"><?= htmlspecialchars($product['Prod_Desc']) ?></p>

                <div class="text-4xl font-extrabold text-landers-red mb-4"><?= formatPrice($product['Prod_Price']) ?></div>

                <!-- Stock -->
                <?php if ($product['Prod_IsAvailable'] === 'No'): ?>
                    <div class="inline-flex items-center gap-2 bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-2 mb-6 font-medium text-sm">
                        <i class="fa-solid fa-circle-xmark"></i> Currently Unavailable
                    </div>
                <?php elseif ($product['Prod_StockQty'] === 0): ?>
                    <div class="inline-flex items-center gap-2 bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-2 mb-6 font-medium text-sm">
                        <i class="fa-solid fa-circle-xmark"></i> Out of Stock
                    </div>
                <?php else: ?>
                    <div class="inline-flex items-center gap-2 bg-green-50 border border-green-200 text-green-700 rounded-lg px-4 py-2 mb-6 font-medium text-sm">
                        <i class="fa-solid fa-circle-check"></i> In Stock (<?= $product['Prod_StockQty'] ?> units)
                    </div>
                <?php endif; ?>

                <!-- Quantity + Add to Cart -->
                <?php if ($product['Prod_IsAvailable'] === 'Yes' && $product['Prod_StockQty'] > 0): ?>
                    <div class="flex items-center gap-4 mb-6">
                        <div class="flex items-center border border-gray-300 rounded-lg overflow-hidden">
                            <button onclick="changeQty(-1)" class="px-4 py-3 bg-gray-50 hover:bg-gray-100 text-gray-700 font-bold transition">-</button>
                            <input type="number" id="qty" value="1" min="1" max="<?= $product['Prod_StockQty'] ?>" class="w-14 text-center py-3 border-x border-gray-300 focus:outline-none font-semibold">
                            <button onclick="changeQty(1)" class="px-4 py-3 bg-gray-50 hover:bg-gray-100 text-gray-700 font-bold transition">+</button>
                        </div>
                        <button onclick="addToCart()" class="flex-1 flex items-center justify-center gap-2 bg-landers-red text-white px-6 py-3 rounded-lg font-semibold hover:bg-green-800 transition shadow-md">
                            <i class="fa-solid fa-cart-plus"></i> Add to Cart
                        </button>
                    </div>
                <?php endif; ?>

                <div class="border-t border-gray-100 pt-4 text-sm text-gray-500 space-y-1">
                    <p><i class="fa-solid fa-tag mr-2"></i> Category: <strong><?= htmlspecialchars($product['Prod_Category']) ?></strong></p>
                    <p><i class="fa-solid fa-barcode mr-2"></i> SKU: PROD-<?= str_pad($product['Prod_ID'], 5, '0', STR_PAD_LEFT) ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($related)): ?>
    <div class="mt-12">
        <h2 class="text-2xl font-bold text-gray-900 mb-6">Related Products</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <?php foreach ($related as $rp): ?>
                <div class="product-card bg-white border border-gray-100 rounded-xl overflow-hidden shadow-sm hover:shadow-md transition">
                    <a href="/landers2/member/product_detail.php?id=<?= $rp['Prod_ID'] ?>">
                        <div class="h-36 bg-gray-100">
                            <img src="<?= getProductImage($rp['Prod_ImageURL']) ?>" alt="<?= htmlspecialchars($rp['Prod_Name']) ?>" class="w-full h-full object-cover hover:scale-105 transition">
                        </div>
                    </a>
                    <div class="p-3">
                        <p class="font-semibold text-sm text-gray-800 truncate"><?= htmlspecialchars($rp['Prod_Name']) ?></p>
                        <p class="text-landers-red font-bold mt-1"><?= formatPrice($rp['Prod_Price']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
const maxQty = <?= $product['Prod_StockQty'] ?>;
function changeQty(delta) {
    const inp = document.getElementById('qty');
    let val = parseInt(inp.value) + delta;
    inp.value = Math.max(1, Math.min(maxQty, val));
}
function addToCart() {
    const qty = parseInt(document.getElementById('qty').value);
    fetch('/landers2/member/cart_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ action: 'add', prod_id: <?= $product['Prod_ID'] ?>, qty })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) showToast('Added to cart!', 'success');
        else showToast(data.message || 'Error', 'error');
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
