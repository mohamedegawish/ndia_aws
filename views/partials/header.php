<?php
/**
 * NDIA E-Commerce — Shared Header Partial
 *
 * Expected variables (set before include):
 *   $page_title         - string  (page <title>)
 *   $show_search        - bool    (show search bar, default true)
 *   $search_query       - string  (current search query value)
 *   $current_url_params - array   (for hidden inputs in search form)
 *   $body_class         - string  (extra body class e.g. 'login-page-background')
 *   $page_css           - array   (extra CSS file paths, e.g. ['public/css/pages/home.css'])
 *   $company_theme      - string  (data-theme value, e.g. 'rima', 'shouman')
 *   $seo                - array   (SEO config — see views/partials/seo.php)
 */

if (!defined('LOGO_BASE_PATH')) define('LOGO_BASE_PATH', '/NDIA/storage/img/');
$show_search        = $show_search ?? true;
$search_query       = $search_query ?? '';
$current_url_params = $current_url_params ?? [];
$body_class         = $body_class ?? '';
$page_css           = $page_css ?? [];
$company_theme      = $company_theme ?? '';
$seo                = $seo ?? [];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl"<?php echo $company_theme ? ' data-theme="' . htmlspecialchars($company_theme) . '"' : ''; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? 'سوق | متجر إلكتروني عصري'); ?></title>

    <!-- SEO -->
    <?php include __DIR__ . '/seo.php'; ?>

    <!-- Favicons -->
    <link rel="icon" href="/NDIA/favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" sizes="180x180" href="/NDIA/storage/img/apple-touch-icon.png">
    <meta name="theme-color" content="#4A3AFF">

    <!-- Preconnect for performance -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>

    <!-- Fonts & Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
          integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw=="
          crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">

    <!-- Core CSS -->
    <link rel="stylesheet" href="/NDIA/public/css/variables.css">
    <link rel="stylesheet" href="/NDIA/public/css/base.css">
    <link rel="stylesheet" href="/NDIA/public/css/components.css">
    <link rel="stylesheet" href="/NDIA/public/css/layout.css">
    <link rel="stylesheet" href="/NDIA/public/css/themes.css">

    <!-- Page-specific CSS -->
    <?php foreach ($page_css as $css): ?>
        <link rel="stylesheet" href="<?php echo htmlspecialchars($css); ?>">
    <?php endforeach; ?>

    <?php if (!empty($page_custom_css)): ?>
        <style><?php echo $page_custom_css; ?></style>
    <?php endif; ?>
</head>
<body class="<?php echo htmlspecialchars($body_class); ?>">

    <a href="#main-content" class="sr-only">تخطي إلى المحتوى الرئيسي</a>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebar-overlay" aria-hidden="true"></div>

    <!-- Header -->
    <header class="top-bar" role="banner">
        <div class="container">
             <div class="header-left">
                 <button class="hamburger" id="hamburger-btn" aria-label="فتح القائمة" aria-expanded="false" aria-controls="sidebar-mobile">
                     <i class="fas fa-bars"></i>
                 </button>
                 <a href="index.php" class="logo" aria-label="الصفحة الرئيسية للمتجر">
                     <img src="<?php echo htmlspecialchars(LOGO_BASE_PATH . 'small-logo.png'); ?>" alt="شعار سوق NDIA المصغر" class="small-logo" width="100" height="40">
                     <img src="<?php echo htmlspecialchars(LOGO_BASE_PATH . 'big-logo.png'); ?>" alt="شعار سوق NDIA" class="big-logo" width="160" height="50">
                 </a>
             </div>

             <div class="header-center">
                <?php if ($show_search): ?>
                <form class="search-bar" method="GET" action="index.php#products-section" role="search" aria-label="البحث في المتجر">
                    <input type="search" name="search" id="search-input"
                           placeholder="ابحث عن المنتجات، الماركات..."
                           value="<?php echo htmlspecialchars($search_query); ?>"
                           aria-label="ابحث في المتجر"
                           autocomplete="off">
                    <button class="search-button" type="submit" aria-label="إرسال البحث"><i class="fas fa-search" aria-hidden="true"></i></button>
                    <?php foreach ($current_url_params as $key => $value): ?>
                        <?php if ($key !== 'search' && $key !== 'page'): ?>
                            <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                        <?php endif; ?>
                    <?php endforeach; ?>
                </form>
                <?php endif; ?>
             </div>

            <div class="header-right">
                 <nav class="nav-menu" aria-label="القائمة الرئيسية">
                     <ul>
                         <li><a href="index.php#home">الرئيسية</a></li>
                         <li><a href="index.php#products-section">المنتجات</a></li>
                         <li><a href="orders.php">طلباتي</a></li>
                         <li><a href="chatbot.php">مساعد التسوق</a></li>
                         <li><a href="#contact">اتصل بنا</a></li>
                     </ul>
                 </nav>
                 <div class="header-actions">
                     <?php if (isset($_SESSION['user_id'])): ?>
                         <a href="profile.php" class="action-link" aria-label="حسابي"><i class="fas fa-user-circle" aria-hidden="true"></i></a>
                         <a href="logout.php" class="button button-outline">خروج</a>
                     <?php else: ?>
                         <a href="login.php" class="button button-primary">دخول</a>
                         <a href="register.php" class="button button-outline">حساب جديد</a>
                     <?php endif; ?>
                     <div class="cart-icon-wrapper">
                         <button type="button" class="action-link cart-icon" id="cart-icon-button"
                                 aria-label="سلة التسوق" aria-haspopup="dialog" aria-expanded="false" aria-controls="miniCartPopup">
                             <i class="fas fa-shopping-cart" aria-hidden="true"></i>
                             <span class="cart-count" id="cart-item-count" aria-label="عدد المنتجات في السلة">0</span>
                         </button>
                         <?php include __DIR__ . '/mini-cart.php'; ?>
                    </div>
                 </div>
             </div>
        </div>
    </header>
