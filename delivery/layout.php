<?php
if (session_status() === PHP_SESSION_NONE) session_start();
requireEmployee();

// Verify if the user is a delivery rider
if ($_SESSION['role'] !== 'Delivery' && $_SESSION['role'] !== 'Admin') {
    header('Location: /landers2/admin/dashboard.php');
    exit;
}

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$role = $_SESSION['role'] ?? 'Delivery';
$empName = $_SESSION['first_name'] ?? 'Rider';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Landers Rider - <?= ucfirst($currentPage) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        landers: { red: '#16A34A', dark: '#1A1A1A', gold: '#FFD700' }
                    }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .sidebar-link { transition: all 0.2s; }
        .sidebar-link:hover, .sidebar-link.active { background: rgba(255,255,255,0.15); }
    </style>
</head>
<body class="bg-gray-100 flex h-screen overflow-hidden">

    <!-- Sidebar -->
    <aside id="sidebar" class="w-64 bg-landers-dark text-white flex-shrink-0 flex flex-col fixed h-full z-50 transition-transform md:translate-x-0 -translate-x-full" style="background: #1A1A1A;">
        <!-- Logo -->
        <div class="px-6 py-5 border-b border-gray-700">
            <a href="/landers2/delivery/dashboard.php" class="flex items-center gap-3">
                <div class="w-9 h-9 bg-landers-red rounded-lg flex items-center justify-center">
                    <i class="fa-solid fa-truck-fast text-white text-sm"></i>
                </div>
                <div>
                    <div class="font-bold text-white text-lg leading-none">Landers</div>
                    <div class="text-xs text-gray-400">Rider Dashboard</div>
                </div>
            </a>
        </div>

        <!-- Nav Items -->
        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
            <a href="/landers2/delivery/dashboard.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-gray-300 <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge w-5 text-center text-gray-400 <?= $currentPage === 'dashboard' ? 'text-white' : '' ?>"></i>
                Assignments
            </a>
            <a href="/landers2/delivery/history.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-gray-300 <?= $currentPage === 'history' ? 'active' : '' ?>">
                <i class="fa-solid fa-clock-rotate-left w-5 text-center text-gray-400 <?= $currentPage === 'history' ? 'text-white' : '' ?>"></i>
                My History
            </a>
            <a href="/landers2/delivery/settings.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-gray-300 <?= $currentPage === 'settings' ? 'active' : '' ?>">
                <i class="fa-solid fa-gear w-5 text-center text-gray-400 <?= $currentPage === 'settings' ? 'text-white' : '' ?>"></i>
                Settings
            </a>
            <?php if ($_SESSION['role'] === 'Admin'): ?>
            <a href="/landers2/admin/dashboard.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-gray-300">
                <i class="fa-solid fa-user-shield w-5 text-center text-gray-400"></i>
                Admin Panel
            </a>
            <?php endif; ?>
        </nav>

        <!-- User Info -->
        <div class="px-4 py-4 border-t border-gray-700 flex items-center gap-3">
            <div class="w-9 h-9 bg-landers-red rounded-full flex items-center justify-center font-bold text-sm">
                <?= strtoupper(substr($empName, 0, 1)) ?>
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-sm font-semibold text-white truncate"><?= htmlspecialchars($empName) ?></div>
                <div class="text-xs text-gray-400"><?= htmlspecialchars($role) ?></div>
            </div>
            <a href="/landers2/logout.php" class="text-gray-400 hover:text-white transition" title="Logout">
                <i class="fa-solid fa-sign-out-alt"></i>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col ml-0 md:ml-64 min-h-screen overflow-auto">
        <!-- Top Bar -->
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between sticky top-0 z-40">
            <button id="sidebarToggle" class="md:hidden text-gray-600 hover:text-gray-900" onclick="document.getElementById('sidebar').classList.toggle('-translate-x-full')">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>
            <h1 class="text-lg font-bold text-gray-800"><?= ucfirst($currentPage) ?></h1>
            <div class="flex items-center gap-4 text-sm text-gray-500">
                <span><i class="fa-regular fa-clock mr-1"></i><?= date('M d, Y') ?></span>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 p-6">
