<?php
session_start(); // <<< السطر الأول تمامًا
require_once 'conn.php'; // Include connection

// --- Authentication Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'driver') {
    $_SESSION['error_message'] = 'يرجى تسجيل الدخول كسائق للوصول لهذه الصفحة.';
    header('Location: login.php');
    exit;
}

$driver_id = $_SESSION['user_id'];
$driver_name = $_SESSION['name'] ?? $_SESSION['username'];

// --- Define Constants (Ensure defined once) ---
if (!defined('LOGO_BASE_PATH')) define('LOGO_BASE_PATH', 'storage/img/');
if (!defined('PRODUCT_IMG_BASE_PATH')) define('PRODUCT_IMG_BASE_PATH', 'company/uploads/products/');
if (!defined('DEFAULT_PRODUCT_IMG')) define('DEFAULT_PRODUCT_IMG', 'images/default-product.jpg');


// --- DB Connection Function (Consistent) ---
function getDbConnection() {
    static $conn_driver = null; // Unique static variable name
    if ($conn_driver === null || !$conn_driver instanceof mysqli || $conn_driver->ping() === false) {
        global $conn; // Use the global $conn from conn.php
        if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
            require_once 'conn.php'; // Re-include conn.php
             if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
                 error_log("Database connection failed in getDbConnection (driver.php): " . ($conn->connect_error ?? 'Unknown error'));
                 $conn_driver = null;
                 return null; // Return null on failure
             }
        }
         mysqli_set_charset($conn, "utf8mb4"); // Set charset on the connection object
         $conn_driver = $conn; // Assign the valid global connection
    }
    return $conn_driver;
}


// --- AJAX Handler ---
if (isset($_GET['ajax']) && $_GET['ajax'] === 'driver') {
    header('Content-Type: application/json; charset=utf-8');
    $response = ['success' => false, 'message' => 'Invalid action'];
    $action = $_GET['action'] ?? '';
    $input = json_decode(file_get_contents('php://input'), true);
    $conn_ajax = getDbConnection(); // Get connection for AJAX

    // Re-check session inside AJAX handler
    $driver_id_session = $_SESSION['user_id'] ?? null;

    if (!$conn_ajax) {
         $response['message'] = 'خطأ في الاتصال بقاعدة البيانات.';
         http_response_code(500);
         echo json_encode($response, JSON_UNESCAPED_UNICODE);
         exit; // Crucial exit
    }
    if (!$driver_id_session) {
         $response['message'] = 'Driver session not found.';
         http_response_code(401); // Unauthorized
         echo json_encode($response, JSON_UNESCAPED_UNICODE);
         exit; // Crucial exit
    }

    // Proceed only if session is valid
    $tracking_code_input = isset($input['trackingCode']) ? trim($input['trackingCode']) : null;
    $order_id_input = isset($input['orderId']) ? filter_var($input['orderId'], FILTER_VALIDATE_INT) : null;

    // --- Action: Verify Order by Tracking Code & Assign Driver ---
    if ($action === 'verify_assign_order' && $tracking_code_input) {
        // Basic pattern validation for tracking code
        if (!preg_match('/^ORD\d+-[A-Z0-9]{3,10}$/i', $tracking_code_input)) {
             $response['message'] = 'صيغة رمز التتبع غير صحيحة.';
        } else {
            $sql_find = "SELECT order_id, status, customer_id, shipping_lat, shipping_lng, shipping_street, shipping_city
                         FROM orders
                         WHERE tracking_code = ? AND status = 'pending' LIMIT 1";
            $stmt_find = mysqli_prepare($conn_ajax, $sql_find);
            if ($stmt_find) {
                mysqli_stmt_bind_param($stmt_find, "s", $tracking_code_input);
                mysqli_stmt_execute($stmt_find);
                $result_find = mysqli_stmt_get_result($stmt_find);
                $order = mysqli_fetch_assoc($result_find);
                mysqli_stmt_close($stmt_find);

                if ($order) {
                    $numericOrderId = $order['order_id'];
                    mysqli_begin_transaction($conn_ajax);
                    try {
                        $check_sql = "SELECT assignment_id FROM driver_assignments WHERE order_id = ?";
                        $stmt_check = mysqli_prepare($conn_ajax, $check_sql);
                        mysqli_stmt_bind_param($stmt_check, "i", $numericOrderId);
                        mysqli_stmt_execute($stmt_check);
                        mysqli_stmt_store_result($stmt_check);
                        $already_assigned = mysqli_stmt_num_rows($stmt_check) > 0;
                        mysqli_stmt_close($stmt_check);

                        if ($already_assigned) throw new Exception('هذا الطلب تم تخصيصه بالفعل لسائق آخر.');

                        $assign_sql = "INSERT INTO driver_assignments (order_id, driver_id, assignment_time) VALUES (?, ?, NOW())";
                        $stmt_assign = mysqli_prepare($conn_ajax, $assign_sql);
                        if (!$stmt_assign) throw new Exception("Prepare assign failed: ".mysqli_error($conn_ajax));
                        mysqli_stmt_bind_param($stmt_assign, "ii", $numericOrderId, $driver_id_session);
                        if (!mysqli_stmt_execute($stmt_assign)) throw new Exception("Assign failed: ".mysqli_stmt_error($stmt_assign));
                        mysqli_stmt_close($stmt_assign);

                        $update_sql = "UPDATE orders SET status = 'assigned' WHERE order_id = ? AND status = 'pending'";
                        $stmt_update = mysqli_prepare($conn_ajax, $update_sql);
                        if (!$stmt_update) throw new Exception("Prepare status update failed: ".mysqli_error($conn_ajax));
                        mysqli_stmt_bind_param($stmt_update, "i", $numericOrderId);
                        if (!mysqli_stmt_execute($stmt_update)) throw new Exception("Status update failed: ".mysqli_stmt_error($stmt_update));
                        $affected_rows = mysqli_stmt_affected_rows($stmt_update);
                        mysqli_stmt_close($stmt_update);

                        if ($affected_rows == 0) throw new Exception('لم يتم تحديث حالة الطلب، ربما تغيرت الحالة.');

                        mysqli_commit($conn_ajax);
                        $response['success'] = true;
                        $response['message'] = 'تم تخصيص الطلب لك بنجاح.';
                        $response['orderId'] = $numericOrderId;
                        $response['trackingCode'] = $tracking_code_input;
                        $response['status'] = 'assigned';
                        $response['destination'] = [
                            'lat' => $order['shipping_lat'],
                            'lng' => $order['shipping_lng'],
                            'address' => trim(($order['shipping_street'] ?? '') . ', ' . ($order['shipping_city'] ?? ''), ', ')
                        ];
                        // Update session (optional)
                        $_SESSION['current_driver_order_id'] = $numericOrderId;
                        $_SESSION['current_driver_order_status'] = 'assigned';
                        $_SESSION['current_driver_tracking_code'] = $tracking_code_input;

                    } catch (Exception $e) {
                        mysqli_rollback($conn_ajax);
                        $response['message'] = $e->getMessage();
                        error_log("Assign Order Error (Driver: {$driver_id_session}, Code: {$tracking_code_input}): ".$e->getMessage());
                    }
                } else {
                    $response['message'] = 'لم يتم العثور على طلب بهذا الرمز أو أنه غير متاح للتخصيص.';
                }
            } else {
                error_log("Verify Order by Code Prepare Error: " . mysqli_error($conn_ajax));
                $response['message'] = 'خطأ في الخادم أثناء البحث عن الطلب.';
            }
        }
    }
    // --- Action: Update Status ---
    elseif ($action === 'update_status' && $order_id_input) {
        $new_status = isset($input['newStatus']) ? trim($input['newStatus']) : null;
        $allowed_statuses = ['on_the_way', 'delivered', 'failed'];
        $numericOrderId = filter_var($order_id_input, FILTER_VALIDATE_INT);

        if (!$new_status || !in_array($new_status, $allowed_statuses) || !$numericOrderId || $numericOrderId <= 0) {
            $response['message'] = 'بيانات التحديث غير صالحة.';
        } else {
            $verify_sql = "SELECT o.status FROM orders o JOIN driver_assignments da ON o.order_id = da.order_id WHERE o.order_id = ? AND da.driver_id = ?";
            $stmt_verify = mysqli_prepare($conn_ajax, $verify_sql);
            if(!$stmt_verify){ error_log("Update Status Verify Prepare Error: ".mysqli_error($conn_ajax)); $response['message']='خطأ في الخادم (Verify).'; }
            else {
                mysqli_stmt_bind_param($stmt_verify, "ii", $numericOrderId, $driver_id_session);
                mysqli_stmt_execute($stmt_verify);
                $result_verify = mysqli_stmt_get_result($stmt_verify);
                $current_order = mysqli_fetch_assoc($result_verify);
                mysqli_stmt_close($stmt_verify);

                if (!$current_order) { $response['message'] = 'الطلب غير مخصص لك أو لم يتم العثور عليه.'; }
                else {
                    $current_db_status = $current_order['status'];
                    $valid_transitions = ['assigned' => ['on_the_way', 'failed'], 'on_the_way' => ['delivered', 'failed']];

                    if (!isset($valid_transitions[$current_db_status]) || !in_array($new_status, $valid_transitions[$current_db_status])) {
                         $response['message'] = "لا يمكن تغيير الحالة من '{$current_db_status}' إلى '{$new_status}'.";
                    } else {
                        mysqli_begin_transaction($conn_ajax);
                        try {
                            $update_o_sql = "UPDATE orders SET status = ? WHERE order_id = ?";
                            $stmt_o = mysqli_prepare($conn_ajax, $update_o_sql);
                            if(!$stmt_o) throw new Exception("Prepare orders update failed: ".mysqli_error($conn_ajax));
                            mysqli_stmt_bind_param($stmt_o, "si", $new_status, $numericOrderId);
                            if (!mysqli_stmt_execute($stmt_o)) throw new Exception("فشل تحديث orders: ".mysqli_stmt_error($stmt_o));
                            mysqli_stmt_close($stmt_o);

                            $update_da_sql = null;
                            if ($new_status === 'on_the_way') { $update_da_sql = "UPDATE driver_assignments SET pickup_time = NOW() WHERE order_id = ? AND driver_id = ? AND pickup_time IS NULL"; }
                            elseif ($new_status === 'delivered') { $update_da_sql = "UPDATE driver_assignments SET delivery_time = NOW() WHERE order_id = ? AND driver_id = ? AND delivery_time IS NULL"; }
                            elseif ($new_status === 'failed') { $update_da_sql = "UPDATE driver_assignments SET delivery_time = NOW() WHERE order_id = ? AND driver_id = ? AND delivery_time IS NULL"; }

                            if ($update_da_sql) {
                                $stmt_da = mysqli_prepare($conn_ajax, $update_da_sql);
                                if(!$stmt_da) throw new Exception("Prepare assignments update failed: ".mysqli_error($conn_ajax));
                                mysqli_stmt_bind_param($stmt_da, "ii", $numericOrderId, $driver_id_session);
                                if (!mysqli_stmt_execute($stmt_da)) throw new Exception("فشل تحديث assignments: ".mysqli_stmt_error($stmt_da));
                                mysqli_stmt_close($stmt_da);
                            }

                            mysqli_commit($conn_ajax);
                            $response['success'] = true;
                            $response['message'] = 'تم تحديث حالة الطلب بنجاح.';
                            $_SESSION['current_driver_order_status'] = $new_status;

                            if (in_array($new_status, ['delivered', 'failed'])) {
                                unset($_SESSION['current_driver_order_id'], $_SESSION['current_driver_order_status'], $_SESSION['current_driver_tracking_code']);
                                $response['orderComplete'] = true;
                            }
                        } catch (Exception $e) {
                            mysqli_rollback($conn_ajax);
                            error_log("Update Status Error (Order: {$numericOrderId}, Driver: {$driver_id_session}, Status: {$new_status}): ".$e->getMessage());
                            $response['message'] = "فشل تحديث حالة الطلب: ".$e->getMessage();
                        }
                    }
                }
            }
        }
    } else {
         $response['message'] = 'الإجراء المطلوب غير معروف.';
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit; // <<< Ensure exit after JSON output
} // End AJAX Handler


// --- REGULAR PAGE LOAD ---
$driver_order_history = [];
$history_error = null;
$conn_page = getDbConnection();

if (!$conn_page) {
    $history_error = "فشل الاتصال بقاعدة البيانات لعرض السجل.";
} else {
    try {
        $sql_history = "SELECT o.order_id, o.tracking_code, o.order_date, o.status
                        FROM orders o
                        JOIN driver_assignments da ON o.order_id = da.order_id
                        WHERE da.driver_id = ?
                        ORDER BY o.order_date DESC LIMIT 50"; // Limit history
        $stmt_history = mysqli_prepare($conn_page, $sql_history);
        if ($stmt_history) {
            mysqli_stmt_bind_param($stmt_history, "i", $driver_id);
            mysqli_stmt_execute($stmt_history);
            $result_history = mysqli_stmt_get_result($stmt_history);
            while ($row = mysqli_fetch_assoc($result_history)) { $driver_order_history[] = $row; }
            mysqli_stmt_close($stmt_history);
        } else { throw new Exception("فشل تحضير استعلام سجل الطلبات: " . mysqli_error($conn_page)); }
    } catch (Exception $e) {
        $history_error = "حدث خطأ أثناء تحميل سجل الطلبات: " . htmlspecialchars($e->getMessage());
        error_log("Driver History Error (Driver: {$driver_id}): " . $e->getMessage());
    }
    // Connection will close automatically at script end if not explicitly closed
}

// Helper function for status display (consistent)
function getStatusInfo($status) {
     $map = [ 'pending' => ['text' => 'قيد الانتظار', 'class' => 'status-pending'], 'processing' => ['text' => 'قيد التجهيز', 'class' => 'status-processing'], 'assigned' => ['text' => 'مُعَيَّن لك', 'class' => 'status-assigned'], 'on_the_way' => ['text' => 'في الطريق', 'class' => 'status-on_the_way'], 'delivered' => ['text' => 'تم التوصيل', 'class' => 'status-delivered'], 'failed' => ['text' => 'فشل التوصيل', 'class' => 'status-failed'], 'cancelled' => ['text' => 'ملغي', 'class' => 'status-cancelled'] ];
    return $map[$status] ?? ['text' => $status ?? 'غير معروف', 'class' => 'status-unknown'];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة السائق - نظام تتبع مباشر</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        /* --- PASTE ALL CSS FROM PREVIOUS RESPONSIVE index.php / login.php HERE --- */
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
        body { font-family: var(--font-sans); background-color: var(--bg-color); color: var(--text-color); line-height: 1.6; display: flex; flex-direction: column; min-height: 100vh; position: relative; overflow-x: hidden; }
        body.body-no-scroll { overflow-y: hidden; }
        img { max-width: 100%; height: auto; display: block; }
        a { color: var(--primary-color); text-decoration: none; transition: var(--transition); }
        a:hover { color: #3a2ddc; }
        button { font-family: inherit; cursor: pointer; border: none; background: none; padding: 0; color: inherit; }
        input, select, textarea { font-family: inherit; font-size: 1rem; }
        .container { width: 100%; max-width: 700px; /* Adjusted max-width for driver page */ margin: 0 auto; padding: 0 1rem; }
        .button { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.6rem 1.2rem; border-radius: var(--border-radius); font-size: 0.9rem; font-weight: var(--font-weight-medium); text-align: center; transition: var(--transition); cursor: pointer; border: 1px solid transparent; white-space: nowrap; }
        .button-sm { padding: var(--spacing-xs) var(--spacing-sm); font-size: var(--font-size-xs); }
        .button-primary { background: var(--primary-color); color: #fff; border-color: var(--primary-color); }
        .button-primary:hover:not(:disabled) { background: #3a2ddc; border-color: #3a2ddc; }
        .button-primary:disabled { background: #a5a0ff; border-color: #a5a0ff; cursor: not-allowed; opacity: 0.7;}
        .button-outline { background: transparent; color: var(--primary-color); border: 1px solid var(--primary-color); }
        .button-outline:hover:not(:disabled) { background: rgba(74, 58, 255, 0.1); }
        .button-outline:disabled { color: #a5a0ff; border-color: #a5a0ff; cursor: not-allowed; opacity: 0.7; }
        .button-secondary { background: #6c757d; color: #fff; border-color: #6c757d; } .button-secondary:hover { background: #5a6268; border-color: #545b62; }
        .button-danger { background-color: var(--accent-color); border-color: var(--accent-color); } .button-danger:hover { background-color: #c82333; border-color: #bd2130; }
        .button-success { background-color: var(--secondary-color); border-color: var(--secondary-color); } .button-success:hover { background-color: #218838; border-color: #1e7e34; }
        .button-warning { background-color: var(--warning-color); border-color: var(--warning-color); color: var(--text-color); } .button-warning:hover { background-color: #e0a800; border-color: #d39e00; }
        .button-info { background: var(--info-color); color: #fff; border-color: var(--info-color); } .button-info:hover { background: #138496; border-color: #117a8b; }
        .page-wrapper { display: flex; flex: 1; }
        .main-content { flex: 1; padding: 1.5rem 1rem; min-width: 0; }
        .top-bar { background: var(--card-bg); box-shadow: var(--shadow-sm); padding: 0.5rem 0; position: sticky; top: 0; z-index: 1100; height: var(--header-height); }
        .top-bar .container { display: flex; align-items: center; justify-content: space-between; gap: 1rem; position: relative; width: 100%; max-width: 1100px;}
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
        .status-box { padding: var(--spacing-md); margin-bottom: var(--spacing-lg); border: 1px solid transparent; border-radius: var(--border-radius); display: flex; align-items: center; gap: var(--spacing-md); font-size: var(--font-size-sm); }
        .status-box i { font-size: 1.2em; width: 1.5em; text-align: center; flex-shrink: 0;}
        .status-box.info { color: var(--info-text); background-color: var(--info-bg); border-color: var(--info-border); }
        .status-box.success { color: var(--success-text); background-color: var(--success-bg); border-color: var(--success-border); }
        .status-box.warning { color: var(--warning-text); background-color: var(--warning-bg); border-color: var(--warning-border); }
        .status-box.error { color: var(--danger-text); background-color: var(--danger-bg); border-color: var(--danger-border); }
        .form-control { display: block; width: 100%; padding: 0.5rem 0.75rem; font-size: var(--font-size-sm); font-weight: 400; line-height: 1.5; color: var(--text-color); background-color: #fff; background-clip: padding-box; border: 1px solid var(--border-color); appearance: none; border-radius: var(--border-radius); transition: border-color .15s ease-in-out,box-shadow .15s ease-in-out; box-sizing: border-box; }
        .form-control:focus { color: var(--text-color); background-color: #fff; border-color: #a48be4; outline: 0; box-shadow: 0 0 0 0.25rem rgba(86, 58, 156, 0.25); }
        .form-group { margin-bottom: var(--spacing-md); }
        .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border-width: 0; }
        .driver-header .top-bar { background-color: var(--dark-color); color: white; padding: 0.75rem var(--spacing-md); }
        .driver-header .logo { color: white; font-size: 1.3rem; font-weight: 600; text-decoration: none; display: flex; align-items: center; gap: var(--spacing-sm); }
        .driver-header .logo i { color: var(--warning-color); }
        .driver-info-display { font-size: 0.9rem; font-weight: 500; display: flex; align-items: center; gap: var(--spacing-md); color: white; /* Ensure text is visible */ }
        .driver-info-display span strong { font-weight: bold; margin-left: 5px; color: var(--warning-color); }
        #driver-logout-button { margin-left: var(--spacing-sm); }
        .driver-container { margin-top: var(--spacing-xl); margin-bottom: var(--spacing-xl); }
        .driver-container h2 { text-align: center; margin-bottom: var(--spacing-lg); color: var(--dark-color); font-weight: 600; font-size: 1.6rem; }
        .driver-container h2 i { margin-left: var(--spacing-sm); color: var(--primary-color); vertical-align: middle; }
        .driver-container h3 { margin-top: 0; margin-bottom: var(--spacing-md); font-size: 1.2rem; color: var(--dark-color); border-bottom: 1px solid var(--border-color); padding-bottom: var(--spacing-sm); font-weight: 600; display: flex; align-items: center; gap: var(--spacing-sm); }
        .driver-container h3 i { color: var(--primary-color); width: 1.2em; text-align: center; }
        .driver-container h3 strong { color: var(--accent-color); font-weight: 700; margin: 0 3px; background-color: rgba(220, 53, 69, 0.1); padding: 2px 6px; border-radius: var(--border-radius-sm); font-size: 0.9em; font-family: monospace;}
        .assignment-box { background-color: var(--card-bg); padding: var(--spacing-lg); border-radius: var(--border-radius-lg); box-shadow: var(--shadow); margin-bottom: var(--spacing-lg); border: 1px solid var(--border-color); }
        .assignment-box.info-prompt { border-left: 4px solid var(--info-border); text-align: right; display: flex; align-items: flex-start; gap: var(--spacing-md); background-color: var(--info-bg); color: var(--info-text); border-color: var(--info-border); }
        .assignment-box.info-prompt i { color: var(--info-text); font-size: 1.4em; flex-shrink: 0; margin-top: 3px; }
        .assignment-box.info-prompt p { margin-bottom: var(--spacing-sm); color: var(--info-text); }
        .assignment-box.info-prompt a { color: var(--primary-color); font-weight: bold; }
        .assignment-box p { font-size: var(--font-size-base); color: var(--text-muted-color); margin-top: var(--spacing-xs); margin-bottom: var(--spacing-md); line-height: 1.6; }
        .assignment-box strong { color: var(--primary-color); font-weight: bold; }
        #assignment-prompt .form-group { margin-bottom: var(--spacing-md); }
        #tracking-code-input { text-align: center; font-size: 1.1rem; letter-spacing: 1px; font-weight: 500; text-transform: uppercase; font-family: monospace; }
        #assign-order-btn i { margin-left: var(--spacing-sm); }
        #controls { text-align: center; }
        #status-buttons { display: flex; flex-wrap: wrap; gap: var(--spacing-md); justify-content: center; margin-top: var(--spacing-md); margin-bottom: var(--spacing-sm); padding-top: var(--spacing-md); border-top: 1px dashed var(--border-color); }
        #status-buttons .button { min-width: 160px; padding: var(--spacing-sm) var(--spacing-lg); font-size: 0.95rem; font-weight: 500; flex-grow: 1; flex-basis: 160px; }
        .location-info { margin-top: var(--spacing-md); font-size: 0.9rem; color: var(--text-muted-color); background-color: var(--muted-bg); padding: var(--spacing-sm) var(--spacing-md); border-radius: var(--border-radius-sm); border: 1px solid var(--border-color); display: inline-flex; align-items: center; gap: var(--spacing-sm); min-width: 250px; }
        .location-info i { color: var(--secondary-color); }
        .location-info #last-location { font-weight: 500; color: var(--text-color); direction: ltr; display: inline-block; font-family: monospace; }
        .customer-info { margin-top: var(--spacing-sm); font-size: 0.85rem; color: var(--info-text); display: inline-flex; align-items: center; gap: var(--spacing-xs); background-color: var(--info-bg); padding: var(--spacing-xs) var(--spacing-sm); border-radius: var(--border-radius-pill); border: 1px solid var(--info-border); }
        .customer-info i { margin-left: 3px; }
        .order-history { margin-top: var(--spacing-xl); padding-top: var(--spacing-lg); border-top: 1px solid var(--border-color); }
        .order-history h3 { text-align: center; margin-bottom: var(--spacing-lg); color: var(--dark-color); font-weight: 600;}
        #order-history-table { width: 100%; border-collapse: collapse; background-color: var(--card-bg); box-shadow: var(--box-shadow-sm); border-radius: var(--border-radius); overflow: hidden; border: 1px solid var(--border-color); }
        #order-history-table th, #order-history-table td { padding: var(--spacing-sm) var(--spacing-md); text-align: right; border-bottom: 1px solid var(--border-color); font-size: var(--font-size-sm); }
        #order-history-table th { background-color: #f8f9fa; font-weight: var(--font-weight-semibold); color: var(--text-muted-color); }
        #order-history-table tr:last-child td { border-bottom: none; }
        #order-history-table tr:nth-child(even) { background-color: #fdfdfe; }
        #order-history-table tr:hover { background-color: #f1f5f9; }
        #order-history-table .tracking-code-cell { font-family: monospace; color: #007bff; font-weight: 500; }
        #order-history-table .order-status { font-weight: bold; padding: var(--spacing-xs) var(--spacing-sm); border-radius: var(--border-radius-pill); font-size: var(--font-size-xs); text-transform: capitalize; text-align: center; display: inline-block; min-width: 80px;}
        .order-status.status-pending { background-color: var(--warning-bg); color: var(--warning-text); border: 1px solid var(--warning-border); }
        .order-status.status-assigned { background-color: var(--assigned-bg); color: var(--assigned-text); border: 1px solid var(--assigned-border); }
        .order-status.status-on_the_way { background-color: var(--info-bg); color: var(--info-text); border: 1px solid var(--info-border); }
        .order-status.status-delivered { background-color: var(--success-bg); color: var(--success-text); border: 1px solid var(--success-border); }
        .order-status.status-failed, .order-status.status-cancelled { background-color: var(--danger-bg); color: var(--danger-text); border: 1px solid var(--danger-border); }
        .status-unknown { background-color: var(--muted-bg); color: var(--text-muted-color); border: 1px solid var(--muted-border); }
        #location-permission-prompt { border-left: 4px solid var(--warning-color); background-color: #fff3cd; color: #856404; border-color: #ffeeba; text-align: right; }
        #location-permission-prompt p { color: #856404; }
        #location-permission-prompt, #assignment-prompt, #controls, #location-status, #customer-status, #error-display, #assign-error, #location-error { display: none; } /* Hide initially */

        /* Responsive */
        @media (min-width: 768px) { .hamburger { display: none; } /* Add other desktop header restorations if needed */ }
        @media (max-width: 992px) { .header-center { display: none; } .nav-menu { display: none; } .hamburger { display: block; } }
        @media (max-width: 768px) {
             :root { --header-height: auto; }
             .top-bar .container { flex-wrap: wrap; }
             .header-left { order: 1; flex-basis: 50%; }
             .header-right { order: 2; flex-basis: 50%; justify-content: flex-end; }
             .hamburger { margin-right: 0; }
             .logo { margin-left: 0.5rem; font-size: 1.5rem; }
             .driver-info-display { font-size: 0.85rem; gap: var(--spacing-sm); }
             .driver-container h2 { font-size: 1.5rem; }
             .assignment-box p { font-size: 0.95rem; }
             #status-buttons .button { font-size: 0.9rem; padding: var(--spacing-sm); min-width: 140px; flex-basis: 140px; }
             .order-history { overflow-x: auto; }
             #order-history-table { min-width: 600px; }
             #order-history-table th, #order-history-table td { white-space: nowrap; font-size: var(--font-size-xs); }
             /* --- Mini Cart Mobile Centering (Modal Style) --- */
             .mini-cart-popup { position: fixed; top: 50%; left: 50%; width: 90%; max-width: 380px; transform: translate(-50%, -50%) scale(0.9); opacity: 0; visibility: hidden; transition: opacity 0.3s ease, transform 0.3s ease, visibility 0s 0.3s linear; z-index: 1250; max-height: 85vh; display: flex; flex-direction: column; }
             .mini-cart-popup.show { opacity: 1; visibility: visible; transform: translate(-50%, -50%) scale(1); transition: opacity 0.3s ease, transform 0.3s ease; }
             .sidebar-overlay { z-index: 1200; }
        }
        @media (max-width: 480px) {
            .driver-container h2 { font-size: 1.3rem; }
             .driver-header .container { flex-direction: row; flex-wrap: wrap; /* Allow wrap */ }
             .driver-header .logo { font-size: 1.2rem; flex-basis: 60%; }
             .driver-info-display { flex-basis: 40%; justify-content: flex-end; font-size: 0.8rem; }
             #driver-logout-button { margin-left: 0;}
            .assignment-box { padding: var(--spacing-md); }
            .assignment-box.info-prompt { gap: var(--spacing-sm); }
            .driver-container h3 { font-size: 1.1rem; }
            #status-buttons { flex-direction: column; align-items: stretch; gap: var(--spacing-sm); }
            #status-buttons .button { width: 100%; min-width: auto; font-size: 0.9rem; padding: var(--spacing-sm) var(--spacing-md); flex-grow: 0; flex-basis: auto; }
            .location-info, .customer-info { min-width: auto; display: flex; justify-content: center; width: 100%; margin-top: var(--spacing-md); font-size: 0.85rem; padding: var(--spacing-sm); }
            .location-info span { font-size: 0.8rem; }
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
             <a href="driver.php" class="logo"><i class="fas fa-shipping-fast"></i> لوحة السائق</a>
             <button class="close-sidebar-btn" id="close-sidebar-btn" aria-label="إغلاق القائمة"><i class="fas fa-times"></i></button>
         </div>
         <nav class="sidebar-mobile-nav">
              <ul>
                  <li><a href="driver.php" class="active-page"><i class="fas fa-tachometer-alt"></i> لوحة التحكم</a></li>
                  <li><a href="#order-history-table"><i class="fas fa-history"></i> سجل الطلبات</a></li>
                  <hr style="border: none; border-top: 1px solid var(--border-color); margin: 1rem 0;">
                  <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
             </ul>
         </nav>
     </aside>

    <header class="top-bar driver-header">
         <div class="container">
             <div class="header-left">
                 <button class="hamburger" id="hamburger-btn" aria-label="فتح القائمة" aria-expanded="false" aria-controls="mobile-sidebar">
                     <i class="fas fa-bars"></i>
                 </button>
                 <a href="driver.php" class="logo"><i class="fas fa-shipping-fast"></i> لوحة السائق</a>
             </div>
             <div class="header-right">
                <div class="driver-info-display">
                    <span>السائق: <strong id="driver-name-placeholder"><?php echo htmlspecialchars($driver_name); ?></strong></span>
                    <a href="logout.php" id="driver-logout-button" class="button button-danger button-sm"><i class="fas fa-sign-out-alt"></i> خروج</a>
                </div>
            </div>
         </div>
    </header>

    <main class="container driver-container main-content">
        <h2><i class="fas fa-route"></i> حالة التوصيل والموقع</h2>

        <div id="connection-status" class="status-box info">
            <i class="fas fa-info-circle"></i> يتم التحقق من أذونات الموقع...
        </div>

         <div id="location-permission-prompt" class="assignment-box info-prompt">
            <i class="fas fa-map-marker-alt"></i>
            <div>
                <h3>إذن الوصول للموقع مطلوب</h3>
                <p>نحتاج إلى إذن للوصول إلى موقعك الحالي لمشاركة موقع التوصيل مع العميل. لن يتم مشاركة موقعك إلا أثناء توصيل طلب نشط.</p>
                <button id="request-location-btn" class="button button-warning"><i class="fas fa-hand-point-up"></i> طلب إذن الموقع</button>
                 <div id="location-error" class="status-box error"></div>
            </div>
        </div>

        <div id="assignment-prompt" class="assignment-box info-prompt">
            <i class="fas fa-clipboard-list"></i>
            <div>
                <h3>أدخل رمز تتبع الطلب</h3>
                <p>أدخل رمز التتبع الكامل للطلب (مثال: ORD123-XYZ) الذي تم تعيينه لك لبدء التتبع.</p>
                <div class="form-group" style="max-width: 300px; margin-bottom: var(--spacing-sm);">
                    <label for="tracking-code-input" class="sr-only">رمز تتبع الطلب</label>
                    <input type="text" id="tracking-code-input" class="form-control" placeholder="مثال: ORD123-XYZ" required>
                </div>
                <button id="assign-order-btn" class="button button-primary"><i class="fas fa-check"></i> تأكيد رمز الطلب</button>
                <div id="assign-error" class="status-box error"></div>
            </div>
        </div>

        <div id="controls" class="assignment-box">
             <h3><i class="fas fa-box"></i> إدارة الطلب: <strong id="current-tracking-code">...</strong></h3>
            <div id="status-buttons">
                 <button id="start-delivery-btn" class="button button-success"> <i class="fas fa-play-circle"></i> بدء التوصيل ومشاركة الموقع </button>
                 <button id="stop-sharing-btn" class="button button-warning"> <i class="fas fa-pause-circle"></i> إيقاف مؤقت للمشاركة </button>
                 <button id="mark-delivered-btn" class="button button-secondary"> <i class="fas fa-check-double"></i> تم التوصيل بنجاح </button>
                 <button id="mark-failed-btn" class="button button-danger"> <i class="fas fa-times-circle"></i> فشل التوصيل </button>
            </div>
             <div style="margin-top: var(--spacing-lg); display: flex; flex-wrap: wrap; gap: var(--spacing-md); justify-content: center;">
                 <div id="location-status" class="location-info"> <i class="fas fa-map-marker-alt"></i> جارٍ مشاركة الموقع... <span id="last-location"></span> </div>
                 <div id="customer-status" class="customer-info"> <i class="fas fa-user-clock"></i> <span id="customer-count">0</span> عميل يتابع الآن. </div>
             </div>
        </div>

         <div id="error-display" class="status-box error"></div>

         <div class="order-history">
             <h3><i class="fas fa-history"></i> سجل الطلبات</h3>
             <?php if ($history_error): ?> <div class="status-box error"><i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($history_error); ?></div>
             <?php elseif (empty($driver_order_history)): ?> <div class="status-box info"><i class="fas fa-info-circle"></i> لا يوجد سجل طلبات لعرضه حالياً.</div>
             <?php else: ?>
                 <table id="order-history-table">
                     <thead> <tr> <th>#</th> <th>رمز التتبع</th> <th>تاريخ الطلب</th> <th>الحالة</th> <th>الإجراءات</th> </tr> </thead>
                     <tbody>
                         <?php foreach ($driver_order_history as $index => $history_order): $status_info = getStatusInfo($history_order['status']); try { $history_date_obj = new DateTime($history_order['order_date']); $history_date_formatted = $history_date_obj->format('Y-m-d H:i'); } catch (Exception $e) { $history_date_formatted = $history_order['order_date']; } ?>
                         <tr> <td><?php echo $index + 1; ?></td> <td class="tracking-code-cell"><?php echo htmlspecialchars($history_order['tracking_code'] ?? 'N/A'); ?></td> <td><?php echo htmlspecialchars($history_date_formatted); ?></td> <td><span class="order-status <?php echo $status_info['class']; ?>"><?php echo htmlspecialchars($status_info['text']); ?></span></td> <td> <span style="color: var(--text-muted-color); font-size: var(--font-size-xs);">مكتمل</span> </td> </tr>
                         <?php endforeach; ?>
                     </tbody>
                 </table>
             <?php endif; ?>
         </div>
    </main>

    <footer class="footer">
        <p>© <?php echo date("Y"); ?> سوق - لوحة السائق</p>
    </footer>

     <div class="popup" id="notificationPopup" role="alert" aria-live="polite">
         <span id="popup-icon"></span>
        <span class="popup-message" id="popup-message">رسالة!</span>
        <button class="popup-close" aria-label="إغلاق الإشعار" type="button"><i class="fas fa-times"></i></button>
    </div>

     <!-- Hidden input for driver ID -->
     <input type="hidden" id="driver-id-data" value="<?php echo htmlspecialchars($driver_id); ?>">

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // --- Configuration ---
            const wsProtocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
            const wsPort = window.location.port ? `:${window.location.port === '80' || window.location.port === '443' ? 8080 : window.location.port}` : ':8080';
            const WEBSOCKET_URL = `${wsProtocol}//${window.location.hostname}${wsPort}`;
            const RECONNECT_DELAY = 5000;
            const LOCATION_UPDATE_INTERVAL = 10000; // 10 seconds

            // --- UI Elements ---
            const connectionStatusDiv = document.getElementById('connection-status');
            const controlsDiv = document.getElementById('controls');
            const assignmentPromptDiv = document.getElementById('assignment-prompt');
            const trackingCodeInput = document.getElementById('tracking-code-input');
            const assignOrderBtn = document.getElementById('assign-order-btn');
            const assignErrorDiv = document.getElementById('assign-error');
            const startDeliveryBtn = document.getElementById('start-delivery-btn');
            const stopSharingBtn = document.getElementById('stop-sharing-btn');
            const markDeliveredBtn = document.getElementById('mark-delivered-btn');
            const markFailedBtn = document.getElementById('mark-failed-btn');
            const locationStatusDiv = document.getElementById('location-status');
            const lastLocationSpan = document.getElementById('last-location');
            const customerStatusDiv = document.getElementById('customer-status');
            const customerCountSpan = document.getElementById('customer-count');
            const errorDisplayDiv = document.getElementById('error-display'); // General errors
            const driverNamePlaceholder = document.getElementById('driver-name-placeholder');
            const driverIdInput = document.getElementById('driver-id-data');
            const currentTrackingCodeSpan = document.getElementById('current-tracking-code');
            const locationPermissionPrompt = document.getElementById('location-permission-prompt');
            const requestLocationBtn = document.getElementById('request-location-btn');
            const locationErrorDiv = document.getElementById('location-error');
            // Shared Header/Sidebar Elements
            const hamburgerBtn = document.getElementById('hamburger-btn');
            const mobileSidebar = document.getElementById('mobile-sidebar');
            const closeSidebarBtn = document.getElementById('close-sidebar-btn');
            const sidebarOverlay = document.getElementById('sidebar-overlay');
            const body = document.body;
            const miniCartPopup = document.getElementById('miniCartPopup'); // Might exist
            const cartIconWrapper = document.querySelector('.cart-icon-wrapper'); // Might exist
            const headerCartCountElement = document.getElementById('header-cart-count'); // Added
            const notificationPopup = document.getElementById('notificationPopup'); // Added
            const notificationMessage = document.getElementById('popup-message'); // Added
            const notificationPopupIcon = document.getElementById('popup-icon'); // Added
            const notificationCloseButton = notificationPopup?.querySelector('.popup-close'); // Added
            let notificationPopupTimeout; // Added

            // --- State ---
            let ws = null;
            const driverInfo = { _id: driverIdInput?.value, name: driverNamePlaceholder?.textContent };
            let currentOrderId = null; let currentTrackingCode = null; let currentOrderStatus = null;
            let watchId = null; let locationIntervalId = null; let lastSentLocation = null; let isSharing = false; let reconnectTimer = null; let customerCount = 0;
            let locationPermissionState = 'prompt'; // 'prompt', 'granted', 'denied'
            let destinationLatLng = null;
            let destinationAddress = '';

            // --- Helper Functions ---
             function updateStatusBox(element, message, statusClass = 'info', showSpinner = false) { if (!element) return; const iconClass = showSpinner ? 'fas fa-spinner fa-spin' : statusClass === 'success' ? 'fas fa-check-circle' : statusClass === 'error' ? 'fas fa-times-circle' : statusClass === 'warning' ? 'fas fa-exclamation-triangle' : 'fas fa-info-circle'; element.innerHTML = `<i class="${iconClass}"></i> ${message}`; element.className = ''; element.classList.add('status-box', statusClass); showElement(element, 'flex'); }
             function displayError(message, targetDiv = errorDisplayDiv) { console.error("Driver Error:", message); if (targetDiv) { updateStatusBox(targetDiv, message, 'error'); } else { alert(`Error: ${message}`); } }
             function hideError(targetDiv = errorDisplayDiv) { if (targetDiv) hideElement(targetDiv); }
             function hideElement(element) { if (element) element.style.display = 'none'; }
             function showElement(element, displayType = 'block') { if (element) element.style.display = displayType; }
             const isMobileView = () => window.innerWidth <= 767;
             const toggleMobileSidebar = (show) => { if (!mobileSidebar || !sidebarOverlay || !hamburgerBtn) return; const isOpen = mobileSidebar.classList.contains('open'); let newState; if (show === true) newState = true; else if (show === false) newState = false; else newState = !isOpen; if (newState) { mobileSidebar.classList.add('open'); sidebarOverlay.classList.add('show'); mobileSidebar.setAttribute('aria-hidden', 'false'); hamburgerBtn.setAttribute('aria-expanded', 'true'); body.classList.add('body-no-scroll'); } else { mobileSidebar.classList.remove('open'); if (sidebarOverlay && !(isMobileView() && miniCartPopup?.classList.contains('show'))) { sidebarOverlay.classList.remove('show'); body.classList.remove('body-no-scroll'); } mobileSidebar.setAttribute('aria-hidden', 'true'); hamburgerBtn.setAttribute('aria-expanded', 'false'); } };
             const toggleMiniCart = (show) => { /* ... (kept for consistency) ... */ };
             const updateHeaderCartCount = (count) => { /* ... (kept for consistency) ... */ };
              // Notification popup functions
              const showNotification = (message, type = 'success', duration = 3500) => { if (!notificationPopup || !notificationMessage || !notificationPopupIcon) return; notificationMessage.textContent = message; notificationPopup.classList.remove('success', 'error', 'show'); void notificationPopup.offsetWidth; if (type === 'success') { notificationPopup.classList.add('success'); notificationPopupIcon.innerHTML = '<i class="fas fa-check-circle"></i>'; } else if (type === 'error') { notificationPopup.classList.add('error'); notificationPopupIcon.innerHTML = '<i class="fas fa-exclamation-triangle"></i>'; } else { notificationPopup.classList.remove('success', 'error'); notificationPopupIcon.innerHTML = '<i class="fas fa-info-circle"></i>'; } notificationPopup.classList.add('show'); clearTimeout(notificationPopupTimeout); notificationPopupTimeout = setTimeout(hideNotification, duration); };
              const hideNotification = () => { if (notificationPopup) notificationPopup.classList.remove('show'); };

            // --- WebSocket Logic ---
            function connectWebSocket() { if (!driverInfo._id || !currentOrderId) { console.warn("WS Conn Failed: Driver/Order ID missing."); updateStatusBox(connectionStatusDiv, 'لا يمكن الاتصال: معلومات ناقصة', 'warning'); return; } if (ws && (ws.readyState === WebSocket.OPEN || ws.readyState === WebSocket.CONNECTING)) return; clearTimeout(reconnectTimer); hideError(); updateStatusBox(connectionStatusDiv, 'جاري الاتصال بخادم التتبع...', 'info', true); try { ws = new WebSocket(WEBSOCKET_URL); } catch (error) { console.error("WS Creation Error:", error); displayError("فشل إنشاء اتصال WebSocket."); return; } ws.onopen = () => { console.log("WS Connected"); updateStatusBox(connectionStatusDiv, 'متصل', 'success'); sendMessage({ type: 'identify', orderId: currentOrderId, driverId: driverInfo._id, role: 'driver' }); if (currentOrderStatus === 'on_the_way' && !isSharing) { startLocationWatchAndSend(); } else { updateUIState(); } }; ws.onmessage = (event) => { try { const data = JSON.parse(event.data); if (data.type === 'peer_update' && data.role === 'customer' && data.orderId == currentOrderId) { customerCount = data.count; updateCustomerCountDisplay(); } else if (data.type === 'error') { displayError(`خطأ من الخادم: ${data.message}`); } else if (data.type === 'identified') { sendMessage({ type: 'get_customer_count' }); } else if (data.type === 'customer_count') { customerCount = data.count; updateCustomerCountDisplay(); } } catch (e) { console.error("WS Msg Error:", e); } }; ws.onerror = (error) => { console.error("WebSocket Error:", error); updateStatusBox(connectionStatusDiv, 'خطأ اتصال (تحقق من الخادم/المنفذ/الجدار الناري)', 'error'); }; ws.onclose = (event) => { console.log(`WS Closed (Code: ${event.code}, Reason: ${event.reason || 'N/A'})`); ws = null; stopSendingLocationUpdates(); customerCount = 0; updateCustomerCountDisplay(); const cleanClose = (event.code === 1000 && ['Order Delivered', 'Order Failed', 'Assignment Changed', ''].includes(event.reason?.toString())) || event.code === 1001; if (cleanClose) { updateStatusBox(connectionStatusDiv, 'تم إنهاء الاتصال', 'info'); } else { if (['assigned', 'on_the_way'].includes(currentOrderStatus)) { updateStatusBox(connectionStatusDiv, `انقطع الاتصال (Code: ${event.code}).`, 'warning'); } } updateUIState(); }; }
            function sendMessage(data) { if (ws && ws.readyState === WebSocket.OPEN) { try { const messageToSend = { ...data, orderId: currentOrderId, driverId: driverInfo._id, ts: Date.now() }; ws.send(JSON.stringify(messageToSend)); } catch (e) { displayError("فشل إرسال الرسالة"); console.error(e); } } else { console.warn("WS not open, cannot send:", data.type); } }
            function disconnectWebSocket(reason = "Manual disconnect") { if (ws) ws.close(1000, reason); }

            // --- Geolocation Logic ---
            function startLocationWatchAndSend() { if (locationPermissionState !== 'granted') { displayError("لا يمكن بدء المشاركة. لم يتم منح إذن الموقع."); return; } if (watchId) { if (!locationIntervalId) startSendingLocationUpdates(); return; } if (!('geolocation' in navigator)) { displayError("خدمة تحديد المواقع غير مدعومة."); return; } console.log("Starting geolocation watch..."); showElement(locationStatusDiv, 'inline-flex'); lastLocationSpan.textContent = "(بحث...)"; isSharing = true; updateUIState(); const geoOptions = { enableHighAccuracy: true, maximumAge: 5000, timeout: 15000 }; watchId = navigator.geolocation.watchPosition( (position) => { const { latitude, longitude } = position.coords; lastSentLocation = { lat: latitude, lng: longitude }; lastLocationSpan.textContent = `(${latitude.toFixed(4)}, ${longitude.toFixed(4)})`; if (!locationIntervalId) startSendingLocationUpdates(); }, (error) => { console.error("Geolocation Error:", error.code, error.message); let msg = `فشل تحديد الموقع: ${error.message}`; if (error.code === 1) msg = "فشل تحديد الموقع: رفض المستخدم الإذن."; else if (error.code === 2) msg = "فشل تحديد الموقع: الشبكة/القمر الصناعي غير متاح."; else if (error.code === 3) msg = "فشل تحديد الموقع: استغرق الطلب وقتًا طويلاً."; displayError(msg); isSharing = false; stopLocationWatchAndSend(false); locationPermissionState = 'denied'; updateStatusBox(connectionStatusDiv, msg, 'error'); updateUIState(); }, geoOptions ); startSendingLocationUpdates(); }
            function stopLocationWatchAndSend(notifyServer = true) { stopGeolocationWatch(); stopSendingLocationUpdates(); isSharing = false; lastSentLocation = null; updateUIState(); hideElement(locationStatusDiv); if (notifyServer && currentOrderId) { sendMessage({ type: 'status_update', status: 'sharing_paused_by_driver' }); } }
            function stopGeolocationWatch() { if (watchId !== null) { navigator.geolocation.clearWatch(watchId); watchId = null; console.log("Stopped geo watch.");} }
            function stopSendingLocationUpdates() { if (locationIntervalId !== null) { clearInterval(locationIntervalId); locationIntervalId = null; console.log("Stopped sending interval.");} }
            function startSendingLocationUpdates() { stopSendingLocationUpdates(); console.log(`Starting location sending interval (${LOCATION_UPDATE_INTERVAL / 1000}s)...`); locationIntervalId = setInterval(() => { if (lastSentLocation && isSharing && ws && ws.readyState === WebSocket.OPEN) { sendMessage({ type: 'location_update', ...lastSentLocation }); } else if (!isSharing || !ws || ws.readyState !== WebSocket.OPEN) { stopSendingLocationUpdates(); } }, LOCATION_UPDATE_INTERVAL); }

            // --- UI State Management ---
            function updateUIState() {
                const isConnected = ws && ws.readyState === WebSocket.OPEN;
                hideElement(locationPermissionPrompt); hideElement(assignmentPromptDiv); hideElement(controlsDiv); hideElement(locationStatusDiv); hideElement(customerStatusDiv); hideError(assignErrorDiv); hideError(locationErrorDiv); hideError(errorDisplayDiv);

                if (locationPermissionState === 'denied') {
                    updateStatusBox(connectionStatusDiv, 'تم رفض إذن الموقع.', 'error');
                    locationErrorDiv.textContent = 'يرجى تمكين إذن الموقع للمتابعة.';
                    showElement(locationPermissionPrompt); if(requestLocationBtn) requestLocationBtn.disabled = true;
                } else if (locationPermissionState === 'prompt') {
                    showElement(locationPermissionPrompt); updateStatusBox(connectionStatusDiv, 'يرجى منح إذن الوصول للموقع.', 'warning');
                } else if (locationPermissionState === 'granted') {
                    if (currentOrderId) { // Order Assigned
                        showElement(controlsDiv); if(currentTrackingCodeSpan) currentTrackingCodeSpan.textContent = currentTrackingCode || 'N/A';
                        if(isConnected) { updateStatusBox(connectionStatusDiv, 'متصل', 'success'); } else if (ws && ws.readyState === WebSocket.CONNECTING) { updateStatusBox(connectionStatusDiv, 'جاري الاتصال...', 'info', true); } else { updateStatusBox(connectionStatusDiv, 'غير متصل بخادم التتبع.', 'warning'); }
                        hideElement(startDeliveryBtn); hideElement(stopSharingBtn); hideElement(markDeliveredBtn); hideElement(markFailedBtn);
                        if (currentOrderStatus === 'assigned') { showElement(startDeliveryBtn, 'inline-flex'); showElement(markFailedBtn, 'inline-flex'); startDeliveryBtn.disabled = !isConnected; markFailedBtn.disabled = !isConnected; }
                        else if (currentOrderStatus === 'on_the_way') { showElement(stopSharingBtn, 'inline-flex'); showElement(markDeliveredBtn, 'inline-flex'); showElement(markFailedBtn, 'inline-flex'); stopSharingBtn.disabled = !isConnected || !isSharing; markDeliveredBtn.disabled = !isConnected; markFailedBtn.disabled = !isConnected; showElement(locationStatusDiv, isSharing ? 'inline-flex' : 'none'); showElement(customerStatusDiv, isConnected ? 'inline-flex' : 'none'); }
                    } else { // No Active Order
                        showElement(assignmentPromptDiv); updateStatusBox(connectionStatusDiv, 'الموقع مفعل. جاهز لاستلام رمز تتبع الطلب.', 'info');
                    }
                } else { // Still Checking Permissions
                     updateStatusBox(connectionStatusDiv, 'الرجاء الانتظار...', 'info', true);
                }
                updateCustomerCountDisplay();
           }
           function updateCustomerCountDisplay() { if (customerCountSpan) customerCountSpan.textContent = customerCount; if (customerStatusDiv) showElement(customerStatusDiv, (ws?.readyState === WebSocket.OPEN && currentOrderStatus === 'on_the_way') ? 'inline-flex' : 'none'); }

            // --- AJAX API Call ---
            async function driverApiRequest(action, data = {}) {
                 const url = `driver.php?ajax=driver&action=${action}`;
                 const options = { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(data) };
                 const buttons = Array.from(document.querySelectorAll('#controls button, #assign-order-btn'));
                 buttons.forEach(btn => btn.disabled = true);
                 try {
                     const response = await fetch(url, options);
                     let responseData = {};
                     try { responseData = await response.json(); }
                     catch (jsonError) { if (!response.ok) { throw new Error(`خطأ في الخادم (${response.status} ${response.statusText}).`); } else { throw new Error("استجابة غير متوقعة من الخادم."); } }

                     if (!response.ok) {
                         let errMsg = responseData.message || `خطأ في الشبكة (${response.status})`;
                         if (response.status === 401 || responseData.message === 'Driver session not found.') {
                             errMsg = 'انتهت صلاحية الجلسة. يرجى تسجيل الدخول مرة أخرى.';
                             displayError(errMsg, errorDisplayDiv);
                             setTimeout(() => { window.location.href = 'login.php'; }, 3500);
                             return { success: false, message: errMsg, sessionExpired: true };
                         }
                         throw new Error(errMsg);
                     }
                     if (!responseData.success) { throw new Error(responseData.message || `فشل طلب ${action}.`); }
                     return responseData;
                 } catch (error) {
                     console.error(`Driver API Error (${action}):`, error);
                     if (!error.message?.includes('انتهت صلاحية الجلسة')) {
                          displayError(error.message, action === 'verify_assign_order' ? assignErrorDiv : errorDisplayDiv);
                     }
                     return { success: false, message: error.message };
                 } finally {
                     const sessionExpired = errorDisplayDiv?.textContent.includes('انتهت صلاحية الجلسة');
                      if (!sessionExpired) {
                          buttons.forEach(btn => btn.disabled = false);
                          updateUIState();
                      }
                 }
            }

            // --- Button Event Listeners ---
            function requestLocationPermission() { if (!('geolocation' in navigator)) { displayError("خدمة تحديد المواقع غير مدعومة.", locationErrorDiv); return; } hideError(locationErrorDiv); updateStatusBox(connectionStatusDiv, 'في انتظار إذن الموقع...', 'info', true); navigator.geolocation.getCurrentPosition( (position) => { console.log("Location permission granted via button."); locationPermissionState = 'granted'; hideElement(locationPermissionPrompt); updateUIState(); }, (error) => { console.error("Geolocation permission error:", error.code, error.message); locationPermissionState = 'denied'; let message = "فشل الحصول على إذن الموقع."; if (error.code === 1) message = "تم رفض إذن الوصول للموقع."; else if (error.code === 2) message = "لم يتمكن المتصفح من تحديد موقعك."; else if (error.code === 3) message = "استغرق طلب الإذن وقتًا طويلاً."; displayError(message, locationErrorDiv); updateUIState(); }, { timeout: 15000, enableHighAccuracy: true } ); }
            if (requestLocationBtn) requestLocationBtn.addEventListener('click', requestLocationPermission);

             async function handleAssignOrder(event) {
                 event?.preventDefault(); // Prevent default if called from keypress event on form
                 const inputTrackingCode = trackingCodeInput.value.trim().toUpperCase();
                 // Allow slightly more flexible pattern if needed, e.g. ORD123-ABC1
                 const pattern = /^ORD\d+-[A-Z0-9]{3,10}$/i;
                 if (!inputTrackingCode || !pattern.test(inputTrackingCode)) { displayError("يرجى إدخال رمز تتبع صحيح (مثل ORD123-XYZ).", assignErrorDiv); return; }
                 hideError(assignErrorDiv);
                 const result = await driverApiRequest('verify_assign_order', { trackingCode: inputTrackingCode });
                 if (result.success) {
                     currentOrderId = result.orderId; currentOrderStatus = result.status; currentTrackingCode = result.trackingCode;
                     if(result.destination?.lat && result.destination?.lng) { destinationLatLng = L.latLng(result.destination.lat, result.destination.lng); destinationAddress = result.destination.address || ''; } else { destinationLatLng = null; destinationAddress = ''; console.warn("Destination coordinates not received."); }
                     connectWebSocket(); updateUIState(); trackingCodeInput.value = '';
                     showNotification(result.message || 'تم تخصيص الطلب بنجاح.', 'success'); // Show success notification
                } /* Error displayed by driverApiRequest */
            }
             if (assignOrderBtn && trackingCodeInput) { assignOrderBtn.addEventListener('click', handleAssignOrder); trackingCodeInput.addEventListener('keypress', (e) => { if (e.key === 'Enter'){ e.preventDefault(); handleAssignOrder(); } }); }

             if (startDeliveryBtn) { startDeliveryBtn.addEventListener('click', async () => { if (currentOrderStatus !== 'assigned' || !isConnected()) return; hideError(); const result = await driverApiRequest('update_status', { orderId: currentOrderId, newStatus: 'on_the_way' }); if (result.success) { currentOrderStatus = 'on_the_way'; sendMessage({ type: 'status_update', status: 'on_the_way', message: 'السائق بدأ التوصيل!' }); startLocationWatchAndSend(); } }); }
             if (stopSharingBtn) { stopSharingBtn.addEventListener('click', () => { if (!isSharing) return; stopLocationWatchAndSend(true); }); }
             if (markDeliveredBtn) { markDeliveredBtn.addEventListener('click', async () => { if (currentOrderStatus !== 'on_the_way' || !isConnected()) return; if (confirm("هل تؤكد تسليم الطلب؟")) { hideError(); stopLocationWatchAndSend(false); const result = await driverApiRequest('update_status', { orderId: currentOrderId, newStatus: 'delivered' }); if (result.success) { sendMessage({ type: 'status_update', status: 'delivered', message: 'تم توصيل الطلب بنجاح!' }); disconnectWebSocket('Order Delivered'); resetToAssignmentState('تم التسليم بنجاح!'); } else if (!result.sessionExpired) { if(currentOrderStatus === 'on_the_way') startLocationWatchAndSend(); } } }); }
             if (markFailedBtn) { markFailedBtn.addEventListener('click', async () => { if (!['assigned', 'on_the_way'].includes(currentOrderStatus) || !isConnected()) return; const reason = prompt("سبب فشل التوصيل (اختياري):", ""); if (reason === null) return; if (confirm("هل تؤكد فشل تسليم الطلب؟")) { hideError(); stopLocationWatchAndSend(false); const result = await driverApiRequest('update_status', { orderId: currentOrderId, newStatus: 'failed' }); if (result.success) { sendMessage({ type: 'status_update', status: 'failed', message: `فشل توصيل الطلب.${reason ? ` السبب: ${reason}` : ''}` }); disconnectWebSocket('Order Failed'); resetToAssignmentState('تم تسجيل فشل التوصيل.'); } else if (!result.sessionExpired) { if(currentOrderStatus === 'on_the_way') startLocationWatchAndSend(); } } }); }

            function resetToAssignmentState(connectionMessage) {
                 currentOrderId = null; currentOrderStatus = null; currentTrackingCode = null; isSharing = false; customerCount = 0; destinationLatLng = null; destinationAddress = ''; stopLocationWatchAndSend(false);
                 if (currentTrackingCodeSpan) currentTrackingCodeSpan.textContent = '...';
                 if (trackingCodeInput) trackingCodeInput.value = '';
                 updateStatusBox(connectionStatusDiv, `<i class="fas fa-info-circle"></i> ${connectionMessage || 'جاهز للطلب التالي.'}`, 'info');
                 updateUIState();
            }

            const isConnected = () => ws && ws.readyState === WebSocket.OPEN;

            // --- Initial Setup ---
            function initialize() {
                 if (!driverInfo._id) { displayError("خطأ: لم يتم العثور على معلومات السائق."); return; }
                 updateStatusBox(connectionStatusDiv, 'يتم التحقق من أذونات الموقع...', 'info', true);
                 if (navigator.permissions && navigator.permissions.query) {
                     navigator.permissions.query({name:'geolocation'}).then(permissionStatus => {
                         locationPermissionState = permissionStatus.state; updateUIState();
                         permissionStatus.onchange = () => { locationPermissionState = permissionStatus.state; updateUIState(); };
                     }).catch(error => { locationPermissionState = 'prompt'; updateUIState(); });
                 } else { locationPermissionState = 'prompt'; updateUIState(); }
            }
            initialize();

             // --- Shared Component Listeners ---
             hamburgerBtn?.addEventListener('click', () => toggleMobileSidebar());
             closeSidebarBtn?.addEventListener('click', () => toggleMobileSidebar(false));
             sidebarOverlay?.addEventListener('click', () => { if (mobileSidebar?.classList.contains('open')) toggleMobileSidebar(false); if (isMobileView() && miniCartPopup?.classList.contains('show')) toggleMiniCart(false); });
             const sidebarLinks = mobileSidebar?.querySelectorAll('.sidebar-mobile-nav a');
             sidebarLinks?.forEach(link => { link.addEventListener('click', () => { setTimeout(() => toggleMobileSidebar(false), 200); }); });
             // MiniCart (optional)
             // cartIconLink?.addEventListener('click', (e) => { e.preventDefault(); toggleMiniCart(); });
             // miniCartCloseButton?.addEventListener('click', () => toggleMiniCart(false));
             // document.addEventListener('click', (e) => { if (miniCartPopup?.classList.contains('show')) { if (!miniCartPopup.contains(e.target) && !cartIconWrapper?.contains(e.target)) { if (!isMobileView()) { toggleMiniCart(false); } } } });
             // Notification popup close
            if (notificationCloseButton) { notificationCloseButton.addEventListener('click', hideNotification); }
             // Image error handling
             document.addEventListener('error', (e) => { if (e.target.tagName === 'IMG' && e.target.src !== '<?php echo DEFAULT_PRODUCT_IMG; ?>') { console.warn(`Failed to load image: ${e.target.src}. Replacing with default.`); e.target.onerror = null; e.target.src = '<?php echo DEFAULT_PRODUCT_IMG; ?>'; } }, true);
             // No initial cart count fetch needed here

        }); // End DOMContentLoaded
    </script>

</body>
</html>