<?php
require_once 'config.php';

if (isLoggedIn()) {
    header('Location: /landers2/index.php');
    exit;
}

$error = '';
$success = '';

require_once 'includes/header.php';
?>

<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 bg-gray-50">
    <div class="max-w-2xl w-full space-y-8 bg-white p-8 rounded-xl shadow-lg border border-gray-100">
        <div>
            <h2 class="mt-2 text-center text-3xl font-extrabold text-gray-900">
                Join Landers Online
            </h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                Already a member?
                <a href="/landers2/login.php" class="font-medium text-landers-red hover:text-red-700">
                    Sign in here
                </a>
            </p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-landers-red p-4 mb-4">
                <p class="text-sm text-red-700 font-medium"><?= htmlspecialchars($error) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-4">
                <p class="text-sm text-green-700 font-medium"><?= htmlspecialchars($success) ?> <a href="/landers2/login.php" class="underline">Login</a></p>
            </div>
        <?php else: ?>

        <form id="registerForm" class="mt-8 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">First Name</label>
                    <input name="first_name" type="text" required class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-landers-red focus:border-landers-red sm:text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Last Name</label>
                    <input name="last_name" type="text" required class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-landers-red focus:border-landers-red sm:text-sm">
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                    <input id="reg_email" name="email" type="text" required autocomplete="email"
                           placeholder="e.g. yourname@gmail.com"
                           class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-landers-red focus:border-landers-red sm:text-sm">
                    <p id="email-error" class="hidden mt-1 text-xs text-red-600">Enter a valid email address (e.g. name@domain.com).</p>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <div class="relative">
                        <input id="reg_password" name="password" type="password" required autocomplete="new-password"
                               class="appearance-none block w-full px-3 py-2 pr-10 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-landers-red focus:border-landers-red sm:text-sm">
                        <button type="button" id="togglePw1" aria-label="Toggle password visibility"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-700 focus:outline-none" tabindex="-1">
                            <i id="eyeIcon1" class="fa-solid fa-eye text-base"></i>
                        </button>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                    <div class="relative">
                        <input id="reg_confirm" name="confirm_password" type="password" required autocomplete="new-password"
                               class="appearance-none block w-full px-3 py-2 pr-10 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-landers-red focus:border-landers-red sm:text-sm">
                        <button type="button" id="togglePw2" aria-label="Toggle confirm password visibility"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-700 focus:outline-none" tabindex="-1">
                            <i id="eyeIcon2" class="fa-solid fa-eye text-base"></i>
                        </button>
                    </div>
                    <p id="pw-mismatch" class="hidden mt-1 text-xs text-red-600">Passwords do not match.</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                    <input id="reg_phone" name="phone" type="text" inputmode="numeric" required
                           placeholder="e.g. 09171234567"
                           class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-landers-red focus:border-landers-red sm:text-sm">
                    <p id="phone-error" class="hidden mt-1 text-xs text-red-600">Phone number is required and must contain digits only.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date of Birth</label>
                    <input name="dob" type="date" required class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-landers-red focus:border-landers-red sm:text-sm">
                </div>

                <!-- Philippine Address Selection Group -->
                <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Region</label>
                        <select id="region_select" name="region_code" required class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-landers-red focus:border-landers-red sm:text-sm">
                            <option value="">Select Region</option>
                        </select>
                        <input type="hidden" name="region_name" id="region_name">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Province</label>
                        <select id="province_select" name="province_code" required disabled class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-landers-red focus:border-landers-red sm:text-sm">
                            <option value="">Select Province</option>
                        </select>
                        <input type="hidden" name="province_name" id="province_name">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">City / Municipality</label>
                        <select id="city_select" name="city_name" required disabled class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-landers-red focus:border-landers-red sm:text-sm">
                            <option value="">Select City/Municipality</option>
                        </select>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Street Address / House No. / Barangay</label>
                    <input name="street_address" type="text" required placeholder="e.g. 123 Rizal Ave, Brgy. 456" class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-landers-red focus:border-landers-red sm:text-sm">
                </div>


                <div class="md:col-span-2 pt-4 border-t border-gray-100">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="has_existing_id" id="has_existing_id" class="rounded text-landers-red focus:ring-landers-red h-5 w-5" onchange="toggleMemberType(this.checked)">
                        <span class="text-sm font-bold text-gray-900">I already have a physical Landers Membership Card</span>
                    </label>
                </div>

                <!-- Existing Member ID (Hidden by default) -->
                <div id="existing-id-section" class="md:col-span-2 hidden bg-blue-50 p-4 rounded-lg border border-blue-100">
                    <label class="block text-sm font-medium text-blue-800 mb-1">Enter your Membership ID</label>
                    <input name="existing_member_id" id="existing_member_id" type="text" placeholder="e.g. LNDR-12345" class="appearance-none block w-full px-3 py-2 border border-blue-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <p class="mt-2 text-xs text-blue-600">No payment is required for existing members.</p>
                </div>

                <!-- Payment Section (Visible by default) -->
                <div id="payment-section" class="md:col-span-2 bg-gray-50 p-4 rounded-lg border border-gray-200">
                    <h4 class="text-sm font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-credit-card text-landers-red"></i> Membership Payment (Card)
                    </h4>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-2">
                            <label class="block text-xs font-medium text-gray-500 mb-1 uppercase">Card Number</label>
                            <input id="card_number" name="card_number" type="text" inputmode="numeric"
                                   placeholder="#### #### #### ####" maxlength="19" autocomplete="off"
                                   class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md sm:text-sm">
                            <p id="card-number-error" class="hidden mt-1 text-xs text-red-600">Enter a valid 16-digit card number.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1 uppercase">Expiry</label>
                            <input id="card_expiry" name="card_expiry" type="text" inputmode="numeric"
                                   placeholder="MM/YY" maxlength="5" autocomplete="off"
                                   class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md sm:text-sm">
                            <p id="card-expiry-error" class="hidden mt-1 text-xs text-red-600">Enter a valid expiry (MM/YY).</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1 uppercase">CVV</label>
                            <input id="card_cvv" name="card_cvv" type="password" inputmode="numeric"
                                   placeholder="•••" maxlength="3" autocomplete="off"
                                   class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md sm:text-sm">
                            <p id="card-cvv-error" class="hidden mt-1 text-xs text-red-600">Enter a valid 3-digit CVV.</p>
                        </div>
                    </div>
                </div>
            </div>

            <script>
            // ── All JS runs after DOM is fully loaded ─────────────────────────────
            document.addEventListener('DOMContentLoaded', function() {

                // ── Helpers ──────────────────────────────────────────────────────
                function isValidEmail(val) {
                    return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val.trim());
                }

                function isValidPhone(val) {
                    return val.trim().length > 0 && /^[0-9]+$/.test(val.trim());
                }

                function passwordsMatch() {
                    const pw  = document.getElementById('reg_password');
                    const cpw = document.getElementById('reg_confirm');
                    return pw && cpw && pw.value.length > 0 && pw.value === cpw.value;
                }

                // ── Eye-toggle ───────────────────────────────────────────────────
                function toggleVisibility(inputId, iconId) {
                    const input = document.getElementById(inputId);
                    const icon  = document.getElementById(iconId);
                    if (!input || !icon) return;
                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.replace('fa-eye', 'fa-eye-slash');
                    } else {
                        input.type = 'password';
                        icon.classList.replace('fa-eye-slash', 'fa-eye');
                    }
                }

                document.getElementById('togglePw1').addEventListener('click', function() {
                    toggleVisibility('reg_password', 'eyeIcon1');
                });
                document.getElementById('togglePw2').addEventListener('click', function() {
                    toggleVisibility('reg_confirm', 'eyeIcon2');
                });

                // ── Submit-button gate ───────────────────────────────────────────
                function isPaymentVisible() {
                    return !document.getElementById('payment-section').classList.contains('hidden');
                }

                function isValidCard() {
                    return document.getElementById('card_number').value.trim().length > 0;
                }

                function isValidExpiry() {
                    return document.getElementById('card_expiry').value.trim().length > 0;
                }

                function isValidCvv() {
                    return document.getElementById('card_cvv').value.trim().length > 0;
                }

                function refreshSubmitBtn() {
                    const emailOk   = isValidEmail(document.getElementById('reg_email').value);
                    const phoneOk   = isValidPhone(document.getElementById('reg_phone').value);
                    const pwOk      = passwordsMatch();
                    
                    const isExisting = document.getElementById('has_existing_id').checked;
                    let memberOk = false;
                    
                    if (isExisting) {
                        // Require Membership ID if checkbox is checked
                        memberOk = document.getElementById('existing_member_id').value.trim().length > 0;
                    } else {
                        // Require Payment Details if checkbox is NOT checked
                        memberOk = isValidCard() && isValidExpiry() && isValidCvv();
                    }

                    const btn       = document.getElementById('reg_submit');
                    if (emailOk && phoneOk && pwOk && memberOk) {
                        btn.disabled = false;
                        btn.classList.remove('opacity-50', 'cursor-not-allowed');
                    } else {
                        btn.disabled = true;
                        btn.classList.add('opacity-50', 'cursor-not-allowed');
                    }
                }

                // ── Existing ID listener ─────────────────────────────────────────
                document.getElementById('existing_member_id').addEventListener('input', refreshSubmitBtn);

                // ── Email validation ─────────────────────────────────────────────
                document.getElementById('reg_email').addEventListener('input', function() {
                    const err = document.getElementById('email-error');
                    if (this.value && !isValidEmail(this.value)) {
                        err.classList.remove('hidden');
                        this.classList.add('border-red-500');
                    } else {
                        err.classList.add('hidden');
                        this.classList.remove('border-red-500');
                    }
                    refreshSubmitBtn();
                });

                // ── Phone: block non-digits everywhere ───────────────────────────
                const phone    = document.getElementById('reg_phone');
                const phoneErr = document.getElementById('phone-error');

                phone.addEventListener('keydown', function(e) {
                    const allowed = ['Backspace','Delete','ArrowLeft','ArrowRight','ArrowUp','ArrowDown','Tab','Home','End'];
                    if (allowed.includes(e.key)) return;
                    if (!/^[0-9]$/.test(e.key)) e.preventDefault();
                });

                phone.addEventListener('input', function() {
                    const caret   = this.selectionStart;
                    const cleaned = this.value.replace(/[^0-9]/g, '');
                    if (this.value !== cleaned) {
                        this.value = cleaned;
                        this.setSelectionRange(caret, caret);
                    }
                    if (this.value) {
                        phoneErr.classList.add('hidden');
                        this.classList.remove('border-red-500');
                    }
                    refreshSubmitBtn();
                });

                phone.addEventListener('paste', function(e) {
                    e.preventDefault();
                    const pasted = (e.clipboardData || window.clipboardData).getData('text');
                    const digits = pasted.replace(/[^0-9]/g, '');
                    const start  = this.selectionStart;
                    const end    = this.selectionEnd;
                    this.value   = this.value.slice(0, start) + digits + this.value.slice(end);
                    this.setSelectionRange(start + digits.length, start + digits.length);
                    refreshSubmitBtn();
                });

                phone.addEventListener('blur', function() {
                    if (!isValidPhone(this.value)) {
                        phoneErr.classList.remove('hidden');
                        this.classList.add('border-red-500');
                    } else {
                        phoneErr.classList.add('hidden');
                        this.classList.remove('border-red-500');
                    }
                });

                // ── Password / Confirm-password ──────────────────────────────────
                function checkPasswords() {
                    const cpw = document.getElementById('reg_confirm');
                    const msg = document.getElementById('pw-mismatch');
                    if (cpw.value && !passwordsMatch()) {
                        msg.classList.remove('hidden');
                        cpw.classList.add('border-red-500');
                    } else {
                        msg.classList.add('hidden');
                        cpw.classList.remove('border-red-500');
                    }
                    refreshSubmitBtn();
                }
                document.getElementById('reg_password').addEventListener('input', checkPasswords);
                document.getElementById('reg_confirm').addEventListener('input', checkPasswords);

                // ── Final submit guard ───────────────────────────────────────────
                document.querySelector('form').addEventListener('submit', function(e) {
                    let stop = false;

                    const emailEl = document.getElementById('reg_email');
                    if (!isValidEmail(emailEl.value)) {
                        document.getElementById('email-error').classList.remove('hidden');
                        emailEl.classList.add('border-red-500');
                        stop = true;
                    }

                    const phoneEl = document.getElementById('reg_phone');
                    if (!isValidPhone(phoneEl.value)) {
                        phoneErr.classList.remove('hidden');
                        phoneEl.classList.add('border-red-500');
                        stop = true;
                    }

                    if (!passwordsMatch()) {
                        document.getElementById('pw-mismatch').classList.remove('hidden');
                        document.getElementById('reg_confirm').classList.add('border-red-500');
                        stop = true;
                    }

                    // Payment (only when section is visible)
                    if (isPaymentVisible()) {
                        const cardEl = document.getElementById('card_number');
                        const expiryEl = document.getElementById('card_expiry');
                        const cvvEl  = document.getElementById('card_cvv');
                        if (!isValidCard()) {
                            document.getElementById('card-number-error').classList.remove('hidden');
                            cardEl.classList.add('border-red-500');
                            stop = true;
                        }
                        if (!isValidExpiry()) {
                            document.getElementById('card-expiry-error').classList.remove('hidden');
                            expiryEl.classList.add('border-red-500');
                            stop = true;
                        }
                        if (!isValidCvv()) {
                            document.getElementById('card-cvv-error').classList.remove('hidden');
                            cvvEl.classList.add('border-red-500');
                            stop = true;
                        }
                    }

                    if (stop) e.preventDefault();
                });

                // ── Payment field formatting & validation ────────────────────────
                // Card Number: digits only, auto-space every 4
                const cardNumEl = document.getElementById('card_number');
                cardNumEl.addEventListener('keydown', function(e) {
                    const nav = ['Backspace','Delete','ArrowLeft','ArrowRight','Tab','Home','End'];
                    if (nav.includes(e.key)) return;
                    if (!/^[0-9]$/.test(e.key)) e.preventDefault();
                });
                cardNumEl.addEventListener('input', function() {
                    let digits = this.value.replace(/\D/g, '').slice(0, 16);
                    this.value = digits.replace(/(\d{4})(?=\d)/g, '$1 ');
                    const err  = document.getElementById('card-number-error');
                    if (this.value && !isValidCard()) {
                        err.classList.remove('hidden'); this.classList.add('border-red-500');
                    } else {
                        err.classList.add('hidden'); this.classList.remove('border-red-500');
                    }
                    refreshSubmitBtn();
                });

                // Expiry: auto-insert slash after 2 digits
                const cardExpiryEl = document.getElementById('card_expiry');
                cardExpiryEl.addEventListener('keydown', function(e) {
                    const nav = ['Backspace','Delete','ArrowLeft','ArrowRight','Tab','Home','End'];
                    if (nav.includes(e.key)) return;
                    if (!/^[0-9]$/.test(e.key)) e.preventDefault();
                });
                cardExpiryEl.addEventListener('input', function() {
                    let digits = this.value.replace(/\D/g, '').slice(0, 4);
                    if (digits.length >= 3) {
                        digits = digits.slice(0,2) + '/' + digits.slice(2);
                    }
                    this.value = digits;
                    const err  = document.getElementById('card-expiry-error');
                    if (this.value && !isValidExpiry()) {
                        err.classList.remove('hidden'); this.classList.add('border-red-500');
                    } else {
                        err.classList.add('hidden'); this.classList.remove('border-red-500');
                    }
                    refreshSubmitBtn();
                });

                // CVV: digits only, max 3
                const cardCvvEl = document.getElementById('card_cvv');
                cardCvvEl.addEventListener('keydown', function(e) {
                    const nav = ['Backspace','Delete','ArrowLeft','ArrowRight','Tab','Home','End'];
                    if (nav.includes(e.key)) return;
                    if (!/^[0-9]$/.test(e.key)) e.preventDefault();
                });
                cardCvvEl.addEventListener('input', function() {
                    this.value = this.value.replace(/\D/g, '').slice(0, 3);
                    const err  = document.getElementById('card-cvv-error');
                    if (this.value && !isValidCvv()) {
                        err.classList.remove('hidden'); this.classList.add('border-red-500');
                    } else {
                        err.classList.add('hidden'); this.classList.remove('border-red-500');
                    }
                    refreshSubmitBtn();
                });

                // Initialise button state
                refreshSubmitBtn();

                // ── Member-type toggle ───────────────────────────────────────────
                window.toggleMemberType = function(isExisting) {
                    document.getElementById('existing-id-section').classList.toggle('hidden', !isExisting);
                    document.getElementById('payment-section').classList.toggle('hidden', isExisting);
                    // Trigger button refresh immediately when checkbox changes
                    refreshSubmitBtn();
                };

                // ── Region / Province / City dropdowns ───────────────────────────
                const regionSelect    = document.getElementById('region_select');
                const provinceSelect  = document.getElementById('province_select');
                const citySelect      = document.getElementById('city_select');
                const regionNameInput = document.getElementById('region_name');
                const provinceNameInput = document.getElementById('province_name');

                let provinces = [];
                let cities    = [];

                Promise.all([
                    fetch('/landers2/assets/region.json').then(r => r.json()),
                    fetch('/landers2/assets/province.json').then(r => r.json()),
                    fetch('/landers2/assets/city.json').then(r => r.json())
                ]).then(([regionData, provinceData, cityData]) => {
                    provinces = provinceData;
                    cities    = cityData;

                    regionData.sort((a, b) => a.region_name.localeCompare(b.region_name));
                    regionData.forEach(r => {
                        const opt = document.createElement('option');
                        opt.value = r.region_code;
                        opt.textContent = r.region_name;
                        regionSelect.appendChild(opt);
                    });
                }).catch(err => console.error('Address data error:', err));

                regionSelect.addEventListener('change', function() {
                    const code = this.value;
                    regionNameInput.value = code ? this.options[this.selectedIndex].textContent : '';

                    provinceSelect.innerHTML = '<option value="">Select Province</option>';
                    provinceSelect.disabled  = true;
                    provinceNameInput.value  = '';
                    citySelect.innerHTML     = '<option value="">Select City/Municipality</option>';
                    citySelect.disabled      = true;

                    if (code) {
                        const filtered = provinces
                            .filter(p => p.region_code === code)
                            .sort((a, b) => a.province_name.localeCompare(b.province_name));
                        filtered.forEach(p => {
                            const opt = document.createElement('option');
                            opt.value = p.province_code;
                            opt.textContent = p.province_name;
                            provinceSelect.appendChild(opt);
                        });
                        provinceSelect.disabled = false;
                    }
                });

                provinceSelect.addEventListener('change', function() {
                    const code = this.value;
                    provinceNameInput.value = code ? this.options[this.selectedIndex].textContent : '';

                    citySelect.innerHTML = '<option value="">Select City/Municipality</option>';
                    citySelect.disabled  = true;

                    if (code) {
                        const filtered = cities
                            .filter(c => c.province_code === code)
                            .sort((a, b) => a.city_name.localeCompare(b.city_name));
                        filtered.forEach(c => {
                            const opt = document.createElement('option');
                            opt.value = c.city_name;
                            opt.textContent = c.city_name;
                            citySelect.appendChild(opt);
                        });
                        citySelect.disabled = false;
                    }
                });

            }); // end DOMContentLoaded
            </script>

            <script type="module">
            import { auth, database, createUserWithEmailAndPassword, ref, set } from '/landers2/assets/js/firebase-init.js';

            document.getElementById('registerForm').addEventListener('submit', async function(e) {
                // Prevent the traditional form submission to avoid refreshing the page
                e.preventDefault();
                
                const btn = document.getElementById('reg_submit');
                const originalText = btn.innerText;
                btn.innerText = 'Registering...';
                btn.disabled = true;

                // Collect data
                const email = document.getElementById('reg_email').value;
                const password = document.getElementById('reg_password').value;
                const firstName = document.querySelector('input[name="first_name"]').value;
                const lastName = document.querySelector('input[name="last_name"]').value;
                const phone = document.getElementById('reg_phone').value;
                const dob = document.querySelector('input[name="dob"]').value;
                
                const region = document.getElementById('region_name').value;
                const province = document.getElementById('province_name').value;
                const city = document.getElementById('city_select').value;
                const street = document.querySelector('input[name="street_address"]').value;
                
                let address = street + ', ' + city;
                if (province) address += ', ' + province;
                address += ', ' + region;

                const hasExistingId = document.getElementById('has_existing_id').checked;
                const existingId = document.getElementById('existing_member_id').value;

                try {
                    // 1. Create user in Firebase Authentication
                    const userCredential = await createUserWithEmailAndPassword(auth, email, password);
                    const user = userCredential.user;

                    // 2. Save additional user details in Firebase Realtime Database
                    await set(ref(database, 'users/' + user.uid), {
                        firstName: firstName,
                        lastName: lastName,
                        email: email,
                        phone: phone,
                        dob: dob,
                        address: address,
                        memType: 'Premium',
                        hasExistingId: hasExistingId,
                        existingId: hasExistingId ? existingId : '',
                        dateJoined: new Date().toISOString().split('T')[0],
                        role: 'Member'
                    });

                    // 3. Success -> Redirect
                    alert('Registration successful! You can now login.');
                    window.location.href = '/landers2/login.php';
                    
                } catch (error) {
                    console.error("Firebase Registration Error:", error);
                    alert("Registration failed: " + error.message);
                    btn.innerText = originalText;
                    btn.disabled = false;
                }
            });
            </script>

            <div>
                <button id="reg_submit" type="submit" disabled
                        class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-md text-sm font-medium text-white bg-landers-red hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-landers-red transition opacity-50 cursor-not-allowed">
                    Register
                </button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
