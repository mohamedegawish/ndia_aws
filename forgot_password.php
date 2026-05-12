<?php
session_start();
$page_title = 'استعادة كلمة المرور | سوق';
include __DIR__ . '/views/partials/header.php';
?>

<main class="main-content auth-page-wrapper" id="main-content">
    <div class="login-container">
        <h2>استعادة كلمة المرور</h2>
        <p class="text-center">يرجى إدخال بريدك الإلكتروني المسجل وسنقوم بإرسال رابط لإعادة تعيين كلمة المرور.</p>
        
        <form class="login-form" method="POST" action="">
            <div class="form-floating">
                <input type="email" id="email" name="email" placeholder="البريد الإلكتروني" required>
                <label for="email">البريد الإلكتروني</label>
            </div>
            
            <button type="submit" class="button button-primary auth-button">إرسال رابط الاستعادة</button>
            
            <div class="auth-link">
                تذكرت كلمة المرور؟ <a href="login.php">تسجيل الدخول</a>
            </div>
        </form>
    </div>
</main>

<?php include __DIR__ . '/views/partials/footer.php'; ?>
