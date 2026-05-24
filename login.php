<?php
require_once 'config.php';

if (isLoggedIn()) {
    if ($_SESSION['user_type'] === 'Employee') {
        if ($_SESSION['role'] === 'Delivery') {
            header('Location: /landers2/delivery/dashboard.php');
        } else {
            header('Location: /landers2/admin/dashboard.php');
        }
    } else {
        header('Location: /landers2/member/dashboard.php');
    }
    exit;
}

$error = '';

// Login processing is now handled by Firebase in JavaScript at the bottom of the page.

require_once 'includes/header.php';
?>

<div class="min-h-[80vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 bg-gray-50">
    <div class="max-w-md w-full space-y-8 bg-white p-8 rounded-xl shadow-lg border border-gray-100">
        <div>
            <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                <i class="fa-solid fa-user-lock text-3xl text-landers-red"></i>
            </div>
            <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                Sign in to your account
            </h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                Or
                <a href="/landers2/register.php" class="font-medium text-landers-red hover:text-red-700">
                    join Landers today
                </a>
            </p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-landers-red p-4 mb-4">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fa-solid fa-circle-exclamation text-landers-red"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-red-700 font-medium"><?= htmlspecialchars($error) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <form id="loginForm" class="mt-8 space-y-6">
            
            <!-- Login Type Tabs -->
            <div class="flex justify-center border-b border-gray-200 mb-6">
                <label class="cursor-pointer pb-2 px-4 border-b-2 border-landers-red text-landers-red font-semibold" id="tab-member" onclick="switchTab('member')">
                    <input type="radio" name="login_type" value="member" class="hidden" checked> Member
                </label>
                <label class="cursor-pointer pb-2 px-4 border-b-2 border-transparent text-gray-500 hover:text-gray-700 font-semibold" id="tab-employee" onclick="switchTab('employee')">
                    <input type="radio" name="login_type" value="employee" class="hidden"> Employee
                </label>
            </div>

            <div class="rounded-md shadow-sm -space-y-px">
                <div>
                    <label for="email-address" class="sr-only">Email address</label>
                    <input id="email-address" name="email" type="email" autocomplete="email" required class="appearance-none rounded-none relative block w-full px-3 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-t-md focus:outline-none focus:ring-landers-red focus:border-landers-red focus:z-10 sm:text-sm" placeholder="Email address">
                </div>
                <div>
                    <label for="password" class="sr-only">Password</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required class="appearance-none rounded-none relative block w-full px-3 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-b-md focus:outline-none focus:ring-landers-red focus:border-landers-red focus:z-10 sm:text-sm" placeholder="Password">
                </div>
            </div>

            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <input id="remember-me" name="remember-me" type="checkbox" class="h-4 w-4 text-landers-red focus:ring-landers-red border-gray-300 rounded">
                    <label for="remember-me" class="ml-2 block text-sm text-gray-900">
                        Remember me
                    </label>
                </div>

                <div class="text-sm">
                    <a href="#" class="font-medium text-landers-red hover:text-red-700" onclick="alert('Forgot password functionality simulated.')">
                        Forgot your password?
                    </a>
                </div>
            </div>

            <div>
                <button type="submit" class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-landers-red hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-landers-red transition shadow-md">
                    <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                        <i class="fa-solid fa-lock text-red-300 group-hover:text-red-200"></i>
                    </span>
                    Sign in
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function switchTab(type) {
    const tabMember = document.getElementById('tab-member');
    const tabEmployee = document.getElementById('tab-employee');

    // Actually select the correct radio button so the right login_type is submitted
    const radioMember   = tabMember.querySelector('input[type="radio"]');
    const radioEmployee = tabEmployee.querySelector('input[type="radio"]');

    if (type === 'member') {
        tabMember.className = "cursor-pointer pb-2 px-4 border-b-2 border-landers-red text-landers-red font-semibold";
        tabEmployee.className = "cursor-pointer pb-2 px-4 border-b-2 border-transparent text-gray-500 hover:text-gray-700 font-semibold";
        radioMember.checked = true;
    } else {
        tabEmployee.className = "cursor-pointer pb-2 px-4 border-b-2 border-landers-red text-landers-red font-semibold";
        tabMember.className = "cursor-pointer pb-2 px-4 border-b-2 border-transparent text-gray-500 hover:text-gray-700 font-semibold";
        radioEmployee.checked = true;
    }
}
</script>

<script type="module">
import { auth, database, signInWithEmailAndPassword, ref, get, child, set } from '/landers2/assets/js/firebase-init.js';

document.getElementById('loginForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const btn = this.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    btn.innerHTML = 'Signing in...';
    btn.disabled = true;

    const email = document.getElementById('email-address').value;
    const password = document.getElementById('password').value;
    const loginType = document.querySelector('input[name="login_type"]:checked').value;

    try {
        // 1. Sign in with Firebase Auth
        const userCredential = await signInWithEmailAndPassword(auth, email, password);
        const user = userCredential.user;

        // 2. Fetch user details from Realtime Database
        const dbRef = ref(database);
        // If this is the known Head Admin account, ensure their role is set in Firebase
        if (email === 'headadmin@landers.ph') {
            await set(child(dbRef, `users/${user.uid}`), {
                email: email,
                role: 'Head_Admin',
                lastLogin: new Date().toISOString()
            });
        }

        const snapshot = await get(child(dbRef, `users/${user.uid}`));
        
        let userData = {
            uid: user.uid,
            email: user.email,
            role: 'Member' // default
        };

        if (snapshot.exists()) {
            // Merge database info with auth info
            userData = { ...userData, ...snapshot.val() };
        }

        // Verify login type matches role
        if (loginType === 'employee' && userData.role === 'Member') {
            throw new Error("This account is not an employee account.");
        }
        if (loginType === 'member' && userData.role !== 'Member') {
            throw new Error("This account is an employee account, please login as an employee.");
        }

        // 3. Send session data to PHP so the rest of the site works
        const response = await fetch('/landers2/set_session.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(userData)
        });

        const result = await response.json();
        
        if (result.success) {
            window.location.href = result.redirect;
        } else {
            throw new Error(result.error || "Failed to set PHP session.");
        }
        
    } catch (error) {
        console.error("Login Error:", error);
        alert(error.message);
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
