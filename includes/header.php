<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isLoggedIn = isset($_SESSION['user_id']);
$userType = $_SESSION['user_type'] ?? '';
$userName = $_SESSION['first_name'] ?? '';

// Get cart count
$cartCount = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += $item['qty'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Landers Online</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        landers: {
                            red: '#16A34A',
                            dark: '#1A1A1A',
                            gold: '#FFD700',
                            bg: '#F5F5F5',
                            olive: '#6B8C3A',
                            'olive-dark': '#4a6128',
                            'olive-header': '#5a7a2a',
                        }
                    }
                }
            }
        }
    </script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/landers2/assets/css/style.css">
    
    <!-- Firebase Initialization -->
    <script type="module" src="/landers2/assets/js/firebase-init.js"></script>
</head>
<body class="bg-landers-bg flex flex-col min-h-screen">

    <!-- ===== STICKY WRAPPER (header + secondary nav) ===== -->
    <div class="landers-sticky-wrap">

    <!-- ===== PRIMARY HEADER ===== -->
    <header class="landers-header">
        <div class="landers-header-inner max-w-screen-xl mx-auto px-4 flex items-center gap-4 h-16">

            <!-- Logo -->
            <a href="/landers2/index.php" class="landers-logo flex-shrink-0 flex items-center gap-2">
                <div class="logo-circle">
                    <i class="fa-solid fa-leaf"></i>
                </div>
                <span class="logo-text">LANDERS</span>
            </a>

            <!-- Search Bar -->
            <div class="landers-search flex-grow">
                <form action="/landers2/member/products.php" method="GET" class="flex items-center">
                    <select name="category" class="search-category-select hidden md:block">
                        <option value="">All</option>
                        <option value="Health & Beauty">Health &amp; Beauty</option>
                        <option value="Food Cupboard">Food Cupboard</option>
                        <option value="Beverages">Beverages</option>
                        <option value="Household & Laundry">Household &amp; Laundry</option>
                        <option value="Fruits & Vegetables">Fruits &amp; Vegetables</option>
                        <option value="Dairy & Chilled">Dairy &amp; Chilled</option>
                        <option value="Bakery">Bakery</option>
                        <option value="Frozen">Frozen</option>
                        <option value="Pet Care">Pet Care</option>
                        <option value="Fashion">Fashion</option>
                        <option value="Electronics">Electronics</option>
                    </select>
                    <input type="text" name="search" placeholder="Search products..." class="search-input" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    <button type="submit" class="search-btn">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
            </div>

            <!-- Right Actions -->
            <div class="header-actions flex items-center gap-1 flex-shrink-0">

                <?php if (!$isLoggedIn): ?>
                <!-- Apply Membership CTA -->
                <a href="/landers2/register.php" class="apply-membership-btn">
                    <i class="fa-solid fa-star mr-1"></i>
                    <span class="hidden sm:inline">APPLY MEMBERSHIP</span>
                    <span class="sm:hidden">JOIN</span>
                </a>
                <?php endif; ?>

                <!-- Help -->
                <a href="#" class="header-action-link">
                    <i class="fa-regular fa-circle-question text-lg"></i>
                    <span class="hidden lg:block text-xs mt-0.5">Help</span>
                </a>

                <!-- Cart -->
                <a href="/landers2/member/cart.php" class="header-action-link relative">
                    <i class="fa-solid fa-cart-shopping text-lg"></i>
                    <?php if ($cartCount > 0): ?>
                        <span class="cart-badge"><?= $cartCount ?></span>
                    <?php endif; ?>
                    <span class="hidden lg:block text-xs mt-0.5">Cart</span>
                </a>

                <?php if ($isLoggedIn): ?>
                    <?php if ($userType === 'Employee'): ?>
                        <!-- Admin -->
                        <a href="/landers2/admin/dashboard.php" class="header-action-link">
                            <i class="fa-solid fa-gauge text-lg"></i>
                            <span class="hidden lg:block text-xs mt-0.5">Dashboard</span>
                        </a>
                        <a href="/landers2/logout.php" class="header-action-link">
                            <i class="fa-solid fa-right-from-bracket text-lg"></i>
                            <span class="hidden lg:block text-xs mt-0.5">Logout</span>
                        </a>
                    <?php else: ?>
                        <!-- Member account -->
                        <a href="/landers2/member/dashboard.php" class="header-action-link">
                            <i class="fa-regular fa-user text-lg"></i>
                            <span class="hidden lg:block text-xs mt-0.5">Hi, <?= htmlspecialchars($userName) ?></span>
                        </a>
                        <a href="/landers2/logout.php" class="header-action-link">
                            <i class="fa-solid fa-right-from-bracket text-lg"></i>
                            <span class="hidden lg:block text-xs mt-0.5">Logout</span>
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Sign Up / Login -->
                    <a href="/landers2/register.php" class="header-action-link">
                        <i class="fa-regular fa-user-plus text-lg"></i>
                        <span class="hidden lg:block text-xs mt-0.5">Sign Up</span>
                    </a>
                    <div class="header-divider"></div>
                    <a href="/landers2/login.php" class="header-action-link">
                        <i class="fa-regular fa-user text-lg"></i>
                        <span class="hidden lg:block text-xs mt-0.5">Login</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- ===== SECONDARY NAV BAR ===== -->
    <div class="landers-secondary-nav">
        <div class="max-w-screen-xl mx-auto px-4 flex items-center justify-between h-9">
            <!-- Delivery Location -->
            <a href="#" class="delivery-location-link">
                <i class="fa-solid fa-location-dot"></i>
                <span>Enter Your Delivery Location</span>
                <i class="fa-solid fa-circle-info text-xs opacity-60 ml-1"></i>
            </a>
            <!-- Quick Links -->
            <nav class="secondary-quick-links hidden md:flex items-center gap-5">
                <a href="#">Download the App</a>
                <a href="#">About Landers</a>
                <a href="#">The Landers Experience</a>
                <a href="#">Delivery Areas</a>
                <a href="/landers2/member/orders.php" class="track-orders-link">
                    <i class="fa-solid fa-truck"></i>
                    Track Orders
                </a>
            </nav>
        </div>
    </div>

    </div><!-- /.landers-sticky-wrap -->

    <main class="flex-grow">
        <!-- Toast Container -->
        <div id="toast-container"></div>
