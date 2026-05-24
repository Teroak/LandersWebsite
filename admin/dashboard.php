<?php
require_once '../config.php';
requireEmployee();

$branchId = getBranchId();
$stats = $firebase->getDashboardStats($branchId);
$totalOrders    = $stats['total_orders'];
$totalMembers   = isHeadAdmin() ? $stats['members'] : 0;
$totalRevenue   = $stats['revenue'];
$pendingDels    = count($firebase->listDeliveries($branchId, 'Pending'));
$pendingRefunds = count($firebase->listRefunds($branchId, 'Requested'));
$recentOrders   = array_slice($firebase->listOrders($branchId), 0, 5);
$lowStock       = array_filter($firebase->getProducts(), fn($p) => (int)$p['Prod_StockQty'] <= 10 && $p['Prod_IsAvailable'] === 'Yes');
$monthlySales   = [];
$branchStats    = [];

require_once 'layout.php';
?>

<!-- ── Stat Cards ─────────────────────────────────────────────────────────── -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">
<?php
$cards = [];
if (isHeadAdmin()) {
    $cards = [
        ['label'=>'Total Orders',       'value'=>number_format($totalOrders),             'icon'=>'fa-bag-shopping', 'color'=>'bg-blue-500',   'sub'=>'All branches'],
        ['label'=>'Total Members',      'value'=>number_format($totalMembers),             'icon'=>'fa-users',        'color'=>'bg-purple-500', 'sub'=>'Registered members'],
        ['label'=>'Total Revenue',      'value'=>'₱'.number_format($totalRevenue, 2),     'icon'=>'fa-peso-sign',    'color'=>'bg-green-500',  'sub'=>'Completed payments'],
        ['label'=>'Pending Deliveries', 'value'=>number_format($pendingDels),              'icon'=>'fa-truck',        'color'=>'bg-orange-500', 'sub'=>'Awaiting dispatch'],
    ];
} else {
    $branchLabel = htmlspecialchars($_SESSION['branch_name'] ?? 'Branch');
    $cards = [
        ['label'=>'Branch Orders',       'value'=>number_format($totalOrders),         'icon'=>'fa-bag-shopping', 'color'=>'bg-blue-500',   'sub'=>$branchLabel],
        ['label'=>'Branch Revenue',      'value'=>'₱'.number_format($totalRevenue, 2), 'icon'=>'fa-peso-sign',    'color'=>'bg-green-500',  'sub'=>'Completed payments'],
        ['label'=>'Pending Deliveries',  'value'=>number_format($pendingDels),          'icon'=>'fa-truck',        'color'=>'bg-orange-500', 'sub'=>'Your branch'],
        ['label'=>'Pending Refunds',     'value'=>number_format($pendingRefunds),       'icon'=>'fa-rotate-left',  'color'=>'bg-red-500',    'sub'=>'Awaiting action'],
    ];
}
foreach ($cards as $c): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 flex items-center gap-4 hover:shadow-md transition">
    <div class="w-14 h-14 <?= $c['color'] ?> rounded-xl flex items-center justify-center text-white text-2xl flex-shrink-0">
        <i class="fa-solid <?= $c['icon'] ?>"></i>
    </div>
    <div>
        <div class="text-2xl font-extrabold text-gray-900"><?= $c['value'] ?></div>
        <div class="text-sm font-semibold text-gray-700"><?= $c['label'] ?></div>
        <div class="text-xs text-gray-400"><?= $c['sub'] ?></div>
    </div>
</div>
<?php endforeach; ?>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
    <!-- Monthly Revenue Chart -->
    <div class="xl:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-lg font-bold text-gray-900">Monthly Revenue
                <?php if (!isHeadAdmin()): ?>
                <span class="text-sm font-normal text-gray-400 ml-2">— <?= htmlspecialchars($_SESSION['branch_name'] ?? '') ?></span>
                <?php endif; ?>
            </h2>
        </div>
        <canvas id="salesChart" height="100"></canvas>
    </div>

    <!-- Low Stock Alert -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation text-orange-500"></i> Low Stock Alert
        </h2>
        <?php if (empty($lowStock)): ?>
            <p class="text-sm text-gray-500 text-center py-6">All products have sufficient stock.</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($lowStock as $prod): ?>
                <div class="flex items-center justify-between bg-orange-50 rounded-lg p-3">
                    <div class="text-sm font-medium text-gray-800 truncate pr-2 flex-1"><?= htmlspecialchars($prod['Prod_Name']) ?></div>
                    <span class="text-xs font-bold <?= $prod['Prod_StockQty'] < 5 ? 'bg-red-500' : 'bg-orange-500' ?> text-white px-2 py-1 rounded-full flex-shrink-0">
                        <?= $prod['Prod_StockQty'] ?> left
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
            <a href="/landers2/admin/products.php" class="mt-4 block text-center text-sm text-green-600 font-medium hover:underline">Manage Products →</a>
        <?php endif; ?>
    </div>
</div>

<?php if (isHeadAdmin() && !empty($branchStats)): ?>
<!-- ── Head Admin: Branch Comparison Widget ─────────────────────────────── -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
    <h2 class="text-lg font-bold text-gray-900 mb-5 flex items-center gap-2">
        <i class="fa-solid fa-building text-blue-500"></i> Branch Performance Overview
    </h2>
    <div class="grid grid-cols-1 md:grid-cols-<?= min(count($branchStats), 3) ?> gap-4">
        <?php foreach ($branchStats as $bs): ?>
        <div class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-xl p-4 border border-gray-200">
            <div class="flex items-center gap-2 mb-3">
                <div class="w-8 h-8 bg-green-600 rounded-lg flex items-center justify-center">
                    <i class="fa-solid fa-building text-white text-xs"></i>
                </div>
                <span class="font-bold text-gray-800 text-sm"><?= htmlspecialchars($bs['Branch_Name']) ?></span>
            </div>
            <div class="space-y-2">
                <div class="flex justify-between items-center">
                    <span class="text-xs text-gray-500"><i class="fa-solid fa-bag-shopping mr-1 text-blue-400"></i>Orders</span>
                    <span class="font-bold text-gray-800 text-sm"><?= number_format($bs['order_count']) ?></span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-xs text-gray-500"><i class="fa-solid fa-peso-sign mr-1 text-green-500"></i>Revenue</span>
                    <span class="font-bold text-green-700 text-sm">₱<?= number_format($bs['revenue'], 2) ?></span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-xs text-gray-500"><i class="fa-solid fa-truck mr-1 text-orange-400"></i>Pending Del.</span>
                    <span class="font-bold <?= $bs['pending_dels'] > 0 ? 'text-orange-600' : 'text-gray-500' ?> text-sm"><?= (int)$bs['pending_dels'] ?></span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- ── Recent Orders ──────────────────────────────────────────────────────── -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
    <div class="flex items-center justify-between mb-5">
        <h2 class="text-lg font-bold text-gray-900">Recent Orders
            <?php if (!isHeadAdmin()): ?>
            <span class="text-sm font-normal text-gray-400 ml-1">— Your Branch</span>
            <?php endif; ?>
        </h2>
        <a href="/landers2/admin/orders.php" class="text-sm text-green-600 font-medium hover:underline">View All</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider border-b border-gray-100">
                    <th class="pb-3">Order ID</th>
                    <th class="pb-3">Member</th>
                    <th class="pb-3">Date</th>
                    <th class="pb-3">Total</th>
                    <th class="pb-3">Status</th>
                    <th class="pb-3">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($recentOrders as $order):
                    $sc = match($order['Order_Status']) {
                        'Pending'         => 'bg-yellow-100 text-yellow-700',
                        'Processing'      => 'bg-blue-100 text-blue-700',
                        'Out for Delivery'=> 'bg-purple-100 text-purple-700',
                        'Delivered'       => 'bg-green-100 text-green-700',
                        'Cancelled'       => 'bg-red-100 text-red-700',
                        default           => 'bg-gray-100 text-gray-700'
                    };
                ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="py-3 font-bold text-gray-900">#<?= str_pad($order['Order_ID'], 6, '0', STR_PAD_LEFT) ?></td>
                    <td class="py-3"><?= htmlspecialchars($order['Mem_FirstName'].' '.$order['Mem_LastName']) ?></td>
                    <td class="py-3 text-gray-500"><?= date('M d, Y', strtotime($order['Order_Date'])) ?></td>
                    <td class="py-3 font-semibold">₱<?= number_format($order['Order_TotalAmount'], 2) ?></td>
                    <td class="py-3"><span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $sc ?>"><?= $order['Order_Status'] ?></span></td>
                    <td class="py-3">
                        <a href="/landers2/admin/order_view.php?id=<?= $order['Order_ID'] ?>"
                           class="text-green-600 hover:underline text-xs font-medium">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($recentOrders)): ?>
                <tr><td colspan="6" class="py-10 text-center text-gray-400">No orders yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const salesLabels = [];
const salesData   = [];

new Chart(document.getElementById('salesChart'), {
    type: 'bar',
    data: {
        labels: salesLabels,
        datasets: [{
            label: 'Revenue (₱)',
            data: salesData,
            backgroundColor: 'rgba(22,163,74,0.15)',
            borderColor: '#16A34A',
            borderWidth: 2,
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: ctx => '₱' + ctx.parsed.y.toLocaleString('en-PH', {minimumFractionDigits:2}) } }
        },
        scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { callback: v => '₱' + v.toLocaleString() } },
            x: { grid: { display: false } }
        }
    }
});

// Notification dropdown toggle
function toggleNotif() {
    const d = document.getElementById('notifDropdown');
    d.classList.toggle('hidden');
}
document.addEventListener('click', function(e) {
    const wrapper = document.getElementById('notifWrapper');
    if (wrapper && !wrapper.contains(e.target)) {
        document.getElementById('notifDropdown')?.classList.add('hidden');
    }
});
</script>

<?php require_once 'layout_footer.php'; ?>
