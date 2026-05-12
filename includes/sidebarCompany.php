<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h2> لوحة تحكم  <span class="company-name"><?php echo $company_name ?></span></h2>
        <button class="toggle-sidebar" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
    </div>
    <ul>
        <li><a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>"><i class="fas fa-home"></i> <span>الرئيسية</span></a></li>
        <li><a href="products.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>"><i class="fas fa-box"></i> <span>المنتجات</span></a></li>
        <li><a href="Factories.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'Factories.php' ? 'active' : ''; ?>"><i class="fas fa-store"></i> <span>المصانع  </span></a></li>
        <li><a href="orders.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : ''; ?>"><i class="fas fa-shopping-cart"></i> <span>الطلبات</span></a></li>
        <li><a href="reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> <span>التقارير </span></a></li>
        <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>تسجيل الخروج</span></a></li>
    </ul>
</aside>

<style>
.company-name {
    color:rgb(255, 213, 0); /* Replace with your desired color */
}
</style>
