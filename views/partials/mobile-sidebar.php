<?php
/**
 * NDIA E-Commerce — Mobile Sidebar Partial
 *
 * Expected variables:
 *   $subcategories       - array
 *   $companies           - array
 *   $factories           - array
 *   $subcategory_filter  - int
 *   $company_filter      - int
 *   $factory_filter      - int
 *   $current_url_params  - array
 *
 * Requires: build_filter_url() function to be defined.
 */

if (!defined('LOGO_BASE_PATH')) define('LOGO_BASE_PATH', '/NDIA/storage/img/');

$subcategories      = $subcategories ?? [];
$companies          = $companies ?? [];
$factories          = $factories ?? [];
$subcategory_filter = $subcategory_filter ?? 0;
$company_filter     = $company_filter ?? 0;
$factory_filter     = $factory_filter ?? 0;
$current_url_params = $current_url_params ?? [];
?>
<aside class="sidebar-mobile" id="sidebar-mobile" aria-labelledby="mobile-sidebar-title">
    <div class="sidebar-mobile-header">
        <a href="index.php" class="logo">
            <img src="<?php echo htmlspecialchars(LOGO_BASE_PATH . 'small-logo.png'); ?>" alt="شعار المتجر" class="small-logo">
        </a>
         <h2 id="mobile-sidebar-title" class="sr-only">القائمة والتصنيفات</h2>
        <button class="close-sidebar-btn" id="close-sidebar-btn" aria-label="إغلاق القائمة"><i class="fas fa-times"></i></button>
    </div>

    <nav class="sidebar-mobile-nav" aria-label="Mobile Navigation">
         <ul>
             <li><a href="index.php#home"><i class="fas fa-home fa-fw"></i> الرئيسية</a></li>
             <li><a href="index.php#products-section"><i class="fas fa-box-open fa-fw"></i> المنتجات</a></li>
             <li><a href="cart.php"><i class="fas fa-shopping-cart fa-fw"></i> السلة</a></li>
             <li><a href="orders.php"><i class="fas fa-receipt fa-fw"></i> طلباتي</a></li>
             <li><a href="chatbot.php"><i class="fas fa-robot fa-fw"></i> مساعد التسوق</a></li>
             <li><a href="#contact"><i class="fas fa-envelope fa-fw"></i> اتصل بنا</a></li>
             <hr style="border: none; border-top: 1px solid var(--border-color); margin: 1rem 0;">
             <?php if (isset($_SESSION['user_id'])): ?>
                 <li><a href="profile.php"><i class="fas fa-user-circle fa-fw"></i> حسابي</a></li>
                 <li><a href="logout.php"><i class="fas fa-sign-out-alt fa-fw"></i> تسجيل الخروج</a></li>
             <?php else: ?>
                 <li><a href="login.php"><i class="fas fa-sign-in-alt fa-fw"></i> تسجيل الدخول</a></li>
                 <li><a href="register.php"><i class="fas fa-user-plus fa-fw"></i> إنشاء حساب</a></li>
             <?php endif; ?>
         </ul>
    </nav>

    <?php if (!empty($subcategories)): ?>
    <div class="sidebar-section">
        <h3 id="mobile-cat-filter-title" data-toggle="collapse" aria-expanded="false" aria-controls="mobile-cat-items">الفئات <i class="fas fa-chevron-down"></i></h3>
        <div class="sidebar-items collapsed" id="mobile-cat-items" role="region" aria-labelledby="mobile-cat-filter-title">
            <a href="<?php echo build_filter_url($current_url_params, ['subcategory' => 0]); ?>" class="sidebar-item <?php echo !$subcategory_filter ? 'active' : ''; ?>" aria-current="<?php echo !$subcategory_filter ? 'page' : 'false'; ?>">كل الفئات</a>
            <?php foreach ($subcategories as $subcategory): ?>
                <a href="<?php echo build_filter_url($current_url_params, ['subcategory' => $subcategory['id']]); ?>" class="sidebar-item <?php echo $subcategory_filter == $subcategory['id'] ? 'active' : ''; ?>" aria-current="<?php echo $subcategory_filter == $subcategory['id'] ? 'page' : 'false'; ?>">
                    <?php echo $subcategory['name']; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($companies)): ?>
    <div class="sidebar-section">
         <h3 id="mobile-comp-filter-title" data-toggle="collapse" aria-expanded="false" aria-controls="mobile-comp-items">العلامات التجارية <i class="fas fa-chevron-down"></i></h3>
         <div class="sidebar-items collapsed" id="mobile-comp-items" role="region" aria-labelledby="mobile-comp-filter-title">
             <a href="<?php echo build_filter_url($current_url_params, ['company' => 0]); ?>" class="sidebar-item <?php echo !$company_filter ? 'active' : ''; ?>" aria-current="<?php echo !$company_filter ? 'page' : 'false'; ?>">كل الشركات</a>
             <?php foreach ($companies as $company): ?>
                 <a href="<?php echo build_filter_url($current_url_params, ['company' => $company['id']]); ?>" class="sidebar-item <?php echo $company_filter == $company['id'] ? 'active' : ''; ?>" aria-current="<?php echo $company_filter == $company['id'] ? 'page' : 'false'; ?>">
                     <?php if ($company['logo']): ?>
                         <img src="<?php echo $company['logo']; ?>" alt="" class="filter-logo">
                     <?php endif; ?>
                     <?php echo $company['name']; ?>
                 </a>
             <?php endforeach; ?>
         </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($factories)): ?>
    <div class="sidebar-section">
         <h3 id="mobile-fact-filter-title" data-toggle="collapse" aria-expanded="false" aria-controls="mobile-fact-items">المصانع <i class="fas fa-chevron-down"></i></h3>
         <div class="sidebar-items collapsed" id="mobile-fact-items" role="region" aria-labelledby="mobile-fact-filter-title">
             <a href="<?php echo build_filter_url($current_url_params, ['factory' => 0]); ?>" class="sidebar-item <?php echo !$factory_filter ? 'active' : ''; ?>" aria-current="<?php echo !$factory_filter ? 'page' : 'false'; ?>">كل المصانع</a>
             <?php foreach ($factories as $factory): ?>
                 <a href="<?php echo build_filter_url($current_url_params, ['factory' => $factory['id']]); ?>" class="sidebar-item <?php echo $factory_filter == $factory['id'] ? 'active' : ''; ?>" aria-current="<?php echo $factory_filter == $factory['id'] ? 'page' : 'false'; ?>">
                     <?php echo $factory['name']; ?> <small>(<?php echo $factory['company_name']; ?>)</small>
                 </a>
             <?php endforeach; ?>
         </div>
    </div>
    <?php endif; ?>
</aside>
