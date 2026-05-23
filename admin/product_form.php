<?php
require_once '../config.php';
requireEmployee();

$id = intval($_GET['id'] ?? 0);
$product = null;
$error = '';

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM PRODUCT WHERE Prod_ID=?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) { header('Location: /landers2/admin/products.php'); exit; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $desc     = trim($_POST['desc'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $brand    = trim($_POST['brand'] ?? '');
    $price    = floatval($_POST['price'] ?? 0);
    $stock    = intval($_POST['stock'] ?? 0);
    $avail    = $_POST['avail'] ?? 'Yes';
    $imageUrl = trim($_POST['image_url'] ?? '');

    if (!$name || !$category || $price <= 0) {
        $error = 'Name, category and price are required.';
    } else {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE PRODUCT SET Prod_Name=?,Prod_Desc=?,Prod_Category=?,Prod_Brand=?,Prod_Price=?,Prod_StockQty=?,Prod_IsAvailable=?,Prod_ImageURL=? WHERE Prod_ID=?");
            $stmt->execute([$name, $desc, $category, $brand, $price, $stock, $avail, $imageUrl, $id]);
            header('Location: /landers2/admin/products.php?success=Product+updated'); exit;
        } else {
            $stmt = $pdo->prepare("INSERT INTO PRODUCT (Prod_Name,Prod_Desc,Prod_Category,Prod_Brand,Prod_Price,Prod_StockQty,Prod_IsAvailable,Prod_ImageURL) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$name, $desc, $category, $brand, $price, $stock, $avail, $imageUrl]);
            header('Location: /landers2/admin/products.php?success=Product+added'); exit;
        }
    }
}

$categories = ['Household', 'Pantry', 'Beverages', 'Snacks', 'Fresh Produce', 'Frozen', 'Personal Care', 'Electronics', 'Other'];
require_once 'layout.php';
?>

<div class="mb-6">
    <a href="/landers2/admin/products.php" class="text-sm text-gray-500 hover:text-landers-red flex items-center gap-1">
        <i class="fa-solid fa-arrow-left"></i> Back to Products
    </a>
</div>

<div class="max-w-2xl">
    <h2 class="text-xl font-bold text-gray-900 mb-6"><?= $id ? 'Edit Product' : 'Add New Product' ?></h2>

    <?php if ($error): ?>
        <div class="mb-4 bg-red-50 border-l-4 border-landers-red p-4 rounded text-sm text-red-700"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Product Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="<?= htmlspecialchars($product['Prod_Name'] ?? '') ?>" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red focus:border-landers-red">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea name="desc" rows="3" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red focus:border-landers-red"><?= htmlspecialchars($product['Prod_Desc'] ?? '') ?></textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Category <span class="text-red-500">*</span></label>
                    <select name="category" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red focus:border-landers-red">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat ?>" <?= ($product['Prod_Category'] ?? '') === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Brand</label>
                    <input type="text" name="brand" value="<?= htmlspecialchars($product['Prod_Brand'] ?? '') ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red focus:border-landers-red">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Price (₱) <span class="text-red-500">*</span></label>
                    <input type="number" name="price" step="0.01" min="0" value="<?= $product['Prod_Price'] ?? '' ?>" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red focus:border-landers-red">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Stock Quantity</label>
                    <input type="number" name="stock" min="0" value="<?= $product['Prod_StockQty'] ?? 0 ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red focus:border-landers-red">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Availability</label>
                <select name="avail" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red focus:border-landers-red">
                    <option value="Yes" <?= ($product['Prod_IsAvailable'] ?? 'Yes') === 'Yes' ? 'selected' : '' ?>>Available</option>
                    <option value="No" <?= ($product['Prod_IsAvailable'] ?? '') === 'No' ? 'selected' : '' ?>>Unavailable</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Product Image</label>
                <div class="text-xs text-gray-500 mb-2">Enter the filename (e.g., <code>iphone.jpg</code>) or a full URL.</div>
                <input type="text" name="image_url" value="<?= htmlspecialchars($product['Prod_ImageURL'] ?? '') ?>" placeholder="e.g. iphone.jpg or https://..." class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red focus:border-landers-red" id="imageUrlInput" oninput="previewImage(this.value)">
                <div id="imagePreview" class="mt-3 <?= ($product['Prod_ImageURL'] ?? '') ? '' : 'hidden' ?>">
                    <img id="previewImg" src="<?= getProductImage($product['Prod_ImageURL'] ?? '') ?>" class="w-32 h-32 object-cover rounded-lg border border-gray-200">
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="bg-landers-red text-white px-6 py-2.5 rounded-lg font-semibold hover:bg-green-800 transition shadow-sm text-sm">
                    <?= $id ? 'Save Changes' : 'Add Product' ?>
                </button>
                <a href="/landers2/admin/products.php" class="px-6 py-2.5 border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50 transition text-sm">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
function previewImage(url) {
    const preview = document.getElementById('imagePreview');
    const img = document.getElementById('previewImg');
    if (url) {
        if (url.startsWith('http')) {
            img.src = url;
        } else {
            img.src = '/landers2/assets/images/products/' + url;
        }
        preview.classList.remove('hidden');
    } else {
        preview.classList.add('hidden');
    }
}
</script>

<?php require_once 'layout_footer.php'; ?>
