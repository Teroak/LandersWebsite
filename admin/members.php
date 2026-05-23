<?php
require_once '../config.php';
requireHeadAdmin(); // 🔒 Head Admin only

$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

$sql = "SELECT m.*, COUNT(o.Order_ID) as order_count, COALESCE(SUM(o.Order_TotalAmount),0) as total_spent FROM MEMBER m LEFT JOIN `ORDER` o ON m.Mem_ID = o.Mem_ID WHERE 1=1";
$params = [];
if ($search) { $sql .= " AND (m.Mem_FirstName LIKE ? OR m.Mem_LastName LIKE ? OR m.Mem_Email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($status) { $sql .= " AND m.Mem_Status=?"; $params[] = $status; }
$sql .= " GROUP BY m.Mem_ID ORDER BY m.Mem_DateJoined DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();

require_once 'layout.php';
?>

<div class="flex items-center justify-between mb-6">
    <h2 class="text-xl font-bold text-gray-900">Members <span class="text-gray-400 font-normal text-base ml-2">(<?= count($members) ?>)</span></h2>
</div>

<!-- Search + Filter -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-medium text-gray-600 mb-1">Search</label>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Name or email..." class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red focus:border-landers-red">
        </div>
        <div class="w-40">
            <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
            <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">All Statuses</option>
                <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                <option value="Expired" <?= $status === 'Expired' ? 'selected' : '' ?>>Expired</option>
                <option value="Suspended" <?= $status === 'Suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>
        </div>
        <button type="submit" class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-700">Filter</button>
        <a href="/landers2/admin/members.php" class="text-sm text-gray-500 hover:text-gray-700 py-2">Clear</a>
    </form>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    <th class="px-4 py-3">Member</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Phone</th>
                    <th class="px-4 py-3">Orders</th>
                    <th class="px-4 py-3">Total Spent</th>
                    <th class="px-4 py-3">Expiry</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($members as $m):
                    $sc = match($m['Mem_Status']) {
                        'Active' => 'bg-green-100 text-green-700',
                        'Expired' => 'bg-yellow-100 text-yellow-700',
                        'Suspended' => 'bg-red-100 text-red-700',
                        default => 'bg-gray-100 text-gray-700'
                    };
                ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-full bg-landers-red text-white flex items-center justify-center text-xs font-bold flex-shrink-0">
                                <?= strtoupper(substr($m['Mem_FirstName'], 0, 1) . substr($m['Mem_LastName'], 0, 1)) ?>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900"><?= htmlspecialchars($m['Mem_FirstName'] . ' ' . $m['Mem_LastName']) ?></p>
                                <p class="text-xs text-gray-400"><?= htmlspecialchars($m['Mem_Email']) ?></p>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded text-xs font-semibold bg-yellow-50 text-yellow-700"><?= $m['Mem_Type'] ?></span>
                    </td>
                    <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars($m['Mem_PhoneNumber']) ?></td>
                    <td class="px-4 py-3 font-semibold text-center"><?= $m['order_count'] ?></td>
                    <td class="px-4 py-3 font-semibold">₱<?= number_format($m['total_spent'], 2) ?></td>
                    <td class="px-4 py-3 text-xs text-gray-500"><?= date('M d, Y', strtotime($m['Mem_ExpiryDate'])) ?></td>
                    <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $sc ?>"><?= $m['Mem_Status'] ?></span></td>
                    <td class="px-4 py-3">
                        <?php if (isAdmin()): ?>
                        <form method="POST" action="/landers2/admin/member_action.php" class="inline">
                            <input type="hidden" name="mem_id" value="<?= $m['Mem_ID'] ?>">
                            <select name="new_status" onchange="this.form.submit()" class="text-xs border border-gray-200 rounded px-1.5 py-1">
                                <option value="">Change Status</option>
                                <option value="Active">Set Active</option>
                                <option value="Suspended">Suspend</option>
                                <option value="Expired">Set Expired</option>
                            </select>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($members)): ?>
                    <tr><td colspan="8" class="px-4 py-10 text-center text-gray-400">No members found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'layout_footer.php'; ?>
