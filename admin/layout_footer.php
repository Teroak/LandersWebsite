        </main>
    </div>

    <script>
        // ── Toast notifications ───────────────────────────────────────────────
        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            if (!container) return;
            const toast = document.createElement('div');
            const icon  = type === 'success'
                ? '<i class="fa-solid fa-circle-check text-green-500 text-lg mr-3"></i>'
                : '<i class="fa-solid fa-circle-exclamation text-red-500 text-lg mr-3"></i>';
            toast.className = `toast ${type}`;
            toast.innerHTML = `${icon}<div class="text-sm font-medium text-gray-800">${message}</div>`;
            container.appendChild(toast);
            setTimeout(() => toast.classList.add('show'), 10);
            setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 300); }, 3500);
        }

        // Auto-show flash messages from URL params
        <?php if (isset($_GET['success'])): ?>
        document.addEventListener('DOMContentLoaded', () => {
            showToast('<?= htmlspecialchars(addslashes($_GET['success'])) ?>', 'success');
        });
        <?php elseif (isset($_GET['error'])): ?>
        document.addEventListener('DOMContentLoaded', () => {
            showToast('<?= htmlspecialchars(addslashes($_GET['error'])) ?>', 'error');
        });
        <?php endif; ?>

        // ── Notification bell toggle ──────────────────────────────────────────
        function toggleNotif() {
            const d = document.getElementById('notifDropdown');
            if (d) d.classList.toggle('hidden');
        }
        document.addEventListener('click', function(e) {
            const wrapper = document.getElementById('notifWrapper');
            const dropdown = document.getElementById('notifDropdown');
            if (wrapper && dropdown && !wrapper.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });

        // ── Mobile sidebar close on overlay click ─────────────────────────────
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const toggle  = document.getElementById('sidebarToggle');
            if (sidebar && toggle && window.innerWidth < 768) {
                if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
                    sidebar.classList.add('-translate-x-full');
                }
            }
        });
    </script>
</body>
</html>
