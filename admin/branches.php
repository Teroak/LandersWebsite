<?php
require_once '../config.php';
requireHeadAdmin();

$branches = []; // Loaded via Firebase JavaScript
require_once 'layout.php';
?>

<div class="flex items-center justify-between mb-6">
    <h2 class="text-xl font-bold text-gray-900">Branches</h2>
    <button onclick="openModal()" class="flex items-center gap-2 bg-landers-red text-white px-4 py-2 rounded-lg font-medium hover:bg-green-800 transition text-sm shadow-sm">
        <i class="fa-solid fa-plus"></i> Add Branch
    </button>
</div>

<div id="branch-grid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 mb-6">
    <div class="col-span-full text-center py-16 text-gray-400">
        <i class="fa-solid fa-spinner fa-spin text-2xl mb-3 text-landers-red"></i>
        <p>Loading branches...</p>
    </div>
</div>

<!-- Modal -->
<div id="branchModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6 relative">
        <button onclick="closeModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
            <i class="fa-solid fa-xmark text-xl"></i>
        </button>
        <h3 id="modalTitle" class="text-lg font-bold text-gray-900 mb-5">Add Branch</h3>
        <div id="modalError" class="hidden bg-red-50 border border-red-200 rounded-lg p-3 mb-4 text-sm text-red-700"></div>
        <div class="space-y-3">
            <input type="hidden" id="modalBranchKey" value="">
            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-2">
                    <label class="block text-xs font-medium text-gray-600 mb-1">Branch Name</label>
                    <input type="text" id="modalName" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1" title="Used for order routing (1=Alabang, 2=Cebu, 3=Davao)">Branch ID #</label>
                    <input type="number" id="modalLegacyId" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red outline-none" placeholder="e.g. 2">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Address</label>
                <input type="text" id="modalAddress" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">City</label>
                    <input type="text" id="modalCity" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Region</label>
                    <input type="text" id="modalRegion" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Contact No.</label>
                    <input type="text" id="modalContact" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-landers-red outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
                    <select id="modalIsActive" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none">
                        <option value="Yes">Active</option>
                        <option value="No">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="flex gap-3 pt-2">
                <button id="saveBtn" type="button" class="flex-1 bg-landers-red text-white py-2 rounded-lg font-semibold hover:bg-green-800 text-sm transition">Save</button>
                <button id="cancelBtn" type="button" class="flex-1 border border-gray-300 text-gray-700 py-2 rounded-lg font-semibold hover:bg-gray-50 text-sm">Cancel</button>
            </div>
        </div>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('modalTitle').textContent = 'Add Branch';
    document.getElementById('modalBranchKey').value = '';
    document.getElementById('modalError').classList.add('hidden');
    ['modalName','modalAddress','modalCity','modalRegion','modalContact','modalLegacyId'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('modalIsActive').value = 'Yes';
    document.getElementById('branchModal').classList.remove('hidden');
}
function closeModal() { document.getElementById('branchModal').classList.add('hidden'); }
function editBranch(key, b) {
    document.getElementById('modalTitle').textContent = 'Edit Branch';
    document.getElementById('modalBranchKey').value = key;
    document.getElementById('modalError').classList.add('hidden');
    document.getElementById('modalName').value    = b.name;
    document.getElementById('modalLegacyId').value = b.legacyBranchId || '';
    document.getElementById('modalAddress').value = b.address;
    document.getElementById('modalCity').value    = b.city;
    document.getElementById('modalRegion').value  = b.region;
    document.getElementById('modalContact').value = b.contact;
    document.getElementById('modalIsActive').value = (b.isActive === 'No' || b.isActive === false) ? 'No' : 'Yes';
    document.getElementById('branchModal').classList.remove('hidden');
}
</script>

<script type="module">
console.log('Branches module loading...');
import { database, auth, ref, get, set, push, update, onAuthStateChanged } from '/landers2/assets/js/firebase-init.js';

const grid = document.getElementById('branch-grid');
const saveBtn = document.getElementById('saveBtn');
const cancelBtn = document.getElementById('cancelBtn');

// Export to window for debugging and fallback
window.saveBranch = saveBranch;
window.loadBranches = loadBranches;

// ── Auth Check ──────────────────────────────────────────────────────────────
onAuthStateChanged(auth, (user) => {
    if (user) {
        console.log('Firebase Auth: User is logged in as', user.email);
        loadBranches();
    } else {
        console.warn('Firebase Auth: No user logged in. Redirecting to login...');
        // Only redirect if we're not already on the login page
        if (!window.location.pathname.includes('login.php')) {
            window.location.href = '/landers2/login.php';
        }
    }
});

// ── Save Branch ──────────────────────────────────────────────────────────────
async function saveBranch() {
    console.log('Save button clicked');
    const key      = document.getElementById('modalBranchKey').value;
    const errorEl  = document.getElementById('modalError');
    
    const branchData = {
        name:           document.getElementById('modalName').value.trim(),
        legacyBranchId: parseInt(document.getElementById('modalLegacyId').value) || null,
        address:        document.getElementById('modalAddress').value.trim(),
        city:           document.getElementById('modalCity').value.trim(),
        region:         document.getElementById('modalRegion').value.trim(),
        contact:        document.getElementById('modalContact').value.trim(),
        isActive:       document.getElementById('modalIsActive').value,
    };

    if (!branchData.name || !branchData.address || !branchData.city || !branchData.region || !branchData.contact) {
        errorEl.textContent = 'Please fill in all fields.';
        errorEl.classList.remove('hidden');
        return;
    }

    errorEl.classList.add('hidden');
    saveBtn.textContent = 'Saving...';
    saveBtn.disabled = true;

    try {
        if (key) {
            console.log('Updating branch:', key);
            await update(ref(database, `branches/${key}`), branchData);
        } else {
            console.log('Creating new branch');
            const newRef = push(ref(database, 'branches'));
            await set(newRef, { ...branchData, createdAt: Date.now() });
        }
        console.log('Save successful');
        closeModal();
        await loadBranches();
    } catch (err) {
        console.error('Save error:', err);
        errorEl.textContent = 'Error: ' + err.message;
        errorEl.classList.remove('hidden');
    } finally {
        saveBtn.textContent = 'Save';
        saveBtn.disabled = false;
    }
}

// ── Load Branches ────────────────────────────────────────────────────────────
async function loadBranches() {
    console.log('Loading branches...');
    grid.innerHTML = `
        <div class="col-span-full text-center py-16 text-gray-400">
            <i class="fa-solid fa-spinner fa-spin text-2xl mb-3 text-landers-red"></i>
            <p>Loading branches...</p>
        </div>`;

    try {
        const snap = await get(ref(database, 'branches'));
        grid.innerHTML = '';

        if (!snap.exists()) {
            grid.innerHTML = '<p class="col-span-full text-center text-gray-400 py-12">No branches yet. Click "Add Branch" to create one.</p>';
            return;
        }

        const data = snap.val();
        Object.entries(data).forEach(([key, b]) => {
            if (!window._branchData) window._branchData = {};
            window._branchData[key] = b;

            const card = `
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:shadow-md transition">
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-10 h-10 bg-landers-red rounded-lg flex items-center justify-center text-white">
                            <i class="fa-solid fa-building"></i>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold ${b.isActive === 'Yes' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'}">
                            ${b.isActive === 'Yes' ? 'Active' : 'Inactive'}
                        </span>
                    </div>
                    <h3 class="font-bold text-gray-900 text-lg mb-1">${b.name}</h3>
                    <p class="text-sm text-gray-500 mb-1">${b.address}</p>
                    <p class="text-sm text-gray-500 mb-3">${b.city}, ${b.region}</p>
                    <div class="flex items-center justify-between text-sm">
                        <span class="flex items-center gap-1.5 text-gray-600">
                            <i class="fa-solid fa-phone text-landers-red text-xs"></i> ${b.contact}
                        </span>
                    </div>
                    <button class="edit-btn mt-4 w-full text-center text-xs text-gray-500 hover:text-landers-red border border-gray-200 rounded-lg py-1.5 hover:border-landers-red transition"
                            data-key="${key}">
                        <i class="fa-solid fa-pen mr-1"></i> Edit Branch
                    </button>
                </div>`;
            grid.insertAdjacentHTML('beforeend', card);
        });

        // Add event listeners to edit buttons
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const key = btn.getAttribute('data-key');
                editBranch(key, window._branchData[key]);
            });
        });

        console.log('Branches loaded successfully');
    } catch (err) {
        console.error('Load error:', err);
        grid.innerHTML = '<p class="text-red-500 col-span-full text-center py-10">Error loading branches: ' + err.message + '</p>';
    }
}

// ── Event Listeners ──────────────────────────────────────────────────────────
saveBtn.addEventListener('click', saveBranch);
cancelBtn.addEventListener('click', closeModal);

</script>

<?php require_once 'layout_footer.php'; ?>
