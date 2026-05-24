<?php
if (session_status() === PHP_SESSION_NONE) session_start();
requireEmployee();

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$role        = $_SESSION['role']        ?? 'Staff';
$empName     = ($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? '');
$empName     = trim($empName) ?: 'Employee';
$branchName  = $_SESSION['branch_name'] ?? 'Unknown Branch';

// ── Role label & colour ─────────────────────────────────────────────────────
$roleLabel = match($role) {
    'Head_Admin'   => 'Head Admin',
    'Branch_Admin' => 'Branch Admin',
    'Admin'        => 'Admin',
    'Staff'        => 'Staff',
    default        => $role
};
$roleBadgeClass = match($role) {
    'Head_Admin'   => 'bg-yellow-500 text-yellow-900',
    'Branch_Admin' => 'bg-blue-500 text-white',
    'Admin'        => 'bg-blue-400 text-white',
    'Staff'        => 'bg-gray-400 text-white',
    default        => 'bg-gray-300 text-gray-700'
};

// ── Build navigation based on role ─────────────────────────────────────────
$allNavItems = [
    ['icon'=>'fa-gauge',        'label'=>'Dashboard',  'link'=>'dashboard',  'file'=>'dashboard.php',  'roles'=>['Head_Admin','Branch_Admin','Admin','Staff']],
    ['icon'=>'fa-box',          'label'=>'Products',   'link'=>'products',   'file'=>'products.php',   'roles'=>['Head_Admin','Branch_Admin','Admin','Staff']],
    ['icon'=>'fa-bag-shopping', 'label'=>'Orders',     'link'=>'orders',     'file'=>'orders.php',     'roles'=>['Head_Admin','Branch_Admin','Admin','Staff']],
    ['icon'=>'fa-truck',        'label'=>'Deliveries', 'link'=>'deliveries', 'file'=>'deliveries.php', 'roles'=>['Head_Admin','Branch_Admin','Admin','Staff']],
    ['icon'=>'fa-users',        'label'=>'Members',    'link'=>'members',    'file'=>'members.php',    'roles'=>['Head_Admin']],
    ['icon'=>'fa-ticket',       'label'=>'Vouchers',   'link'=>'vouchers',   'file'=>'vouchers.php',   'roles'=>['Head_Admin','Branch_Admin','Admin','Staff']],
    ['icon'=>'fa-rotate-left',  'label'=>'Refunds',    'link'=>'refunds',    'file'=>'refunds.php',    'roles'=>['Head_Admin','Branch_Admin','Admin']],
    ['icon'=>'fa-building',     'label'=>'Branches',   'link'=>'branches',   'file'=>'branches.php',   'roles'=>['Head_Admin']],
    ['icon'=>'fa-user-tie',     'label'=>'Employees',  'link'=>'employees',  'file'=>'employees.php',  'roles'=>['Head_Admin']],
];
$navItems = array_filter($allNavItems, fn($item) => in_array($role, $item['roles']));

// Notification counts — loaded via Firebase JavaScript after page render
$lowStockCount  = 0;
$pendingRefunds = 0;
$staleOrders    = 0;
$totalNotifs    = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Landers Admin — <?= ucfirst($currentPage) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: { colors: { landers: { red: '#16A34A', dark: '#111827', gold: '#F59E0B' } } } }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/landers2/assets/css/style.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .sidebar-link { transition: all 0.2s; }
        .sidebar-link:hover { background: rgba(255,255,255,0.1); }
        .sidebar-link.active { background: rgba(255,255,255,0.15); border-left: 3px solid #16A34A; }
        #notifDropdown { transform-origin: top right; }
        .notif-item:hover { background: #f9fafb; }
    </style>
</head>
<body class="bg-gray-100 flex h-screen overflow-hidden">

<!-- ═══════════════════════════════ SIDEBAR ════════════════════════════════ -->
<aside id="sidebar" class="w-64 bg-gray-900 text-white flex-shrink-0 flex flex-col fixed h-full z-50 transition-transform md:translate-x-0 -translate-x-full">

    <!-- Logo -->
    <div class="px-5 py-4 border-b border-gray-700/50">
        <a href="/landers2/admin/dashboard.php" class="flex items-center gap-3">
            <div class="w-9 h-9 bg-green-600 rounded-lg flex items-center justify-center shadow">
                <i class="fa-solid fa-cart-shopping text-white text-sm"></i>
            </div>
            <div>
                <div class="font-bold text-white text-base leading-none">Landers</div>
                <div class="text-xs text-gray-400 mt-0.5">Admin Panel</div>
            </div>
        </a>
    </div>

    <!-- Role badge banner -->
    <div class="px-4 py-2 border-b border-gray-700/30">
        <span class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-1 rounded-full <?= $roleBadgeClass ?>">
            <?php if ($role === 'Head_Admin'): ?>
                <i class="fa-solid fa-crown text-xs"></i> Head Admin
            <?php elseif (in_array($role, ['Branch_Admin','Admin'])): ?>
                <i class="fa-solid fa-building text-xs"></i> Branch Admin
            <?php else: ?>
                <i class="fa-solid fa-user text-xs"></i> <?= htmlspecialchars($roleLabel) ?>
            <?php endif; ?>
        </span>
    </div>

    <!-- Nav -->
    <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-0.5">
        <?php foreach ($navItems as $item):
            $active = ($currentPage === $item['link']) ? 'active' : '';
        ?>
        <a href="/landers2/admin/<?= $item['file'] ?>"
           class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-gray-300 <?= $active ?>">
            <i class="fa-solid <?= $item['icon'] ?> w-5 text-center <?= $active ? 'text-green-400' : 'text-gray-500' ?>"></i>
            <span><?= $item['label'] ?></span>
            <?php if ($item['link'] === 'refunds' && $pendingRefunds > 0): ?>
                <span class="ml-auto bg-red-500 text-white text-xs font-bold px-1.5 py-0.5 rounded-full"><?= $pendingRefunds ?></span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <!-- User info + branch badge -->
    <div class="px-4 py-4 border-t border-gray-700/50">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 bg-green-700 rounded-full flex items-center justify-center font-bold text-sm flex-shrink-0">
                <?= strtoupper(substr($empName, 0, 1)) ?>
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-sm font-semibold text-white truncate"><?= htmlspecialchars($empName) ?></div>
                <?php if (!isHeadAdmin()): ?>
                    <div class="text-xs text-green-400 truncate flex items-center gap-1 mt-0.5">
                        <i class="fa-solid fa-location-dot text-xs"></i>
                        <?= htmlspecialchars($branchName) ?>
                    </div>
                <?php else: ?>
                    <div class="text-xs text-yellow-400 flex items-center gap-1 mt-0.5">
                        <i class="fa-solid fa-globe text-xs"></i> All Branches
                    </div>
                <?php endif; ?>
            </div>
            <a href="/landers2/logout.php" class="text-gray-500 hover:text-white transition p-1" title="Logout">
                <i class="fa-solid fa-right-from-bracket text-sm"></i>
            </a>
        </div>
    </div>
</aside>

<!-- ═══════════════════════════════ MAIN AREA ══════════════════════════════ -->
<div class="flex-1 flex flex-col ml-0 md:ml-64 min-h-screen overflow-auto">

    <!-- Top Bar -->
    <header class="bg-white border-b border-gray-200 px-6 py-3.5 flex items-center justify-between sticky top-0 z-40 shadow-sm">
        <div class="flex items-center gap-3">
            <button id="sidebarToggle" class="md:hidden text-gray-600 hover:text-gray-900"
                    onclick="document.getElementById('sidebar').classList.toggle('-translate-x-full')">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>
            <h1 class="text-lg font-bold text-gray-800"><?= ucfirst($currentPage) ?></h1>
            <?php if (!isHeadAdmin()): ?>
            <span class="hidden sm:inline-flex items-center gap-1 text-xs text-gray-400 bg-gray-100 px-2 py-1 rounded-full">
                <i class="fa-solid fa-location-dot text-green-500"></i>
                <?= htmlspecialchars($branchName) ?>
            </span>
            <?php endif; ?>
        </div>

        <div class="flex items-center gap-4">
            <span class="hidden sm:block text-xs text-gray-400">
                <i class="fa-regular fa-clock mr-1"></i><?= date('M d, Y') ?>
            </span>

            <!-- Notification Bell -->
            <div class="relative" id="notifWrapper">
                <button id="notifBtn" onclick="toggleNotif()"
                        class="relative w-9 h-9 flex items-center justify-center rounded-full hover:bg-gray-100 transition text-gray-500 hover:text-gray-700">
                    <i class="fa-solid fa-bell text-lg"></i>
                    <?php if ($totalNotifs > 0): ?>
                    <span class="absolute -top-0.5 -right-0.5 w-4 h-4 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center">
                        <?= $totalNotifs > 9 ? '9+' : $totalNotifs ?>
                    </span>
                    <?php endif; ?>
                </button>

                <!-- Notification Dropdown -->
                <div id="notifDropdown"
                     class="absolute right-0 mt-2 w-72 bg-white rounded-xl shadow-xl border border-gray-100 hidden z-50 overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                        <span class="font-semibold text-gray-800 text-sm">Notifications</span>
                        <?php if ($totalNotifs > 0): ?>
                        <span class="text-xs bg-red-100 text-red-600 font-bold px-2 py-0.5 rounded-full"><?= $totalNotifs ?> new</span>
                        <?php endif; ?>
                    </div>
                    <div class="divide-y divide-gray-50">
                        <!-- Low Stock -->
                        <a href="/landers2/admin/products.php" class="notif-item flex items-start gap-3 px-4 py-3 block transition">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5
                                        <?= $lowStockCount > 0 ? 'bg-red-100' : 'bg-gray-100' ?>">
                                <i class="fa-solid fa-box-open text-sm <?= $lowStockCount > 0 ? 'text-red-500' : 'text-gray-400' ?>"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-800">Low Stock Alert</p>
                                <p class="text-xs text-gray-500">
                                    <?= $lowStockCount > 0 ? "{$lowStockCount} product(s) below 10 units" : "All products have sufficient stock" ?>
                                </p>
                            </div>
                        </a>
                        <!-- Pending Refunds -->
                        <a href="/landers2/admin/refunds.php" class="notif-item flex items-start gap-3 px-4 py-3 block transition">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5
                                        <?= $pendingRefunds > 0 ? 'bg-yellow-100' : 'bg-gray-100' ?>">
                                <i class="fa-solid fa-rotate-left text-sm <?= $pendingRefunds > 0 ? 'text-yellow-600' : 'text-gray-400' ?>"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-800">Pending Refunds</p>
                                <p class="text-xs text-gray-500">
                                    <?= $pendingRefunds > 0 ? "{$pendingRefunds} refund request(s) awaiting action" : "No pending refunds" ?>
                                </p>
                            </div>
                        </a>
                        <!-- Stale Orders -->
                        <a href="/landers2/admin/orders.php?status=Pending" class="notif-item flex items-start gap-3 px-4 py-3 block transition">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5
                                        <?= $staleOrders > 0 ? 'bg-orange-100' : 'bg-gray-100' ?>">
                                <i class="fa-solid fa-hourglass-half text-sm <?= $staleOrders > 0 ? 'text-orange-500' : 'text-gray-400' ?>"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-800">Stale Orders</p>
                                <p class="text-xs text-gray-500">
                                    <?= $staleOrders > 0 ? "{$staleOrders} order(s) pending for over 24 hours" : "No stale orders" ?>
                                </p>
                            </div>
                        </a>
                    </div>
                    <?php if ($totalNotifs === 0): ?>
                    <div class="px-4 py-4 text-center text-xs text-gray-400">
                        <i class="fa-solid fa-check-circle text-green-400 mr-1"></i> All clear!
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- View Store -->
            <a href="/landers2/index.php" target="_blank"
               class="hidden sm:flex items-center gap-1.5 text-sm text-green-600 hover:text-green-700 font-medium">
                <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i> View Store
            </a>
        </div>
    </header>

    <!-- Page Content -->
    <main class="flex-1 p-6">
    <!-- Toast -->
    <div id="toast-container"></div>
