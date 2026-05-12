<?php
session_start();

// Define base paths for images (Consistent with other pages)
define('LOGO_BASE_PATH', '/NDIA/storage/img/');
define('PRODUCT_IMG_BASE_PATH', '/NDIA/company/uploads/products/');
define('DEFAULT_PRODUCT_IMG', '/NDIA/images/default-product.jpg');

require_once 'conn.php';

// --- Variable Initialization ---
$username = '';
$errors = [];
$error_message = '';

// --- Redirect if already logged in ---
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: admin/dashboard.php');
            break;
        case 'company':
            header('Location: company/dashboard.php');
            break;
        case 'driver':
            header('Location: driver.php');
            break;
        default:
            header('Location: index.php');
    }
    exit;
}

// --- Check for success message from registration ---
$success_message = '';
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

// --- DB Connection Function ---
function getDbConnection() {
    static $conn_login = null;
    if ($conn_login === null || !$conn_login instanceof mysqli || $conn_login->ping() === false) {
        global $conn;
        if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
            require_once 'conn.php';
             if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
                 error_log("Database connection failed in getDbConnection (login.php): " . ($conn->connect_error ?? 'Unknown error'));
                 $conn_login = null;
                 return null;
             }
        }
         mysqli_set_charset($conn, "utf8mb4");
         $conn_login = $conn;
    }
    return $conn_login;
}

// --- CSRF Protection ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --- Rate Limiting ---
$max_attempts = 5;
$lockout_time = 900; // 15 minutes
if (isset($_SESSION['login_attempts']) && $_SESSION['login_attempts'] >= $max_attempts) {
    if (time() - $_SESSION['last_attempt_time'] < $lockout_time) {
        $error_message = 'لقد تجاوزت عدد محاولات تسجيل الدخول المسموح بها. يرجى المحاولة بعد 15 دقيقة.';
    } else {
        unset($_SESSION['login_attempts']);
        unset($_SESSION['last_attempt_time']);
    }
}

// --- Form Submission Handling ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error_message)) {
    // Validate CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('CSRF token validation failed.');
    }

    $conn_local = getDbConnection();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $login_success = false;
    $user_data = null;
    $login_source = '';

    if (empty($username)) { $errors['username'] = 'اسم المستخدم أو البريد الإلكتروني مطلوب.'; }
    if (empty($password)) { $errors['password'] = 'كلمة المرور مطلوبة.'; }

    if (empty($errors) && $conn_local) {
        // 1. Try to find user in `users` table (Admin, Customer, Driver, etc.)
        $sql = "SELECT id, name, username, email, password, role, company_id FROM users WHERE username = ? OR email = ?";
        $stmt = mysqli_prepare($conn_local, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ss", $username, $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($user && password_verify($password, $user['password'])) {
                $login_success = true;
                $user_data = $user;
                $login_source = 'users';
            }
        }

        // 2. If not found in `users`, try `company_admins` table
        if (!$login_success) {
            $sql = "SELECT id, name, email, password, company_id FROM company_admins WHERE email = ?";
            $stmt = mysqli_prepare($conn_local, $sql);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "s", $username);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $company_admin = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);

                if ($company_admin) {
                    // Check if password matches (handling both hashed and plain for migration if needed)
                    if (password_verify($password, $company_admin['password']) || $password === $company_admin['password']) {
                        $login_success = true;
                        $user_data = $company_admin;
                        $user_data['role'] = 'company';
                        $login_source = 'company_admins';
                    }
                }
            }
        }

        if ($login_success) {
            // Reset rate limiting on success
            unset($_SESSION['login_attempts']);
            unset($_SESSION['last_attempt_time']);

            session_regenerate_id(true);
            $_SESSION['user_id'] = $user_data['id'];
            $_SESSION['username'] = $user_data['username'] ?? $user_data['email'];
            $_SESSION['name'] = $user_data['name'];
            $_SESSION['role'] = $user_data['role'];
            $_SESSION['login_source'] = $login_source;

            if ($user_data['role'] === 'company') {
                $_SESSION['company_id'] = $user_data['company_id'];
                // For backward compatibility with some dashboards
                $_SESSION['admin_id'] = $user_data['id'];
                $_SESSION['admin_name'] = $user_data['name'];
            }

            // Role-based redirection
            switch ($user_data['role']) {
                case 'admin':
                    header('Location: admin/dashboard.php');
                    break;
                case 'company':
                    header('Location: company/dashboard.php');
                    break;
                case 'driver':
                    header('Location: driver.php');
                    break;
                default:
                    header('Location: index.php');
            }
            exit;
        } else {
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
            $_SESSION['last_attempt_time'] = time();
            $error_message = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
        }
    } elseif (!$conn_local) {
         $error_message = 'فشل الاتصال بقاعدة البيانات. يرجى المحاولة لاحقاً.';
    }
}

// ── Page settings for header ──
$page_title = 'تسجيل الدخول | سوق';
$show_search = false;
$body_class = 'login-page-background';
$page_css = ['/NDIA/public/css/pages/auth.css'];
$current_url_params = [];

$page_custom_css = "
    .forgot-password-link {
        text-align: right;
        margin-bottom: var(--spacing-lg);
        margin-top: -var(--spacing-md);
    }
    .forgot-password-link a {
        font-size: var(--font-size-sm);
        color: var(--primary-color);
        text-decoration: none;
        transition: var(--transition);
    }
    .forgot-password-link a:hover {
        text-decoration: underline;
        color: var(--secondary-color);
    }
    .alert {
        padding: 1rem;
        border-radius: var(--border-radius-sm);
        margin-bottom: var(--spacing-lg);
        font-size: var(--font-size-sm);
    }
    .alert-danger {
        background-color: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
    .alert-success {
        background-color: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }
";

$seo = [
    'title'       => $page_title,
    'description' => 'سجل دخولك إلى متجر سوق NDIA الإلكتروني. تسوق منتجات شركات ومصانع دمياط الجديدة بسهولة وأمان.',
    'keywords'    => 'تسجيل دخول, سوق NDIA, متجر دمياط الجديدة',
    'noindex'     => true,
    'breadcrumbs' => [
        ['name' => 'الرئيسية', 'url' => '/NDIA'],
        ['name' => 'تسجيل الدخول', 'url' => ''],
    ],
];

include __DIR__ . '/views/partials/header.php';
?>

    <!-- Main Login Content -->
    <main class="main-content auth-page-wrapper" id="main-content">
        <div class="login-container">
            <h2>تسجيل الدخول</h2>

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>

            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <form class="login-form" id="loginForm" method="POST" action="login.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <div class="form-floating">
                    <input type="text" id="username" name="username" placeholder="اسم المستخدم أو البريد الإلكتروني" required autocomplete="username"
                           value="<?php echo htmlspecialchars($username); ?>"
                           class="<?php echo isset($errors['username']) ? 'is-invalid' : ''; ?>" aria-describedby="usernameError">
                    <label for="username">اسم المستخدم أو البريد الإلكتروني</label>
                    <div class="invalid-feedback" id="usernameError"><?php echo $errors['username'] ?? ''; ?></div>
                </div>

                <div class="form-floating">
                    <input type="password" id="password" name="password" placeholder="كلمة المرور" required autocomplete="current-password"
                           class="<?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" aria-describedby="passwordError">
                    <label for="password">كلمة المرور</label>
                     <div class="invalid-feedback" id="passwordError"><?php echo $errors['password'] ?? ''; ?></div>
                </div>

                <div class="forgot-password-link">
                    <a href="forgot_password.php">نسيت كلمة المرور؟</a>
                </div>

                <button type="submit" class="button button-primary auth-button" id="loginButton">تسجيل الدخول</button>

                <div class="auth-link">
                    ليس لديك حساب؟ <a href="register.php">إنشاء حساب جديد</a>
                </div>
            </form>
        </div>
    </main>

<?php include __DIR__ . '/views/partials/footer.php'; ?>