<?php
require_once('conn.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Hash the password
    $userType = $_POST['userType'];
    $storeName = isset($_POST['storeName']) ? $_POST['storeName'] : null;

    // Insert into users table
    $stmt = $conn->prepare("INSERT INTO users (email, password, role) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $email, $password, $userType);
    
    if ($stmt->execute()) {
        $user_id = $stmt->insert_id;
        
        // If vendor or supplier, insert into respective table
        if ($userType == 'vendor') {
            $stmt = $conn->prepare("INSERT INTO vendors (user_id, store_name) VALUES (?, ?)");
            $stmt->bind_param("is", $user_id, $storeName);
            $stmt->execute();
        } elseif ($userType == 'supplier') {
            $stmt = $conn->prepare("INSERT INTO suppliers (user_id, company_name) VALUES (?, ?)");
            $stmt->bind_param("is", $user_id, $storeName);
            $stmt->execute();
        }
        
        // Enhanced success message
        $roleName = ($userType == 'customer') ? 'عميل' : ($userType == 'vendor' ? 'بائع' : 'مورد');
        $welcomeMessage = "مرحباً بك! تم إنشاء حسابك بنجاح كـ$roleName.";
        $redirectScript = "setTimeout(function(){ window.location.href = 'dashboard.php'; }, 3000);";
        
        echo "<script>showPopup('$welcomeMessage', false); $redirectScript</script>";
echo "<script>document.getElementById('signupButton').disabled = false;</script>";
echo "<script>document.getElementById('signupForm').reset();</script>";
// Call the JavaScript function to toggle vendor/supplier fields
echo "<script>toggleVendorSupplierFields();</script>";
        // Redirect to login or dashboard (replace with actual URLs)
        // window.location.href = 'login.html';
    }
}
?>
<!DOCTYPE html>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب | سوق</title>
    <style>
        body {
            font-family: 'Noto Kufi Arabic', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            color: #333;
            direction: rtl;
            line-height: 1.6;
            min-height: 100vh;
        }

        /* Header Styles */
        header {
            background: linear-gradient(to bottom, #ffffff 80%, rgba(255, 255, 255, 0.9));
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1280px;
            margin: 0 auto;
            padding: 15px 20px;
        }

        .logo {
            font-size: 2rem;
            font-weight: 700;
            color: #007bff;
            letter-spacing: 1px;
            transition: color 0.3s ease;
        }

        .logo:hover {
            color: #0056b3;
        }

        .nav-menu {
            display: flex;
            align-items: center;
        }

        .nav-menu ul {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            gap: 30px;
        }

        .nav-menu ul li a {
            text-decoration: none;
            color: #333;
            font-size: 1.05rem;
            font-weight: 500;
            padding: 8px 12px;
            border-radius: 6px;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .nav-menu ul li a:hover {
            background-color: #f1f3f5;
            color: #007bff;
        }

        .menu-toggle {
            display: none;
            font-size: 1.8rem;
            color: #333;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .menu-toggle:hover {
            color: #007bff;
        }

        /* Signup Container */
        .signup-container {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
            padding: 50px 40px;
            width: 100%;
            max-width: 480px;
            text-align: center;
            margin: 80px auto 20px;
            position: relative;
            animation: fadeIn 0.5s ease;
        }

        .signup-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(to right, #007bff, #00c4b4);
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .signup-container h2 {
            font-size: 2.2rem;
            color: #222;
            margin-bottom: 30px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .signup-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            text-align: right;
        }

        .form-group label {
            font-size: 1rem;
            color: #444;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .form-group input {
            padding: 14px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            background: #f9fbfd;
            transition: border-color 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease;
            text-align: right;
        }

        .form-group input:focus {
            border-color: #007bff;
            box-shadow: 0 0 10px rgba(0, 123, 255, 0.25);
            background: #ffffff;
            outline: none;
        }

        .user-type-group {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .user-type-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
            color: #333;
            cursor: pointer;
            padding: 8px 16px;
            border-radius: 20px;
            background: #f1f3f5;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .user-type-group input[type="radio"] {
            accent-color: #007bff;
        }

        .user-type-group label:hover,
        .user-type-group input[type="radio"]:checked + span {
            background: #e7f0ff;
            color: #007bff;
        }

        .signup-button {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            border: none;
            padding: 16px;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.3s ease;
        }

        .signup-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0, 123, 255, 0.3);
        }

        .signup-button:disabled {
            background: #cccccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .error-message {
            color: #dc3545;
            font-size: 0.9rem;
            margin-top: 12px;
            display: none;
            animation: shake 0.3s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .login-link {
            margin-top: 20px;
            font-size: 0.95rem;
            color: #555;
        }

        .login-link a {
            color: #007bff;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .login-link a:hover {
            color: #0056b3;
            text-decoration: underline;
        }

        /* Popup Notification */
        .popup {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
            display: none;
            align-items: center;
            gap: 12px;
            font-size: 1rem;
            z-index: 2000;
            animation: slideIn 0.4s ease forwards;
        }

        .popup.error {
            background: linear-gradient(135deg, #dc3545, #a71d2a);
        }

        .popup.show {
            display: flex;
        }

        .popup i {
            font-size: 1.3rem;
        }

        .popup-close {
            cursor: pointer;
            font-size: 1.1rem;
            margin-left: 12px;
            color: #f0f0f0;
            transition: color 0.3s ease;
        }

        .popup-close:hover {
            color: #ffffff;
        }

        @keyframes slideIn {
            from {
                transform: translateX(120%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(120%);
                opacity: 0;
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .top-bar {
                flex-wrap: wrap;
                padding: 10px 15px;
            }

            .logo {
                font-size: 1.8rem;
            }

            .nav-menu {
                display: none;
                width: 100%;
            }

            .nav-menu.active {
                display: block;
                margin-top: 10px;
            }

            .nav-menu ul {
                flex-direction: column;
                gap: 15px;
                padding: 10px 0;
                background: #ffffff;
                border-radius: 8px;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            }

            .nav-menu ul li a {
                font-size: 1rem;
                padding: 10px;
                display: block;
            }

            .menu-toggle {
                display: block;
            }

            .signup-container {
                padding: 30px 20px;
                max-width: 90%;
                margin: 70px auto 15px;
            }

            .signup-container h2 {
                font-size: 1.8rem;
                margin-bottom: 20px;
            }

            .signup-form {
                gap: 15px;
            }

            .form-group label {
                font-size: 0.9rem;
                margin-bottom: 6px;
            }

            .form-group input {
                padding: 12px;
                font-size: 0.95rem;
                border-radius: 8px;
            }

            .user-type-group {
                gap: 10px;
                margin-bottom: 15px;
            }

            .user-type-group label {
                font-size: 0.9rem;
                padding: 6px 12px;
            }

            .signup-button {
                padding: 14px;
                font-size: 1rem;
                border-radius: 8px;
            }

            .error-message {
                font-size: 0.85rem;
                margin-top: 10px;
            }

            .login-link {
                font-size: 0.9rem;
                margin-top: 15px;
            }

            .popup {
                bottom: 15px;
                right: 15px;
                padding: 12px 20px;
                font-size: 0.9rem;
                max-width: 80%;
            }

            .popup i {
                font-size: 1.2rem;
            }

            .popup-close {
                font-size: 1rem;
            }
        }

        @media (max-width: 480px) {
            .logo {
                font-size: 1.6rem;
            }

            .menu-toggle {
                font-size: 1.5rem;
            }

            .signup-container {
                padding: 25px 15px;
            }

            .signup-container h2 {
                font-size: 1.6rem;
            }

            .form-group input {
                padding: 10px;
                font-size: 0.9rem;
            }

            .user-type-group label {
                font-size: 0.85rem;
                padding: 5px 10px;
            }

            .signup-button {
                padding: 12px;
                font-size: 0.95rem;
            }

            .error-message {
                font-size: 0.8rem;
            }

            .login-link {
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="top-bar">
            <div class="logo">سوق</div>
            <div class="menu-toggle">
                <i class="fas fa-bars"></i>
            </div>
            <nav class="nav-menu">
                <ul>
                    <li><a href="index.html">الرئيسية</a></li>
                    <li><a href="#categories">التصنيفات</a></li>
                    <li><a href="#offers">العروض</a></li>
                    <li><a href="#contact">اتصل بنا</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="signup-container">
        <h2>إنشاء حساب جديد</h2>
        <form class="signup-form" id="signupForm" method="POST" action="">
            <div class="user-type-group">
                <label>
                    <input type="radio" name="userType" value="customer" checked>
                    <span>عميل</span>
                </label>
                <label>
                    <input type="radio" name="userType" value="vendor">
                    <span>بائع</span>
                </label>
                <label>
                    <input type="radio" name="userType" value="supplier">
                    <span>مورد</span>
                </label>
            </div>
            <div class="form-group">
                <label for="email">البريد الإلكتروني</label>
                <input type="email" id="email" name="email" placeholder="أدخل بريدك الإلكتروني" required>
            </div>
            <div class="form-group vendor-supplier-field" style="display: none;">
                <label for="storeName">اسم المتجر/الشركة</label>
                <input type="text" id="storeName" name="storeName" placeholder="أدخل اسم المتجر أو الشركة">
            </div>
            <div class="form-group">
                <label for="password">كلمة المرور</label>
                <input type="password" id="password" name="password" placeholder="أدخل كلمة المرور (8 أحرف على الأقل)" required>
            </div>
            <div class="form-group">
                <label for="confirmPassword">تأكيد كلمة المرور</label>
                <input type="password" id="confirmPassword" placeholder="أدخل كلمة المرور مرة أخرى" required>
            </div>
            <button type="submit" class="signup-button" id="signupButton">إنشاء الحساب</button>
            <div class="error-message" id="errorMessage"></div>
            <div class="login-link">
                لديك حساب بالفعل؟ <a href="login.php">تسجيل الدخول</a>
            </div>
        </form>
    </div>

    <!-- Popup Notification -->
    <div class="popup" id="signupPopup">
        <i class="fas fa-check-circle"></i>
        <span id="popupMessage"></span>
        <i class="fas fa-times popup-close" onclick="closePopup()"></i>
    </div>

    <script>
        const signupForm = document.getElementById('signupForm');
        const signupButton = document.getElementById('signupButton');
        const errorMessage = document.getElementById('errorMessage');
        const signupPopup = document.getElementById('signupPopup');
        const popupMessage = document.getElementById('popupMessage');
        const userTypeInputs = document.querySelectorAll('input[name="userType"]');
        const vendorSupplierFields = document.querySelectorAll('.vendor-supplier-field');
        const storeNameInput = document.getElementById('storeName');
        const menuToggle = document.querySelector('.menu-toggle');
        const navMenu = document.querySelector('.nav-menu');

        function showPopup(message, isError = false) {
            popupMessage.textContent = message;
            signupPopup.classList.toggle('error', isError);
            signupPopup.classList.add('show');
            setTimeout(() => {
                signupPopup.style.animation = 'slideOut 0.4s ease forwards';
                setTimeout(() => {
                    signupPopup.classList.remove('show');
                    signupPopup.style.animation = 'slideIn 0.4s ease forwards';
                }, 400);
            }, 3500);
        }

        function closePopup() {
            signupPopup.style.animation = 'slideOut 0.4s ease forwards';
            setTimeout(() => {
                signupPopup.classList.remove('show');
                signupPopup.style.animation = 'slideIn 0.4s ease forwards';
            }, 400);
        }

        // Show/hide vendor/supplier fields
        function toggleVendorSupplierFields() {
            const userType = document.querySelector('input[name="userType"]:checked').value;
            vendorSupplierFields.forEach(field => {
                field.style.display = userType === 'customer' ? 'none' : 'block';
            });
        }

        userTypeInputs.forEach(input => {
            input.addEventListener('change', toggleVendorSupplierFields);
        });

        // Toggle mobile menu
        menuToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
        });

        signupForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const userType = document.querySelector('input[name="userType"]:checked').value;
            const storeName = storeNameInput.value;

            // Client-side validation
            if (!email || !password || !confirmPassword || (userType !== 'customer' && !storeName)) {
                errorMessage.textContent = 'يرجى ملء جميع الحقول المطلوبة';
                errorMessage.style.display = 'block';
                return;
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                errorMessage.textContent = 'يرجى إدخال بريد إلكتروني صالح';
                errorMessage.style.display = 'block';
                return;
            }

            if (password.length < 8) {
                errorMessage.textContent = 'كلمة المرور يجب أن تكون 8 أحرف على الأقل';
                errorMessage.style.display = 'block';
                return;
            }

            if (password !== confirmPassword) {
                errorMessage.textContent = 'كلمات المرور غير متطابقة';
                errorMessage.style.display = 'block';
                return;
            }

            if (userType !== 'customer' && storeName.length < 3) {
                errorMessage.textContent = 'اسم المتجر/الشركة يجب أن يكون 3 أحرف على الأقل';
                errorMessage.style.display = 'block';
                return;
            }

            // Simulate signup process
            signupButton.disabled = true;
            errorMessage.style.display = 'none';

            setTimeout(() => {
                // Simulate successful signup
                const roleName = userType === 'customer' ? 'عميل' : userType === 'vendor' ? 'بائع' : 'مورد';
                showPopup(`مرحباً بك! تم إنشاء حسابك بنجاح كـ${roleName}.`);
                signupButton.disabled = false;
                signupForm.reset();
                toggleVendorSupplierFields();
                setTimeout(() => {
                    window.location.href = 'dashboard.php';
                }, 3000);
            }, 1000);
        });
    </script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" integrity="sha512-9usAa10IRO0HhonpyAIVpjrylPvoDwiPUiKdWk5t3PyolY1cOd4DSE0Ga+ri4AuTroPR5aQvXU9xC6qOPnzFeg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;700&display=swap" rel="stylesheet">
</body>
</html>