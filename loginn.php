<?php
// Start session at the very top
session_start();

// Initialize variables
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    // Adjust path to conn.php (assuming it's in C:\xampp\htdocs)
    $conn_file = 'conn.php';
    if (!file_exists($conn_file)) {
        $error = 'خطأ في الاتصال بقاعدة البيانات: ملف الاتصال غير موجود';
    } else {
        include $conn_file;

        if (!isset($conn) || !$conn) {
            $error = 'خطأ في الاتصال بقاعدة البيانات';
        } else {
            $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
            $password = $_POST['password'];

            if (!$email || !$password) {
                $error = 'البريد الإلكتروني وكلمة المرور مطلوبان';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'البريد الإلكتروني غير صالح';
            } else {
                $query = "SELECT * FROM company_admins WHERE email = ?";
                $stmt = mysqli_prepare($conn, $query);
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 's', $email);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);

                    if (mysqli_num_rows($result) === 0) {
                        $error = 'البريد الإلكتروني غير موجود';
                    } else {
                        $admin = mysqli_fetch_assoc($result);
                        if ($password === $admin['password']) {
                            $_SESSION['admin_id'] = $admin['id'];
                            $_SESSION['admin_name'] = $admin['name'];
                            $_SESSION['company_id'] = $admin['company_id'];
                            $success = 'تم تسجيل الدخول بنجاح';
                            header('Refresh: 1; URL=company/dashboard.php');
                        } else {
                            $error = 'كلمة المرور غير صحيحة';
                        }
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $error = 'خطأ في استعلام قاعدة البيانات';
                }
                mysqli_close($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل دخول مسؤول الشركة</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" integrity="sha512-..." crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #563A9C;
            --secondary-color: #28a745;
            --card-bg: #ffffff;
            --text-color: #2d3748;
            --border-radius: 12px;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
            --gradient-bg: linear-gradient(135deg, #f5f7fa 0%, #e4e7eb 100%);
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Noto Kufi Arabic', sans-serif;
            background: var(--gradient-bg);
            min-height: 100vh;
            color: var(--text-color);
            line-height: 1.5;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 1rem;
        }

        .login-container {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 2rem;
            max-width: 400px;
            width: 100%;
            text-align: right;
            position: relative;
            border: 1px solid #e2e8f0;
        }

        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            opacity: 0.8;
        }

        .login-container h1 {
            font-size: clamp(1.5rem, 5vw, 1.8rem);
            color: var(--text-color);
            margin-bottom: 1.5rem;
            font-weight: 600;
            text-align: center;
        }

        .login-form {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .login-form label {
            font-size: clamp(0.9rem, 3vw, 1rem);
            color: var(--text-color);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .login-form input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: clamp(0.9rem, 3vw, 1rem);
            background-color: #f9fafb;
            transition: border-color 0.2s;
        }

        .login-form input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(86, 58, 156, 0.1);
        }

        .login-form button {
            background-color: var(--primary-color);
            color: #fff;
            border: none;
            padding: 0.75rem;
            border-radius: 8px;
            font-size: clamp(0.9rem, 3vw, 1rem);
            cursor: pointer;
            transition: var(--transition);
            margin-top: 0.5rem;
        }

        .login-form button:hover {
            background-color: #7b5bb8;
            transform: translateY(-2px);
        }

        .error-message {
            color: #dc3545;
            font-size: clamp(0.85rem, 3vw, 0.9rem);
            margin-bottom: 1rem;
            text-align: center;
            display: none;
        }

        .error-message.show {
            display: block;
        }

        .popup {
            position: fixed;
            top: 1rem;
            left: 1rem;
            background-color: var(--secondary-color);
            color: #fff;
            padding: clamp(0.5rem, 2vw, 0.75rem) clamp(1rem, 3vw, 1.5rem);
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            box-shadow: var(--shadow);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-20px);
            transition: var(--transition);
            z-index: 1100;
            max-width: 90%;
        }

        .popup.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .popup.error {
            background-color: #dc3545;
        }

        .popup i.fa-check-circle,
        .popup i.fa-exclamation-triangle {
            font-size: clamp(1.2rem, 4vw, 1.4rem);
        }

        .popup .popup-close {
            cursor: pointer;
            font-size: clamp(1rem, 3.5vw, 1.2rem);
            transition: var(--transition);
        }

        .popup .popup-close:hover {
            color: #e2e8f0;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 1.5rem;
            }

            .login-container h1 {
                font-size: clamp(1.2rem, 4vw, 1.5rem);
            }
        }
    </style>
</head>

<body>
    <div class="login-container">
        <h1>تسجيل دخول مسؤول الشركة</h1>
        <p class="error-message <?php echo $error ? 'show' : ''; ?>" id="errorMessage"><?php echo htmlspecialchars($error); ?></p>
        <form class="login-form" method="POST">
            <input type="hidden" name="login" value="1">
            <label for="email">البريد الإلكتروني</label>
            <input type="email" id="email" name="email" required>
            <label for="password">كلمة المرور</label>
            <input type="password" id="password" name="password" required>
            <button type="submit">تسجيل الدخول</button>
        </form>
    </div>

    <div class="popup" id="dashboardPopup">
        <i class="fas fa-check-circle"></i>
        <span id="popupMessage"><?php echo htmlspecialchars($success); ?></span>
        <i class="fas fa-times popup-close" onclick="closePopup()"></i>
    </div>

    <script>
        function showPopup(message, isError = false) {
            const popup = document.getElementById('dashboardPopup');
            popup.querySelector('#popupMessage').textContent = message;
            popup.classList.toggle('error', isError);
            popup.classList.add('show');
            setTimeout(() => popup.classList.remove('show'), 4000);
        }

        function closePopup() {
            document.getElementById('dashboardPopup').classList.remove('show');
        }

        <?php if ($error) { ?>
            showPopup('<?php echo addslashes($error); ?>', true);
        <?php } elseif ($success) { ?>
            showPopup('<?php echo addslashes($success); ?>', false);
        <?php } ?>
    </script>
</body>

</html>