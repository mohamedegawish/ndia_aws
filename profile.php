<?php
session_start();

// --- Database Connection ---
function getDbConnection() {
    static $conn = null;
    if ($conn === null) {
        require_once 'conn.php';
        if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
            error_log("Database connection failed: " . ($conn->connect_error ?? 'Unknown error'));
            return null;
        }
        mysqli_set_charset($conn, "utf8mb4");
    }
    return $conn;
}

// --- Check if User is Logged In ---
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// --- Handle Profile Update ---
$conn = getDbConnection();
$error = '';
$success = '';
$user = null;

try {
    if (!$conn) {
        throw new Exception("فشل الاتصال بقاعدة البيانات.");
    }

    // Fetch User Details
    $query = "SELECT id, name, email, phone, address, username FROM users WHERE id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$user) {
        throw new Exception("المستخدم غير موجود.");
    }

    // Handle Form Submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        // Basic Validation
        if (empty($name) || empty($email)) {
            throw new Exception("الاسم والبريد الإلكتروني مطلوبان.");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("البريد الإلكتروني غير صالح.");
        }

        // Update User
        $query = "UPDATE users SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ssssi", $name, $email, $phone, $address, $_SESSION['user_id']);
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("فشل تحديث الملف الشخصي.");
        }
        mysqli_stmt_close($stmt);

        // Update Session
        $_SESSION['name'] = $name;
        $success = "تم تحديث الملف الشخصي بنجاح.";
    }

    // Fetch Order History
    $orders = [];
    $query = "SELECT id, total, status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 10";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $orders[] = [
            'id' => $row['id'],
            'total' => (float)$row['total'],
            'status' => htmlspecialchars($row['status']),
            'created_at' => date('Y-m-d H:i', strtotime($row['created_at']))
        ];
    }
    mysqli_stmt_close($stmt);

} catch (Exception $e) {
    $error = 'حدث خطأ: ' . htmlspecialchars($e->getMessage());
    error_log("Profile Error: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي | سوق</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #563A9C;
            --secondary-color: #28a745;
            --text-color: #2d3748;
            --text-muted-color: #6b7280;
            --light-color: #f8fafc;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
            --muted-bg: #e9ecef;
            --border-radius: 8px;
            --border-radius-sm: 4px;
            --border-radius-lg: 12px;
            --border-radius-pill: 50rem;
            --box-shadow-sm: 0 .125rem .25rem rgba(0,0,0,.075);
            --box-shadow-md: 0 .5rem 1rem rgba(0,0,0,.15);
            --font-size-base: 1rem;
            --font-size-sm: 0.875rem;
            --line-height-base: 1.6;
            --spacing-xs: 0.25rem;
            --spacing-sm: 0.5rem;
            --spacing-md: 1rem;
            --spacing-lg: 1.5rem;
            --spacing-xl: 2rem;
            --spacing-xxl: 3rem;
            --transition: all 0.3s ease;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
            font-size: 16px;
        }

        body {
            font-family: 'Noto Kufi Arabic', sans-serif;
            background-color: var(--light-color);
            color: var(--text-color);
            line-height: var(--line-height-base);
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            position: relative;
        }

        a {
            color: var(--primary-color);
            text-decoration: none;
            transition: var(--transition);
        }
        a:hover {
            color: #46307e;
        }

        button {
            font-family: inherit;
            cursor: pointer;
            border: none;
            background: none;
            padding: 0;
            color: inherit;
        }

        input, select, textarea {
            font-family: inherit;
            font-size: var(--font-size-base);
            width: 100%;
            padding: var(--spacing-sm);
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius-sm);
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        input:focus, select:focus, textarea:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(86, 58, 156, 0.15);
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 0 var(--spacing-md);
            width: 100%;
        }

        header {
            background: var(--card-bg);
            box-shadow: var(--box-shadow-sm);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem var(--spacing-md);
        }

        .top-bar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            display: flex;
            align-items: center;
        }

        .logo img {
            height: 40px;
            width: auto;
        }

        .nav-menu ul {
            list-style: none;
            display: flex;
            gap: var(--spacing-md);
            margin: 0;
            padding: 0;
        }

        .nav-menu a {
            color: var(--text-color);
            font-size: var(--font-size-sm);
            font-weight: 500;
            padding: var(--spacing-sm) 0;
        }

        .nav-menu a:hover,
        .nav-menu a.active {
            color: var(--primary-color);
            font-weight: 600;
        }

        .left-icons {
            display: flex;
            align-items: center;
            gap: var(--spacing-lg);
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
            line-height: 1.5;
            color: #fff;
            text-align: center;
            cursor: pointer;
            background-color: var(--primary-color);
            border: 1px solid var(--primary-color);
            padding: var(--spacing-sm) var(--spacing-lg);
            font-size: var(--font-size-sm);
            border-radius: var(--border-radius-sm);
            transition: var(--transition);
            text-decoration: none;
            gap: var(--spacing-sm);
        }

        .button:hover {
            opacity: 0.9;
        }

        .button-outline {
            color: var(--primary-color);
            background-color: transparent;
        }

        .button-outline:hover {
            background-color: var(--primary-color);
            color: #fff;
        }

        .cart-icon {
            color: var(--text-color);
            font-size: 1.125rem;
            position: relative;
        }

        .cart-count {
            position: absolute;
            top: -8px;
            left: -10px;
            background-color: var(--secondary-color);
            color: #fff;
            border-radius: 50%;
            padding: 3px 6px;
            font-size: 0.7rem;
            font-weight: bold;
            line-height: 1;
            min-width: 18px;
            text-align: center;
        }

        .hamburger {
            display: none;
            font-size: 1.5rem;
            color: var(--text-color);
            padding: var(--spacing-sm);
        }

        .hamburger:hover {
            color: var(--primary-color);
        }

        .sidebar-mobile {
            position: fixed;
            top: 0;
            right: -100%;
            width: 85%;
            max-width: 320px;
            height: 100%;
            background: var(--card-bg);
            box-shadow: -2px 0 15px rgba(0, 0, 0, 0.15);
            z-index: 1200;
            transition: right 0.4s ease-in-out;
            padding: var(--spacing-lg);
            overflow-y: auto;
        }

        .sidebar-mobile.open {
            right: 0;
        }

        .sidebar-mobile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: var(--spacing-md);
            margin-bottom: var(--spacing-md);
            border-bottom: 1px solid var(--border-color);
        }

        .close-sidebar-btn {
            font-size: 1.75rem;
            color: var(--text-muted-color);
        }

        .close-sidebar-btn:hover {
            color: var(--primary-color);
        }

        .sidebar-mobile-nav ul {
            list-style: none;
            padding: 0;
        }

        .sidebar-mobile-nav li {
            margin-bottom: var(--spacing-sm);
        }

        .sidebar-mobile-nav a {
            display: block;
            padding: var(--spacing-sm) var(--spacing-md);
            font-size: var(--font-size-base);
            color: var(--text-color);
            border-radius: var(--border-radius-sm);
        }

        .sidebar-mobile-nav a:hover,
        .sidebar-mobile-nav a.active {
            background: rgba(86, 58, 156, 0.1);
            color: var(--primary-color);
        }

        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1150;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.4s ease-in-out, visibility 0s 0.4s linear;
        }

        .sidebar-overlay.show {
            opacity: 1;
            visibility: visible;
            transition: opacity 0.4s ease-in-out;
        }

        .main-content {
            flex: 1;
            padding: var(--spacing-xl) 0;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: var(--spacing-lg);
            text-align: center;
            color: var(--primary-color);
        }

        .status-message {
            padding: var(--spacing-md) var(--spacing-lg);
            border-radius: var(--border-radius);
            margin: var(--spacing-lg) 0;
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            font-weight: 500;
            font-size: var(--font-size-sm);
        }

        .status-message.error {
            background-color: #fff5f5;
            color: #c53030;
            border: 1px solid #fc8181;
        }

        .status-message.success {
            background-color: #f0fff4;
            color: #2f855a;
            border: 1px solid #68d391;
        }

        .profile-section {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow-sm);
            padding: var(--spacing-lg);
            margin-bottom: var(--spacing-xl);
        }

        .profile-container {
            display: flex;
            flex-wrap: wrap;
            gap: var(--spacing-lg);
        }

        .profile-info {
            flex: 1;
            min-width: 280px;
            display: flex;
            flex-direction: column;
            gap: var(--spacing-md);
        }

        .profile-info h2 {
            font-size: 1.25rem;
            font-weight: 600;
            margin: 0;
        }

        .profile-details {
            font-size: var(--font-size-sm);
            color: var(--text-muted-color);
            display: flex;
            flex-direction: column;
            gap: var(--spacing-sm);
        }

        .profile-details p {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
        }

        .profile-actions {
            display: flex;
            gap: var(--spacing-sm);
        }

        .orders-section {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow-sm);
            padding: var(--spacing-lg);
            margin-bottom: var(--spacing-xl);
        }

        .orders-table {
            width: 100%;
            border-collapse: collapse;
            font-size: var(--font-size-sm);
        }

        .orders-table th,
        .orders-table td {
            padding: var(--spacing-sm) var(--spacing-md);
            text-align: right;
            border-bottom: 1px solid var(--border-color);
        }

        .orders-table th {
            background: var(--muted-bg);
            font-weight: 600;
            color: var(--text-color);
        }

        .orders-table td {
            color: var(--text-muted-color);
        }

        .orders-table tr:hover {
            background: rgba(86, 58, 156, 0.05);
        }

        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1500;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease, visibility 0s 0.3s linear;
        }

        .modal.show {
            opacity: 1;
            visibility: visible;
            transition: opacity 0.3s ease;
        }

        .modal-content {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow-md);
            width: 90%;
            max-width: 500px;
            padding: var(--spacing-lg);
            position: relative;
            transform: translateY(-50px);
            transition: transform 0.3s ease;
        }

        .modal.show .modal-content {
            transform: translateY(0);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--spacing-md);
        }

        .modal-header h3 {
            font-size: var(--font-size-base);
            font-weight: 600;
            margin: 0;
        }

        .modal-close {
            font-size: 1.5rem;
            color: var(--text-muted-color);
            cursor: pointer;
        }

        .modal-close:hover {
            color: var(--primary-color);
        }

        .modal-body {
            display: flex;
            flex-direction: column;
            gap: var(--spacing-md);
        }

        .modal-body label {
            font-size: var(--font-size-sm);
            font-weight: 500;
            margin-bottom: var(--spacing-xs);
            color: var(--text-color);
        }

        .modal-footer {
            display: flex;
            gap: var(--spacing-sm);
            margin-top: var(--spacing-md);
        }

        @media (max-width: 768px) {
            .top-bar {
                flex-wrap: wrap;
                padding: var(--spacing-sm) var(--spacing-md);
            }

            .top-bar .container {
                flex-direction: column;
                align-items: flex-start;
                gap: var(--spacing-sm);
            }

            .nav-menu ul {
                flex-direction: column;
                width: 100%;
                gap: var(--spacing-sm);
            }

            .nav-menu a {
                padding: var(--spacing-sm) var(--spacing-md);
                display: block;
            }

            .left-icons {
                width: 100%;
                justify-content: space-between;
            }

            .hamburger {
                display: block;
            }

            .profile-container {
                flex-direction: column;
            }

            .profile-info h2 {
                font-size: 1.1rem;
            }

            .orders-table {
                display: block;
                overflow-x: auto;
            }

            .modal-content {
                width: 95%;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 0 var(--spacing-sm);
            }

            .profile-section,
            .orders-section {
                padding: var(--spacing-md);
            }

            .profile-info h2 {
                font-size: 1rem;
            }

            .section-title {
                font-size: 1.25rem;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar-overlay" id="sidebar-overlay"></div>

    <aside class="sidebar-mobile" id="sidebar-mobile">
        <div class="sidebar-mobile-header">
            <a href="index.php" class="logo">
                <img src="storage/img/logo.png" alt="Logo">
            </a>
            <button class="close-sidebar-btn" id="close-sidebar-btn" aria-label="إغلاق القائمة"><i class="fas fa-times"></i></button>
        </div>
        <nav class="sidebar-mobile-nav" aria-label="Mobile Navigation">
            <ul>
                <li><a href="index.php"><i class="fas fa-home"></i> الرئيسية</a></li>
                <li><a href="index.php#products-section"><i class="fas fa-box-open"></i> المنتجات</a></li>
                <li><a href="cart.php"><i class="fas fa-shopping-cart"></i> السلة</a></li>
                <li><a href="orders.php"><i class="fas fa-receipt"></i> طلباتي</a></li>
                <li><a href="chatbot.php"><i class="fas fa-robot"></i> مساعد التسوق</a></li>
                <li><a href="index.php#contact"><i class="fas fa-envelope"></i> اتصل بنا</a></li>
                <li><a href="profile.php" class="active"><i class="fas fa-user"></i> الملف الشخصي</a></li>
                <hr style="border: none; border-top: 1px solid var(--border-color); margin: var(--spacing-md) 0;">
                <li><a href="logout.php" style="color: #e53e3e;"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
            </ul>
        </nav>
    </aside>

    <header>
        <div class="top-bar">
            <div class="container">
                <button class="hamburger" id="hamburger-btn" aria-label="فتح القائمة" aria-expanded="false" aria-controls="sidebar-mobile">
                    <i class="fas fa-bars"></i>
                </button>
                <a href="index.php" class="logo">
                    <img src="storage/img/logo.png" alt="Logo">
                </a>
                <nav class="nav-menu">
                    <ul>
                        <li><a href="index.php">الرئيسية</a></li>
                        <li><a href="index.php#products-section">المنتجات</a></li>
                        <li><a href="orders.php">طلباتي</a></li>
                        <li><a href="chatbot.php">مساعد التسوق</a></li>
                        <li><a href="index.php#contact">اتصل بنا</a></li>
                        <li><a href="profile.php" class="active">الملف الشخصي</a></li>
                    </ul>
                </nav>
                <div class="left-icons">
                    <span style="color: var(--text-muted-color); margin-left: var(--spacing-md); font-size: var(--font-size-sm);">
                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($user['name'] ?? $user['username']); ?>
                    </span>
                    <a href="logout.php" class="button button-outline">خروج</a>
                    <a href="cart.php" class="cart-icon" aria-label="Shopping Cart">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count" id="cart-item-count">0</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="container main-content">
        <section class="profile-section">
            <h2 class="section-title">الملف الشخصي</h2>
            <?php if (!empty($error)): ?>
                <p class="status-message error"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></p>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <p class="status-message success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></p>
            <?php endif; ?>
            <?php if ($user): ?>
                <div class="profile-container">
                    <div class="profile-info">
                        <h2><?php echo htmlspecialchars($user['name']); ?></h2>
                        <div class="profile-details">
                            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></p>
                            <?php if ($user['phone']): ?>
                                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($user['phone']); ?></p>
                            <?php endif; ?>
                            <?php if ($user['address']): ?>
                                <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($user['address']); ?></p>
                            <?php endif; ?>
                            <p><i class="fas fa-user"></i> <?php echo htmlspecialchars($user['username']); ?></p>
                        </div>
                        <div class="profile-actions">
                            <button class="button button-primary" id="edit-profile-btn">تعديل الملف الشخصي</button>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <p class="status-message error"><i class="fas fa-exclamation-triangle"></i> تعذر تحميل بيانات الملف الشخصي.</p>
            <?php endif; ?>
        </section>

        <section class="orders-section">
            <h2 class="section-title">سجل الطلبات</h2>
            <?php if (empty($orders)): ?>
                <p class="status-message info"><i class="fas fa-info-circle"></i> لم تقم بإجراء أي طلبات بعد.</p>
            <?php else: ?>
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>رقم الطلب</th>
                            <th>المجموع</th>
                            <th>الحالة</th>
                            <th>تاريخ الطلب</th>
                            <th>التفاصيل</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?php echo $order['id']; ?></td>
                                <td><?php echo number_format($order['total'], 2); ?> ج.م</td>
                                <td><?php echo $order['status']; ?></td>
                                <td><?php echo $order['created_at']; ?></td>
                                <td><a href="order_details.php?id=<?php echo $order['id']; ?>" class="button button-outline">عرض</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        <p>© <?php echo date("Y"); ?> سوق. جميع الحقوق محفوظة.</p>
    </footer>

    <div class="modal" id="edit-profile-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>تعديل الملف الشخصي</h3>
                <span class="modal-close" id="modal-close-btn">&times;</span>
            </div>
            <form method="POST" id="profile-form">
                <div class="modal-body">
                    <div>
                        <label for="name">الاسم</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
                    </div>
                    <div>
                        <label for="email">البريد الإلكتروني</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                    </div>
                    <div>
                        <label for="phone">رقم الهاتف</label>
                        <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    <div>
                        <label for="address">العنوان</label>
                        <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="button button-primary" name="update_profile">حفظ التغييرات</button>
                    <button type="button" class="button button-outline" id="modal-cancel-btn">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const hamburgerBtn = document.getElementById('hamburger-btn');
            const sidebarMobile = document.getElementById('sidebar-mobile');
            const closeSidebarBtn = document.getElementById('close-sidebar-btn');
            const sidebarOverlay = document.getElementById('sidebar-overlay');
            const editProfileBtn = document.getElementById('edit-profile-btn');
            const modal = document.getElementById('edit-profile-modal');
            const modalCloseBtn = document.getElementById('modal-close-btn');
            const modalCancelBtn = document.getElementById('modal-cancel-btn');
            const body = document.body;

            const toggleMobileSidebar = (show) => {
                if (!sidebarMobile || !sidebarOverlay || !hamburgerBtn) return;
                const isOpen = show === true || (show !== false && !sidebarMobile.classList.contains('open'));
                sidebarMobile.classList.toggle('open', isOpen);
                sidebarOverlay.classList.toggle('show', isOpen);
                body.style.overflow = isOpen ? 'hidden' : '';
                hamburgerBtn.setAttribute('aria-expanded', isOpen);
                hamburgerBtn.setAttribute('aria-label', isOpen ? 'إغلاق القائمة' : 'فتح القائمة');
            };

            const toggleModal = (show) => {
                if (!modal) return;
                modal.classList.toggle('show', show);
                body.style.overflow = show ? 'hidden' : '';
            };

            if (hamburgerBtn) {
                hamburgerBtn.addEventListener('click', () => toggleMobileSidebar());
            }

            if (closeSidebarBtn) {
                closeSidebarBtn.addEventListener('click', () => toggleMobileSidebar(false));
            }

            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', () => toggleMobileSidebar(false));
            }

            if (editProfileBtn) {
                editProfileBtn.addEventListener('click', () => toggleModal(true));
            }

            if (modalCloseBtn) {
                modalCloseBtn.addEventListener('click', () => toggleModal(false));
            }

            if (modalCancelBtn) {
                modalCancelBtn.addEventListener('click', () => toggleModal(false));
            }

            // Close modal when clicking outside
            modal?.addEventListener('click', (e) => {
                if (e.target === modal) {
                    toggleModal(false);
                }
            });

            // Prevent body scroll when sidebar is open
            sidebarMobile?.addEventListener('transitionend', () => {
                if (!sidebarMobile.classList.contains('open')) {
                    body.style.overflow = '';
                }
            });
        });
    </script>
</body>
</html>
