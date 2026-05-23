<?php
session_start();

// ── TEMPORARY MOCK PDO TO PREVENT CRASHES DURING FIREBASE MIGRATION ──
class MockPDOStatement {
    public function execute($params = []) { return true; }
    public function fetch() { return false; }
    public function fetchAll() { return []; }
    public function rowCount() { return 0; }
}
class MockPDO {
    public function prepare($sql) { return new MockPDOStatement(); }
    public function query($sql) { return new MockPDOStatement(); }
    public function exec($sql) { return 0; }
    public function beginTransaction() {}
    public function commit() {}
    public function rollBack() {}
    public function lastInsertId() { return 1; }
    public function setAttribute() {}
}
$pdo = new MockPDO();

// ═══════════════════════════════════════════════════
//  RBAC Role Hierarchy:
//   Head_Admin   → Super admin. Full read access everywhere.
//                  Read-only on Orders & Deliveries.
//                  Exclusive access: Members, Employees, Branches.
//   Branch_Admin → Scoped to ONE branch. Full CRUD on
//                  Orders, Deliveries, Refunds for their branch.
//   Admin        → Legacy role, treated same as Branch_Admin.
//   Staff        → Read-only, own branch.
//   Delivery     → Delivery portal only.
// ═══════════════════════════════════════════════════

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/** True only for the Head Admin (super admin). */
function isHeadAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'Head_Admin';
}

/** True for Branch Admin (and legacy Admin role). */
function isBranchAdmin() {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['Branch_Admin', 'Admin']);
}

/** True for any admin-level employee (Head OR Branch). */
function isAdmin() {
    return isHeadAdmin() || isBranchAdmin();
}

/** True for staff-level and above (everyone except Delivery). */
function isStaff() {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['Head_Admin', 'Branch_Admin', 'Admin', 'Staff']);
}

/**
 * Returns the branch_id this admin is scoped to.
 * Head Admin → null (no filter, sees all branches).
 * Everyone else → their Branch_ID from session.
 */
function getBranchId() {
    if (isHeadAdmin()) return null;
    return isset($_SESSION['branch_id']) ? (int)$_SESSION['branch_id'] : null;
}

/** Redirect to login if not an authenticated employee. */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /landers2/login.php');
        exit;
    }
}

/** Redirect to login if user is not an Employee. */
function requireEmployee() {
    if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'Employee') {
        header('Location: /landers2/login.php');
        exit;
    }
}

/**
 * Block non-Head-Admins with a styled 403 page.
 * Call this at the TOP of Head-Admin-only pages.
 */
function requireHeadAdmin() {
    requireEmployee();
    if (!isHeadAdmin()) {
        http_response_code(403);
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Restricted — Landers Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>body{font-family:'Inter',sans-serif;}</style>
</head>
<body class="bg-gradient-to-br from-gray-900 to-gray-800 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-10 text-center">
        <div class="w-24 h-24 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-6">
            <i class="fa-solid fa-lock text-5xl text-red-500"></i>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 mb-2">Access Restricted</h1>
        <p class="text-gray-500 mb-2">This section is exclusively for the</p>
        <span class="inline-block bg-yellow-100 text-yellow-800 text-sm font-bold px-3 py-1 rounded-full mb-6">
            <i class="fa-solid fa-crown mr-1"></i> Head Admin
        </span>
        <p class="text-sm text-gray-400 mb-8">Your current role does not have permission to view this page.</p>
        <a href="/landers2/admin/dashboard.php"
           class="inline-flex items-center gap-2 bg-green-600 text-white px-6 py-3 rounded-xl font-semibold hover:bg-green-700 transition shadow-md">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</body>
</html>
        <?php
        exit;
    }
}

// ═══════════════════════════════════════════════════
//  Utility / Formatting Helpers
// ═══════════════════════════════════════════════════

function formatPrice($amount) {
    return '₱' . number_format($amount, 2);
}

function getProductImage($url) {
    if (!$url) return '/landers2/assets/images/no-image.png';
    if (strpos($url, 'http') === 0 || strpos($url, 'https') === 0) return $url;
    return '/landers2/assets/images/products/' . $url;
}
?>
