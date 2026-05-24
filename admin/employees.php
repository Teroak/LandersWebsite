<?php
require_once '../config.php';
requireHeadAdmin();

$employees = []; // Loaded via Firebase JavaScript
$branches  = []; // Loaded via Firebase JavaScript
require_once 'layout.php';
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-900">Employees <span id="emp-count" class="text-gray-400 font-normal text-base">(0)</span></h2>
        <p class="text-sm text-gray-500">Manage all employees and their branch assignments</p>
    </div>
    <button onclick="openEmpModal()"
            class="flex items-center gap-2 bg-green-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-green-700 transition text-sm shadow-sm">
        <i class="fa-solid fa-plus"></i> Add Employee
    </button>
</div>

<!-- Role Legend -->
<div class="flex flex-wrap gap-2 mb-5" id="role-legend"></div>

<!-- Employee Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    <th class="px-4 py-3">Employee</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Branch</th>
                    <th class="px-4 py-3">Phone</th>
                    <th class="px-4 py-3">Date Hired</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Action</th>
                </tr>
            </thead>
            <tbody id="emp-table-body" class="divide-y divide-gray-50">
                <tr><td colspan="7" class="py-12 text-center text-gray-400">
                    <i class="fa-solid fa-spinner fa-spin text-xl mb-2 text-landers-red block"></i> Loading employees...
                </td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="empModal" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6 relative max-h-[90vh] overflow-y-auto">
        <button onclick="closeEmpModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
            <i class="fa-solid fa-xmark text-xl"></i>
        </button>
        <h3 id="empModalTitle" class="text-lg font-bold text-gray-900 mb-1">Add Employee</h3>
        <p id="empModalSub" class="text-xs text-gray-400 mb-4">Fill in all fields to create a new employee account.</p>

        <div id="empError" class="hidden bg-red-50 border border-red-200 rounded-lg p-3 mb-4 text-sm text-red-700"></div>

        <div class="space-y-4">
            <input type="hidden" id="empUid" value="">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">First Name</label>
                    <input type="text" id="empFirst" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-green-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Last Name</label>
                    <input type="text" id="empLast" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-green-500 outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Email</label>
                <input type="email" id="empEmail" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-green-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">
                    Password <span class="text-gray-400" id="passHint">(required for new employee)</span>
                </label>
                <input type="password" id="empPassword" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-green-500 outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Phone</label>
                    <input type="text" id="empPhone" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-green-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
                    <select id="empStatus" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Role</label>
                    <select id="empRole" onchange="handleRoleChange(this.value)" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none">
                        <option value="Branch_Admin">Branch Admin</option>
                        <option value="Staff">Staff</option>
                        <option value="Delivery">Delivery</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Branch</label>
                    <select id="empBranch" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none">
                        <option value="">— Select Branch —</option>
                    </select>
                </div>
            </div>
            <div id="roleInfoBox" class="hidden text-xs rounded-lg p-3 border"></div>
            <div class="flex gap-3 pt-2">
                <button id="empSaveBtn" onclick="saveEmployee()"
                        class="flex-1 bg-green-600 text-white py-2.5 rounded-lg font-semibold hover:bg-green-700 transition text-sm">
                    Save Employee
                </button>
                <button type="button" onclick="closeEmpModal()"
                        class="flex-1 border border-gray-300 text-gray-700 py-2.5 rounded-lg font-semibold hover:bg-gray-50 text-sm">
                    Cancel
                </button>
            </div>
        </div>
    </div>
</div>

<script>
const roleDescriptions = {
    'Branch_Admin': { text: '🏢 Branch Admin: Full access to their assigned branch — Orders, Deliveries, Refunds, Products, Vouchers.', cls: 'bg-blue-50 border-blue-200 text-blue-800' },
    'Staff':        { text: '👤 Staff: Read-only access to branch data.', cls: 'bg-gray-50 border-gray-200 text-gray-700' },
    'Delivery':     { text: '🚴 Delivery: Access to the delivery portal only.', cls: 'bg-orange-50 border-orange-200 text-orange-800' },
};

function handleRoleChange(role) {
    const box = document.getElementById('roleInfoBox');
    if (roleDescriptions[role]) {
        box.className = 'text-xs rounded-lg p-3 border ' + roleDescriptions[role].cls;
        box.textContent = roleDescriptions[role].text;
        box.classList.remove('hidden');
    } else { box.classList.add('hidden'); }
}

function openEmpModal() {
    document.getElementById('empModalTitle').textContent = 'Add Employee';
    document.getElementById('empModalSub').textContent = 'Fill in all fields to create a new employee account.';
    document.getElementById('empUid').value = '';
    document.getElementById('passHint').textContent = '(required for new employee)';
    document.getElementById('empError').classList.add('hidden');
    ['empFirst','empLast','empEmail','empPhone','empPassword'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('empRole').value = 'Branch_Admin';
    document.getElementById('empStatus').value = 'Active';
    document.getElementById('empBranch').selectedIndex = 0;
    handleRoleChange('Branch_Admin');
    document.getElementById('empModal').classList.remove('hidden');
}

function closeEmpModal() {
    document.getElementById('empModal').classList.add('hidden');
    document.getElementById('roleInfoBox').classList.add('hidden');
}

function editEmp(uid, e) {
    document.getElementById('empModalTitle').textContent = 'Edit Employee';
    document.getElementById('empModalSub').textContent = 'Update details. Leave password blank to keep current.';
    document.getElementById('empUid').value    = uid;
    document.getElementById('empError').classList.add('hidden');
    document.getElementById('passHint').textContent = '(leave blank to keep current)';
    document.getElementById('empFirst').value  = e.firstName;
    document.getElementById('empLast').value   = e.lastName;
    document.getElementById('empEmail').value  = e.email;
    document.getElementById('empPhone').value  = e.phone || '';
    document.getElementById('empPassword').value = '';
    document.getElementById('empRole').value   = e.role;
    document.getElementById('empStatus').value = e.status;
    document.getElementById('empBranch').value = e.branchId || '';
    handleRoleChange(e.role);
    document.getElementById('empModal').classList.remove('hidden');
}
</script>

<script type="module">
import { database, auth, ref, get, set, update, onAuthStateChanged } from '/landers2/assets/js/firebase-init.js';
import { initializeApp }                        from "https://www.gstatic.com/firebasejs/10.7.1/firebase-app.js";
import { getAuth, createUserWithEmailAndPassword, signOut } from "https://www.gstatic.com/firebasejs/10.7.1/firebase-auth.js";

const tbody = document.getElementById('emp-table-body');
const legend = document.getElementById('role-legend');
const empSaveBtn = document.getElementById('empSaveBtn');

// ── Secondary Firebase App (creates employees without logging out admin) ──────
const firebaseConfig = {
    apiKey: "AIzaSyDR6IaumphSL29erWvRfgzH4qvx0x8N6sE",
    authDomain: "landers2-811e6.firebaseapp.com",
    databaseURL: "https://landers2-811e6-default-rtdb.asia-southeast1.firebasedatabase.app",
    projectId: "landers2-811e6",
    storageBucket: "landers2-811e6.firebasestorage.app",
    messagingSenderId: "348028497267",
    appId: "1:348028497267:web:1feb16359ef5b27877e906"
};
const secondaryApp  = initializeApp(firebaseConfig, 'secondary');
const secondaryAuth = getAuth(secondaryApp);

let allBranches = {};
window._employeeData = {}; // Global store for employee data

// ── Auth Check ──────────────────────────────────────────────────────────────
onAuthStateChanged(auth, (user) => {
    if (user) {
        console.log('Firebase Auth: User is logged in');
        initPage();
    } else {
        console.warn('Firebase Auth: No user logged in');
    }
});

async function initPage() {
    await loadBranches();
    await loadEmployees();
}

// ── Load Branches into dropdown ───────────────────────────────────────────────
async function loadBranches() {
    try {
        const snap = await get(ref(database, 'branches'));
        const select = document.getElementById('empBranch');
        select.innerHTML = '<option value="">— Select Branch —</option>';
        if (snap.exists()) {
            allBranches = snap.val();
            Object.entries(allBranches).forEach(([key, b]) => {
                if (b.isActive === 'Yes') {
                    const opt = document.createElement('option');
                    opt.value = key;
                    opt.textContent = b.name;
                    select.appendChild(opt);
                }
            });
        }
    } catch (err) {
        console.error('Error loading branches:', err);
    }
}

// ── Load Employees ────────────────────────────────────────────────────────────
async function loadEmployees() {
    console.log('Loading employees...');
    try {
        const snap = await get(ref(database, 'users'));
        tbody.innerHTML = '';

        if (!snap.exists()) {
            tbody.innerHTML = '<tr><td colspan="7" class="py-10 text-center text-gray-400">No employees found.</td></tr>';
            return;
        }

        const roleBadges = {
            'Head_Admin':   ['bg-yellow-100 text-yellow-800', 'fa-crown',      'Head Admin'],
            'Branch_Admin': ['bg-blue-100 text-blue-700',     'fa-building',   'Branch Admin'],
            'Staff':        ['bg-gray-100 text-gray-600',     'fa-user',       'Staff'],
            'Delivery':     ['bg-orange-100 text-orange-700', 'fa-motorcycle', 'Delivery'],
        };

        const data = snap.val();
        const employees = Object.entries(data).filter(([, u]) => u.role && u.role !== 'Member');
        document.getElementById('emp-count').textContent = `(${employees.length})`;

        // Role legend
        const roleCounts = {};
        employees.forEach(([, e]) => { roleCounts[e.role] = (roleCounts[e.role] || 0) + 1; });
        legend.innerHTML = Object.entries(roleCounts).map(([r, cnt]) => {
            const [cls, icon, label] = roleBadges[r] || ['bg-gray-100 text-gray-600','fa-user', r];
            return `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold ${cls}">
                <i class="fa-solid ${icon} text-xs"></i> ${label} (${cnt})</span>`;
        }).join('');

        employees.forEach(([uid, e]) => {
            window._employeeData[uid] = e; // Store data for edit modal
            const [roleColor, roleIcon] = (roleBadges[e.role] || ['bg-gray-100 text-gray-600','fa-user']);
            const branchName = e.branchName || (allBranches[e.branchId]?.name) || 'All Branches';
            const initials = ((e.firstName||'?')[0] + (e.lastName||'?')[0]).toUpperCase();
            const dateHired = e.dateHired ? new Date(e.dateHired).toLocaleDateString('en-PH', {year:'numeric',month:'short',day:'numeric'}) : '—';

            tbody.insertAdjacentHTML('beforeend', `
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-gray-700 text-white flex items-center justify-center text-xs font-bold flex-shrink-0">${initials}</div>
                            <div>
                                <p class="font-semibold text-gray-900">${e.firstName} ${e.lastName}</p>
                                <p class="text-xs text-gray-400">${e.email}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold ${roleColor}">
                            <i class="fa-solid ${roleIcon} text-xs"></i> ${(e.role||'').replace('_',' ')}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-600">${branchName}</td>
                    <td class="px-4 py-3 text-gray-600">${e.phone || '—'}</td>
                    <td class="px-4 py-3 text-gray-500 text-xs">${dateHired}</td>
                    <td class="px-4 py-3">
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold ${e.status === 'Active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'}">
                            ${e.status || 'Active'}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <button class="edit-emp-btn text-blue-600 hover:text-blue-800 text-xs font-medium flex items-center gap-1" data-uid="${uid}">
                            <i class="fa-solid fa-pen"></i> Edit
                        </button>
                    </td>
                </tr>`);
        });

        // Add event listeners to edit buttons
        document.querySelectorAll('.edit-emp-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const uid = btn.getAttribute('data-uid');
                editEmp(uid, window._employeeData[uid]);
            });
        });

    } catch (err) {
        console.error('Error loading employees:', err);
        tbody.innerHTML = '<tr><td colspan="7" class="py-10 text-center text-red-500">Error loading employees: ' + err.message + '</td></tr>';
    }
}

// ── Save Employee ─────────────────────────────────────────────────────────────
window.saveEmployee = async function() {
    const uid      = document.getElementById('empUid').value;
    const errorEl  = document.getElementById('empError');
    const branchKey = document.getElementById('empBranch').value;

    const empData = {
        firstName:  document.getElementById('empFirst').value.trim(),
        lastName:   document.getElementById('empLast').value.trim(),
        email:      document.getElementById('empEmail').value.trim(),
        phone:      document.getElementById('empPhone').value.trim(),
        role:       document.getElementById('empRole').value,
        status:     document.getElementById('empStatus').value,
        branchId:   branchKey || null,
        branchName: branchKey ? (allBranches[branchKey]?.name || '') : 'All Branches',
    };

    const password = document.getElementById('empPassword').value;

    if (!empData.firstName || !empData.lastName || !empData.email || !empData.phone) {
        errorEl.textContent = 'Please fill in all required fields.';
        errorEl.classList.remove('hidden');
        return;
    }
    if (!uid && !password) {
        errorEl.textContent = 'Password is required for new employees.';
        errorEl.classList.remove('hidden');
        return;
    }
    if (!uid && !branchKey && empData.role !== 'Head_Admin') {
        errorEl.textContent = 'Please select a branch.';
        errorEl.classList.remove('hidden');
        return;
    }

    empSaveBtn.textContent = 'Saving...';
    empSaveBtn.disabled = true;
    errorEl.classList.add('hidden');

    try {
        if (uid) {
            await update(ref(database, `users/${uid}`), empData);
        } else {
            const cred = await createUserWithEmailAndPassword(secondaryAuth, empData.email, password);
            const newUid = cred.user.uid;
            await set(ref(database, `users/${newUid}`), {
                ...empData,
                uid: newUid,
                dateHired: new Date().toISOString().split('T')[0]
            });
            await signOut(secondaryAuth);
        }

        closeEmpModal();
        await loadEmployees();
    } catch (err) {
        console.error(err);
        errorEl.textContent = 'Error: ' + err.message;
        errorEl.classList.remove('hidden');
    } finally {
        empSaveBtn.textContent = 'Save Employee';
        empSaveBtn.disabled = false;
    }
};

window.loadEmployees = loadEmployees;
window.loadBranches = loadBranches;
</script>

<?php require_once 'layout_footer.php'; ?>
