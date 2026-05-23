<?php
require_once '../config.php';
requireEmployee();

// Toggle active
if (isset($_GET['toggle']) && isAdmin()) {
    $vid = intval($_GET['toggle']);
    $curr = $pdo->prepare("SELECT Vou_IsActive FROM VOUCHER WHERE Vou_ID=?");
    $curr->execute([$vid]);
    $row = $curr->fetch();
    $newVal = ($row['Vou_IsActive'] === 'Yes') ? 'No' : 'Yes';
    $pdo->prepare("UPDATE VOUCHER SET Vou_IsActive=? WHERE Vou_ID=?")->execute([$newVal, $vid]);
    header('Location: /landers2/admin/vouchers.php?success=Voucher+updated'); exit;
}

// Delete
if (isset($_GET['delete']) && isAdmin()) {
    $pdo->prepare("DELETE FROM VOUCHER WHERE Vou_ID=?")->execute([intval($_GET['delete'])]);
    header('Location: /landers2/admin/vouchers.php?success=Voucher+deleted'); exit;
}

// Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vid      = intval($_POST['vou_id'] ?? 0);
    $code     = strtoupper(trim($_POST['code'] ?? ''));
    $disType  = $_POST['dis_type'] ?? 'Percentage';
    $disValue = floatval($_POST['dis_value'] ?? 0);
    $minAmt   = floatval($_POST['min_amt'] ?? 0);
    $expiry   = $_POST['expiry'] ?? '';
    $limit    = intval($_POST['usage_limit'] ?? 1);
    $active   = $_POST['is_active'] ?? 'Yes';

    if ($vid) {
        $pdo->prepare("UPDATE VOUCHER SET Vou_Code=?,Vou_DisType=?,Vou_DisValue=?,Vou_MinOrderAmt=?,Vou_ExpiryDate=?,Vou_UsageLimit=?,Vou_IsActive=? WHERE Vou_ID=?")->execute([$code, $disType, $disValue, $minAmt, $expiry, $limit, $active, $vid]);
    } else {
        $pdo->prepare("INSERT INTO VOUCHER (Vou_Code,Vou_DisType,Vou_DisValue,Vou_MinOrderAmt,Vou_ExpiryDate,Vou_UsageLimit,Vou_IsActive) VALUES (?,?,?,?,?,?,?)")->execute([$code, $disType, $disValue, $minAmt, $expiry, $limit, $active]);
    }
    header('Location: /landers2/admin/vouchers.php?success=Voucher+saved'); exit;
}

$vouchers = $pdo->query("SELECT v.*, COUNT(o.Order_ID) as times_used FROM VOUCHER v LEFT JOIN `ORDER` o ON v.Vou_ID = o.Vou_ID GROUP BY v.Vou_ID ORDER BY v.Vou_ExpiryDate ASC")->fetchAll();

require_once 'layout.php';
?>

<div class="flex items-center justify-between mb-6">
    <h2 class="text-xl font-bold text-gray-900">Vouchers</h2>
    <button onclick="document.getElementById('addVoucherModal').classList.remove('hidden')" class="flex items-center gap-2 bg-landers-red text-white px-4 py-2 rounded-lg font-medium hover:bg-green-800 transition text-sm shadow-sm">
        <i class="fa-solid fa-plus"></i> Add Voucher
    </button>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    <th class="px-4 py-3">Code</th>
                    <th class="px-4 py-3">Discount</th>
                    <th class="px-4 py-3">Min Order</th>
                    <th class="px-4 py-3">Usage Limit</th>
                    <th class="px-4 py-3">Times Used</th>
                    <th class="px-4 py-3">Expiry</th>
                    <th class="px-4 py-3">Active</th>
                    <th class="px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($vouchers as $v):
                    $expired = strtotime($v['Vou_ExpiryDate']) < time();
                ?>
                <tr class="hover:bg-gray-50 transition <?= $expired ? 'opacity-60' : '' ?>">
                    <td class="px-4 py-3">
                        <span class="font-bold tracking-widest text-gray-900 bg-gray-100 px-2 py-0.5 rounded font-mono text-xs"><?= htmlspecialchars($v['Vou_Code']) ?></span>
                    </td>
                    <td class="px-4 py-3 font-semibold text-landers-red">
                        <?= $v['Vou_DisType'] === 'Percentage' ? $v['Vou_DisValue'] . '% off' : '₱' . number_format($v['Vou_DisValue'], 2) . ' off' ?>
                    </td>
                    <td class="px-4 py-3">₱<?= number_format($v['Vou_MinOrderAmt'], 2) ?></td>
                    <td class="px-4 py-3"><?= $v['Vou_UsageLimit'] ?></td>
                    <td class="px-4 py-3"><?= $v['times_used'] ?></td>
                    <td class="px-4 py-3 <?= $expired ? 'text-red-500 font-medium' : 'text-gray-600' ?> text-xs">
                        <?= date('M d, Y', strtotime($v['Vou_ExpiryDate'])) ?>
                        <?= $expired ? '<span class="ml-1">(Expired)</span>' : '' ?>
                    </td>
                    <td class="px-4 py-3">
                        <a href="/landers2/admin/vouchers.php?toggle=<?= $v['Vou_ID'] ?>" class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $v['Vou_IsActive'] === 'Yes' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' ?>">
                            <?= $v['Vou_IsActive'] === 'Yes' ? 'Active' : 'Inactive' ?>
                        </a>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <button onclick="editVoucher(<?= htmlspecialchars(json_encode($v)) ?>)" class="text-blue-600 hover:text-blue-800 text-xs font-medium flex items-center gap-1">
                                <i class="fa-solid fa-pen"></i> Edit
                            </button>
                            <?php if (isAdmin()): ?>
                            <a href="/landers2/admin/vouchers.php?delete=<?= $v['Vou_ID'] ?>" onclick="return confirm('Delete this voucher?')" class="text-red-500 hover:text-red-700 text-xs font-medium flex items-center gap-1">
                                <i class="fa-solid fa-trash"></i> Delete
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

<!-- Add/Edit Modal -->
<div id="addVoucherModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6 relative">
        <button onclick="document.getElementById('addVoucherModal').classList.add('hidden')" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
            <i class="fa-solid fa-xmark text-xl"></i>
        </button>
        <h3 id="modalTitle" class="text-lg font-bold text-gray-900 mb-5">Add New Voucher</h3>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="vou_id" id="modalVouId" value="0">
            <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2">
                    <label class="block text-xs font-medium text-gray-600 mb-1">Voucher Code</label>
                    <input type="text" name="code" id="modalCode" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm uppercase font-mono focus:ring-1 focus:ring-landers-red" placeholder="e.g. SAVE100">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Discount Type</label>
                    <select name="dis_type" id="modalDisType" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <option value="Percentage">Percentage (%)</option>
                        <option value="Fixed">Fixed Amount (₱)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Discount Value</label>
                    <input type="number" name="dis_value" id="modalDisValue" step="0.01" min="0" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Min. Order Amount (₱)</label>
                    <input type="number" name="min_amt" id="modalMinAmt" step="0.01" min="0" value="0" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Usage Limit</label>
                    <input type="number" name="usage_limit" id="modalUsageLimit" min="1" value="100" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Expiry Date</label>
                    <input type="date" name="expiry" id="modalExpiry" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
                    <select name="is_active" id="modalIsActive" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <option value="Yes">Active</option>
                        <option value="No">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 bg-landers-red text-white py-2 rounded-lg font-semibold hover:bg-green-800 transition text-sm">Save Voucher</button>
                <button type="button" onclick="document.getElementById('addVoucherModal').classList.add('hidden')" class="flex-1 border border-gray-300 text-gray-700 py-2 rounded-lg font-semibold hover:bg-gray-50 text-sm">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function editVoucher(v) {
    document.getElementById('modalTitle').textContent = 'Edit Voucher';
    document.getElementById('modalVouId').value = v.Vou_ID;
    document.getElementById('modalCode').value = v.Vou_Code;
    document.getElementById('modalDisType').value = v.Vou_DisType;
    document.getElementById('modalDisValue').value = v.Vou_DisValue;
    document.getElementById('modalMinAmt').value = v.Vou_MinOrderAmt;
    document.getElementById('modalUsageLimit').value = v.Vou_UsageLimit;
    document.getElementById('modalExpiry').value = v.Vou_ExpiryDate;
    document.getElementById('modalIsActive').value = v.Vou_IsActive;
    document.getElementById('addVoucherModal').classList.remove('hidden');
}
</script>

<?php require_once 'layout_footer.php'; ?>
