<?php
require_once '../config.php';
requireEmployee();

$branchId = getBranchId();

// ── Process refund update (both Head Admin and Branch Admin can approve/reject) ─
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ref_id'])) {
    $refId  = intval($_POST['ref_id']);
    $status = $_POST['ref_status'];
    $empId  = $_SESSION['user_id'];

    // Security: if Branch Admin, verify refund belongs to their branch
    $canUpdate = true;
    if ($branchId) {
        $chk = $pdo->prepare("SELECT r.Ref_ID FROM REFUND r JOIN `ORDER` o ON r.Order_ID=o.Order_ID JOIN DELIVERY d ON o.Order_ID=d.Order_ID WHERE r.Ref_ID=? AND d.Branch_ID=? LIMIT 1");
        $chk->execute([$refId, $branchId]);
        $canUpdate = (bool)$chk->fetch();
    }

    if ($canUpdate) {
        $pdo->prepare("UPDATE REFUND SET Ref_Status=?, Emp_ID=? WHERE Ref_ID=?")->execute([$status, $empId, $refId]);
        if ($status === 'Processed') {
            $pr = $pdo->prepare("SELECT Pay_ID FROM REFUND WHERE Ref_ID=?");
            $pr->execute([$refId]);
            $pRow = $pr->fetch();
            if ($pRow) $pdo->prepare("UPDATE PAYMENT SET Pay_Status='Refunded' WHERE Pay_ID=?")->execute([$pRow['Pay_ID']]);
        }
    }
    header('Location: /landers2/admin/refunds.php?success=Refund+updated'); exit;
}

$filter = $_GET['filter'] ?? '';

if ($branchId) {
    // Branch Admin: only refunds for their branch orders
    $sql = "SELECT r.*, o.Order_ID, o.Order_TotalAmount,
                   m.Mem_FirstName, m.Mem_LastName,
                   p.Pay_Amount,
                   e.Emp_FirstName AS HandledByFirst, e.Emp_LastName AS HandledByLast
            FROM REFUND r
            JOIN `ORDER` o ON r.Order_ID = o.Order_ID
            JOIN MEMBER m ON o.Mem_ID = m.Mem_ID
            JOIN PAYMENT p ON r.Pay_ID = p.Pay_ID
            JOIN DELIVERY d ON o.Order_ID = d.Order_ID
            LEFT JOIN EMPLOYEE e ON r.Emp_ID = e.Emp_ID
            WHERE d.Branch_ID = ?";
    $params = [$branchId];
    if ($filter) { $sql .= " AND r.Ref_Status=?"; $params[] = $filter; }
    $sql .= " ORDER BY r.Ref_Date DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $refunds = $stmt->fetchAll();
} else {
    // Head Admin: all refunds
    $sql = "SELECT r.*, o.Order_ID, o.Order_TotalAmount,
                   m.Mem_FirstName, m.Mem_LastName,
                   p.Pay_Amount, b.Branch_Name,
                   e.Emp_FirstName AS HandledByFirst, e.Emp_LastName AS HandledByLast
            FROM REFUND r
            JOIN `ORDER` o ON r.Order_ID = o.Order_ID
            JOIN MEMBER m ON o.Mem_ID = m.Mem_ID
            JOIN PAYMENT p ON r.Pay_ID = p.Pay_ID
            LEFT JOIN DELIVERY d ON o.Order_ID = d.Order_ID
            LEFT JOIN BRANCH b ON d.Branch_ID = b.Branch_ID
            LEFT JOIN EMPLOYEE e ON r.Emp_ID = e.Emp_ID
            WHERE 1=1";
    $params = [];
    if ($filter) { $sql .= " AND r.Ref_Status=?"; $params[] = $filter; }
    $sql .= " ORDER BY r.Ref_Date DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $refunds = $stmt->fetchAll();
}

require_once 'layout.php';
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-900">Refunds</h2>
        <p class="text-sm text-gray-500">
            <?= count($refunds) ?> refund(s)
            <?php if (!isHeadAdmin()): ?>
            · <span class="text-green-600 font-medium"><?= htmlspecialchars($_SESSION['branch_name'] ?? '') ?></span>
            <?php endif; ?>
        </p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <?php foreach (['', 'Requested', 'Approved', 'Processed', 'Rejected'] as $s): ?>
        <a href="/landers2/admin/refunds.php<?= $s ? '?filter='.urlencode($s) : '' ?>"
           class="px-3 py-1.5 text-xs rounded-full font-semibold <?= $filter === $s ? 'bg-green-600 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' ?>">
            <?= $s ?: 'All' ?>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<?php if (isset($_GET['success'])): ?>
<div class="mb-4 px-4 py-3 bg-green-50 border border-green-200 rounded-xl text-sm text-green-700 flex items-center gap-2">
    <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($_GET['success']) ?>
</div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    <th class="px-4 py-3">Ref #</th>
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Member</th>
                    <?php if (isHeadAdmin()): ?><th class="px-4 py-3">Branch</th><?php endif; ?>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Reason</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($refunds as $r):
                    $sc = match($r['Ref_Status']) {
                        'Requested' => 'bg-yellow-100 text-yellow-700',
                        'Approved'  => 'bg-blue-100 text-blue-700',
                        'Processed' => 'bg-green-100 text-green-700',
                        'Rejected'  => 'bg-red-100 text-red-700',
                        default     => 'bg-gray-100 text-gray-700'
                    };
                ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 font-bold">REF-<?= str_pad($r['Ref_ID'], 5, '0', STR_PAD_LEFT) ?></td>
                    <td class="px-4 py-3">
                        <a href="/landers2/admin/order_view.php?id=<?= $r['Order_ID'] ?>"
                           class="text-green-600 hover:underline font-medium">#<?= str_pad($r['Order_ID'], 6, '0', STR_PAD_LEFT) ?></a>
                    </td>
                    <td class="px-4 py-3"><?= htmlspecialchars($r['Mem_FirstName'].' '.$r['Mem_LastName']) ?></td>
                    <?php if (isHeadAdmin()): ?>
                    <td class="px-4 py-3 text-xs text-gray-500"><?= htmlspecialchars($r['Branch_Name'] ?? '—') ?></td>
                    <?php endif; ?>
                    <td class="px-4 py-3 font-semibold">₱<?= number_format($r['Pay_Amount'], 2) ?></td>
                    <td class="px-4 py-3 text-gray-600 max-w-xs">
                        <span class="truncate block" title="<?= htmlspecialchars($r['Ref_Reason']) ?>">
                            <?= htmlspecialchars(substr($r['Ref_Reason'], 0, 40)) ?>...
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-500 text-xs"><?= date('M d, Y', strtotime($r['Ref_Date'])) ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $sc ?>"><?= $r['Ref_Status'] ?></span></td>
                    <td class="px-4 py-3">
                        <?php if (in_array($r['Ref_Status'], ['Requested', 'Approved'])): ?>
                        <form method="POST" class="flex gap-1.5 items-center">
                            <input type="hidden" name="ref_id" value="<?= $r['Ref_ID'] ?>">
                            <select name="ref_status" class="border border-gray-200 rounded text-xs px-2 py-1">
                                <option value="Approved"  <?= $r['Ref_Status'] === 'Approved'  ? 'selected' : '' ?>>Approve</option>
                                <option value="Processed" <?= $r['Ref_Status'] === 'Processed' ? 'selected' : '' ?>>Process</option>
                                <option value="Rejected">Reject</option>
                            </select>
                            <button type="submit" class="bg-green-600 text-white px-2.5 py-1 rounded text-xs font-medium hover:bg-green-700 transition">Update</button>
                        </form>
                        <?php else: ?>
                        <span class="text-xs text-gray-400">
                            Handled by <?= ($r['Emp_ID'] == $_SESSION['user_id']) ? 'you' : ($r['HandledByFirst'] ? htmlspecialchars($r['HandledByFirst']) : 'N/A') ?>
                        </span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($refunds)): ?>
                <tr><td colspan="<?= isHeadAdmin() ? 9 : 8 ?>" class="px-4 py-10 text-center text-gray-400">No refund requests found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'layout_footer.php'; ?>
