<?php
session_start();
require_once 'conn.php'; // Include DB connection

// --- Authentication & Authorization ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    $_SESSION['error_message'] = 'يرجى تسجيل الدخول للمتابعة إلى الدفع.';
    header('Location: login.php');
    exit;
}

// --- Check if Cart is Empty ---
if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['error_message'] = 'عربة التسوق فارغة. لا يمكن المتابعة.';
    header('Location: cart.php'); // Redirect back to cart
    exit;
}

// --- Variables ---
$customer_id = $_SESSION['user_id'];
$cart_items = $_SESSION['cart'];
$order_created = false;
$new_order_id = null;
$generated_tracking_code = null; // Variable to hold the generated code
$error_message = null;
$total_amount = 0.00;

// Calculate total amount from cart
foreach ($cart_items as $item) {
    if (isset($item['price']) && isset($item['quantity'])) {
        $total_amount += (float)$item['price'] * (int)$item['quantity'];
    } else {
        error_log("Cart item missing price or quantity for customer ID: $customer_id");
        $error_message = "خطأ في بيانات السلة. يرجى المحاولة مرة أخرى.";
        break;
    }
}

// --- Helper function to generate random string ---
function generateRandomString($length = 4) {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        try {
             $randomString .= $characters[random_int(0, $charactersLength - 1)];
        } catch (Exception $e) {
            // Fallback for environments where random_int might fail (less secure)
             $randomString .= $characters[mt_rand(0, $charactersLength - 1)];
        }
    }
    return $randomString;
}

// --- Process Order (Only if no cart errors) ---
if ($error_message === null) {
    mysqli_begin_transaction($conn); // Start Transaction

    try {
        // 1. Insert into 'orders' table (status 'pending')
        //    Ensure you are using the 'orders' table as previously recommended for multi-item orders.
        $sql_order = "INSERT INTO orders (customer_id, total_amount, status) VALUES (?, ?, 'pending')";
        $stmt_order = mysqli_prepare($conn, $sql_order);
        if (!$stmt_order) throw new Exception("فشل تحضير بيان الطلب: " . mysqli_error($conn));
        mysqli_stmt_bind_param($stmt_order, "id", $customer_id, $total_amount);
        if (!mysqli_stmt_execute($stmt_order)) throw new Exception("فشل تنفيذ بيان الطلب: " . mysqli_stmt_error($stmt_order));
        $new_order_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt_order);
        if (!$new_order_id) throw new Exception("فشل في الحصول على معرف الطلب الجديد.");

        // 2. Generate Tracking Code
        $attempts = 0;
        do {
            $random_part = generateRandomString(4);
            $generated_tracking_code = "ORD" . $new_order_id . "-" . $random_part;
            // Check if code already exists (highly unlikely, but good practice)
            $check_sql = "SELECT order_id FROM orders WHERE tracking_code = ?";
            $stmt_check = mysqli_prepare($conn, $check_sql);
            mysqli_stmt_bind_param($stmt_check, "s", $generated_tracking_code);
            mysqli_stmt_execute($stmt_check);
            mysqli_stmt_store_result($stmt_check);
            $code_exists = mysqli_stmt_num_rows($stmt_check) > 0;
            mysqli_stmt_close($stmt_check);
            $attempts++;
        } while ($code_exists && $attempts < 5); // Try a few times

        if ($code_exists) {
            // Extremely rare case, but handle it
            throw new Exception("فشل في إنشاء رمز تتبع فريد. يرجى المحاولة مرة أخرى.");
        }

        // 3. Update the order with the tracking code
        //    *** Make sure you have added `tracking_code VARCHAR(20) NULL UNIQUE` to your `orders` table ***
        $sql_update_track = "UPDATE orders SET tracking_code = ? WHERE order_id = ?";
        $stmt_update_track = mysqli_prepare($conn, $sql_update_track);
        if (!$stmt_update_track) throw new Exception("فشل تحضير بيان كود التتبع: " . mysqli_error($conn));
        mysqli_stmt_bind_param($stmt_update_track, "si", $generated_tracking_code, $new_order_id);
        if (!mysqli_stmt_execute($stmt_update_track)) throw new Exception("فشل تحديث كود التتبع: " . mysqli_stmt_error($stmt_update_track));
        mysqli_stmt_close($stmt_update_track);

        // 4. Insert into 'order_items' table
        //    *** Make sure you have the 'order_items' table ***
        $sql_items = "INSERT INTO order_items (order_id, product_id, quantity, price_at_order) VALUES (?, ?, ?, ?)";
        $stmt_items = mysqli_prepare($conn, $sql_items);
        if (!$stmt_items) throw new Exception("فشل تحضير بيان عناصر الطلب: " . mysqli_error($conn));
        foreach ($cart_items as $product_id => $item) {
            $qty = (int)$item['quantity'];
            $price = (float)$item['price'];
            $int_product_id = (int)$product_id;
            mysqli_stmt_bind_param($stmt_items, "iiid", $new_order_id, $int_product_id, $qty, $price);
            if (!mysqli_stmt_execute($stmt_items)) throw new Exception("فشل إضافة عنصر الطلب (منتج ID: {$int_product_id}): " . mysqli_stmt_error($stmt_items));
        }
        mysqli_stmt_close($stmt_items);

        // 5. No automatic driver assignment here. Status remains 'pending'.

        // 6. Commit transaction
        mysqli_commit($conn);
        $order_created = true;

        // 7. Clear the cart from session
        unset($_SESSION['cart']);

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error_message = "حدث خطأ أثناء معالجة طلبك: " . $e->getMessage();
        error_log("Checkout Error for Customer ID $customer_id: " . $e->getMessage());
        $new_order_id = null;
        $generated_tracking_code = null;
        $order_created = false;
    }
}

// Close DB connection
if (isset($conn) && $conn instanceof mysqli) {
    mysqli_close($conn);
}

// Use the generated tracking code for display
$display_tracking_code = $generated_tracking_code;

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تأكيد الطلب - سوق</title>
    <!-- Link your CSS -->
    <!-- <link rel="stylesheet" href="css/style.css"> -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        /* --- Paste the same CSS from the previous checkout.php answer --- */
        :root { --primary-color: #563A9C; --secondary-color: #28a745; --info-color: #17a2b8; --accent-color: #dc3545; --text-color: #2d3748; --text-muted-color: #6b7280; --card-bg: #ffffff; --light-color: #f8fafc; --border-color: #e2e8f0; --border-radius-lg: 12px; --border-radius-sm: 6px; --box-shadow-md: 0 4px 15px rgba(0, 0, 0, 0.1); --font-size-base: 1rem; --font-size-sm: 0.875rem; --font-size-lg: 1.125rem; --font-size-xl: 1.5rem; --spacing-xs: 0.25rem; --spacing-sm: 0.5rem; --spacing-md: 1rem; --spacing-lg: 1.5rem; --spacing-xl: 2rem; --spacing-xxl: 3rem; --spacing-xxxl: 4rem; }
        body { font-family: 'Noto Kufi Arabic', sans-serif; background-color: var(--light-color); color: var(--text-color); margin: 0; padding: 0; line-height: 1.6; font-size: var(--font-size-base); }
        .container { max-width: 600px; margin: 0 auto; padding: 0 var(--spacing-md); }
        header { background: var(--card-bg); box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: var(--spacing-xl); }
        .top-bar { display: flex; justify-content: space-between; align-items: center; max-width: 1100px; margin: 0 auto; padding: 0.75rem var(--spacing-md); }
        .logo { font-size: 1.5rem; font-weight: 700; color: var(--primary-color); text-decoration: none; }
        .left-icons { display: flex; align-items: center; }
        .button { display: inline-flex; align-items: center; justify-content: center; font-weight: 500; line-height: 1.5; color: #fff; text-align: center; vertical-align: middle; cursor: pointer; user-select: none; background-color: var(--primary-color); border: 1px solid var(--primary-color); padding: var(--spacing-sm) var(--spacing-lg); font-size: var(--font-size-sm); border-radius: var(--border-radius-sm); transition: all .15s ease-in-out; text-decoration: none; gap: var(--spacing-sm); }
        .button:hover { opacity: 0.9; }
        .button-outline { color: var(--primary-color); background-color: transparent; border-color: var(--primary-color); }
        .button-outline:hover { background-color: var(--primary-color); color: #fff; }
        .button-secondary { background-color: #6c757d; border-color: #6c757d; color: #fff; }
        .button-secondary:hover { background-color: #5a6268; border-color: #545b62; }
        .button-danger { background-color: var(--accent-color); border-color: var(--accent-color); }
        .button-danger:hover { background-color: #c82333; border-color: #bd2130; }
        .button-tracking { background-color: var(--info-color); border-color: var(--info-color); }
        .button-tracking:hover { background-color: #117a8b; border-color: #10707f; }
        .alert { padding: 0.75rem 1rem; margin-top: 1rem; margin-bottom: 1rem; border: 1px solid transparent; border-radius: var(--border-radius-sm); text-align: center; font-size: var(--font-size-sm);}
        .alert-danger { color: #721c24; background-color: #f8d7da; border-color: #f5c6cb; text-align: right; }
        footer { text-align: center; padding: var(--spacing-lg) 0; font-size: var(--font-size-sm); color: var(--text-muted-color); margin-top: var(--spacing-xxl); }
        .checkout-confirmation { text-align: center; padding: var(--spacing-xl) var(--spacing-lg) var(--spacing-xxl); background-color: var(--card-bg); max-width: 600px; margin: var(--spacing-xl) auto; border-radius: var(--border-radius-lg); box-shadow: var(--box-shadow-md); border: 1px solid var(--border-color); }
        .checkout-confirmation i.fas { font-size: 4.5rem; margin-bottom: var(--spacing-lg); }
        .checkout-confirmation .success-icon { color: var(--secondary-color); }
        .checkout-confirmation .error-icon { color: var(--accent-color); }
        .checkout-confirmation h2 { margin-bottom: var(--spacing-md); font-size: var(--font-size-xl); font-weight: 600; }
        .checkout-confirmation .success-message h2 { color: var(--secondary-color); }
        .checkout-confirmation .error-message h2 { color: var(--accent-color); }
        .checkout-confirmation p { font-size: var(--font-size-base); color: var(--text-muted-color); margin-bottom: var(--spacing-md); line-height: 1.7; }
        #order-details-summary { font-size: var(--font-size-sm); color: var(--text-color); background-color: #e9ecef; padding: var(--spacing-sm) var(--spacing-md); border-radius: var(--border-radius-sm); margin-top: var(--spacing-lg); margin-bottom: var(--spacing-xl); display: inline-block; font-weight: 500; }
         /* Updated ID */
        #tracking-code-display { font-weight: bold; color: var(--primary-color); font-family: monospace; font-size: 1.1em; user-select: all; }
        .checkout-confirmation .button { margin: var(--spacing-sm) var(--spacing-xs); }
        .tracking-code-label { font-weight: bold; }
    </style>
</head>
<body>
    <header>
        <div class="top-bar">
           <div class="container" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                <a href="index.php" class="logo">سوق</a>
                <div class="left-icons">
                    <a href="orders.php" class="button button-outline">طلباتي</a>
                    <?php if(isset($_SESSION['username'])): ?>
                        <span style="margin-left: 1rem; color: var(--text-muted-color); font-size: var(--font-size-sm);">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                        </span>
                    <?php endif; ?>
                </div>
           </div>
        </div>
    </header>

    <main class="container">
        <div class="checkout-confirmation">

            <?php if ($order_created && $display_tracking_code): ?>
                <!-- Success Message -->
                <div class="success-message">
                    <i class="fas fa-check-circle success-icon"></i>
                    <h2>شكراً لك! تم استلام طلبك بنجاح.</h2>
                    <p>سيبقى طلبك قيد الانتظار حتى يتم تعيين سائق. يمكنك استخدام الرمز التالي لتتبع طلبك لاحقًا أو تقديمه للسائق عند الحاجة.</p>
                    <p id="order-details-summary">
                        <span class="tracking-code-label">رمز تتبع الطلب:</span>
                        <strong id="tracking-code-display"><?php echo htmlspecialchars($display_tracking_code); ?></strong>
                        <br><small>(احتفظ بهذا الرمز لتقديمه للسائق)</small>
                    </p>
                    <a href="orders.php" class="button">عرض طلباتي</a>
                    <a href="index.php" class="button button-secondary">العودة للمتجر</a>
                    <!-- Tracking link still uses numeric ID for the page itself -->
                    <a href="delivery-tracking.php?orderId=<?php echo urlencode($new_order_id); ?>" class="button button-tracking">
                        <i class="fas fa-map-marker-alt"></i> تتبع الطلب (عند بدء التوصيل)
                    </a>
                </div>

            <?php else: ?>
                <!-- Error Message -->
                <div class="error-message">
                    <i class="fas fa-times-circle error-icon"></i>
                    <h2>خطأ في تأكيد الطلب</h2>
                    <p>عذراً، لم نتمكن من تأكيد طلبك في الوقت الحالي.</p>
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger" style="font-size: var(--font-size-xs);">
                           تفاصيل الخطأ: <?php echo htmlspecialchars($error_message); ?>
                        </div>
                    <?php endif; ?>
                     <p>يرجى المحاولة مرة أخرى أو الاتصال بالدعم الفني.</p>
                    <a href="cart.php" class="button button-danger">العودة إلى السلة</a>
                    <a href="index.php" class="button button-secondary">العودة للمتجر</a>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <footer class="footer">
        <p>© <?php echo date("Y"); ?> سوق. جميع الحقوق محفوظة.</p>
    </footer>

    <?php
        // Clear cart related localStorage items ONLY on successful order creation using JS
        if ($order_created) {
            echo <<<JS
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    try {
                        localStorage.removeItem('cartCount');
                        localStorage.removeItem('shippingAddress');
                        localStorage.removeItem('paymentMethod');
                        console.log('Checkout related localStorage items cleared.');
                        const headerCartCount = document.getElementById('header-cart-count');
                         if(headerCartCount) headerCartCount.textContent = '0';
                    } catch (e) { console.error("Error clearing localStorage:", e); }
                });
            </script>
            JS;
        }
    ?>

</body>
</html>