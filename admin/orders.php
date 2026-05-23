<?php
require_once '../config.php';
requireEmployee();

$branchId = getBranchId(); // null = Head Admin, int = Branch Admin
$canEdit  = isBranchAdmin(); // Head Admin is READ-ONLY on orders

$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// ── Build query based on role ─────────────────────────────────────────────
if ($branchId) {
    // Branch Admin: only orders delivered via their branch
    $sql = "SELECT DISTINCT o.*, m.Mem_FirstName, m.Mem_LastName
            FROM `ORDER` o
            JOIN MEMBER m ON o.Mem_ID = m.Mem_ID
            JOIN DELIVERY d ON o.Order_ID = d.Order_ID
            WHERE d.Branch_ID = ?";
    $params = [$branchId];
    if ($status) { $sql .= " AND o.Order_Status=?"; $params[] = $status; }
    if ($search) { $sql .= " AND (m.Mem_FirstName LIKE ? OR m.Mem_LastName LIKE ? OR o.Order_ID=?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = intval($search); }
} else {
    // Head Admin: all orders
    $sql = "SELECT o.*, m.Mem_FirstName, m.Mem_LastName
            FROM `ORDER` o
            JOIN MEMBER m ON o.Mem_ID = m.Mem_ID
            WHERE 1=1";
    $params = [];
    if ($status) { $sql .= " AND o.Order_Status=?"; $params[] = $status; }
    if ($search) { $sql .= " AND (m.Mem_FirstName LIKE ? OR m.Mem_LastName LIKE ? OR o.Order_ID=?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = intval($search); }
}
$sql .= " ORDER BY o.Order_Date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Status tab counts
if ($branchId) {
    $allStmt = $pdo->prepare("SELECT o.Order_Status, COUNT(DISTINCT o.Order_ID) as cnt FROM `ORDER` o JOIN DELIVERY d ON o.Order_ID=d.Order_ID WHERE d.Branch_ID=? GROUP BY o.Order_Status");
    $allStmt->execute([$branchId]);
    $all = $allStmt->fetchAll(PDO::FETCH_KEY_PAIR);
} else {
    $all = $pdo->query("SELECT Order_Status, COUNT(*) as cnt FROM `ORDER` GROUP BY Order_Status")->fetchAll(PDO::FETCH_KEY_PAIR);
}

require_once 'layout.php';
$statuses = ['Pending', 'Processing', 'Out for Delivery', 'Delivered', 'Cancelled'];
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-900">Orders</h2>
        <p class="text-sm text-gray-500">
            <?= count($orders) ?> orders found
            <?php if (!isHeadAdmin()): ?>
            · <span class="text-green-600 font-medium"><?= htmlspecialchars($_SESSION['branch_name'] ?? '') ?></span>
            <?php endif; ?>
        </p>
    </div>
    <?php if (isHeadAdmin()): ?>
    <span class="inline-flex items-center gap-2 bg-amber-50 border border-amber-200 text-amber-700 text-xs font-semibold px-3 py-1.5 rounded-full">
        <i class="fa-solid fa-eye"></i> View Only — Head Admin
    </span>
    <?php endif; ?>
</div>

<!-- Filters -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-medium text-gray-600 mb-1">Search by member name or order ID</label>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                   placeholder="Name or order #..."
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-green-500 focus:border-green-500">
        </div>
        <div class="w-44">
            <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
            <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-green-500">
                <option value="">All Statuses</option>
                <?php foreach ($statuses as $s): ?>
                <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-700 transition">Filter</button>
        <a href="/landers2/admin/orders.php" class="text-sm text-gray-500 hover:text-gray-700 py-2">Clear</a>
    </form>
</div>

<!-- Status Tabs -->
<div class="flex gap-2 mb-5 flex-wrap">
    <a href="/landers2/admin/orders.php"
       class="px-3 py-1.5 rounded-full text-xs font-semibold <?= !$status ? 'bg-green-600 text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50' ?>">All</a>
    <?php foreach ($statuses as $s):
        $count  = $all[$s] ?? 0;
        $active = $status === $s;
        $colors = ['Pending'=>'yellow','Processing'=>'blue','Out for Delivery'=>'purple','Delivered'=>'green','Cancelled'=>'red'];
        $c = $colors[$s] ?? 'gray';
    ?>
    <a href="/landers2/admin/orders.php?status=<?= urlencode($s) ?>"
       class="px-3 py-1.5 rounded-full text-xs font-semibold <?= $active ? 'bg-green-600 text-white' : "bg-{$c}-50 text-{$c}-700 border border-{$c}-200 hover:bg-{$c}-100" ?>">
        <?= $s ?>
        <?php if ($count): ?><span class="ml-1 <?= $active ? 'bg-white text-green-700' : "bg-{$c}-200" ?> px-1.5 py-0.5 rounded-full"><?= $count ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <?php if (isHeadAdmin()): ?>
    <div class="px-4 py-2.5 bg-amber-50 border-b border-amber-100 text-xs text-amber-700 flex items-center gap-2">
        <i class="fa-solid fa-info-circle"></i>
        Head Admin has <strong>read-only</strong> access to orders. Contact the Branch Admin to make changes.
    </div>
    <?php endif; ?>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    <th class="px-4 py-3">Order ID</th>
                    <th class="px-4 py-3">Member</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Method</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($orders as $o):
                    $sc = match($o['Order_Status']) {
                        'Pending'         => 'bg-yellow-100 text-yellow-700',
                        'Processing'      => 'bg-blue-100 text-blue-700',
                        'Out for Delivery'=> 'bg-purple-100 text-purple-700',
                        'Delivered'       => 'bg-green-100 text-green-700',
                        'Cancelled'       => 'bg-red-100 text-red-700',
                        default           => 'bg-gray-100 text-gray-700'
                    };
                    $statusText = $o['Order_Status'];
                    if ($o['Order_DeliveryMethod'] === 'Pickup') {
                        if ($statusText === 'Out for Delivery') $statusText = 'Ready for Pickup';
                        if ($statusText === 'Delivered') $statusText = 'Picked Up';
                    }
                ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 font-bold text-gray-900">#<?= str_pad($o['Order_ID'], 6, '0', STR_PAD_LEFT) ?></td>
                    <td class="px-4 py-3"><?= htmlspecialchars($o['Mem_FirstName'].' '.$o['Mem_LastName']) ?></td>
                    <td class="px-4 py-3 text-gray-500 text-xs"><?= date('M d, Y g:i A', strtotime($o['Order_Date'])) ?></td>
                    <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars($o['Order_DeliveryMethod']) ?></td>
                    <td class="px-4 py-3 font-semibold">₱<?= number_format($o['Order_TotalAmount'], 2) ?></td>
                    <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $sc ?>"><?= $statusText ?></span></td>
                    <td class="px-4 py-3">
                        <a href="/landers2/admin/order_view.php?id=<?= $o['Order_ID'] ?>"
                           class="text-green-600 hover:underline text-xs font-medium flex items-center gap-1">
                            <i class="fa-solid fa-eye"></i> View
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($orders)): ?>
                <tr><td colspan="7" class="px-4 py-10 text-center text-gray-400">No orders found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'layout_footer.php'; ?>
