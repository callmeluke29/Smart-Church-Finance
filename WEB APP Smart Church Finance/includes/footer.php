<?php if(!isset($no_sidebar)): ?>
    </div> <!-- Close Dashboard Container -->
    <?php include 'includes/modals.php'; ?>
<?php endif; ?>

<!-- Toast Notification Container -->
<div class="toast-container" id="toastContainer"></div>


<!-- Core JS Dependencies -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

<script>
    // Initialize Lucide Icons
    lucide.createIcons();

    // Modal Visibility Logic
    function openModal(id) {
        document.getElementById(id).style.display = 'flex';
        setTimeout(() => {
            document.getElementById(id).classList.add('active');
        }, 10);
    }

    function closeModal(id) {
        document.getElementById(id).classList.remove('active');
        setTimeout(() => {
            document.getElementById(id).style.display = 'none';
        }, 300);
    }

    // Close modals on Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.active').forEach(m => closeModal(m.id));
        }
    });

    // Close on overlay click
    document.querySelectorAll('.modal-overlay').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal(modal.id);
        });
    });

    // Responsive Sidebar Toggle
    function toggleSidebar() {
        document.querySelector('.sidebar').classList.toggle('active');
        document.querySelector('.sidebar-overlay').classList.toggle('active');
    }

    // Profile Dropdown Toggle
    function toggleDropdown() {
        document.getElementById('profileDropdown').classList.toggle('active');
    }

    // Close dropdowns when clicking outside
    window.onclick = function (event) {
        if (!event.target.closest('.dropdown')) {
            var dropdowns = document.getElementsByClassName("dropdown");
            for (var i = 0; i < dropdowns.length; i++) {
                dropdowns[i].classList.remove('active');
            }
        }
    }

    // Full Screen Toggle
    function toggleFullScreen() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen();
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen();
            }
        }
    }

    // Night Mode Toggle
    function toggleDarkMode() {
        document.body.classList.toggle('dark-mode');
        const isDark = document.body.classList.contains('dark-mode');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        
        // Update icon
        const icon = document.querySelector('[title="Toggle Dark Mode"] i');
        if (icon) {
            if (isDark) {
                icon.setAttribute('data-lucide', 'sun');
            } else {
                icon.setAttribute('data-lucide', 'moon');
            }
            lucide.createIcons();
        }
    }
    
    // Auto-update icon on load
    document.addEventListener('DOMContentLoaded', () => {
        if (document.body.classList.contains('dark-mode')) {
            const icon = document.querySelector('[title="Toggle Dark Mode"] i');
            if (icon) {
                icon.setAttribute('data-lucide', 'sun');
            }
        }
    });

    // Initialize DataTables automatically for all elements with .datatable class
    $(document).ready(function () {
        var table = $('.datatable').DataTable({
            responsive: true,
            pageLength: 10,
            pagingType: "full_numbers",
            dom: '<"dt-header"fl>rt<"dt-footer"ip>', 
            language: {
                search: "", 
                searchPlaceholder: "Search records...",
                lengthMenu: "Show _MENU_ entries",
                info: "Displaying _START_ to _END_ of _TOTAL_ entries",
                paginate: {
                    first: "«",
                    last: "»",
                    next: "›",
                    previous: "‹"
                }
            }
        });

        // Gemini Fix: Recalculate column widths once the glass containers are settled
        setTimeout(function() {
            table.columns.adjust().draw();
        }, 100);
    });

    // Password Visibility Toggle
    function togglePassword(btn) {
        const input = btn.parentElement.querySelector('input');
        const icon = btn.querySelector('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.setAttribute('data-lucide', 'eye-off');
        } else {
            input.type = 'password';
            icon.setAttribute('data-lucide', 'eye');
        }
        lucide.createIcons();
    }
</script>



</body>

</html>