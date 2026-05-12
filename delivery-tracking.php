<?php
session_start(); // Start session to potentially check customer login later if needed
require_once 'conn.php'; // Include DB connection

// --- Define Constants (Ensure defined once) ---
if (!defined('LOGO_BASE_PATH')) define('LOGO_BASE_PATH', 'storage/img/');
if (!defined('PRODUCT_IMG_BASE_PATH')) define('PRODUCT_IMG_BASE_PATH', 'company/uploads/products/');
if (!defined('DEFAULT_PRODUCT_IMG')) define('DEFAULT_PRODUCT_IMG', 'images/default-product.jpg');

// --- DB Connection Function (Consistent) ---
function getDbConnection() {
    static $conn_tracking = null; // Unique static variable name
    if ($conn_tracking === null || !$conn_tracking instanceof mysqli || $conn_tracking->ping() === false) {
        global $conn;
        // If global $conn isn't set or invalid, try including conn.php again
        if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
            require_once 'conn.php'; // Re-include conn.php
             if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
                 error_log("Database connection failed in getDbConnection (tracking.php): " . ($conn->connect_error ?? 'Unknown error'));
                 $conn_tracking = null;
                 return null; // Return null on failure
             }
        }
         mysqli_set_charset($conn, "utf8mb4"); // Set charset on the connection object
         $conn_tracking = $conn; // Assign the valid global connection
    }
    return $conn_tracking;
}

// --- Get Order ID from URL ---
$order_id_from_url = isset($_GET['orderId']) ? filter_var($_GET['orderId'], FILTER_VALIDATE_INT) : null;
$error_message = null;
$initial_order_data = null; // To store data fetched by PHP
$conn_local = getDbConnection(); // Get connection

if (!$conn_local) {
    $error_message = "فشل الاتصال بقاعدة البيانات.";
} elseif (!$order_id_from_url || $order_id_from_url <= 0) {
    $error_message = "رقم الطلب غير صحيح أو مفقود.";
} else {
    // --- Fetch Initial Order Data ---
    // Fetch order details including customer ID, driver name, and potentially destination lat/lng
    $sql = "SELECT
                o.order_id,
                o.status,
                o.tracking_code,
                o.order_date,
                o.customer_id, -- Needed for authorization check
                o.shipping_lat, -- Destination Latitude (ensure this column exists)
                o.shipping_lng, -- Destination Longitude (ensure this column exists)
                o.shipping_street, -- For display
                o.shipping_city,   -- For display
                u_driver.name as driver_name
            FROM orders o
            LEFT JOIN driver_assignments da ON o.order_id = da.order_id
            LEFT JOIN users u_driver ON da.driver_id = u_driver.id
            -- No need to join users table for customer unless displaying customer info
            WHERE o.order_id = ?";

    $stmt = mysqli_prepare($conn_local, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $order_id_from_url);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $initial_order_data = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$initial_order_data) {
            $error_message = "لم يتم العثور على الطلب المحدد.";
        } else {
            // --- Authorization Check (Recommended) ---
            // Ensure the logged-in user (if any) is the owner of this order
            if (isset($_SESSION['user_id']) && $initial_order_data['customer_id'] != $_SESSION['user_id']) {
                 // Optional: Allow admins?
                 // if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
                    $error_message = "ليس لديك صلاحية لعرض هذا الطلب.";
                    $initial_order_data = null; // Clear data if not authorized
                 // }
            }
             // Optional: Force login?
             // elseif (!isset($_SESSION['user_id'])) {
             //     $error_message = "يرجى تسجيل الدخول لعرض تتبع الطلب.";
             //     $initial_order_data = null;
             // }
        }
    } else {
        $error_message = "خطأ في الاستعلام عن بيانات الطلب.";
        error_log("Tracking Page Prepare Error: " . mysqli_error($conn_local));
    }
}

// Prepare data for JavaScript (handle nulls and authorization denial)
$js_initial_order_id = $initial_order_data['order_id'] ?? null;
$js_initial_tracking_code = $initial_order_data['tracking_code'] ?? 'غير متوفر';
$js_initial_status = $initial_order_data['status'] ?? 'error';
$js_initial_driver_name = $initial_order_data['driver_name'] ?? null;
$js_initial_destination_lat = $initial_order_data['shipping_lat'] ?? null; // Use actual column name
$js_initial_destination_lng = $initial_order_data['shipping_lng'] ?? null; // Use actual column name
$js_initial_shipping_address = trim(($initial_order_data['shipping_street'] ?? '') . ', ' . ($initial_order_data['shipping_city'] ?? ''), ', '); // Combine address

// Example placeholder destination if no lat/lng available
if (!$js_initial_destination_lat && !$js_initial_destination_lng) {
    // Using a placeholder in Cairo as an example
    $js_initial_destination_lat = 30.0444;
    $js_initial_destination_lng = 31.2357;
}

// Helper function for status display (copied from orders.php)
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
    return $map[$status] ?? ['text' => $status ?? 'غير معروف', 'class' => 'status-unknown'];
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تتبع طلبك - سوق</title>
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        /* --- PASTE ALL CSS FROM PREVIOUS RESPONSIVE index.php HERE --- */
        /* Includes :root, resets, body, container, buttons, header, sidebar, overlay, footer, popup, mini-cart, etc. */
        :root {
            --primary-color: #4A3AFF;
            --secondary-color: #34C759;
            --accent-color: #dc3545;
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
            --muted-bg: #e9ecef;
            --muted-text: #a0aec0;
            --muted-border: #cbd5e0;
            --success-bg: #d1e7dd; --success-text: #0f5132; --success-border: #badbcc;
            --info-bg: #cff4fc; --info-text: #055160; --info-border: #b6effb;
            --warning-bg: #fff3cd; --warning-text: #664d03; --warning-border: #ffecb5;
            --danger-bg: #f8d7da; --danger-text: #842029; --danger-border: #f5c2c7;
            --assigned-bg: #cfe2ff; --assigned-text: #052c65; --assigned-border: #b6d4fe;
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
        body { font-family: var(--font-sans); background-color: var(--light-color); /* Specific BG for tracking */ color: var(--text-color); line-height: 1.6; display: flex; flex-direction: column; min-height: 100vh; position: relative; overflow-x: hidden; }
        body.body-no-scroll { overflow-y: hidden; }
        img { max-width: 100%; height: auto; display: block; }
        a { color: var(--primary-color); text-decoration: none; transition: var(--transition); }
        a:hover { color: #3a2ddc; }
        button { font-family: inherit; cursor: pointer; border: none; background: none; padding: 0; color: inherit; }
        input, select, textarea { font-family: inherit; font-size: 1rem; }
        .container { width: 100%; max-width: 960px; /* Adjusted width for tracking */ margin: 0 auto; padding: 0 1rem; }
        .button { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.6rem 1.2rem; border-radius: var(--border-radius); font-size: 0.9rem; font-weight: var(--font-weight-medium); text-align: center; transition: var(--transition); cursor: pointer; border: 1px solid transparent; white-space: nowrap; }
        .button-sm { padding: var(--spacing-xs) var(--spacing-sm); font-size: var(--font-size-xs); }
        .button-primary { background: var(--primary-color); color: #fff; border-color: var(--primary-color); }
        .button-primary:hover:not(:disabled) { background: #3a2ddc; border-color: #3a2ddc; }
        .button-primary:disabled { background: #a5a0ff; border-color: #a5a0ff; cursor: not-allowed; opacity: 0.7;}
        .button-outline { background: transparent; color: var(--primary-color); border: 1px solid var(--primary-color); }
        .button-outline:hover:not(:disabled) { background: rgba(74, 58, 255, 0.1); }
        .button-outline:disabled { color: #a5a0ff; border-color: #a5a0ff; cursor: not-allowed; opacity: 0.7; }
        .button-secondary { background: #6c757d; color: #fff; border-color: #6c757d; }
        .button-secondary:hover:not(:disabled) { background: #5a6268; border-color: #545b62; }
        .button-info { background: var(--info-color); color: #fff; border-color: var(--info-color); }
        .button-info:hover:not(:disabled) { background: #138496; border-color: #117a8b; }
        .page-wrapper { display: flex; flex: 1; }
        .main-content { flex: 1; padding: 1.5rem 1rem; min-width: 0; }
        .top-bar { background: var(--card-bg); box-shadow: var(--shadow-sm); padding: 0.5rem 0; position: sticky; top: 0; z-index: 1100; height: var(--header-height); }
        .top-bar .container { display: flex; align-items: center; justify-content: space-between; gap: 1rem; position: relative; width: 100%; max-width: 1100px; /* Match main container max-width */}
        .header-left { display: flex; align-items: center; gap: 1rem; }
        .header-center { flex: 1; display: flex; justify-content: center; min-width: 0; }
        .header-right { display: flex; align-items: center; gap: 1rem; }
        .hamburger { display: none; font-size: 1.5rem; color: var(--text-color); padding: 0.5rem; margin-right: -0.5rem; background: none; border: none; }
        .hamburger:hover { color: var(--primary-color); }
        .logo { font-size: 1.75rem; font-weight: 700; color: var(--primary-color); flex-shrink: 0; margin-left: 1rem; text-decoration: none;}
        .nav-menu { display: block; }
        .nav-menu ul { list-style: none; display: flex; gap: 1.5rem; margin: 0; padding: 0; }
        .nav-menu a { color: var(--text-light); font-size: 1rem; font-weight: 500; padding: 0.5rem 0; text-decoration: none;}
        .nav-menu a:hover, .nav-menu a.active-page { color: var(--primary-color); font-weight: var(--font-weight-bold);}
        .header-actions { display: flex; align-items: center; gap: 1rem; }
        .action-link { color: var(--text-light); font-size: 1.25rem; position: relative; padding: 0.5rem; text-decoration: none;}
        .action-link:hover { color: var(--primary-color); }
        .cart-icon-wrapper { position: relative; }
        .cart-count { position: absolute; top: 0px; left: -8px; background: var(--secondary-color); color: #fff; border-radius: 50%; padding: 2px 6px; font-size: 0.7rem; font-weight: bold; line-height: 1; min-width: 18px; text-align: center; display: inline-block; }
        .cart-count:empty { display: none; }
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
        .sidebar-mobile-nav a:hover, .sidebar-mobile-nav a.active-page { background: rgba(74, 58, 255, 0.1); color: var(--primary-color); }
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
        .status-box { padding: var(--spacing-md); margin-bottom: var(--spacing-lg); border: 1px solid transparent; border-radius: var(--border-radius); display: flex; align-items: center; gap: var(--spacing-md); font-size: 1rem; }
        .status-box i { font-size: 1.2em; width: 1.5em; text-align: center; flex-shrink: 0;}
        .status-box.info { color: var(--info-text); background-color: var(--info-bg); border-color: var(--info-border); }
        .status-box.success { color: var(--success-text); background-color: var(--success-bg); border-color: var(--success-border); }
        .status-box.warning { color: var(--warning-text); background-color: var(--warning-bg); border-color: var(--warning-border); }
        .status-box.error { color: var(--danger-text); background-color: var(--danger-bg); border-color: var(--danger-border); }
        .status-pending, .status-processing, .status-assigned, .status-on_the_way, .status-driver_offline { font-weight: var(--font-weight-bold); }
        .status-pending, .status-processing { color: var(--info-text); }
        .status-assigned { color: var(--assigned-text); }
        .status-on_the_way, .status-delivered { color: var(--success-text); }
        .status-failed, .status-cancelled { color: var(--danger-text); }
        .status-driver_offline { color: var(--warning-text); }
        .status-unknown { color: var(--text-muted-color); } /* Added for unknown status */

        /* Tracking page specific */
        .tracking-container { margin-top: var(--spacing-xl); margin-bottom: var(--spacing-xl); }
        .tracking-container h2 { text-align: center; margin-bottom: var(--spacing-lg); color: var(--primary-color); font-weight: var(--font-weight-bold); font-size: var(--font-size-xl); word-wrap: break-word; }
        .tracking-container h2 i { margin-left: var(--spacing-sm); vertical-align: middle; }
        #display-tracking-code.order-id-highlight { font-weight: bold; color: var(--accent-color); font-size: 1.1em; margin: 0 5px; display: inline-block; background-color: rgba(220, 53, 69, 0.1); padding: 2px 6px; border-radius: var(--border-radius-sm); font-family: monospace; user-select: all; }
        #map-container { margin-top: var(--spacing-lg); margin-bottom: var(--spacing-lg); position: relative; min-height: 400px; }
        #map { height: 500px; width: 100%; border: 1px solid var(--border-color); border-radius: var(--border-radius-lg); box-shadow: var(--shadow); background-color: var(--muted-bg); overflow: hidden; }
        .order-summary-box { background-color: var(--card-bg); padding: var(--spacing-md) var(--spacing-lg); border-radius: var(--border-radius); border: 1px solid var(--border-color); margin-top: var(--spacing-lg); font-size: var(--font-size-sm); box-shadow: var(--shadow-sm); }
        .order-summary-box h4 { margin-top: 0; margin-bottom: var(--spacing-md); font-weight: 600; color: var(--dark-color); border-bottom: 1px solid var(--border-color); padding-bottom: var(--spacing-sm); }
        .order-summary-box p { margin-bottom: var(--spacing-sm); color: var(--text-muted-color); line-height: 1.5; }
        .order-summary-box p strong { color: var(--text-color); font-weight: 500; margin-left: 5px; }
        .back-link { text-align: center; margin-top: var(--spacing-lg); }
        .back-link .button { padding: var(--spacing-sm) var(--spacing-lg); font-weight: 500; }
        .back-link .button i { margin-left: var(--spacing-sm); font-size: 0.9em; }
        .leaflet-popup-content-wrapper { border-radius: var(--border-radius-sm); border: 1px solid var(--border-color); box-shadow: var(--box-shadow-sm); background-color: rgba(255, 255, 255, 0.95); }
        .leaflet-popup-content { font-family: var(--font-sans); font-size: var(--font-size-xs); text-align: right; margin: 8px 12px; line-height: 1.5; min-width: 150px; color: var(--dark-color); }
        .leaflet-popup-tip { background: rgba(255, 255, 255, 0.95); }
        .driver-marker-icon { background-color: var(--primary-color); color: white; border-radius: 50%; text-align: center; line-height: 30px; width: 30px; height: 30px; font-size: 1.2rem; border: 2px solid white; box-shadow: 0 0 5px rgba(0,0,0,0.5); }
        .destination-marker-icon { background-color: var(--secondary-color); color: white; border-radius: 50%; text-align: center; line-height: 30px; width: 30px; height: 30px; font-size: 1.2rem; border: 2px solid white; box-shadow: 0 0 5px rgba(0,0,0,0.5); }

        /* --- Responsive Design Adjustments --- */
        @media (min-width: 768px) {
            .hamburger { display: none; }
            .nav-menu { display: block; }
             .header-center { display: flex; } /* Show search bar container */
            .header-actions .button { display: inline-flex; }
        }
         @media (max-width: 992px) {
             .header-center { justify-content: flex-end; }
        }
        @media (max-width: 767px) {
             :root { --header-height: 60px; }
             .top-bar .container { flex-wrap: nowrap; justify-content: space-between; }
             .header-center { display: none; }
             .nav-menu { display: none; }
             .hamburger { display: block; margin-right: 0; }
             .header-left { order: 1; }
             .header-right { order: 2; gap: 0.5rem; }
             .logo { margin-left: 0.5rem; font-size: 1.5rem; }
             .action-link { font-size: 1.1rem; padding: 0.4rem; }
             .header-actions .button { display: none; }
             .header-actions .cart-icon-wrapper { margin-left: 0; }
             .main-content { padding: 1rem 0.75rem; }
             #map { height: 400px; }
             .tracking-container h2 { font-size: 1.6rem; }
             #status-message { font-size: 0.9rem; }
             .order-summary-box { font-size: var(--font-size-xs); }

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
             #map { height: 350px; }
             .tracking-container h2 { font-size: 1.4rem; line-height: 1.5; }
             #status-message { font-size: 0.85rem; flex-direction: column; gap: var(--spacing-xs); padding: var(--spacing-sm); text-align: center; }
             #status-message i { margin-bottom: var(--spacing-xs); }
             .order-summary-box { padding: var(--spacing-sm) var(--spacing-md); }
             .order-summary-box h4 { margin-bottom: var(--spacing-sm); }
             .order-summary-box p { margin-bottom: var(--spacing-xs); }
             .popup { width: 95%; left: 2.5%; transform: translateX(0) translateY(100px); }
             .popup.show { transform: translateX(0) translateY(0); }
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
         <nav class="sidebar-mobile-nav">
              <ul>
                  <li><a href="index.php"><i class="fas fa-home"></i> الرئيسية</a></li>
                  <li><a href="index.php#products-section"><i class="fas fa-box-open"></i> المنتجات</a></li>
                  <li><a href="cart.php"><i class="fas fa-shopping-cart"></i> السلة</a></li>
                  <li><a href="orders.php"><i class="fas fa-receipt"></i> طلباتي</a></li>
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
               {/* No search needed on tracking page */}
           </div>
           <div class="header-right">
               <nav class="nav-menu" aria-label="Main Navigation">
                   <ul>
                       <li><a href="index.php">الرئيسية</a></li>
                       <li><a href="index.php#products-section">المنتجات</a></li>
                       <li><a href="orders.php">طلباتي</a></li>
                       <li><a href="chatbot.php">مساعد التسوق</a></li>
                   </ul>
               </nav>
               <div class="header-actions">
                   <?php if(isset($_SESSION['user_id'])): ?>
                      <span style="color: var(--text-light); margin-left: 1rem; font-size: var(--font-size-sm);">
                         <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['name'] ?? $_SESSION['username']); ?>
                      </span>
                      <a href="logout.php" class="button button-outline button-sm">خروج</a>
                   <?php else: ?>
                      <a href="login.php" class="button button-primary">دخول</a>
                      <a href="register.php" class="button button-outline">حساب جديد</a>
                   <?php endif; ?>
                   <div class="cart-icon-wrapper">
                       <a href="cart.php" class="action-link cart-icon" id="cart-icon-link" aria-label="Shopping Cart">
                           <i class="fas fa-shopping-cart"></i>
                           <span class="cart-count" id="header-cart-count">0</span>
                       </a>
                       <div class="mini-cart-popup" id="miniCartPopup" data-empty="true">
                            <div class="mini-cart-header">
                               <h4><i class="fas fa-shopping-cart"></i> سلة التسوق</h4>
                               <button class="mini-cart-close" aria-label="إغلاق السلة المصغرة"><i class="fas fa-times"></i></button>
                            </div>
                            <div class="mini-cart-items" id="miniCartItems">
                                <p class="mini-cart-empty">سلتك فارغة حالياً.</p>
                            </div>
                            <div class="mini-cart-footer">
                                <div class="mini-cart-subtotal">
                                    <span>المجموع الفرعي:</span>
                                    <strong id="miniCartSubtotal">0.00 ج.م</strong>
                                </div>
                                <div class="mini-cart-actions">
                                   <a href="cart.php" class="button button-outline view-cart-btn">عرض السلة</a>
                                   <a href="checkout.php" class="button button-primary checkout-btn">الدفع</a>
                                </div>
                            </div>
                        </div>
                   </div>
               </div>
           </div>
       </div>
   </header>

    <main class="container tracking-container main-content">
        <?php if ($error_message): ?>
            <h2><i class="fas fa-exclamation-triangle" style="color: var(--accent-color);"></i> خطأ في تتبع الطلب</h2>
            <div id="status-message" class="status-box error">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
            <div class="back-link">
                <a href="orders.php" class="button button-secondary">
                    <i class="fas fa-arrow-right"></i> العودة إلى طلباتي
                </a>
            </div>
        <?php elseif ($js_initial_order_id): ?>
            <h2><i class="fas fa-map-marked-alt"></i> تتبع طلبك رقم: <span id="display-tracking-code" class="order-id-highlight"><?php echo htmlspecialchars($js_initial_tracking_code); ?></span></h2>

            <div id="status-message" class="status-box info">
                <i class="fas fa-spinner fa-spin"></i> <span id="status-text">جاري تحديد حالة الطلب...</span>
            </div>

            <div id="map-container" style="display: none;">
                 <div id="map"></div>
            </div>

            <div id="order-summary" class="order-summary-box" style="display: none;">
                <h4>ملخص الطلب</h4>
                <p><strong>الحالة:</strong> <span id="order-status-text" class="status-<?php echo htmlspecialchars($js_initial_status); ?>">[Status]</span></p>
                <p><strong>السائق:</strong> <span id="driver-name-text">[Driver Name]</span></p>
                 <?php if (!empty($js_initial_shipping_address)): ?>
                     <p><strong>العنوان:</strong> <span id="shipping-address-text"><?php echo htmlspecialchars($js_initial_shipping_address); ?></span></p>
                 <?php endif; ?>
                <p><strong>آخر تحديث للموقع:</strong> <span id="last-update-time">--:--</span></p>
            </div>

            <div class="back-link">
                <a href="orders.php" class="button button-secondary">
                    <i class="fas fa-arrow-right"></i> العودة إلى طلباتي
                </a>
            </div>
        <?php else: ?>
             <h2><i class="fas fa-question-circle"></i> تعذر تحميل الطلب</h2>
             <div id="status-message" class="status-box warning">
                 لم نتمكن من العثور على بيانات الطلب. يرجى التحقق من الرابط أو العودة لصفحة طلباتك.
             </div>
              <div class="back-link">
                <a href="orders.php" class="button button-secondary">
                    <i class="fas fa-arrow-right"></i> العودة إلى طلباتي
                </a>
            </div>
        <?php endif; ?>
    </main>

    <footer class="footer">
        <p>© <?php echo date("Y"); ?> سوق - نظام تتبع مباشر</p>
    </footer>

    <div class="popup" id="notificationPopup" role="alert" aria-live="polite">
        <span id="popup-icon"></span>
        <span class="popup-message" id="popup-message">رسالة!</span>
        <button class="popup-close" aria-label="إغلاق الإشعار" type="button"><i class="fas fa-times"></i></button>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <!-- Customer Tracking JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // --- Initial Data from PHP ---
            const initialOrderId = <?php echo json_encode($js_initial_order_id); ?>;
            const initialTrackingCode = <?php echo json_encode($js_initial_tracking_code); ?>;
            const initialStatus = <?php echo json_encode($js_initial_status); ?>;
            const initialDriverName = <?php echo json_encode($js_initial_driver_name); ?>;
            const initialDestLat = <?php echo json_encode($js_initial_destination_lat); ?>;
            const initialDestLng = <?php echo json_encode($js_initial_destination_lng); ?>;
            const initialAddress = <?php echo json_encode($js_initial_shipping_address); ?>;

            // --- Configuration ---
            const wsProtocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
            const wsPort = window.location.port ? `:${window.location.port === '80' || window.location.port === '443' ? 8080 : window.location.port}` : ':8080';
            const WEBSOCKET_URL = `${wsProtocol}//${window.location.hostname}${wsPort}`;
            const RECONNECT_DELAY = 6000;
            const STATUS_UPDATE_INTERVAL = 15000;

            // --- UI Elements ---
            const mapElement = document.getElementById('map');
            const mapContainer = document.getElementById('map-container');
            const statusDiv = document.getElementById('status-message');
            const statusTextSpan = document.getElementById('status-text');
            const displayTrackingCodeSpan = document.getElementById('display-tracking-code');
            const orderSummaryDiv = document.getElementById('order-summary');
            const orderStatusText = document.getElementById('order-status-text');
            const driverNameText = document.getElementById('driver-name-text');
            const lastUpdateTime = document.getElementById('last-update-time');
            const shippingAddressText = document.getElementById('shipping-address-text');
            // Shared Header/Sidebar/MiniCart Elements
            const hamburgerBtn = document.getElementById('hamburger-btn');
            const mobileSidebar = document.getElementById('mobile-sidebar');
            const closeSidebarBtn = document.getElementById('close-sidebar-btn');
            const sidebarOverlay = document.getElementById('sidebar-overlay');
            const body = document.body;
            const cartIconLink = document.getElementById('cart-icon-link');
            const cartIconWrapper = cartIconLink?.parentElement;
            const miniCartPopup = document.getElementById('miniCartPopup');
            const miniCartCloseButton = miniCartPopup?.querySelector('.mini-cart-close');
            const headerCartCountElement = document.getElementById('header-cart-count');
            const notificationPopup = document.getElementById('notificationPopup'); // Added
            const notificationMessage = document.getElementById('popup-message'); // Added
            const notificationPopupIcon = document.getElementById('popup-icon'); // Added
            const notificationCloseButton = notificationPopup?.querySelector('.popup-close'); // Added
            let notificationPopupTimeout; // Added

            // --- State ---
            let map = null; let driverMarker = null; let destinationMarker = null;
            let ws = null; let reconnectTimer = null; let statusUpdateIntervalTimer = null;
            const orderId = initialOrderId; let currentStatus = initialStatus;
            let destinationLatLng = (initialDestLat && initialDestLng) ? L.latLng(initialDestLat, initialDestLng) : null;

            // --- Leaflet Icons ---
            const driverIcon = L.divIcon({ className: 'driver-marker-icon', html: '<i class="fas fa-truck"></i>', iconSize: [30, 30], iconAnchor: [15, 15], popupAnchor: [0, -15] });
            const destinationIcon = L.divIcon({ className: 'destination-marker-icon', html: '<i class="fas fa-home"></i>', iconSize: [30, 30], iconAnchor: [15, 15], popupAnchor: [0, -15] });

             // --- Helper Functions (Including Shared ones) ---
             const formatPrice = (price) => { const numericPrice = Number(price) || 0; try { return numericPrice.toLocaleString('ar-EG', { style: 'currency', currency: 'EGP', minimumFractionDigits: 2 }); } catch(e) { return parseFloat(price).toFixed(2) + ' ج.م'; } };
             const isMobileView = () => window.innerWidth <= 767;
             const toggleMobileSidebar = (show) => { if (!mobileSidebar || !sidebarOverlay || !hamburgerBtn) return; const isOpen = mobileSidebar.classList.contains('open'); let newState; if (show === true) newState = true; else if (show === false) newState = false; else newState = !isOpen; if (newState) { mobileSidebar.classList.add('open'); sidebarOverlay.classList.add('show'); mobileSidebar.setAttribute('aria-hidden', 'false'); hamburgerBtn.setAttribute('aria-expanded', 'true'); body.classList.add('body-no-scroll'); } else { mobileSidebar.classList.remove('open'); if (sidebarOverlay && !(isMobileView() && miniCartPopup?.classList.contains('show'))) { sidebarOverlay.classList.remove('show'); body.classList.remove('body-no-scroll'); } mobileSidebar.setAttribute('aria-hidden', 'true'); hamburgerBtn.setAttribute('aria-expanded', 'false'); } };
             const toggleMiniCart = (show) => { if (!miniCartPopup) return; const shouldShow = show === undefined ? !miniCartPopup.classList.contains('show') : show; if (shouldShow) { miniCartPopup.classList.add('show'); if (isMobileView() && sidebarOverlay) { sidebarOverlay.classList.add('show'); if (!mobileSidebar?.classList.contains('open')) { body.classList.add('body-no-scroll'); } } } else { miniCartPopup.classList.remove('show'); if (sidebarOverlay && !mobileSidebar?.classList.contains('open')) { sidebarOverlay.classList.remove('show'); body.classList.remove('body-no-scroll'); } } };
             const updateHeaderCartCount = (count) => { if (headerCartCountElement) { const numCount = Number(count) || 0; headerCartCountElement.textContent = numCount; headerCartCountElement.style.display = numCount > 0 ? 'inline-block' : 'none'; } };
             function showElement(element, displayType = 'block') { if (element) element.style.display = displayType; }
             function hideElement(element) { if (element) element.style.display = 'none'; }
             function formatTime(timestamp) { if (!timestamp) return '--:--'; try { return new Date(timestamp).toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' }); } catch(e) { return '--:--'; } }
             function getStatusText(statusKey) { const map = { pending: 'قيد الانتظار', processing: 'قيد التجهيز', assigned: 'تم تعيين سائق', on_the_way: 'في الطريق للتوصيل', delivered: 'تم التوصيل', failed: 'فشل التوصيل', cancelled: 'ملغي', driver_offline: 'السائق غير متصل حالياً', error: 'خطأ' }; return map[statusKey] || statusKey || 'غير معروف'; }
             function getStatusClass(statusKey) { const map = { delivered: 'success', on_the_way: 'success', assigned: 'info', processing: 'info', pending: 'info', failed: 'warning', cancelled: 'warning', driver_offline: 'warning', error: 'error' }; return map[statusKey] || 'info'; }
             function updateStatusBox(message, statusClass = 'info', showSpinner = false) { if (!statusDiv || !statusTextSpan) return; const iconClass = showSpinner ? 'fas fa-spinner fa-spin' : statusClass === 'success' ? 'fas fa-check-circle' : statusClass === 'error' ? 'fas fa-times-circle' : statusClass === 'warning' ? 'fas fa-exclamation-triangle' : 'fas fa-info-circle'; statusDiv.className = 'status-box'; statusDiv.classList.add(statusClass); statusTextSpan.textContent = message; const iconElement = statusDiv.querySelector('i'); if (iconElement) iconElement.className = iconClass; statusDiv.style.display = 'flex'; }
             function updateOrderSummary(status, driverName, updateTs, address) { if (!orderSummaryDiv) return; showElement(orderSummaryDiv); if (orderStatusText) { orderStatusText.textContent = getStatusText(status); orderStatusText.className = `status-${status}`; } if (driverNameText) driverNameText.textContent = driverName || (['assigned', 'on_the_way'].includes(status) ? 'جاري التحديد...' : 'غير معين'); if (lastUpdateTime && updateTs) lastUpdateTime.textContent = formatTime(updateTs); if (shippingAddressText && address) shippingAddressText.textContent = address; }
             // Notification popup functions
             const showNotification = (message, type = 'success', duration = 3500) => { if (!notificationPopup || !notificationMessage || !notificationPopupIcon) return; notificationMessage.textContent = message; notificationPopup.classList.remove('success', 'error', 'show'); void notificationPopup.offsetWidth; if (type === 'success') { notificationPopup.classList.add('success'); notificationPopupIcon.innerHTML = '<i class="fas fa-check-circle"></i>'; } else if (type === 'error') { notificationPopup.classList.add('error'); notificationPopupIcon.innerHTML = '<i class="fas fa-exclamation-triangle"></i>'; } else { notificationPopup.classList.remove('success', 'error'); notificationPopupIcon.innerHTML = '<i class="fas fa-info-circle"></i>'; } notificationPopup.classList.add('show'); clearTimeout(notificationPopupTimeout); notificationPopupTimeout = setTimeout(hideNotification, duration); };
             const hideNotification = () => { if (notificationPopup) notificationPopup.classList.remove('show'); };

            // --- Map Functions ---
            function initializeMap(initialCoords = [30.0444, 31.2357]) { // Default Cairo
                 if (map) return;
                 if (!mapElement || !mapContainer) { console.error("Map element missing"); return; }
                 showElement(mapContainer);
                 try {
                     map = L.map(mapElement, { zoomControl: true, scrollWheelZoom: false }).setView(initialCoords, 10);
                     map.on('focus', () => { map.scrollWheelZoom.enable(); }); map.on('blur', () => { map.scrollWheelZoom.disable(); });
                     L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap', maxZoom: 18, }).addTo(map);
                     console.log("Map initialized");
                     if (destinationLatLng) updateMapMarkers(null, destinationLatLng);
                 } catch (e) { console.error("Map initialization failed:", e); updateStatusBox('فشل عرض الخريطة', 'error'); hideElement(mapContainer); }
            }

             function updateMapMarkers(driverLatLng, destLatLng) {
                 if (!map) initializeMap(driverLatLng || destLatLng || undefined);
                 if (!map) return;
                 let bounds = L.latLngBounds();
                 if (destLatLng && !destinationMarker) { destinationMarker = L.marker(destLatLng, { icon: destinationIcon }).addTo(map).bindPopup("وجهة التوصيل"); bounds.extend(destLatLng); console.log("Destination marker created"); }
                 else if (destLatLng) { bounds.extend(destLatLng); }
                 if (driverLatLng) { const popupContent = `موقع السائق - ${formatTime(Date.now())}`; if (!driverMarker) { driverMarker = L.marker(driverLatLng, { icon: driverIcon }).addTo(map).bindPopup(popupContent); console.log("Driver marker created"); } else { driverMarker.setLatLng(driverLatLng); driverMarker.setPopupContent(popupContent); driverMarker.setOpacity(1.0); } bounds.extend(driverLatLng); if (lastUpdateTime) lastUpdateTime.textContent = formatTime(Date.now()); }
                 if (bounds.isValid()) { showElement(mapContainer); try { map.fitBounds(bounds, { padding: [50, 50], maxZoom: 16 }); } catch(e) { console.error("fitBounds error:", e); if (driverLatLng) map.setView(driverLatLng, 15); else if(destLatLng) map.setView(destLatLng, 13);} }
             }
             function handleDriverOffline() { updateStatusBox('انقطع اتصال السائق.', 'warning'); if (orderStatusText) orderStatusText.textContent = getStatusText('driver_offline'); if (driverMarker) driverMarker.setOpacity(0.5); }
             function handleDriverOnline(currentStatusFromServer) { updateStatusBox(getStatusText(currentStatusFromServer), getStatusClass(currentStatusFromServer)); if (driverMarker) driverMarker.setOpacity(1.0); updateOrderSummary(currentStatusFromServer, driverNameText?.textContent || 'متصل' , Date.now(), initialAddress); }

            // --- WebSocket Logic ---
            function connectWebSocket() {
                 const trackableStatuses = ['assigned', 'on_the_way'];
                 if (!trackableStatuses.includes(currentStatus)) { console.log(`Order status (${currentStatus}) not trackable via WS.`); updateUIBasedOnStatus(currentStatus); return; }
                 if (ws && (ws.readyState === WebSocket.OPEN || ws.readyState === WebSocket.CONNECTING)) return;
                 clearTimeout(reconnectTimer); clearInterval(statusUpdateIntervalTimer); // Clear timers
                 updateStatusBox('جاري الاتصال بخادم التتبع...', 'info', true);
                 try { ws = new WebSocket(WEBSOCKET_URL); } catch (error) { updateStatusBox('فشل الاتصال الأولي بالخادم.', 'error'); attemptReconnect(); return; }

                 ws.onopen = () => { console.log("WS Connected"); updateStatusBox('متصل، في انتظار التحديثات...', 'info'); sendMessage({ type: 'identify', orderId: orderId, role: 'customer' }); }; // Identify as customer
                 ws.onmessage = (event) => {
                     try {
                         const data = JSON.parse(event.data);
                         if (data.orderId && data.orderId != orderId) return;
                         switch (data.type) {
                             case 'location_update': if (data.lat !== undefined && data.lng !== undefined) { currentStatus = 'on_the_way'; updateMapMarkers([data.lat, data.lng], destinationLatLng); if (!statusDiv.classList.contains('success')) updateStatusBox('السائق يتحرك!', 'success'); updateOrderSummary(currentStatus, driverNameText?.textContent, data.ts || Date.now(), initialAddress); } break;
                             case 'status_update': currentStatus = data.status; updateUIBasedOnStatus(currentStatus, data.message); if (['delivered', 'failed', 'cancelled'].includes(currentStatus)) { if (ws) ws.close(1000, "Order Final"); clearInterval(statusUpdateIntervalTimer); } else if (currentStatus === 'driver_offline') handleDriverOffline(); break;
                             case 'peer_update': if (data.role === 'driver') { if (data.status === 'joined') handleDriverOnline(currentStatus); else if (data.status === 'left') handleDriverOffline(); } break;
                             case 'identified': console.log('WS Identified:', data.message); break; // Server ack
                             case 'error': console.error('WS Error:', data.message); updateStatusBox(`خطأ من الخادم: ${data.message}`, 'error'); break;
                             default: console.warn('Unhandled WS type:', data.type);
                         }
                     } catch (e) { console.error("WS message processing error:", e); }
                 };
                 ws.onerror = (error) => { console.error("WS Error:", error); updateStatusBox('خطأ في اتصال التتبع', 'error'); attemptReconnect(); };
                 ws.onclose = (event) => { console.log(`WS Closed (Code: ${event.code}, Reason: ${event.reason || 'N/A'})`); ws = null; const cleanClose = event.code === 1000 && ["Order Final", "Sharing Stopped", "Order Delivered", "Order Failed", "Assignment Changed"].includes(event.reason?.toString()); if (!cleanClose && ['assigned', 'on_the_way'].includes(currentStatus)) { updateStatusBox('انقطع الاتصال، سيتم محاولة التحديث دورياً.', 'warning'); attemptReconnect(); startStatusUpdateInterval(); } else { updateUIBasedOnStatus(currentStatus); /* Update UI to final status if cleanly closed */ } };
            }
             function attemptReconnect() { if (ws && ws.readyState === WebSocket.OPEN) return; ws = null; clearTimeout(reconnectTimer); console.log(`Attempting reconnect in ${RECONNECT_DELAY / 1000}s...`); updateStatusBox(`محاولة إعادة الاتصال...`, 'warning', true); reconnectTimer = setTimeout(connectWebSocket, RECONNECT_DELAY); }
             function sendMessage(data) { if (ws && ws.readyState === WebSocket.OPEN) { try { ws.send(JSON.stringify(data)); } catch (e) { console.error("WS send error:", e); } } else { console.error("WS not open:", data.type); } }

             // --- Fallback Status Update via Fetch ---
             // ** IMPORTANT: Requires a separate secure PHP endpoint (e.g., get_order_status.php) **
             async function fetchOrderStatus() { if (!orderId || ws?.readyState === WebSocket.OPEN) return; console.log("Fetching status via HTTP..."); try { const response = await fetch(`get_order_status.php?orderId=${orderId}`); if (!response.ok) throw new Error(`HTTP error ${response.status}`); const data = await response.json(); if (data.success && data.status) { if(data.status !== currentStatus) { console.log("HTTP Status Update:", data.status); currentStatus = data.status; updateUIBasedOnStatus(currentStatus); if (['delivered', 'failed', 'cancelled'].includes(currentStatus)) clearInterval(statusUpdateIntervalTimer); } } else { throw new Error(data.message || 'Invalid status response'); } } catch (error) { console.error("Error fetching order status via HTTP:", error); } }
             function startStatusUpdateInterval() { clearInterval(statusUpdateIntervalTimer); statusUpdateIntervalTimer = setInterval(fetchOrderStatus, STATUS_UPDATE_INTERVAL); }

             // --- Update UI based on status ---
             function updateUIBasedOnStatus(status, message = null) {
                const statusText = message || getStatusText(status);
                const statusClass = getStatusClass(status);
                updateStatusBox(statusText, statusClass);
                updateOrderSummary(status, driverNameText?.textContent, Date.now(), initialAddress); // Update summary
                if (status === 'on_the_way' || status === 'assigned') { showElement(mapContainer); }
                else if (status === 'delivered' && driverMarker) { showElement(mapContainer); } // Keep map for delivered if driver was shown
                else { hideElement(mapContainer); }
             }

            // --- Initial Setup ---
            function initialize() {
                if (!orderId) { console.error("Order ID missing."); return; }
                if (displayTrackingCodeSpan) displayTrackingCodeSpan.textContent = initialTrackingCode;
                updateOrderSummary(initialStatus, initialDriverName, Date.now(), initialAddress);
                updateUIBasedOnStatus(initialStatus);
                initializeMap(destinationLatLng ? [destinationLatLng.lat, destinationLatLng.lng] : undefined);
                if (['assigned', 'on_the_way'].includes(initialStatus)) { connectWebSocket(); startStatusUpdateInterval(); }
                else { console.log("Order status is final/pending, WS connection not initiated."); }
            }

            // --- Run Initialization ---
            <?php if (!$error_message && $js_initial_order_id): ?>
                initialize();
            <?php else: ?>
                 hideElement(mapContainer); hideElement(orderSummaryDiv);
            <?php endif; ?>

            // --- Shared Component Listeners ---
            hamburgerBtn?.addEventListener('click', () => toggleMobileSidebar());
            closeSidebarBtn?.addEventListener('click', () => toggleMobileSidebar(false));
            sidebarOverlay?.addEventListener('click', () => { if (mobileSidebar?.classList.contains('open')) toggleMobileSidebar(false); if (isMobileView() && miniCartPopup?.classList.contains('show')) toggleMiniCart(false); });
            const sidebarLinks = mobileSidebar?.querySelectorAll('.sidebar-mobile-nav a');
            sidebarLinks?.forEach(link => { link.addEventListener('click', () => { setTimeout(() => toggleMobileSidebar(false), 200); }); });
            // MiniCart (Optional)
            cartIconLink?.addEventListener('click', (e) => { if(!e.target.classList.contains('active-page')){ e.preventDefault(); toggleMiniCart();} }); // Prevent toggle on current page link
            miniCartCloseButton?.addEventListener('click', () => toggleMiniCart(false));
            document.addEventListener('click', (e) => { if (miniCartPopup?.classList.contains('show')) { if (!miniCartPopup.contains(e.target) && !cartIconWrapper?.contains(e.target)) { if (!isMobileView()) { toggleMiniCart(false); } } } });
            // Notification popup close
            notificationCloseButton?.addEventListener('click', hideNotification);
            // Image error handling
            document.addEventListener('error', (e) => { if (e.target.tagName === 'IMG' && e.target.src !== '<?php echo DEFAULT_PRODUCT_IMG; ?>') { console.warn(`Failed to load image: ${e.target.src}. Replacing with default.`); e.target.onerror = null; e.target.src = '<?php echo DEFAULT_PRODUCT_IMG; ?>'; } }, true);
            // Fetch initial cart count for header
            // (async () => { const count = await getCartCount(); updateHeaderCartCount(count); })(); // You need the getCartCount function here if using the header cart

        }); // End DOMContentLoaded
    </script>

</body>
</html>