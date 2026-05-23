<?php
require_once '../config.php';
requireEmployee();

// Ensure the user is a rider
if ($_SESSION['role'] !== 'Delivery' && $_SESSION['role'] !== 'Admin') {
    header('Location: /landers2/admin/dashboard.php');
    exit;
}

$riderId = $_SESSION['user_id'];

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $delId = intval($_POST['del_id']);
    $newStatus = $_POST['status'];
    
    // Validate that this delivery belongs to this rider (or user is admin)
    $stmt = $pdo->prepare("SELECT * FROM DELIVERY WHERE Del_ID = ?");
    $stmt->execute([$delId]);
    $delivery = $stmt->fetch();
    
    if ($delivery && ($delivery['Emp_ID'] == $riderId || $_SESSION['role'] === 'Admin')) {
        $updateStmt = $pdo->prepare("UPDATE DELIVERY SET Del_Status = ? WHERE Del_ID = ?");
        $updateStmt->execute([$newStatus, $delId]);
        
        // If delivered, update actual date and order status
        if ($newStatus === 'Delivered') {
            $pdo->prepare("UPDATE DELIVERY SET Del_ActualDate = NOW() WHERE Del_ID = ?")->execute([$delId]);
            $pdo->prepare("UPDATE `ORDER` SET Order_Status = 'Delivered' WHERE Order_ID = ?")->execute([$delivery['Order_ID']]);
            $pdo->prepare("UPDATE PAYMENT SET Pay_Status = 'Completed' WHERE Order_ID = ?")->execute([$delivery['Order_ID']]);
        } elseif ($newStatus === 'Out for Delivery') {
            $pdo->prepare("UPDATE `ORDER` SET Order_Status = 'Out for Delivery' WHERE Order_ID = ?")->execute([$delivery['Order_ID']]);
        }
        
        header("Location: dashboard.php?success=Status updated to " . $newStatus);
        exit;
    }
}

// Fetch active assignments (Not yet delivered/failed)
$stmt = $pdo->prepare("
    SELECT d.*, o.Order_DeliveryAddr, o.Order_TotalAmount, o.Order_PaymentMethod, 
           m.Mem_FirstName, m.Mem_LastName, m.Mem_PhoneNumber,
           b.Branch_Name
    FROM DELIVERY d
    JOIN `ORDER` o ON d.Order_ID = o.Order_ID
    JOIN MEMBER m ON o.Mem_ID = m.Mem_ID
    JOIN BRANCH b ON d.Branch_ID = b.Branch_ID
    WHERE d.Emp_ID = ? AND d.Del_Status NOT IN ('Delivered', 'Failed')
    ORDER BY d.Del_SchedDate ASC, d.Del_SchedTime ASC
");
$stmt->execute([$riderId]);
$assignments = $stmt->fetchAll();

require_once 'layout.php';
?>

<?php
// Calculate stats
$statStmt = $pdo->prepare("SELECT COUNT(*) FROM DELIVERY WHERE Emp_ID = ? AND Del_Status = 'Delivered' AND DATE(Del_ActualDate) = CURDATE()");
$statStmt->execute([$riderId]);
$todayCompleted = $statStmt->fetchColumn();
$activeCount = count($assignments);
?>

<div class="bg-gradient-to-r from-green-800 to-landers-red rounded-2xl p-8 text-white mb-8 shadow-lg relative overflow-hidden">
    <div class="relative z-10">
        <h2 class="text-3xl font-bold mb-2">Hello, <?= htmlspecialchars($_SESSION['first_name'] ?? 'Rider') ?>! 👋</h2>
        <p class="text-green-100 text-lg max-w-xl mb-6">Ready for the road? You have <span class="font-bold text-white"><?= $activeCount ?> active deliveries</span> waiting for you today.</p>
        
        <div class="flex flex-wrap gap-4">
            <div class="bg-white/20 backdrop-blur-md border border-white/20 rounded-xl px-6 py-4 flex items-center gap-4">
                <div class="w-12 h-12 bg-white text-landers-red rounded-full flex items-center justify-center text-xl shadow-inner">
                    <i class="fa-solid fa-truck-fast"></i>
                </div>
                <div>
                    <div class="text-white/80 text-sm font-semibold uppercase tracking-wider">Active</div>
                    <div class="text-2xl font-bold"><?= $activeCount ?></div>
                </div>
            </div>
            
            <div class="bg-white/20 backdrop-blur-md border border-white/20 rounded-xl px-6 py-4 flex items-center gap-4">
                <div class="w-12 h-12 bg-white text-green-600 rounded-full flex items-center justify-center text-xl shadow-inner">
                    <i class="fa-solid fa-check-double"></i>
                </div>
                <div>
                    <div class="text-white/80 text-sm font-semibold uppercase tracking-wider">Done Today</div>
                    <div class="text-2xl font-bold"><?= $todayCompleted ?></div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Decorative background icon -->
    <i class="fa-solid fa-motorcycle absolute -right-10 -bottom-10 text-[200px] text-white opacity-10 transform -rotate-12"></i>
</div>

<div class="flex items-center justify-between mb-6">
    <h3 class="text-xl font-bold text-gray-900">Current Assignments</h3>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-r-lg shadow-sm">
        <p class="font-medium"><?= htmlspecialchars($_GET['success']) ?></p>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <?php foreach ($assignments as $a): 
        $statusColor = match($a['Del_Status']) {
            'Pending' => 'text-yellow-600 bg-yellow-50 border-yellow-200',
            'Assigned' => 'text-blue-600 bg-blue-50 border-blue-200',
            'Out for Delivery' => 'text-purple-600 bg-purple-50 border-purple-200',
            default => 'text-gray-600 bg-gray-50 border-gray-200'
        };
    ?>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
        <div class="p-6">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Delivery #<?= str_pad($a['Del_ID'], 5, '0', STR_PAD_LEFT) ?></span>
                    <h3 class="text-xl font-bold text-gray-900"><?= htmlspecialchars($a['Mem_FirstName'] . ' ' . $a['Mem_LastName']) ?></h3>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold border <?= $statusColor ?>">
                    <?= $a['Del_Status'] ?>
                </span>
            </div>

            <div class="space-y-3 mb-6">
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-store mt-1 text-blue-500"></i>
                    <div>
                        <p class="text-sm font-semibold text-gray-900">Pickup From</p>
                        <p class="text-sm text-blue-600 font-medium"><?= htmlspecialchars($a['Branch_Name']) ?></p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-location-dot mt-1 text-landers-red"></i>
                    <div>
                        <p class="text-sm font-semibold text-gray-900">Delivery Address</p>
                        <p class="text-sm text-gray-600"><?= htmlspecialchars($a['Order_DeliveryAddr']) ?></p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-phone mt-1 text-blue-500"></i>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 flex items-center gap-2">
                            Customer Phone 
                            <span class="bg-blue-100 text-blue-700 px-1.5 py-0.5 rounded text-[10px] uppercase font-bold tracking-tight">Call Customer</span>
                        </p>
                        <p class="text-sm text-blue-600 font-bold"><?= htmlspecialchars($a['Mem_PhoneNumber']) ?></p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-calendar mt-1 text-gray-400"></i>
                    <div>
                        <p class="text-sm font-semibold text-gray-900">Scheduled Time</p>
                        <p class="text-sm text-gray-600"><?= date('M d, Y', strtotime($a['Del_SchedDate'])) ?> at <?= date('g:i A', strtotime($a['Del_SchedTime'])) ?></p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-money-bill-wave mt-1 text-gray-400"></i>
                    <div>
                        <p class="text-sm font-semibold text-gray-900">Payment (<?= $a['Order_PaymentMethod'] ?>)</p>
                        <p class="text-sm font-bold text-landers-red"><?= formatPrice($a['Order_TotalAmount']) ?></p>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex flex-wrap gap-2 pt-4 border-t border-gray-50">
                <?php if ($a['Del_Status'] === 'Assigned' || $a['Del_Status'] === 'Pending'): ?>
                    <form method="POST" class="flex-1">
                        <input type="hidden" name="del_id" value="<?= $a['Del_ID'] ?>">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="status" value="Out for Delivery">
                        <button type="submit" class="w-full bg-landers-red text-white py-2.5 rounded-xl font-bold hover:bg-green-700 transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-truck"></i> Start Delivery
                        </button>
                    </form>
                <?php elseif ($a['Del_Status'] === 'Out for Delivery'): ?>
                    <form method="POST" class="flex-1">
                        <input type="hidden" name="del_id" value="<?= $a['Del_ID'] ?>">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="status" value="Delivered">
                        <button type="submit" class="w-full bg-green-600 text-white py-2.5 rounded-xl font-bold hover:bg-green-700 transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-check-circle"></i> Mark as Delivered
                        </button>
                    </form>
                    <form method="POST" class="flex-1">
                        <input type="hidden" name="del_id" value="<?= $a['Del_ID'] ?>">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="status" value="Failed">
                        <button type="submit" class="w-full bg-red-50 text-red-600 py-2.5 rounded-xl font-bold hover:bg-red-100 transition flex items-center justify-center gap-2" onclick="return confirm('Mark this delivery as failed?')">
                            <i class="fa-solid fa-circle-xmark"></i> Failed
                        </button>
                    </form>
                <?php endif; ?>
                
                <a href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($a['Order_DeliveryAddr']) ?>" target="_blank" class="w-full bg-gray-100 text-gray-700 py-2.5 rounded-xl font-bold hover:bg-gray-200 transition text-center flex items-center justify-center gap-2 mt-2">
                    <i class="fa-solid fa-map-location-dot"></i> Open Maps
                </a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <?php if (empty($assignments)): ?>
        <div class="col-span-full bg-white rounded-2xl p-12 text-center border-2 border-dashed border-gray-200">
            <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid fa-truck-loading text-3xl text-gray-400"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-900 mb-1">No active assignments</h3>
            <p class="text-gray-500">Wait for the admin to assign new deliveries to you.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../admin/layout_footer.php'; ?>
