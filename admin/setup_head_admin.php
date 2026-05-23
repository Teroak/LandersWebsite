<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Landers — Head Admin Setup</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-900 min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-8">
    <div class="text-center mb-8">
        <div class="w-16 h-16 bg-green-600 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
            <i class="fa-solid fa-crown text-white text-2xl"></i>
        </div>
        <h1 class="text-2xl font-bold text-gray-900">Head Admin Setup</h1>
        <p class="text-sm text-gray-500 mt-1">Create the master administrator account</p>
    </div>

    <div id="successMsg" class="hidden bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
        <p class="text-green-700 font-semibold flex items-center gap-2">
            <i class="fa-solid fa-check-circle"></i> Head Admin created! Redirecting to login...
        </p>
    </div>
    <div id="errorMsg" class="hidden bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
        <p class="text-red-700 font-semibold flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation"></i> <span id="errorText"></span>
        </p>
    </div>

    <form id="setupForm" class="space-y-4">
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">First Name</label>
                <input type="text" id="firstName" required placeholder="First Name"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Last Name</label>
                <input type="text" id="lastName" required placeholder="Last Name"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
            </div>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Phone Number</label>
            <input type="text" id="phone" required placeholder="09XXXXXXXXX"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Email Address</label>
            <input type="email" id="email" required placeholder="admin@landers.ph"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Password</label>
            <input type="password" id="password" required placeholder="Min. 6 characters"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
        </div>
        <button type="submit" id="submitBtn"
                class="w-full bg-green-600 text-white py-3 rounded-lg font-semibold hover:bg-green-700 transition flex items-center justify-center gap-2 text-sm">
            <i class="fa-solid fa-crown"></i> Create Head Admin Account
        </button>
    </form>

    <p class="text-center text-xs text-gray-400 mt-6">
        <i class="fa-solid fa-shield-halved text-green-500 mr-1"></i>
        Delete this file after setup for security.
    </p>
</div>

<script type="module">
import { auth, database, createUserWithEmailAndPassword, ref, set } from '/landers2/assets/js/firebase-init.js';

document.getElementById('setupForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const btn = document.getElementById('submitBtn');
    const errorMsg = document.getElementById('errorMsg');
    const errorText = document.getElementById('errorText');
    const successMsg = document.getElementById('successMsg');

    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Creating account...';
    btn.disabled = true;
    errorMsg.classList.add('hidden');

    const firstName = document.getElementById('firstName').value.trim();
    const lastName  = document.getElementById('lastName').value.trim();
    const phone     = document.getElementById('phone').value.trim();
    const email     = document.getElementById('email').value.trim();
    const password  = document.getElementById('password').value;

    try {
        const cred = await createUserWithEmailAndPassword(auth, email, password);
        const uid  = cred.user.uid;

        await set(ref(database, `users/${uid}`), {
            uid:        uid,
            email:      email,
            firstName:  firstName,
            lastName:   lastName,
            phone:      phone,
            role:       'Head_Admin',
            status:     'Active',
            branchId:   null,
            branchName: 'All Branches',
            dateHired:  new Date().toISOString().split('T')[0]
        });

        successMsg.classList.remove('hidden');
        document.getElementById('setupForm').classList.add('hidden');
        setTimeout(() => window.location.href = '/landers2/login.php', 2000);

    } catch (err) {
        console.error(err);
        errorText.textContent = err.message;
        errorMsg.classList.remove('hidden');
        btn.innerHTML = '<i class="fa-solid fa-crown"></i> Create Head Admin Account';
        btn.disabled = false;
    }
});
</script>
</body>
</html>
