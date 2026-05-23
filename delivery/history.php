<?php
require_once '../config.php';
requireEmployee();

if ($_SESSION['role'] !== 'Delivery' && $_SESSION['role'] !== 'Admin') {
    header('Location: /landers2/admin/dashboard.php');
    exit;
}

$riderId = $_SESSION['user_id'];

// Fetch history
$stmt = $pdo->prepare("
    SELECT d.*, o.Order_DeliveryAddr, o.Order_TotalAmount, 
           m.Mem_FirstName, m.Mem_LastName,
           b.Branch_Name
    FROM DELIVERY d
    JOIN `ORDER` o ON d.Order_ID = o.Order_ID
    JOIN MEMBER m ON o.Mem_ID = m.Mem_ID
    JOIN BRANCH b ON d.Branch_ID = b.Branch_ID
    WHERE d.Emp_ID = ? AND d.Del_Status IN ('Delivered', 'Failed')
    ORDER BY d.Del_ActualDate DESC
");
$stmt->execute([$riderId]);
$history = $stmt->fetchAll();

require_once 'layout.php';
?>

<div class="mb-8">
    <h2 class="text-2xl font-bold text-gray-900">Delivery History</h2>
    <p class="text-gray-500">List of your completed or failed deliveries.</p>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    <th class="px-6 py-4">Delivery ID</th>
                    <th class="px-6 py-4">Member</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Completed On</th>
                    <th class="px-6 py-4">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($history as $h): 
                    $sc = $h['Del_Status'] === 'Delivered' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700';
                ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-6 py-4 font-bold text-gray-900">#<?= str_pad($h['Del_ID'], 5, '0', STR_PAD_LEFT) ?></td>
                    <td class="px-6 py-4">
                        <div class="font-medium text-gray-900"><?= htmlspecialchars($h['Mem_FirstName'] . ' ' . $h['Mem_LastName']) ?></div>
                        <div class="text-xs text-gray-400 truncate max-w-[200px]"><?= htmlspecialchars($h['Order_DeliveryAddr']) ?></div>
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= $sc ?>">
                            <?= $h['Del_Status'] ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-gray-600">
                        <?= $h['Del_ActualDate'] ? date('M d, Y g:i A', strtotime($h['Del_ActualDate'])) : 'N/A' ?>
                    </td>
                    <td class="px-6 py-4 font-bold text-gray-900">
                        <?= formatPrice($h['Order_TotalAmount']) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($history)): ?>
                    <tr><td colspan="5" class="px-6 py-12 text-center text-gray-400 italic">No history found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../admin/layout_footer.php'; ?>
