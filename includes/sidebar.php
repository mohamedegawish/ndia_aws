<?php
// Get current page name to set active class
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h2>لوحة الإدارة</h2>
        <!-- Only visible on mobile if you want to close sidebar from within it -->
        <button class="toggle-sidebar" onclick="toggleSidebar()" style="position: static; margin-left: 0.5rem; display: none;">
            <i class="fas fa-bars"></i>
        </button>
    </div>
    <ul>
        <li>
            <a href="index.php" class="<?php echo $current_page == 'index.php' || $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i> <span>الرئيسية</span>
            </a>
        </li>
        <li>
            <a href="companies.php" class="<?php echo $current_page == 'companies.php' || $current_page == 'company_details.php' ? 'active' : ''; ?>">
                <i class="fas fa-building"></i> <span>الشركات</span>
            </a>
        </li>
        <li>
            <a href="financial.php" class="<?php echo $current_page == 'financial.php' ? 'active' : ''; ?>">
                <i class="fas fa-wallet"></i> <span>الحسابات المالية</span>
            </a>
        </li>
        <li>
            <a href="products.php" class="<?php echo $current_page == 'products.php' ? 'active' : ''; ?>">
                <i class="fas fa-box"></i> <span>المنتجات</span>
            </a>
        </li>
        <li>
            <a href="orders.php" class="<?php echo $current_page == 'orders.php' ? 'active' : ''; ?>">
                <i class="fas fa-shopping-cart"></i> <span>الطلبات</span>
            </a>
        </li>
        <li>
            <a href="supplier_requests.php" class="<?php echo $current_page == 'supplier_requests.php' ? 'active' : ''; ?>">
                <i class="fas fa-truck"></i> <span>طلبات الموردين</span>
            </a>
        </li>
        <li>
            <a href="reports.php" class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i> <span>التقارير</span>
            </a>
        </li>
        <li style="margin-top: auto;">
            <a href="../logout.php">
                <i class="fas fa-sign-out-alt"></i> <span>تسجيل الخروج</span>
            </a>
        </li>
    </ul>
</aside>

<button class="toggle-sidebar" id="mainToggleBtn" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const mainToggleBtn = document.getElementById('mainToggleBtn');
        
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const toggleBtn = document.getElementById('mainToggleBtn');
        
        if (window.innerWidth <= 768 && 
            sidebar.classList.contains('active') && 
            !sidebar.contains(event.target) && 
            event.target !== toggleBtn && 
            !toggleBtn.contains(event.target)) {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        }
    });

    // Reset sidebar state on window resize
    window.addEventListener('resize', function() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (window.innerWidth > 768) {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        }
    });
</script>
