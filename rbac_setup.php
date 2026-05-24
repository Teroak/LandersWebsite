<?php
/**
 * RBAC Migration Script
 * Run this ONCE to update the database for the RBAC system.
 * Visit: http://localhost/landers2/rbac_setup.php
 * DELETE this file after running.
 */
require_once 'config.php';

$steps = [];
$errors = [];

// ── Step 1: Alter EMPLOYEE.Emp_Role ENUM ─────────────────────────────────────
try {
    $pdo->exec("ALTER TABLE EMPLOYEE MODIFY COLUMN Emp_Role ENUM('Head_Admin','Branch_Admin','Admin','Staff','Delivery') NOT NULL");
    $steps[] = "✅ Altered EMPLOYEE.Emp_Role ENUM → added 'Head_Admin', 'Branch_Admin'";
} catch (PDOException $e) {
    if (str_contains($e->getMessage(), 'Duplicate')) {
        $steps[] = "ℹ️ ENUM already updated (skipped)";
    } else {
        $errors[] = "❌ ENUM alter failed: " . $e->getMessage();
    }
}

// ── Step 2: Seed Head Admin account ──────────────────────────────────────────
try {
    $existing = $pdo->prepare("SELECT Emp_ID FROM EMPLOYEE WHERE Emp_Email = 'headadmin@landers.ph' LIMIT 1");
    $existing->execute();
    if ($existing->fetch()) {
        $steps[] = "ℹ️ Head Admin account already exists (skipped)";
    } else {
        $hash = password_hash('HeadAdmin@2025!', PASSWORD_BCRYPT);
        $pdo->prepare("
            INSERT INTO EMPLOYEE 
            (Branch_ID, Emp_FirstName, Emp_LastName, Emp_Email, Emp_Password, Emp_PhoneNumber, Emp_Role, Emp_Status, Emp_DateHired)
            VALUES (1, 'Head', 'Admin', 'headadmin@landers.ph', ?, '09170000000', 'Head_Admin', 'Active', '2024-01-01')
        ")->execute([$hash]);
        $steps[] = "✅ Head Admin account created — Email: headadmin@landers.ph | Password: HeadAdmin@2025!";
    }
} catch (PDOException $e) {
    $errors[] = "❌ Head Admin seed failed: " . $e->getMessage();
}

// ── Step 3: Update legacy 'Admin' employees in Branch 1 to 'Branch_Admin' ────
// (Optional — keeps existing admins as Branch Admins for their branch)
// Uncomment if you want to auto-migrate old Admin roles:
/*
try {
    $count = $pdo->exec("UPDATE EMPLOYEE SET Emp_Role='Branch_Admin' WHERE Emp_Role='Admin'");
    $steps[] = "✅ Migrated {$count} legacy 'Admin' employees to 'Branch_Admin'";
} catch (PDOException $e) {
    $errors[] = "❌ Legacy migration failed: " . $e->getMessage();
}
*/

// ── Step 4: Verify setup ──────────────────────────────────────────────────────
try {
    $headAdmin = $pdo->query("SELECT Emp_FirstName, Emp_LastName, Emp_Email, Emp_Role, Emp_Status FROM EMPLOYEE WHERE Emp_Role='Head_Admin'")->fetchAll();
    $branchAdmins = $pdo->query("SELECT e.Emp_FirstName, e.Emp_LastName, e.Emp_Role, b.Branch_Name FROM EMPLOYEE e JOIN BRANCH b ON e.Branch_ID=b.Branch_ID WHERE e.Emp_Role IN ('Branch_Admin','Admin')")->fetchAll();
} catch (PDOException $e) {
    $errors[] = "❌ Verification query failed: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RBAC Setup — Landers Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>body{font-family:'Inter',sans-serif;}</style>
</head>
<body class="bg-gray-100 min-h-screen py-10 px-4">
<div class="max-w-2xl mx-auto">
    <!-- Header -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <div class="flex items-center gap-4 mb-4">
            <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                <i class="fa-solid fa-shield-halved text-2xl text-green-600"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold text-gray-900">RBAC Database Setup</h1>
                <p class="text-sm text-gray-500">Landers2 Role-Based Access Control Migration</p>
            </div>
        </div>

        <!-- Steps -->
        <div class="space-y-2 mb-4">
            <?php foreach ($steps as $step): ?>
            <div class="flex items-start gap-2 text-sm p-3 bg-gray-50 rounded-lg">
                <span><?= $step ?></span>
            </div>
            <?php endforeach; ?>
            <?php foreach ($errors as $err): ?>
            <div class="flex items-start gap-2 text-sm p-3 bg-red-50 text-red-700 rounded-lg border border-red-200">
                <span><?= $err ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($errors)): ?>
        <div class="bg-green-50 border border-green-200 rounded-xl p-4 text-center">
            <i class="fa-solid fa-circle-check text-green-500 text-2xl mb-2"></i>
            <p class="font-semibold text-green-800">Migration completed successfully!</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Head Admin Account Info -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <h2 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
            <i class="fa-solid fa-crown text-yellow-500"></i> Head Admin Account
        </h2>
        <?php if (!empty($headAdmin)): foreach ($headAdmin as $ha): ?>
        <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4 text-sm space-y-1">
            <p><strong>Name:</strong> <?= htmlspecialchars($ha['Emp_FirstName'] . ' ' . $ha['Emp_LastName']) ?></p>
            <p><strong>Email:</strong> <code class="bg-white px-2 py-0.5 rounded border border-yellow-300"><?= htmlspecialchars($ha['Emp_Email']) ?></code></p>
            <p><strong>Password:</strong> <code class="bg-white px-2 py-0.5 rounded border border-yellow-300">HeadAdmin@2025!</code></p>
            <p><strong>Role:</strong> <span class="bg-yellow-200 text-yellow-800 font-bold px-2 py-0.5 rounded"><?= $ha['Emp_Role'] ?></span></p>
            <p><strong>Status:</strong> <?= $ha['Emp_Status'] ?></p>
        </div>
        <?php endforeach; endif; ?>
        <p class="text-xs text-red-500 mt-3 font-medium">
            <i class="fa-solid fa-triangle-exclamation mr-1"></i>
            Store this password securely. Change it after first login.
        </p>
    </div>

    <!-- Branch Admin / Admin Employees -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <h2 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
            <i class="fa-solid fa-building text-blue-500"></i> Branch Admins (existing)
        </h2>
        <?php if (!empty($branchAdmins)): ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="text-left text-xs text-gray-500 uppercase border-b pb-2">
                    <th class="pb-2 pr-4">Name</th><th class="pb-2 pr-4">Role</th><th class="pb-2">Branch</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-50">
                <?php foreach ($branchAdmins as $ba): ?>
                <tr>
                    <td class="py-2 pr-4 font-medium"><?= htmlspecialchars($ba['Emp_FirstName'] . ' ' . $ba['Emp_LastName']) ?></td>
                    <td class="py-2 pr-4"><span class="bg-blue-100 text-blue-700 text-xs font-bold px-2 py-0.5 rounded"><?= $ba['Emp_Role'] ?></span></td>
                    <td class="py-2 text-gray-600"><?= htmlspecialchars($ba['Branch_Name']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-sm text-gray-400">No Branch Admins found. Create them via the Employees page after logging in as Head Admin.</p>
        <?php endif; ?>
    </div>

    <!-- Action Buttons -->
    <div class="flex gap-3">
        <a href="/landers2/login.php" class="flex-1 bg-green-600 text-white text-center py-3 rounded-xl font-semibold hover:bg-green-700 transition shadow">
            <i class="fa-solid fa-arrow-right-to-bracket mr-2"></i>Go to Login
        </a>
        <a href="/landers2/admin/dashboard.php" class="flex-1 bg-gray-800 text-white text-center py-3 rounded-xl font-semibold hover:bg-gray-700 transition shadow">
            <i class="fa-solid fa-gauge mr-2"></i>Admin Dashboard
        </a>
    </div>

    <p class="text-center text-xs text-red-400 mt-4">
        <i class="fa-solid fa-triangle-exclamation mr-1"></i>
        Delete this file (<code>rbac_setup.php</code>) from your server after setup is complete.
    </p>
</div>
</body>
</html>
