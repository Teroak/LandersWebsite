<?php
require_once '../config.php';
requireEmployee();

// Handle delete
if (isset($_GET['delete']) && isAdmin()) {
    $pdo->prepare("UPDATE PRODUCT SET Prod_IsAvailable='No' WHERE Prod_ID=?")->execute([intval($_GET['delete'])]);
    header('Location: /landers2/admin/products.php?success=Product+deactivated'); exit;
}

// Handle toggle availability
if (isset($_GET['toggle'])) {
    $pid = intval($_GET['toggle']);
    $curr = $pdo->prepare("SELECT Prod_IsAvailable FROM PRODUCT WHERE Prod_ID=?");
    $curr->execute([$pid]);
    $row = $curr->fetch();
    $newVal = ($row['Prod_IsAvailable'] === 'Yes') ? 'No' : 'Yes';
    $pdo->prepare("UPDATE PRODUCT SET Prod_IsAvailable=? WHERE Prod_ID=?")->execute([$newVal, $pid]);
    header('Location: /landers2/admin/products.php?success=Availability+updated'); exit;
}

$search   = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$avail    = $_GET['avail'] ?? '';

$sql = "SELECT * FROM PRODUCT WHERE 1=1";
$params = [];
if ($search) { $sql .= " AND (Prod_Name LIKE ? OR Prod_Brand LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($category) { $sql .= " AND Prod_Category=?"; $params[] = $category; }
if ($avail) { $sql .= " AND Prod_IsAvailable=?"; $params[] = $avail; }
$sql .= " ORDER BY Prod_LastUpdated DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query("SELECT DISTINCT Prod_Category FROM PRODUCT ORDER BY Prod_Category")->fetchAll(PDO::FETCH_COLUMN);

require_once 'layout.php';
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-900">Products</h2>
        <p class="text-sm text-gray-500"><?= count($products) ?> products found</p>
    </div>
    <a href="/landers2/admin/product_form.php" class="flex items-center gap-2 bg-landers-red text-white px-4 py-2 rounded-lg font-medium hover:bg-green-800 transition shadow-sm text-sm">
        <i class="fa-solid fa-plus"></i> Add Product
    </a>
</div>

<!-- Filters -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[180px]">
            <label class="block text-xs font-medium text-gray-600 mb-1">Search</label>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Name or brand..." class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red focus:border-landers-red">
        </div>
        <div class="w-40">
            <label class="block text-xs font-medium text-gray-600 mb-1">Category</label>
            <select name="category" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="w-36">
            <label class="block text-xs font-medium text-gray-600 mb-1">Availability</label>
            <select name="avail" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red">
                <option value="">All</option>
                <option value="Yes" <?= $avail === 'Yes' ? 'selected' : '' ?>>Available</option>
                <option value="No" <?= $avail === 'No' ? 'selected' : '' ?>>Unavailable</option>
            </select>
        </div>
        <button type="submit" class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-700 transition">Filter</button>
        <a href="/landers2/admin/products.php" class="text-sm text-gray-500 hover:text-gray-700 py-2">Clear</a>
    </form>
</div>

<!-- Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    <th class="px-4 py-3">Product</th>
                    <th class="px-4 py-3">Category</th>
                    <th class="px-4 py-3">Price</th>
                    <th class="px-4 py-3">Stock</th>
                    <th class="px-4 py-3">Available</th>
                    <th class="px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($products as $p): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-gray-100 overflow-hidden flex-shrink-0">
                                <img src="<?= getProductImage($p['Prod_ImageURL']) ?>" class="w-full h-full object-cover">
                            </div>
                            <div>
                                <div class="font-semibold text-gray-900"><?= htmlspecialchars($p['Prod_Name']) ?></div>
                                <div class="text-xs text-gray-400"><?= htmlspecialchars($p['Prod_Brand']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars($p['Prod_Category']) ?></td>
                    <td class="px-4 py-3 font-bold text-gray-900">₱<?= number_format($p['Prod_Price'], 2) ?></td>
                    <td class="px-4 py-3">
                        <span class="font-semibold <?= $p['Prod_StockQty'] < 10 ? 'text-red-600' : 'text-gray-800' ?>">
                            <?= $p['Prod_StockQty'] ?>
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <a href="/landers2/admin/products.php?toggle=<?= $p['Prod_ID'] ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold transition
                            <?= $p['Prod_IsAvailable'] === 'Yes' ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-red-100 text-red-700 hover:bg-red-200' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $p['Prod_IsAvailable'] === 'Yes' ? 'bg-green-500' : 'bg-red-500' ?>"></span>
                            <?= $p['Prod_IsAvailable'] === 'Yes' ? 'Available' : 'Unavailable' ?>
                        </a>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <a href="/landers2/admin/product_form.php?id=<?= $p['Prod_ID'] ?>" class="text-blue-600 hover:text-blue-800 font-medium text-xs flex items-center gap-1">
                                <i class="fa-solid fa-pen-to-square"></i> Edit
                            </a>
                            <?php if (isAdmin()): ?>
                            <a href="/landers2/admin/products.php?delete=<?= $p['Prod_ID'] ?>" onclick="return confirm('Deactivate this product?')" class="text-red-500 hover:text-red-700 font-medium text-xs flex items-center gap-1">
                                <i class="fa-solid fa-ban"></i> Deactivate
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'layout_footer.php'; ?>
