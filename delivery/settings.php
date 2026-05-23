<?php
require_once '../config.php';
requireEmployee();

if ($_SESSION['role'] !== 'Delivery' && $_SESSION['role'] !== 'Admin') {
    header('Location: /landers2/admin/dashboard.php');
    exit;
}

$empId = $_SESSION['user_id'];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $error = 'All fields are required.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New passwords do not match.';
    } else {
        // Fetch current user
        $stmt = $pdo->prepare("SELECT Emp_Password FROM EMPLOYEE WHERE Emp_ID = ?");
        $stmt->execute([$empId]);
        $emp = $stmt->fetch();

        $isValid = false;
        if (password_verify($currentPassword, $emp['Emp_Password'])) {
            $isValid = true;
        } elseif ($emp['Emp_Password'] === $currentPassword) {
            $isValid = true; 
        }

        if ($isValid) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateStmt = $pdo->prepare("UPDATE EMPLOYEE SET Emp_Password = ? WHERE Emp_ID = ?");
            if ($updateStmt->execute([$hashedPassword, $empId])) {
                $success = 'Password successfully updated.';
            } else {
                $error = 'Failed to update password. Please try again.';
            }
        } else {
            $error = 'Incorrect current password.';
        }
    }
}

// Fetch Profile Info
$stmt = $pdo->prepare("SELECT e.*, b.Branch_Name FROM EMPLOYEE e JOIN BRANCH b ON e.Branch_ID = b.Branch_ID WHERE e.Emp_ID = ?");
$stmt->execute([$empId]);
$profile = $stmt->fetch();

require_once 'layout.php';
?>

<div class="max-w-5xl mx-auto">
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-2xl p-8 text-white mb-8 shadow-lg relative overflow-hidden flex items-center justify-between">
        <div class="relative z-10">
            <h2 class="text-3xl font-bold mb-2">Account Settings</h2>
            <p class="text-gray-300 text-lg">Manage your profile details and security preferences.</p>
        </div>
        <i class="fa-solid fa-gears absolute -right-10 -bottom-10 text-[150px] text-white opacity-5 transform rotate-12"></i>
    </div>

    <?php if ($success): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-r-lg shadow-sm flex items-center gap-2">
            <i class="fa-solid fa-check-circle text-lg"></i>
            <p class="font-medium"><?= htmlspecialchars($success) ?></p>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-red-50 border-l-4 border-landers-red text-red-700 p-4 mb-6 rounded-r-lg shadow-sm flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation text-lg"></i>
            <p class="font-medium"><?= htmlspecialchars($error) ?></p>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left Column: Profile Card -->
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden text-center p-6 relative">
                <div class="w-24 h-24 bg-landers-red text-white text-4xl font-bold flex items-center justify-center rounded-full mx-auto mb-4 shadow-inner">
                    <?= strtoupper(substr($profile['Emp_FirstName'], 0, 1)) ?>
                </div>
                <h3 class="text-xl font-bold text-gray-900"><?= htmlspecialchars($profile['Emp_FirstName'] . ' ' . $profile['Emp_LastName']) ?></h3>
                <p class="text-sm font-semibold text-landers-red uppercase tracking-widest mt-1 mb-6"><?= htmlspecialchars($profile['Emp_Role']) ?></p>
                
                <div class="space-y-4 text-left">
                    <div class="flex items-center gap-3 text-sm text-gray-600">
                        <i class="fa-solid fa-envelope w-5 text-center text-gray-400"></i>
                        <?= htmlspecialchars($profile['Emp_Email']) ?>
                    </div>
                    <div class="flex items-center gap-3 text-sm text-gray-600">
                        <i class="fa-solid fa-phone w-5 text-center text-gray-400"></i>
                        <?= htmlspecialchars($profile['Emp_PhoneNumber']) ?>
                    </div>
                    <div class="flex items-center gap-3 text-sm text-gray-600">
                        <i class="fa-solid fa-store w-5 text-center text-gray-400"></i>
                        <?= htmlspecialchars($profile['Branch_Name']) ?>
                    </div>
                    <div class="flex items-center gap-3 text-sm text-gray-600">
                        <i class="fa-regular fa-calendar-check w-5 text-center text-gray-400"></i>
                        Hired: <?= date('M d, Y', strtotime($profile['Emp_DateHired'])) ?>
                    </div>
                </div>
            </div>

            <!-- App Preferences (UI only) -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h4 class="font-bold text-gray-900 mb-4 flex items-center gap-2"><i class="fa-solid fa-sliders text-landers-red"></i> App Preferences</h4>
                <div class="space-y-4">
                    <label class="flex items-center justify-between cursor-pointer">
                        <span class="text-sm font-medium text-gray-700">Push Notifications</span>
                        <div class="relative">
                            <input type="checkbox" class="sr-only peer" checked>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-landers-red"></div>
                        </div>
                    </label>
                    <label class="flex items-center justify-between cursor-pointer">
                        <span class="text-sm font-medium text-gray-700">SMS Alerts</span>
                        <div class="relative">
                            <input type="checkbox" class="sr-only peer" checked>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-landers-red"></div>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        <!-- Right Column: Password Form -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                    <h3 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                        <i class="fa-solid fa-shield-halved text-landers-red"></i> Security & Password
                    </h3>
                    <p class="text-sm text-gray-500 mt-1">Ensure your account is using a long, random password to stay secure.</p>
                </div>
                <div class="p-6">
                    <form method="POST" class="space-y-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Current Password</label>
                            <input type="password" name="current_password" required
                                   class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-landers-red focus:border-landers-red transition" placeholder="Enter your current password">
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">New Password</label>
                                <input type="password" name="new_password" required minlength="6"
                                       class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-landers-red focus:border-landers-red transition" placeholder="New password">
                                <p class="text-xs text-gray-400 mt-2"><i class="fa-solid fa-info-circle"></i> Must be at least 6 characters long.</p>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Confirm New Password</label>
                                <input type="password" name="confirm_password" required minlength="6"
                                       class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-landers-red focus:border-landers-red transition" placeholder="Confirm new password">
                            </div>
                        </div>

                        <div class="pt-6 mt-6 border-t border-gray-100 flex justify-end">
                            <button type="submit" class="bg-landers-red text-white px-8 py-3 rounded-xl font-bold hover:bg-green-700 transition shadow-md flex items-center gap-2">
                                <i class="fa-solid fa-save"></i> Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="mt-6 bg-blue-50 border border-blue-100 rounded-2xl p-6 text-sm text-blue-800 flex items-start gap-3">
                <i class="fa-solid fa-circle-info text-blue-500 mt-0.5 text-lg"></i>
                <div>
                    <span class="font-bold block mb-1">Need to update your contact information?</span>
                    Please contact the Branch Administrator or HR department at <span class="font-semibold"><?= htmlspecialchars($profile['Branch_Name']) ?></span> to update your registered email address or phone number.
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../admin/layout_footer.php'; ?>
