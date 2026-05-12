<?php
session_start();
require_once 'conn.php';

define('LOGO_BASE_PATH', '/NDIA/storage/img/');
define('PRODUCT_IMG_BASE_PATH', '/NDIA/company/uploads/products/');
define('DEFAULT_PRODUCT_IMG', '/NDIA/images/default-product.jpg');

// --- Variable Initialization ---
$name = '';
$username = '';
$email = '';
$role = 'customer';
$errors = [];
$success_message = '';
$error_message = '';

// --- DB Connection Function ---
function getDbConnection() {
    static $conn_register = null;
    if ($conn_register === null || !$conn_register instanceof mysqli || $conn_register->ping() === false) {
        global $conn;
        if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
            require_once 'conn.php';
             if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
                 error_log("Database connection failed in getDbConnection (register.php): " . ($conn->connect_error ?? 'Unknown error'));
                 $conn_register = null;
                 return null;
             }
        }
         mysqli_set_charset($conn, "utf8mb4");
         $conn_register = $conn;
    }
    return $conn_register;
}

// --- Form Submission Handling ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn_local = getDbConnection();

    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    $role = trim($_POST['role'] ?? 'customer');

    if (empty($name)) { $errors['name'] = 'الاسم الكامل مطلوب.'; }
    if (empty($username)) { $errors['username'] = 'اسم المستخدم مطلوب.'; }
    elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors['username'] = 'اسم المستخدم يجب أن يحتوي على أحرف وأرقام إنجليزية أو الشرطة السفلية (_) فقط.';
    } elseif ($conn_local) {
        $stmt = mysqli_prepare($conn_local, "SELECT id FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) { $errors['username'] = 'اسم المستخدم هذا مسجل بالفعل.'; }
        mysqli_stmt_close($stmt);
    }

    if (empty($email)) { $errors['email'] = 'البريد الإلكتروني مطلوب.'; }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'صيغة البريد الإلكتروني غير صحيحة.'; }
    elseif ($conn_local) {
        $stmt = mysqli_prepare($conn_local, "SELECT id FROM users WHERE email = ?");
         if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) > 0) { $errors['email'] = 'هذا البريد الإلكتروني مسجل بالفعل.'; }
            mysqli_stmt_close($stmt);
         } else { error_log("Failed to prepare email check statement: " . mysqli_error($conn_local)); $errors['email'] = 'خطأ في التحقق من البريد الإلكتروني.'; }
    }

    if (empty($password)) { $errors['password'] = 'كلمة المرور مطلوبة.'; }
    elseif (strlen($password) < 6) { $errors['password'] = 'كلمة المرور يجب أن لا تقل عن 6 أحرف.'; }
    if (empty($confirmPassword)) { $errors['confirmPassword'] = 'تأكيد كلمة المرور مطلوب.'; }
    elseif ($password !== $confirmPassword) { $errors['confirmPassword'] = 'كلمتا المرور غير متطابقتين.'; }
    if (!in_array($role, ['customer', 'driver'])) { $errors['role'] = 'نوع الحساب المحدد غير صالح.'; $role = 'customer'; }

    if (empty($errors) && $conn_local) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (name, username, email, password, role) VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn_local, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sssss", $name, $username, $email, $hashedPassword, $role);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success_message'] = 'تم إنشاء حسابك بنجاح! يمكنك الآن تسجيل الدخول.';
                header('Location: login.php');
                exit;
            } else {
                error_log("Registration Error: " . mysqli_stmt_error($stmt));
                $error_message = 'حدث خطأ أثناء إنشاء الحساب. يرجى المحاولة مرة أخرى.';
            }
            mysqli_stmt_close($stmt);
        } else {
            error_log("Registration Prepare Error: " . mysqli_error($conn_local));
            $error_message = 'حدث خطأ في الخادم. يرجى المحاولة لاحقاً.';
        }
    } elseif (!$conn_local) {
        $error_message = 'فشل الاتصال بقاعدة البيانات. لا يمكن إنشاء الحساب حالياً.';
    } else {
         $error_message = 'يرجى تصحيح الأخطاء الموضحة أدناه.';
    }
}

// ── Page settings for header ──
$page_title = 'إنشاء حساب جديد | سوق';
$show_search = false;
$body_class = 'register-page-background';
$page_css = ['/NDIA/public/css/pages/auth.css'];
$current_url_params = [];
$seo = [
    'title'       => $page_title,
    'description' => 'أنشئ حسابك الآن في متجر سوق NDIA وابدأ بالتسوق من شركات ومصانع دمياط الجديدة. تسجيل سريع وآمن.',
    'keywords'    => 'إنشاء حساب, تسجيل حساب جديد, سوق NDIA, متجر دمياط الجديدة',
    'noindex'     => true,
    'breadcrumbs' => [
        ['name' => 'الرئيسية', 'url' => '/NDIA'],
        ['name' => 'إنشاء حساب جديد', 'url' => ''],
    ],
];


include __DIR__ . '/views/partials/header.php';
?>

    <!-- Main Register Content -->
    <main class="main-content auth-page-wrapper" id="main-content">
        <div class="register-container">
            <h2>إنشاء حساب جديد</h2>

            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <form class="register-form" id="registerForm" method="POST" action="register.php" novalidate>
                <div class="form-floating">
                    <input type="text" id="name" name="name" placeholder="الاسم الكامل" required autocomplete="name"
                           value="<?php echo htmlspecialchars($name); ?>"
                           class="<?php echo isset($errors['name']) ? 'is-invalid' : ''; ?>" aria-describedby="nameError">
                    <label for="name">الاسم الكامل</label>
                    <div class="invalid-feedback" id="nameError"><?php echo $errors['name'] ?? ''; ?></div>
                </div>

                <div class="form-floating">
                    <input type="text" id="username" name="username" placeholder="اسم المستخدم (انجليزي)" required autocomplete="username"
                           value="<?php echo htmlspecialchars($username); ?>"
                           class="<?php echo isset($errors['username']) ? 'is-invalid' : ''; ?>" aria-describedby="usernameError">
                    <label for="username">اسم المستخدم</label>
                    <div class="invalid-feedback" id="usernameError"><?php echo $errors['username'] ?? ''; ?></div>
                </div>

                <div class="form-floating">
                    <input type="email" id="email" name="email" placeholder="البريد الإلكتروني" required autocomplete="email"
                           value="<?php echo htmlspecialchars($email); ?>"
                           class="<?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" aria-describedby="emailError">
                    <label for="email">البريد الإلكتروني</label>
                    <div class="invalid-feedback" id="emailError"><?php echo $errors['email'] ?? ''; ?></div>
                </div>

                <div class="form-floating">
                    <input type="password" id="password" name="password" placeholder="كلمة المرور (6+ أحرف)" required minlength="6" autocomplete="new-password"
                           class="<?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" aria-describedby="passwordError">
                    <label for="password">كلمة المرور</label>
                    <div class="invalid-feedback" id="passwordError"><?php echo $errors['password'] ?? ''; ?></div>
                </div>

                <div class="form-floating">
                    <input type="password" id="confirmPassword" name="confirmPassword" placeholder="تأكيد كلمة المرور" required autocomplete="new-password"
                           class="<?php echo isset($errors['confirmPassword']) ? 'is-invalid' : ''; ?>" aria-describedby="confirmPasswordError">
                    <label for="confirmPassword">تأكيد كلمة المرور</label>
                     <div class="invalid-feedback" id="confirmPasswordError"><?php echo $errors['confirmPassword'] ?? ''; ?></div>
                </div>

                 <div class="form-group" style="margin-bottom: var(--spacing-lg);">
                    <label style="color: var(--text-color); font-weight: bold; margin-bottom: 0.5rem; display: block;">نوع الحساب:</label>
                    <div class="user-role-selector">
                         <div class="role-card">
                             <input type="radio" id="role_customer" name="role" value="customer" <?php echo ($role === 'customer') ? 'checked' : ''; ?> required>
                             <label for="role_customer">
                                 <i class="fas fa-user"></i>
                                 عميل
                             </label>
                         </div>
                         <div class="role-card">
                             <input type="radio" id="role_driver" name="role" value="driver" <?php echo ($role === 'driver') ? 'checked' : ''; ?> required>
                             <label for="role_driver">
                                 <i class="fas fa-shipping-fast"></i>
                                 سائق توصيل
                             </label>
                         </div>
                    </div>
                    <div class="invalid-feedback" style="<?php echo isset($errors['role']) ? 'display: block;' : ''; ?>"><?php echo $errors['role'] ?? ''; ?></div>
                </div>

                <button type="submit" class="button button-primary auth-button" id="registerButton">إنشاء الحساب</button>

                <div class="auth-link">
                    لديك حساب بالفعل؟ <a href="login.php">تسجيل الدخول</a>
                </div>
            </form>
        </div>
    </main>

<?php include __DIR__ . '/views/partials/footer.php'; ?>