    </main>

    <!-- ===== LANDERS.PH STYLE FOOTER ===== -->
    <footer class="landers-footer">

        <!-- Main Footer Grid -->
        <div class="landers-footer-main">
            <div class="max-w-screen-xl mx-auto px-4 py-10 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-8">

                <!-- About Us -->
                <div class="footer-col">
                    <h4 class="footer-col-title">ABOUT US</h4>
                    <ul class="footer-col-links">
                        <li><a href="#">About Landers</a></li>
                        <li><a href="#">Careers</a></li>
                    </ul>
                </div>

                <!-- Help -->
                <div class="footer-col">
                    <h4 class="footer-col-title">HELP</h4>
                    <ul class="footer-col-links">
                        <li><a href="#">FAQ</a></li>
                        <li><a href="/landers2/register.php" class="footer-highlight-link">How To Apply Membership</a></li>
                        <li><a href="#">How To Renew Membership</a></li>
                        <li><a href="#">How To Link Membership</a></li>
                    </ul>
                </div>

                <!-- My Account -->
                <div class="footer-col">
                    <h4 class="footer-col-title">MY ACCOUNT</h4>
                    <ul class="footer-col-links">
                        <?php if ($isLoggedIn): ?>
                            <li><a href="/landers2/member/dashboard.php">My Dashboard</a></li>
                            <li><a href="/landers2/member/orders.php">My Orders</a></li>
                            <li><a href="/landers2/member/cart.php">My Cart</a></li>
                            <li><a href="/landers2/logout.php">Logout</a></li>
                        <?php else: ?>
                            <li><a href="/landers2/login.php">Sign Up / Login</a></li>
                            <li><a href="/landers2/register.php" class="footer-highlight-link">Apply Membership</a></li>
                            <li><a href="#">Renew Membership</a></li>
                            <li><a href="#">Membership Benefits</a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Our Stores -->
                <div class="footer-col">
                    <h4 class="footer-col-title">OUR STORES</h4>
                    <ul class="footer-col-links">
                        <li><a href="#">Store Locator</a></li>
                        <li><a href="#">Delivery Areas</a></li>
                        <li><a href="#">The Landers Experience</a></li>
                    </ul>
                </div>

                <!-- Contact Us -->
                <div class="footer-col">
                    <h4 class="footer-col-title">CONTACT US</h4>
                    <ul class="footer-col-links footer-contact">
                        <li><a href="#">Help Center</a></li>
                        <li class="footer-contact-info">Store Business Hours</li>
                        <li class="footer-contact-info">Manila Stores: 9am – 9pm</li>
                        <li class="footer-contact-info">Cebu Store: 9am – 9pm</li>
                        <li class="footer-contact-info">Davao Store: 9am – 9pm</li>
                        <li class="footer-social-row">
                            <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                            <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                            <a href="#" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a>
                        </li>
                    </ul>
                </div>

            </div>
        </div>

        <!-- Footer Bottom Bar -->
        <div class="landers-footer-bottom">
            <div class="max-w-screen-xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2">
                <!-- Logo -->
                <div class="flex items-center gap-2">
                    <div class="footer-logo-circle">
                        <i class="fa-solid fa-leaf text-xs"></i>
                    </div>
                    <span class="footer-brand-name">LANDERS</span>
                    <span class="footer-copyright">&copy; <?= date('Y') ?> All Rights Reserved.</span>
                </div>
                <!-- Legal Links -->
                <div class="flex items-center gap-4 footer-legal-links">
                    <a href="#">Privacy Policy</a>
                    <span>|</span>
                    <a href="#">Terms of Service</a>
                    <span>|</span>
                    <a href="#">Cookie Policy</a>
                </div>
            </div>
        </div>

    </footer>

    <script>
        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            let icon = type === 'success' ? '<i class="fa-solid fa-check-circle text-green-500 text-xl mr-3"></i>'
                                          : '<i class="fa-solid fa-circle-exclamation text-red-500 text-xl mr-3"></i>';
            toast.className = `toast ${type}`;
            toast.innerHTML = `${icon} <div class="text-sm font-medium text-gray-800">${message}</div>`;
            container.appendChild(toast);
            setTimeout(() => toast.classList.add('show'), 10);
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
    </script>
</body>
</html>
