<?php
require_once '../config.php';
requireEmployee();

$branchId = getBranchId(); // null = Head Admin (read-only), int = Branch Admin (full CRUD)
$canEdit  = isBranchAdmin(); // Head Admin is READ-ONLY on deliveries

// ── Branch Admin: update delivery ────────────────────────────────────────
if ($canEdit && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['del_id'])) {
    $delId  = intval($_POST['del_id']);
    $empId  = intval($_POST['emp_id']);
    $status = $_POST['del_status'];

    // Security: verify this delivery belongs to the Branch Admin's branch
    $check = $pdo->prepare("SELECT Branch_ID FROM DELIVERY WHERE Del_ID=? LIMIT 1");
    $check->execute([$delId]);
    $row = $check->fetch();
    if ($row && (int)$row['Branch_ID'] === $branchId) {
        $pdo->prepare("UPDATE DELIVERY SET Emp_ID=?, Del_Status=? WHERE Del_ID=?")
            ->execute([$empId ?: null, $status, $delId]);
        if ($status === 'Delivered') {
            $oidStmt = $pdo->prepare("SELECT Order_ID FROM DELIVERY WHERE Del_ID=?");
            $oidStmt->execute([$delId]);
            $oidRow = $oidStmt->fetch();
            if ($oidRow) {
                $pdo->prepare("UPDATE DELIVERY SET Del_ActualDate=NOW() WHERE Del_ID=?")->execute([$delId]);
                $pdo->prepare("UPDATE `ORDER` SET Order_Status='Delivered' WHERE Order_ID=?")->execute([$oidRow['Order_ID']]);
                $pdo->prepare("UPDATE PAYMENT SET Pay_Status='Completed' WHERE Order_ID=?")->execute([$oidRow['Order_ID']]);
            }
        }
    }
    header('Location: /landers2/admin/deliveries.php?success=Delivery+updated'); exit;
}

$filter = $_GET['filter'] ?? '';

if ($branchId) {
    // Branch Admin: only their branch deliveries
    $sql = "SELECT d.*, o.Order_DeliveryAddr, o.Order_TotalAmount, o.Order_DeliveryMethod,
                   m.Mem_FirstName, m.Mem_LastName, b.Branch_Name,
                   e.Emp_FirstName AS DrvFirst, e.Emp_LastName AS DrvLast
            FROM DELIVERY d
            JOIN `ORDER` o ON d.Order_ID = o.Order_ID
            JOIN MEMBER m ON o.Mem_ID = m.Mem_ID
            JOIN BRANCH b ON d.Branch_ID = b.Branch_ID
            LEFT JOIN EMPLOYEE e ON d.Emp_ID = e.Emp_ID
            WHERE d.Branch_ID = ?";
    $params = [$branchId];
    if ($filter) { $sql .= " AND d.Del_Status=?"; $params[] = $filter; }
    $sql .= " ORDER BY d.Del_SchedDate ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $deliveries = $stmt->fetchAll();

    // Only riders from this branch
    $empStmt = $pdo->prepare("SELECT Emp_ID, Emp_FirstName, Emp_LastName, Branch_ID FROM EMPLOYEE WHERE Emp_Status='Active' AND Emp_Role='Delivery' AND Branch_ID=?");
    $empStmt->execute([$branchId]);
    $employees = $empStmt->fetchAll();
} else {
    // Head Admin: all deliveries (read-only)
    $sql = "SELECT d.*, o.Order_DeliveryAddr, o.Order_TotalAmount, o.Order_DeliveryMethod,
                   m.Mem_FirstName, m.Mem_LastName, b.Branch_Name,
                   e.Emp_FirstName AS DrvFirst, e.Emp_LastName AS DrvLast
            FROM DELIVERY d
            JOIN `ORDER` o ON d.Order_ID = o.Order_ID
            JOIN MEMBER m ON o.Mem_ID = m.Mem_ID
            JOIN BRANCH b ON d.Branch_ID = b.Branch_ID
            LEFT JOIN EMPLOYEE e ON d.Emp_ID = e.Emp_ID
            WHERE 1=1";
    $params = [];
    if ($filter) { $sql .= " AND d.Del_Status=?"; $params[] = $filter; }
    $sql .= " ORDER BY d.Del_SchedDate ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $deliveries = $stmt->fetchAll();
    $employees  = [];
}

require_once 'layout.php';
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-900">Deliveries</h2>
        <p class="text-sm text-gray-500">
            <?= count($deliveries) ?> deliveries
            <?php if (!isHeadAdmin()): ?>
            · <span class="text-green-600 font-medium"><?= htmlspecialchars($_SESSION['branch_name'] ?? '') ?></span>
            <?php endif; ?>
        </p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <?php if (isHeadAdmin()): ?>
        <span class="inline-flex items-center gap-2 bg-amber-50 border border-amber-200 text-amber-700 text-xs font-semibold px-3 py-1.5 rounded-full">
            <i class="fa-solid fa-eye"></i> View Only — Head Admin
        </span>
        <?php endif; ?>
        <?php foreach (['', 'Pending', 'Assigned', 'Out for Delivery', 'Delivered', 'Failed'] as $s): ?>
        <a href="/landers2/admin/deliveries.php<?= $s ? '?filter='.urlencode($s) : '' ?>"
           class="px-3 py-1.5 text-xs rounded-full font-semibold <?= $filter === $s ? 'bg-green-600 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' ?>">
            <?= $s ?: 'All' ?>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<?php if (isHeadAdmin()): ?>
<div class="mb-4 px-4 py-2.5 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-700 flex items-center gap-2">
    <i class="fa-solid fa-info-circle"></i>
    Head Admin has <strong>read-only</strong> access to deliveries. Branch Admins manage assignments and status updates.
</div>
<?php endif; ?>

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
                    <th class="px-4 py-3">Del #</th>
                    <th class="px-4 py-3">Member</th>
                    <th class="px-4 py-3">Branch</th>
                    <th class="px-4 py-3">Scheduled</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Driver</th>
                    <th class="px-4 py-3">Status</th>
                    <?php if ($canEdit): ?><th class="px-4 py-3">Update</th><?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($deliveries as $d):
                    $sc = match($d['Del_Status']) {
                        'Pending'         => 'bg-yellow-100 text-yellow-700',
                        'Assigned'        => 'bg-blue-100 text-blue-700',
                        'Out for Delivery'=> 'bg-purple-100 text-purple-700',
                        'Delivered'       => 'bg-green-100 text-green-700',
                        'Failed'          => 'bg-red-100 text-red-700',
                        default           => 'bg-gray-100 text-gray-700'
                    };
                    $driverName = $d['DrvFirst'] ? htmlspecialchars($d['DrvFirst'].' '.$d['DrvLast']) : '—';
                ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 font-bold text-gray-900">#<?= str_pad($d['Del_ID'], 5, '0', STR_PAD_LEFT) ?></td>
                    <td class="px-4 py-3"><?= htmlspecialchars($d['Mem_FirstName'].' '.$d['Mem_LastName']) ?></td>
                    <td class="px-4 py-3 text-gray-600 text-xs"><?= htmlspecialchars($d['Branch_Name']) ?></td>
                    <td class="px-4 py-3 text-gray-600 text-xs"><?= date('M d, Y g:i A', strtotime($d['Del_SchedDate'].' '.$d['Del_SchedTime'])) ?></td>
                    <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars($d['Del_Type']) ?></td>
                    <td class="px-4 py-3 text-gray-600 text-xs"><?= $driverName ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $sc ?>"><?= $d['Del_Status'] ?></span></td>
                    <?php if ($canEdit): ?>
                    <td class="px-4 py-3">
                        <form method="POST" class="flex gap-2 items-center flex-wrap">
                            <input type="hidden" name="del_id" value="<?= $d['Del_ID'] ?>">
                            <select name="emp_id" class="border border-gray-200 rounded text-xs px-2 py-1">
                                <option value="">No driver</option>
                                <?php foreach ($employees as $emp): ?>
                                <option value="<?= $emp['Emp_ID'] ?>" <?= ($d['Emp_ID'] ?? '') == $emp['Emp_ID'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($emp['Emp_FirstName'].' '.$emp['Emp_LastName']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <select name="del_status" class="border border-gray-200 rounded text-xs px-2 py-1">
                                <?php foreach (['Pending','Assigned','Out for Delivery','Delivered','Failed'] as $s): ?>
                                <option value="<?= $s ?>" <?= $d['Del_Status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="bg-green-600 text-white px-2.5 py-1 rounded text-xs font-medium hover:bg-green-700 transition">Save</button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($deliveries)): ?>
                <tr><td colspan="8" class="px-4 py-10 text-center text-gray-400">No deliveries found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'layout_footer.php'; ?>
