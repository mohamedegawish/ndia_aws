<?php
session_start();
require_once 'conn.php'; // Include your database connection

// --- Define Constants (Ensure defined once) ---
if (!defined('PRODUCT_IMG_BASE_PATH')) {
    define('PRODUCT_IMG_BASE_PATH', 'company/uploads/products/');
}
if (!defined('DEFAULT_PRODUCT_IMG')) { // Use same default image constant name
    define('DEFAULT_PRODUCT_IMG', 'images/default-product.jpg');
}

// --- Authentication Check ---
if (!isset($_SESSION['user_id'])) { // Simpler check if role isn't strictly required on this page display
    $_SESSION['error_message'] = 'يرجى تسجيل الدخول لعرض طلباتك.';
    header('Location: login.php');
    exit;
}

// --- DB Connection Function (Consistent) ---
function getDbConnection() {
    static $conn_orders = null; // Unique static variable name
    if ($conn_orders === null || !$conn_orders instanceof mysqli || $conn_orders->ping() === false) {
        global $conn;
        if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
            require_once 'conn.php';
             if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
                 error_log("Database connection failed in getDbConnection (orders.php): " . ($conn->connect_error ?? 'Unknown error'));
                 $conn_orders = null;
                 return null;
             }
        }
         mysqli_set_charset($conn, "utf8mb4");
         $conn_orders = $conn;
    }
    return $conn_orders;
}


$customer_id = $_SESSION['user_id'];
$orders_data = []; // To store processed orders and their items
$error_message = null;
$loading = true; // Assume loading initially
$conn_local = getDbConnection(); // Get connection

if (!$conn_local) {
    $error_message = "فشل الاتصال بقاعدة البيانات.";
    $loading = false;
} else {
    try {
        // --- Fetch Orders and Items for the Logged-in Customer ---
        $sql = "SELECT
                    o.order_id, o.order_date, o.status, o.total_amount, o.tracking_code,
                    oi.item_id, oi.product_id, oi.quantity, oi.price_at_order,
                    p.name AS product_name,
                    COALESCE(prim_img.image_name, any_img.image_name) AS product_image
                FROM orders o
                JOIN order_items oi ON o.order_id = oi.order_id
                LEFT JOIN products p ON oi.product_id = p.id
                LEFT JOIN product_images prim_img ON p.id = prim_img.product_id AND prim_img.is_primary = 1
                LEFT JOIN (
                    SELECT product_id, MIN(image_name) as image_name
                    FROM product_images
                    GROUP BY product_id
                ) any_img ON p.id = any_img.product_id
                WHERE o.customer_id = ?
                ORDER BY o.order_date DESC, o.order_id DESC, oi.item_id ASC";

        $stmt = mysqli_prepare($conn_local, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $customer_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            while ($row = mysqli_fetch_assoc($result)) {
                $order_id = $row['order_id'];

                if (!isset($orders_data[$order_id])) {
                    $orders_data[$order_id] = [
                        'order_id' => $order_id,
                        'order_date' => $row['order_date'],
                        'status' => $row['status'],
                        'total_amount' => $row['total_amount'],
                        'tracking_code' => $row['tracking_code'],
                        'items' => []
                    ];
                }

                if ($row['item_id']) {
                    $image_path = $row['product_image'] ? PRODUCT_IMG_BASE_PATH . $row['product_image'] : DEFAULT_PRODUCT_IMG; // Use consistent default

                    $orders_data[$order_id]['items'][] = [
                        'item_id' => $row['item_id'],
                        'product_id' => $row['product_id'],
                        'product_name' => $row['product_name'] ?? 'منتج غير متوفر',
                        'quantity' => $row['quantity'],
                        'price_at_order' => $row['price_at_order'],
                        'product_image' => htmlspecialchars($image_path) // Escape image path
                    ];
                }
            }
            mysqli_stmt_close($stmt);
            $loading = false;

        } else {
            throw new Exception("فشل تحضير استعلام الطلبات: " . mysqli_error($conn_local));
        }

    } catch (Exception $e) {
        $error_message = "حدث خطأ أثناء تحميل الطلبات: " . htmlspecialchars($e->getMessage());
        error_log("Orders Page Error for Customer ID $customer_id: " . $e->getMessage());
        $loading = false;
    }
    // No explicit close needed normally
}

// Helper function for status display
function getStatusInfo($status) {
     $map = [
         'pending' => ['text' => 'قيد الانتظار', 'class' => 'status-pending'],
         'processing' => ['text' => 'قيد التجهيز', 'class' => 'status-processing'],
         'assigned' => ['text' => 'تم تعيين سائق', 'class' => 'status-assigned'],
         'on_the_way' => ['text' => 'في الطريق للتوصيل', 'class' => 'status-on_the_way'],
         'delivered' => ['text' => 'تم التوصيل', 'class' => 'status-delivered'],
         'failed' => ['text' => 'فشل التوصيل', 'class' => 'status-failed'],
         'cancelled' => ['text' => 'ملغي', 'class' => 'status-cancelled']
     ];
    return $map[$status] ?? ['text' => $status ?? 'غير معروف', 'class' => ''];
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طلباتي - سوق</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        /* --- PASTE ALL CSS FROM PREVIOUS RESPONSIVE FILES (e.g., index.php) HERE --- */
        :root {
            --primary-color: #4A3AFF;
            --secondary-color: #34C759;
            --accent-color: #dc3545; /* Use accent for errors/cancel */
            --info-color: #17a2b8;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --success-color: #28a745;
            --text-color: #1A202C;
            --text-light: #4A5568;
            --text-muted-color: #6b7280;
            --bg-color: #F7FAFC;
            --light-color: #f8fafc;
            --card-bg: #FFFFFF;
            --border-color: #E2E8F0;
            --muted-bg: #e9ecef; /* Light gray for muted messages */
            --muted-text: #a0aec0;
            --muted-border: #cbd5e0;

            --success-bg: #d1e7dd; --success-text: #0f5132; --success-border: #badbcc;
            --info-bg: #cff4fc; --info-text: #055160; --info-border: #b6effb;
            --warning-bg: #fff3cd; --warning-text: #664d03; --warning-border: #ffecb5;
            --danger-bg: #f8d7da; --danger-text: #842029; --danger-border: #f5c2c7;
            --assigned-bg: #cfe2ff; --assigned-text: #052c65; --assigned-border: #b6d4fe; /* Blue for assigned */

            --border-radius-sm: 4px;
            --border-radius: 8px;
            --border-radius-lg: 12px;
            --border-radius-pill: 50rem;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 20px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s ease-in-out;
            --font-sans: 'Noto Kufi Arabic', sans-serif;
            --sidebar-width-desktop: 280px;
            --header-height: 70px;
            --sidebar-width: 280px;
            --font-weight-light: 300;
            --font-weight-normal: 400;
            --font-weight-medium: 500;
            --font-weight-semibold: 600;
            --font-weight-bold: 700;
            --font-size-xs: 0.75rem;
            --font-size-sm: 0.875rem;
            --font-size-base: 1rem;
            --font-size-lg: 1.125rem;
            --font-size-xl: 1.25rem;
            --font-size-xxl: 1.5rem;
            --font-size-xxxl: 2rem;
            --spacing-xs: 0.25rem;
            --spacing-sm: 0.5rem;
            --spacing-md: 1rem;
            --spacing-lg: 1.5rem;
            --spacing-xl: 2rem;
            --spacing-xxl: 3rem;
            --spacing-xxxl: 4rem;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; font-size: 16px; }
        body { font-family: var(--font-sans); background-color: var(--bg-color); color: var(--text-color); line-height: 1.6; display: flex; flex-direction: column; min-height: 100vh; position: relative; overflow-x: hidden; }
        body.body-no-scroll { overflow-y: hidden; }
        img { max-width: 100%; height: auto; display: block; }
        a { color: var(--primary-color); text-decoration: none; transition: var(--transition); }
        a:hover { color: #3a2ddc; }
        button { font-family: inherit; cursor: pointer; border: none; background: none; padding: 0; color: inherit; }
        input, select, textarea { font-family: inherit; font-size: 1rem; }
        .container { width: 100%; max-width: 960px; /* Adjusted max-width for orders page */ margin: 0 auto; padding: 0 1rem; }
        .button { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.6rem 1.2rem; border-radius: var(--border-radius); font-size: 0.9rem; font-weight: var(--font-weight-medium); text-align: center; transition: var(--transition); cursor: pointer; border: 1px solid transparent; white-space: nowrap; }
        .button-sm { padding: var(--spacing-xs) var(--spacing-sm); font-size: var(--font-size-xs); }
        .button-primary { background: var(--primary-color); color: #fff; border-color: var(--primary-color); }
        .button-primary:hover:not(:disabled) { background: #3a2ddc; border-color: #3a2ddc; }
        .button-primary:disabled { background: #a5a0ff; border-color: #a5a0ff; cursor: not-allowed; opacity: 0.7;}
        .button-outline { background: transparent; color: var(--primary-color); border: 1px solid var(--primary-color); }
        .button-outline:hover:not(:disabled) { background: rgba(74, 58, 255, 0.1); }
        .button-outline:disabled { color: #a5a0ff; border-color: #a5a0ff; cursor: not-allowed; opacity: 0.7; }
        .button-secondary { background: var(--secondary-color); color: #fff; border-color: var(--secondary-color); }
        .button-secondary:hover:not(:disabled) { background: #218838; border-color: #218838; }
        .button-info { background: var(--info-color); color: #fff; border-color: var(--info-color); }
        .button-info:hover:not(:disabled) { background: #138496; border-color: #138496; }
        .page-wrapper { display: flex; flex: 1; }
        .main-content { flex: 1; padding: 1.5rem 1rem; min-width: 0; }
        .top-bar { background: var(--card-bg); box-shadow: var(--shadow-sm); padding: 0.5rem 0; position: sticky; top: 0; z-index: 1100; height: var(--header-height); }
        .top-bar .container { display: flex; align-items: center; justify-content: space-between; gap: 1rem; position: relative; width: 100%;}
        .header-left { display: flex; align-items: center; gap: 1rem; }
        .header-center { flex: 1; display: flex; justify-content: center; min-width: 0; }
        .header-right { display: flex; align-items: center; gap: 1rem; }
        .hamburger { display: none; font-size: 1.5rem; color: var(--text-color); padding: 0.5rem; margin-right: -0.5rem; background: none; border: none; }
        .hamburger:hover { color: var(--primary-color); }
        .logo { font-size: 1.75rem; font-weight: 700; color: var(--primary-color); flex-shrink: 0; margin-left: 1rem; text-decoration: none;}
        .nav-menu { display: block; }
        .nav-menu ul { list-style: none; display: flex; gap: 1.5rem; margin: 0; padding: 0; }
        .nav-menu a { color: var(--text-light); font-size: 1rem; font-weight: 500; padding: 0.5rem 0; text-decoration: none;}
        .nav-menu a:hover, .nav-menu a.active-page { color: var(--primary-color); font-weight: var(--font-weight-bold);} /* Style active page link */
        .header-actions { display: flex; align-items: center; gap: 1rem; }
        .action-link { color: var(--text-light); font-size: 1.25rem; position: relative; padding: 0.5rem; text-decoration: none;}
        .action-link:hover { color: var(--primary-color); }
        .sidebar-mobile { position: fixed; top: 0; right: -100%; width: 85%; max-width: 320px; height: 100%; background: var(--card-bg); box-shadow: -2px 0 15px rgba(0, 0, 0, 0.15); z-index: 1200; transition: right 0.4s ease-in-out; padding: 1.5rem 1rem; overflow-y: auto; display: flex; flex-direction: column; }
        .sidebar-mobile.open { right: 0; }
        .sidebar-mobile-header { display: flex; justify-content: space-between; align-items: center; padding-bottom: 1rem; margin-bottom: 1rem; border-bottom: 1px solid var(--border-color); }
        .sidebar-mobile-header .logo { font-size: 1.5rem; margin: 0;}
        .close-sidebar-btn { font-size: 1.75rem; color: var(--text-light); background: none; border: none; padding: 0; }
        .close-sidebar-btn:hover { color: var(--primary-color); }
        .sidebar-mobile-nav { margin-bottom: 1.5rem; }
        .sidebar-mobile-nav ul { list-style: none; padding: 0; margin: 0;}
        .sidebar-mobile-nav li { margin-bottom: 0.5rem; }
        .sidebar-mobile-nav a { display: block; padding: 0.75rem 1rem; font-size: 1rem; font-weight: 500; color: var(--text-color); border-radius: var(--border-radius-sm); text-decoration: none;}
        .sidebar-mobile-nav a:hover, .sidebar-mobile-nav a.active-page { background: rgba(74, 58, 255, 0.1); color: var(--primary-color); } /* Highlight active page */
        .sidebar-mobile-nav a i { margin-left: 0.75rem; width: 20px; text-align: center; }
        .sidebar-mobile-actions { margin-top: auto; padding-top: 1.5rem; display: flex; flex-direction: column; gap: 1rem; }
        .sidebar-mobile-actions .button { width: 100%; }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 1150; opacity: 0; visibility: hidden; transition: opacity 0.4s ease-in-out, visibility 0s 0.4s linear; }
        .sidebar-overlay.show { opacity: 1; visibility: visible; transition: opacity 0.4s ease-in-out; }
        .mini-cart-popup { /* Desktop styles */ position: absolute; top: calc(100% + 10px); left: 0; width: 340px; max-width: calc(100vw - 2rem); background: var(--card-bg); border-radius: var(--border-radius); box-shadow: var(--shadow-lg); z-index: 1150; opacity: 0; visibility: hidden; transform: translateY(15px); transition: opacity 0.3s ease, transform 0.3s ease, visibility 0s 0.3s linear; display: flex; flex-direction: column; max-height: 450px; }
        .mini-cart-popup.show { opacity: 1; visibility: visible; transform: translateY(0); transition: opacity 0.3s ease, transform 0.3s ease; }
        .mini-cart-header { display: flex; justify-content: space-between; align-items: center; padding: 0.75rem 1rem; border-bottom: 1px solid var(--border-color); }
        .mini-cart-header h4 { font-size: 1rem; font-weight: 600; margin: 0; display: flex; align-items: center; gap: 0.5rem;}
        .mini-cart-close { font-size: 1.5rem; color: var(--text-light); line-height: 1; background: none; border: none; padding: 0; }
        .mini-cart-close:hover { color: var(--primary-color); }
        .mini-cart-items { padding: 0.5rem 1rem; max-height: 300px; overflow-y: auto; flex-grow: 1; }
        .mini-cart-empty { text-align: center; color: var(--text-light); padding: 2rem 1rem; }
        .mini-cart-item { display: flex; gap: 1rem; padding: 0.75rem 0; border-bottom: 1px solid var(--border-color); }
        .mini-cart-item:last-child { border-bottom: none; }
        .mini-cart-item img { width: 60px; height: 60px; object-fit: cover; border-radius: var(--border-radius-sm); flex-shrink: 0; }
        .mini-cart-item-details { flex-grow: 1; }
        .mini-cart-item-details h5 { font-size: 0.9rem; font-weight: 500; margin: 0 0 0.25rem 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; text-overflow: ellipsis; }
        .mini-cart-item-details .price { color: var(--secondary-color); font-weight: 600; font-size: 0.9rem; }
        .mini-cart-item-details .quantity { font-size: 0.8rem; color: var(--text-light); display: block; margin-top: 0.25rem; }
        .mini-cart-item-remove { color: #E53E3E; font-size: 1rem; align-self: center; padding: 0.25rem; flex-shrink: 0; background: none; border: none; }
        .mini-cart-item-remove:hover { color: #C53030; }
        .mini-cart-item-remove .fa-spinner { font-size: 0.9em; }
        .mini-cart-footer { padding: 1rem; border-top: 1px solid var(--border-color); background-color: var(--bg-color); border-radius: 0 0 var(--border-radius) var(--border-radius); }
        .mini-cart-subtotal { display: flex; justify-content: space-between; font-weight: 600; margin-bottom: 1rem; font-size: 1rem; }
        .mini-cart-subtotal span:last-child { color: var(--primary-color); }
        .mini-cart-actions { display: flex; gap: 0.75rem; }
        .mini-cart-actions .button { flex: 1; font-size: 0.9rem; padding: 0.6rem 0.5rem; }
        .mini-cart-popup[data-empty="true"] .mini-cart-footer .checkout-btn,
        .mini-cart-popup[data-empty="true"] .mini-cart-footer .view-cart-btn { display: none; }
        .mini-cart-popup:not([data-empty="true"]) .mini-cart-footer .checkout-btn,
        .mini-cart-popup:not([data-empty="true"]) .mini-cart-footer .view-cart-btn { display: flex; }
        .popup { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%) translateY(100px); background: var(--text-color); color: #fff; padding: 0.8rem 1.5rem; border-radius: var(--border-radius); box-shadow: var(--shadow-lg); display: flex; align-items: center; gap: 0.75rem; z-index: 1300; opacity: 0; visibility: hidden; transition: transform 0.4s ease-in-out, opacity 0.4s ease-in-out, visibility 0s 0.4s linear; min-width: 280px; max-width: 90%; text-align: center; }
        .popup.show { opacity: 1; visibility: visible; transform: translateX(-50%) translateY(0); transition: transform 0.4s ease-in-out, opacity 0.4s ease-in-out; }
        .popup.success { background-color: var(--secondary-color); }
        .popup.error { background-color: var(--accent-color); }
        .popup i { font-size: 1.2rem; }
        .popup-message { flex-grow: 1; font-size: 0.9rem; }
        .popup-close { font-size: 1.5rem; color: rgba(255, 255, 255, 0.7); margin-right: -0.5rem; padding: 0.25rem; background: none; border: none; }
        .popup-close:hover { color: #fff; }
        .footer { background: var(--text-color); color: #A0AEC0; text-align: center; padding: 1.5rem 1rem; margin-top: auto; font-size: 0.9rem; }

        /* --- Orders Page Specific Styles --- */
        .orders-container { margin-top: var(--spacing-xl); margin-bottom: var(--spacing-xl); }
        .orders-container h2 { text-align: center; margin-bottom: var(--spacing-xl); font-weight: var(--font-weight-bold); color: var(--dark-color); }
        .orders-container h2 i { margin-left: var(--spacing-sm); color: var(--primary-color); }
        .order-card { background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--border-radius-lg); margin-bottom: var(--spacing-lg); box-shadow: var(--shadow-sm); transition: box-shadow 0.2s ease; overflow: hidden; }
        .order-card:hover { box-shadow: var(--shadow); }
        .order-header { background-color: #f8f9fa; padding: var(--spacing-sm) var(--spacing-md); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: var(--spacing-sm) var(--spacing-lg); font-size: var(--font-size-sm); }
        .order-header span { color: var(--text-muted-color); }
        .order-header strong { color: var(--text-color); font-weight: var(--font-weight-medium); margin-right: var(--spacing-xs); }
        .order-header .order-id { font-weight: var(--font-weight-bold); color: var(--primary-color); font-family: monospace;}
        .order-header .tracking-code { font-weight: var(--font-weight-medium); color: #007bff; font-family: monospace;}
        .order-header .order-status { font-weight: bold; padding: var(--spacing-xs) var(--spacing-sm); border-radius: var(--border-radius-pill); font-size: var(--font-size-xs); text-transform: capitalize; min-width: 100px; text-align: center; border: 1px solid transparent; } /* Added transparent border */
        /* Status Colors */
        .order-status.status-pending { background-color: var(--warning-bg); color: var(--warning-text); border-color: var(--warning-border); }
        .order-status.status-processing { background-color: var(--info-bg); color: var(--info-text); border-color: var(--info-border); }
        .order-status.status-assigned { background-color: var(--assigned-bg); color: var(--assigned-text); border-color: var(--assigned-border); }
        .order-status.status-on_the_way { background-color: var(--info-bg); color: var(--info-text); border-color: var(--info-border); }
        .order-status.status-delivered { background-color: var(--success-bg); color: var(--success-text); border-color: var(--success-border); }
        .order-status.status-cancelled, .order-status.status-failed { background-color: var(--danger-bg); color: var(--danger-text); border-color: var(--danger-border); }
        .order-body { padding: var(--spacing-md); }
        .order-items-list { list-style: none; padding: 0; margin: 0; }
        .order-item { display: flex; align-items: center; gap: var(--spacing-md); padding: var(--spacing-sm) 0; border-bottom: 1px dashed var(--border-color); }
        .order-item:last-child { border-bottom: none; }
        .order-item img { width: 50px; height: 50px; object-fit: contain; border-radius: var(--border-radius-sm); border: 1px solid var(--border-color); flex-shrink: 0; background-color: #fff;}
        .order-item-details { flex-grow: 1; }
        .order-item-details .item-name { display: block; font-weight: var(--font-weight-medium); color: var(--text-color); font-size: var(--font-size-sm); margin-bottom: var(--spacing-xs); }
        .order-item-details .item-meta { font-size: var(--font-size-xs); color: var(--text-muted-color); }
        .order-item-price { font-weight: var(--font-weight-medium); color: var(--primary-color); font-size: var(--font-size-sm); text-align: left; min-width: 80px; white-space: nowrap; }
        .order-footer { padding: var(--spacing-sm) var(--spacing-md); border-top: 1px solid var(--border-color); text-align: left; background-color: #f8f9fa; }
        .order-footer .button { padding: var(--spacing-xs) var(--spacing-sm); font-size: var(--font-size-xs); }
        .order-footer .button i { margin-left: var(--spacing-xs); }

        /* Status Messages Specific for Orders */
        .status-message { padding: var(--spacing-lg) var(--spacing-md); margin-bottom: var(--spacing-lg); border: 1px solid transparent; border-radius: var(--border-radius); display: flex; align-items: center; justify-content: center; gap: var(--spacing-md); font-size: var(--font-size-base); }
        .status-message i { font-size: 1.3em; flex-shrink: 0; }
        .status-message.info { color: var(--info-text); background-color: var(--info-bg); border-color: var(--info-border); }
        .status-message.error { color: var(--danger-text); background-color: var(--danger-bg); border-color: var(--danger-border); }
        .status-message.muted { color: var(--text-muted-color); background-color: var(--muted-bg); border-color: var(--border-color); flex-direction: column; text-align: center; }
        .status-message.muted i { margin-bottom: var(--spacing-md); }
        .status-message .button { margin-top: var(--spacing-md); }

        /* --- Responsive Design Adjustments --- */
        @media (max-width: 992px) {
            .header-center { display: none; } /* Hide search */
            .nav-menu { display: none; }
            .hamburger { display: block; }
        }
        @media (max-width: 767px) {
             :root { --header-height: 60px; }
             .top-bar .container { flex-wrap: nowrap; justify-content: space-between; }
             .header-left { order: 1; }
             .header-right { order: 2; gap: 0.5rem; }
             .logo { margin-left: 0.5rem; font-size: 1.5rem; }
             .action-link { font-size: 1.1rem; padding: 0.4rem; }
             .header-actions .button { display: none; }
             .header-actions .cart-icon-wrapper { margin-left: 0; }
             .main-content { padding: 1rem 0.75rem; }
             .orders-container h2 { font-size: var(--font-size-xl); }
             .order-header { font-size: var(--font-size-xs); gap: var(--spacing-xs) var(--spacing-sm); }
             .order-header > div { flex-basis: 48%; text-align: right; }
             .order-header .order-status { min-width: 80px; flex-basis: auto; text-align: center; }
             .order-item { gap: var(--spacing-sm); align-items: flex-start; }
             .order-item img { width: 40px; height: 40px; }
             .order-item-details .item-name { font-size: var(--font-size-xs); }
             .order-item-details .item-meta { font-size: 0.75rem; }
             .order-item-price { font-size: var(--font-size-xs); min-width: 60px; }

             /* --- Mini Cart Mobile Centering (Modal Style) --- */
             .mini-cart-popup {
                 position: fixed; top: 50%; left: 50%; width: 90%; max-width: 380px;
                 transform: translate(-50%, -50%) scale(0.9); opacity: 0; visibility: hidden;
                 transition: opacity 0.3s ease, transform 0.3s ease, visibility 0s 0.3s linear;
                 z-index: 1250; max-height: 85vh; display: flex; flex-direction: column;
             }
             .mini-cart-popup.show { opacity: 1; visibility: visible; transform: translate(-50%, -50%) scale(1); transition: opacity 0.3s ease, transform 0.3s ease; }
             .sidebar-overlay { z-index: 1200; }
        }
        @media (max-width: 480px) {
             .popup { width: 95%; left: 2.5%; transform: translateX(0) translateY(100px); }
             .popup.show { transform: translateX(0) translateY(0); }
        }

        /* --- Search Bar Enhancements --- */
        .search-bar {
            display: flex;
            align-items: center;
            max-width: 500px;
            width: 100%;
            margin: 0 auto;
            background: var(--bg-color);
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius-pill);
            overflow: hidden;
            transition: all 0.3s ease;
            position: relative;
        }

        .search-bar:focus-within {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(74, 58, 255, 0.1);
        }

        .search-bar input[type="search"] {
            flex: 1;
            padding: 0.75rem 1.25rem;
            border: none;
            background: transparent;
            font-size: var(--font-size-base);
            color: var(--text-color);
            width: 100%;
            outline: none;
        }

        .search-bar input[type="search"]::placeholder {
            color: var(--text-muted-color);
        }

        .search-bar .search-button {
            background: none;
            border: none;
            padding: 0.75rem 1.25rem;
            color: var(--text-muted-color);
            font-size: var(--font-size-base);
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .search-bar .search-button:hover {
            color: var(--primary-color);
        }

        .search-bar .search-button i {
            font-size: 1.1em;
        }

        /* Search Bar Mobile Adjustments */
        @media (max-width: 992px) {
            .search-bar {
                position: absolute;
                top: 100%;
                left: 1rem;
                right: 1rem;
                max-width: calc(100% - 2rem);
                margin: 0.5rem auto;
                background: var(--card-bg);
                box-shadow: var(--shadow);
                transform: translateY(-10px);
                opacity: 0;
                visibility: hidden;
                z-index: 1000;
            }

            .search-bar.show {
                transform: translateY(0);
                opacity: 1;
                visibility: visible;
            }

            /* Add search toggle button for mobile */
            .mobile-search-toggle {
                display: block;
                background: none;
                border: none;
                padding: 0.5rem;
                color: var(--text-light);
                font-size: 1.25rem;
                cursor: pointer;
            }

            .mobile-search-toggle:hover {
                color: var(--primary-color);
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebar-overlay"></div>

    <!-- Mobile Sidebar -->
    <aside class="sidebar-mobile" id="mobile-sidebar" aria-hidden="true">
         <div class="sidebar-mobile-header">
             <a href="index.php" class="logo">سوق</a>
             <button class="close-sidebar-btn" id="close-sidebar-btn" aria-label="إغلاق القائمة"><i class="fas fa-times"></i></button>
         </div>
         <nav class="sidebar-mobile-nav" aria-label="Mobile Navigation">
              <ul>
                  <li><a href="index.php"><i class="fas fa-home"></i> الرئيسية</a></li>
                  <li><a href="index.php#products-section"><i class="fas fa-box-open"></i> المنتجات</a></li>
                  <li><a href="cart.php"><i class="fas fa-shopping-cart"></i> السلة</a></li>
                  <li><a href="orders.php" class="active-page"><i class="fas fa-receipt"></i> طلباتي</a></li> 
                  <li><a href="chatbot.php"><i class="fas fa-robot"></i> مساعد التسوق</a></li>
                  <li><a href="index.php#contact"><i class="fas fa-envelope"></i> اتصل بنا</a></li>
                  <hr style="border: none; border-top: 1px solid var(--border-color); margin: 1rem 0;">
                   <?php if (isset($_SESSION['user_id'])): ?>
                     <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
                 <?php else: ?>
                     <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> تسجيل الدخول</a></li>
                     <li><a href="register.php"><i class="fas fa-user-plus"></i> إنشاء حساب</a></li>
                 <?php endif; ?>
             </ul>
         </nav>
         <!-- <div class="mobile-sidebar-actions"> ... </div> -->
    </aside>

    <header class="top-bar">
         <div class="container">
             <div class="header-left">
                 <button class="hamburger" id="hamburger-btn" aria-label="فتح القائمة" aria-expanded="false" aria-controls="mobile-sidebar">
                     <i class="fas fa-bars"></i>
                 </button>
                 <a href="index.php" class="logo">سوق</a>
             </div>
             <div class="header-center">
                  <form class="search-bar" method="GET" action="index.php#products-section" role="search">
                    <input type="search" name="search" placeholder="ابحث عن المنتجات..." aria-label="Search Products">
                    <button class="button search-button" type="submit" aria-label="Submit Search"><i class="fas fa-search"></i></button>
                </form>
             </div>
            <div class="header-right">
                 <nav class="nav-menu" aria-label="Main Navigation">
                     <ul>
                         <li><a href="index.php">الرئيسية</a></li>
                         <li><a href="index.php#products-section">المنتجات</a></li>
                         <li><a href="orders.php" class="active-page" aria-current="page">طلباتي</a></li> 
                         <li><a href="chatbot.php">مساعد التسوق</a></li>
                         <li><a href="index.php#contact">اتصل بنا</a></li>
                     </ul>
                 </nav>
                 <div class="header-actions">
                     <?php if (isset($_SESSION['user_id'])): ?>
                        <span style="color: var(--text-light); margin-left: 1rem; font-size: var(--font-size-sm);">
                           <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['name'] ?? $_SESSION['username']); ?>
                        </span>
                        <a href="logout.php" class="button button-outline button-sm">خروج</a>
                     <?php else: ?>
                         <a href="login.php" class="button button-primary">دخول</a>
                         <a href="register.php" class="button button-outline">حساب جديد</a>
                     <?php endif; ?>
                 </div>
            </div>
        </div>
    </header>

    <main class="container orders-container">
        <h2><i class="fas fa-receipt"></i> سجل طلباتي</h2>

        <div id="orders-list">
            <?php if ($loading): ?>
                <div id="loading-orders" class="status-message info">
                    <i class="fas fa-spinner fa-spin"></i> جاري تحميل طلباتك...
                </div>
            <?php elseif ($error_message): ?>
                <div id="error-orders" class="status-message error">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error_message); ?>
                    <button onclick="location.reload()" class="button button-secondary button-sm" style="margin-top: var(--spacing-sm);">إعادة المحاولة</button>
                </div>
            <?php elseif (empty($orders_data)): ?>
                <div id="no-orders" class="status-message muted">
                    <i class="fas fa-box-open fa-3x"></i>
                    <p style="margin-top: var(--spacing-md);">لا توجد لديك أي طلبات سابقة.</p>
                    <a href="index.php#products-section" class="button button-secondary" style="margin-top: var(--spacing-md);">ابدأ التسوق الآن</a>
                </div>
            <?php else: ?>
                <?php foreach ($orders_data as $order_id => $order):
                    $status_info = getStatusInfo($order['status']);
                    try {
                         $order_date_obj = new DateTime($order['order_date']);
                         $order_date_formatted = $order_date_obj->format('Y-m-d H:i');
                    } catch (Exception $e) { $order_date_formatted = $order['order_date']; }
                    $can_track = in_array($order['status'], ['assigned', 'on_the_way']);
                ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div><span>رقم الطلب:</span> <strong class="order-id"><?php echo "ORD" . htmlspecialchars($order['order_id']); ?></strong></div>
                             <?php if (!empty($order['tracking_code'])): ?>
                                <div><span>رمز التتبع:</span> <strong class="tracking-code"><?php echo htmlspecialchars($order['tracking_code']); ?></strong></div>
                             <?php endif; ?>
                            <div><span>التاريخ:</span> <strong><?php echo htmlspecialchars($order_date_formatted); ?></strong></div>
                            <div><span>الإجمالي:</span> <strong><?php echo number_format((float)$order['total_amount'], 2); ?> ج.م</strong></div> 
                            <div><span class="order-status <?php echo $status_info['class']; ?>"><?php echo htmlspecialchars($status_info['text']); ?></span></div>
                        </div>
                        <div class="order-body">
                            <?php if (!empty($order['items'])): ?>
                                <ul class="order-items-list">
                                    <?php foreach ($order['items'] as $item):
                                         $item_total = (float)$item['price_at_order'] * (int)$item['quantity'];
                                    ?>
                                    <li class="order-item">
                                        <img src="<?php echo $item['product_image']; ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>" loading="lazy" onerror="this.onerror=null; this.src='<?php echo DEFAULT_PRODUCT_IMG; ?>';">
                                        <div class="order-item-details">
                                            <span class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></span>
                                            <span class="item-meta">الكمية: <?php echo (int)$item['quantity']; ?> × <?php echo number_format((float)$item['price_at_order'], 2); ?> ج.م</span> 
                                        </div>
                                        <div class="order-item-price"><?php echo number_format($item_total, 2); ?> ج.م</div> 
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p style="text-align: center; color: var(--text-muted-color);">لا توجد عناصر لعرضها لهذا الطلب.</p>
                            <?php endif; ?>
                        </div>
                         <div class="order-footer">
                            <?php if ($can_track && !empty($order['order_id'])): // Check order_id exists ?>
                                <a href="delivery-tracking.php?orderId=<?php echo urlencode($order['order_id']); ?>" class="button button-info button-sm">
                                    <i class="fas fa-map-marker-alt"></i> تتبع الطلب
                                </a>
                            <?php endif; ?>
                         </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <footer class="footer">
        <p>© <?php echo date("Y"); ?> سوق. جميع الحقوق محفوظة.</p>
    </footer>

     <div class="popup" id="notificationPopup" role="alert" aria-live="polite">
         <span id="popup-icon"></span>
        <span class="popup-message" id="popup-message">رسالة!</span>
        <button class="popup-close" aria-label="إغلاق الإشعار" type="button"><i class="fas fa-times"></i></button>
    </div>

     <script>
         document.addEventListener('DOMContentLoaded', function() {
            // --- Reusable Elements & Functions (Shared Components) ---
            const headerCartCountElement = document.getElementById('header-cart-count');
            // MiniCart elements
            const cartIconLink = document.getElementById('cart-icon-link');
            const cartIconWrapper = cartIconLink?.parentElement;
            const miniCartPopup = document.getElementById('miniCartPopup');
            const miniCartCloseButton = miniCartPopup?.querySelector('.mini-cart-close');
            // Sidebar elements
            const hamburgerBtn = document.getElementById('hamburger-btn');
            const mobileSidebar = document.getElementById('mobile-sidebar');
            const closeSidebarBtn = document.getElementById('close-sidebar-btn');
            const sidebarOverlay = document.getElementById('sidebar-overlay');
            const body = document.body;

            // --- Helper Functions (Shared) ---
            const isMobileView = () => window.innerWidth <= 767;
            const toggleMiniCart = (show) => { if (!miniCartPopup) return; const shouldShow = show === undefined ? !miniCartPopup.classList.contains('show') : show; if (shouldShow) { miniCartPopup.classList.add('show'); if (isMobileView() && sidebarOverlay) { sidebarOverlay.classList.add('show'); if (!mobileSidebar?.classList.contains('open')) { body.classList.add('body-no-scroll'); } } } else { miniCartPopup.classList.remove('show'); if (sidebarOverlay && !mobileSidebar?.classList.contains('open')) { sidebarOverlay.classList.remove('show'); body.classList.remove('body-no-scroll'); } } };
            const toggleMobileSidebar = (show) => { if (!mobileSidebar || !sidebarOverlay || !hamburgerBtn) return; const isOpen = mobileSidebar.classList.contains('open'); let newState; if (show === true) newState = true; else if (show === false) newState = false; else newState = !isOpen; if (newState) { mobileSidebar.classList.add('open'); sidebarOverlay.classList.add('show'); mobileSidebar.setAttribute('aria-hidden', 'false'); hamburgerBtn.setAttribute('aria-expanded', 'true'); body.classList.add('body-no-scroll'); } else { mobileSidebar.classList.remove('open'); if (sidebarOverlay && !(isMobileView() && miniCartPopup?.classList.contains('show'))) { sidebarOverlay.classList.remove('show'); body.classList.remove('body-no-scroll'); } mobileSidebar.setAttribute('aria-hidden', 'true'); hamburgerBtn.setAttribute('aria-expanded', 'false'); } };

            // --- API Call Function (Get Cart Count for Header) ---
            // This function fetches data *from cart.php* because that's where the AJAX logic is
             async function getCartCount() {
                 const url = `cart.php?ajax=cart&action=get`; // Point to cart.php for AJAX
                 const options = { method: 'GET', headers: { 'Accept': 'application/json' } };
                 try {
                     const response = await fetch(url, options);
                     const data = await response.json();
                     if (data.success) {
                         return data.total_count || 0;
                     }
                 } catch (error) {
                     console.error("Error fetching header cart count:", error);
                 }
                 return 0; // Default to 0 on error
             }

             // --- Update Header Cart Count ---
             async function updateHeaderCart() {
                 const count = await getCartCount();
                 if (headerCartCountElement) {
                     headerCartCountElement.textContent = count;
                     headerCartCountElement.style.display = count > 0 ? 'inline-block' : 'none';
                 }
             }
            updateHeaderCart(); // Load count on page load

            // --- Event Listeners (Shared Components) ---
            hamburgerBtn?.addEventListener('click', () => toggleMobileSidebar());
            closeSidebarBtn?.addEventListener('click', () => toggleMobileSidebar(false));
            sidebarOverlay?.addEventListener('click', () => {
                if (mobileSidebar?.classList.contains('open')) toggleMobileSidebar(false);
                 // Close mini-cart modal if it's open on mobile overlay click
                 if (isMobileView() && miniCartPopup?.classList.contains('show')) toggleMiniCart(false);
            });
            const sidebarLinks = mobileSidebar?.querySelectorAll('.sidebar-mobile-nav a');
            sidebarLinks?.forEach(link => { link.addEventListener('click', () => { setTimeout(() => toggleMobileSidebar(false), 200); }); });

            // Optional: MiniCart toggle (though less relevant on orders page)
             cartIconLink?.addEventListener('click', (e) => {
                  // If user clicks cart icon on orders page, maybe toggle mini-cart?
                  // Or just let it link to cart.php (default behavior if not prevented)
                  if(!e.target.classList.contains('active-page')){ // Only toggle if not on the cart page itself
                       e.preventDefault();
                       toggleMiniCart();
                  }
             });
             miniCartCloseButton?.addEventListener('click', () => toggleMiniCart(false));
             document.addEventListener('click', (e) => { if (miniCartPopup?.classList.contains('show')) { if (!miniCartPopup.contains(e.target) && !cartIconWrapper?.contains(e.target)) { if (!isMobileView()) { toggleMiniCart(false); } } } });

            // Image error handling
            document.addEventListener('error', (e) => { if (e.target.tagName === 'IMG' && e.target.src !== '<?php echo DEFAULT_PRODUCT_IMG; ?>') { console.warn(`Failed to load image: ${e.target.src}. Replacing with default.`); e.target.onerror = null; e.target.src = '<?php echo DEFAULT_PRODUCT_IMG; ?>'; } }, true);

         });
     </script>

</body>
</html>