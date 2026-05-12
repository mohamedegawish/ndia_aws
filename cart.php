<?php
session_start(); // MUST be the very first thing

// Define base paths for images - Use paths consistent with other pages
define('LOGO_BASE_PATH', 'storage/img/');
define('PRODUCT_IMG_BASE_PATH', 'company/uploads/products/');
define('DEFAULT_PRODUCT_IMG', 'images/default-product.jpg'); // Ensure this default image exists

require_once 'conn.php'; // Include connection

// Helper function to get DB connection (consistent with other pages)
function getDbConnection() {
    static $conn_cart = null; // Use a unique static variable name
    // If connection is null or closed, try to establish/re-establish
    if ($conn_cart === null || !$conn_cart instanceof mysqli || $conn_cart->ping() === false) {
        // Need to use the global $conn defined in conn.php if it exists
        global $conn; // Use the global $conn potentially defined in conn.php
        // If global $conn isn't set or invalid, try including conn.php again
        if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
            require_once 'conn.php'; // Re-include conn.php
             if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
                 error_log("Database connection failed in getDbConnection (cart.php): " . ($conn->connect_error ?? 'Unknown error'));
                 $conn_cart = null;
                 return null; // Return null on failure
             }
        }
        mysqli_set_charset($conn, "utf8mb4"); // Ensure UTF-8 on new/re-established connection
        $conn_cart = $conn; // Assign the valid global connection to the static variable
    }
    return $conn_cart;
}


// --- AJAX CART HANDLER ---
// This block handles cart updates requested via JavaScript fetch
if (isset($_GET['ajax']) && $_GET['ajax'] === 'cart') {
    header('Content-Type: application/json; charset=utf-8'); // Set JSON header

    // Initialize cart in session if it doesn't exist
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $action = $_GET['action'] ?? '';
    $response = ['success' => false, 'message' => 'Invalid action', 'cart_items' => [], 'total_count' => 0, 'subtotal' => 0.00];
    $conn_ajax = getDbConnection(); // Get connection for potential validation if needed

    switch ($action) {
        case 'get':
            $response['success'] = true;
            $response['message'] = 'Cart data retrieved.';
            // Calculation happens below
            break;

        case 'update':
            $input = json_decode(file_get_contents('php://input'), true);
            $productId = isset($input['product_id']) ? filter_var($input['product_id'], FILTER_VALIDATE_INT) : 0;
            $quantity = isset($input['quantity']) ? filter_var($input['quantity'], FILTER_VALIDATE_INT) : 0;

            if ($productId > 0 && isset($_SESSION['cart'][$productId])) {
                 // Optional: Validate against DB stock here if needed using $conn_ajax
                if ($quantity > 0) {
                    $_SESSION['cart'][$productId]['quantity'] = $quantity;
                    $response['success'] = true;
                    $response['message'] = 'تم تحديث كمية المنتج.';
                } elseif ($quantity <= 0) { // Treat 0 or less as removal
                    $productName = $_SESSION['cart'][$productId]['name'];
                    unset($_SESSION['cart'][$productId]);
                    $response['success'] = true;
                    $response['message'] = 'تمت إزالة المنتج "' . htmlspecialchars($productName) . '" من السلة.';
                } else {
                     $response['message'] = 'كمية غير صالحة.';
                }
            } else {
                $response['message'] = 'المنتج غير موجود في السلة أو معرف غير صالح.';
            }
            break;

        case 'remove':
            $input = json_decode(file_get_contents('php://input'), true);
            $productId = isset($input['product_id']) ? filter_var($input['product_id'], FILTER_VALIDATE_INT) : 0;

            if ($productId > 0 && isset($_SESSION['cart'][$productId])) {
                $productName = $_SESSION['cart'][$productId]['name'];
                unset($_SESSION['cart'][$productId]);
                $response['success'] = true;
                $response['message'] = 'تمت إزالة المنتج "' . htmlspecialchars($productName) . '" من السلة.';
            } else {
                $response['message'] = 'المنتج غير موجود في السلة أو معرف غير صالح.';
            }
            break;
        // Note: 'add' action is handled by index.php or product_details.php usually
    }

    // Calculate totals and prepare final response for ALL relevant actions ('get', successful 'update', successful 'remove')
    if ($action === 'get' || $response['success']) {
        $total_count = 0;
        $subtotal = 0.00;
        // Re-validate prices against DB here if necessary (more secure)
        foreach ($_SESSION['cart'] as $item) {
            // Ensure quantity is numeric before calculation
             $item_quantity = filter_var($item['quantity'] ?? 0, FILTER_VALIDATE_INT);
             $item_price = filter_var($item['price'] ?? 0, FILTER_VALIDATE_FLOAT);

            if ($item_quantity > 0 && $item_price > 0) {
                $total_count += $item_quantity;
                $subtotal += $item_price * $item_quantity;
            } else {
                 // Handle potential invalid item data (e.g., remove it or log an error)
                 error_log("Invalid cart item data found for ID: " . ($item['id'] ?? 'Unknown'));
                 // Optionally remove invalid item: unset($_SESSION['cart'][$item['id']]);
            }
        }
        $response['cart_items'] = array_values($_SESSION['cart']); // Return as indexed array for JS
        $response['total_count'] = $total_count;
        $response['subtotal'] = number_format($subtotal, 2, '.', ''); // Use dot for decimal
        // Ensure success is true if action was 'get', even if cart is empty
        if ($action === 'get') {
            $response['success'] = true;
        }
    }

    // Output JSON and stop script execution
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// --- REGULAR PAGE LOAD LOGIC ---
// Cart data will be loaded via AJAX on the client-side

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>عربة التسوق - سوق</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        /* --- PASTE ALL CSS FROM index.php HERE --- */
        :root {
            --primary-color: #4A3AFF; /* Vibrant Blue/Purple */
            --secondary-color: #34C759; /* Green for success/price */
            --accent-color: #dc3545; /* Red for remove */
            --text-color: #1A202C; /* Dark Gray */
            --text-light: #4A5568; /* Medium Gray */
            --text-muted-color: #6b7280; /* Muted text */
            --bg-color: #F7FAFC; /* Very Light Gray */
            --light-color: #f8fafc; /* Use for cart background maybe */
            --card-bg: #FFFFFF; /* White */
            --border-color: #E2E8F0; /* Light Gray Border */
            --muted-bg: #e2e8f0;
            --muted-text: #a0aec0;
            --muted-border: #cbd5e0;
            --border-radius-sm: 4px;
            --border-radius: 8px;
            --border-radius-lg: 12px;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 20px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s ease-in-out;
            --font-sans: 'Noto Kufi Arabic', sans-serif;
            --sidebar-width-desktop: 280px;
            --header-height: 70px;
            --sidebar-width: 280px; /* Added for mobile */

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

        /* Reset and Base Styles */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; font-size: 16px; }
        body { font-family: var(--font-sans); background-color: var(--light-color); /* Changed bg for cart page */ color: var(--text-color); line-height: 1.6; display: flex; flex-direction: column; min-height: 100vh; position: relative; overflow-x: hidden; }
        body.body-no-scroll { overflow-y: hidden; }
        img { max-width: 100%; height: auto; display: block; }
        a { color: var(--primary-color); text-decoration: none; transition: var(--transition); }
        a:hover { color: #3a2ddc; }
        button { font-family: inherit; cursor: pointer; border: none; background: none; padding: 0; color: inherit; }
        input, select, textarea { font-family: inherit; font-size: 1rem; }
        .container { width: 100%; max-width: 1100px; /* Max width for cart page */ margin: 0 auto; padding: 0 var(--spacing-md); }

        /* Button Styles */
        .button { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.6rem 1.2rem; border-radius: var(--border-radius); font-size: 0.9rem; font-weight: var(--font-weight-medium); text-align: center; transition: var(--transition); cursor: pointer; border: 1px solid transparent; white-space: nowrap; }
        .button-primary { background: var(--primary-color); color: #fff; border-color: var(--primary-color); }
        .button-primary:hover:not(:disabled) { background: #3a2ddc; border-color: #3a2ddc; }
        .button-primary:disabled { background: #a5a0ff; border-color: #a5a0ff; cursor: not-allowed; opacity: 0.7;}
        .button-outline { background: transparent; color: var(--primary-color); border: 1px solid var(--primary-color); }
        .button-outline:hover:not(:disabled) { background: rgba(74, 58, 255, 0.1); }
        .button-outline:disabled { color: #a5a0ff; border-color: #a5a0ff; cursor: not-allowed; opacity: 0.7; }
        .button-secondary { background: var(--secondary-color); color: #fff; border-color: var(--secondary-color); }
        .button-secondary:hover:not(:disabled) { background: #218838; border-color: #218838; }

        /* Layout Structure (Only main content differs) */
        .page-wrapper { display: flex; flex: 1; }
        /* Sidebar not needed on cart page */
        .main-content { flex: 1; padding: 1.5rem 1rem; min-width: 0; }

        /* Header Styles */
        .top-bar { background: var(--card-bg); box-shadow: var(--shadow-sm); padding: 0.5rem 0; position: sticky; top: 0; z-index: 1100; height: var(--header-height); }
        .top-bar .container { display: flex; align-items: center; justify-content: space-between; gap: 1rem; position: relative; width: 100%;} /* Ensure container takes width */
        .header-left { display: flex; align-items: center; gap: 1rem; }
        .header-center { flex: 1; display: flex; justify-content: center; min-width: 0; }
        .header-right { display: flex; align-items: center; gap: 1rem; }
        .hamburger { display: none; font-size: 1.5rem; color: var(--text-color); padding: 0.5rem; margin-right: -0.5rem; background: none; border: none; }
        .hamburger:hover { color: var(--primary-color); }
        .logo { font-size: 1.75rem; font-weight: 700; color: var(--primary-color); flex-shrink: 0; margin-left: 1rem; text-decoration: none;}
        .nav-menu { display: block; } /* Show on desktop */
        .nav-menu ul { list-style: none; display: flex; gap: 1.5rem; margin: 0; padding: 0; }
        .nav-menu a { color: var(--text-light); font-size: 1rem; font-weight: 500; padding: 0.5rem 0; text-decoration: none;}
        .nav-menu a:hover, .nav-menu a.active { color: var(--primary-color); }
        .search-bar { display: flex; max-width: 500px; width: 100%; }
        .search-bar input { flex: 1; padding: 0.6rem 1rem; border: 1px solid var(--border-color); border-radius: var(--border-radius) 0 0 var(--border-radius); font-size: 0.9rem; transition: var(--transition); min-width: 100px; border-left: none;}
        .search-bar input:focus { outline: none; border-color: var(--primary-color); box-shadow: 0 0 0 2px rgba(74, 58, 255, 0.2); z-index: 1;}
        .search-bar button { background: var(--primary-color); color: #fff; padding: 0.6rem 1rem; border-radius: 0 var(--border-radius) var(--border-radius) 0; font-size: 1rem; transition: var(--transition); margin-right: -1px; border: none;}
        .search-bar button:hover { background: #3a2ddc; }
        .header-actions { display: flex; align-items: center; gap: 1rem; }
        .action-link { color: var(--text-light); font-size: 1.25rem; position: relative; padding: 0.5rem; text-decoration: none;}
        .action-link:hover { color: var(--primary-color); }
        .cart-icon-wrapper { position: relative; }
        .cart-count { position: absolute; top: 0px; left: -8px; background: var(--secondary-color); color: #fff; border-radius: 50%; padding: 2px 6px; font-size: 0.7rem; font-weight: bold; line-height: 1; min-width: 18px; text-align: center; display: inline-block; }
        .cart-count:empty { display: none; }
        .cart-icon.active-page { color: var(--primary-color); cursor: default; } /* Style for current page */

        /* Mobile Sidebar (Off-canvas Menu) */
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
        .sidebar-mobile-nav a:hover, .sidebar-mobile-nav a.active { background: rgba(74, 58, 255, 0.1); color: var(--primary-color); }
        .sidebar-mobile-nav a i { margin-left: 0.75rem; width: 20px; text-align: center; }
        .sidebar-mobile-actions { margin-top: auto; padding-top: 1.5rem; display: flex; flex-direction: column; gap: 1rem; }
        .sidebar-mobile-actions .button { width: 100%; }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 1150; opacity: 0; visibility: hidden; transition: opacity 0.4s ease-in-out, visibility 0s 0.4s linear; }
        .sidebar-overlay.show { opacity: 1; visibility: visible; transition: opacity 0.4s ease-in-out; }

        /* Status Messages */
        .status-message { padding: var(--spacing-md) var(--spacing-lg); margin-bottom: var(--spacing-lg); border: 1px solid transparent; border-radius: var(--border-radius-sm); text-align: center; }
        .status-message.info { color: #0c5460; background-color: #d1ecf1; border-color: #bee5eb; }
        .status-message.muted { color: var(--text-muted-color); background-color: #f8f9fa; border-color: var(--border-color); padding: var(--spacing-xl); }
        .status-message.muted i { display: block; margin-bottom: var(--spacing-md); color: var(--muted-text); opacity: 0.7; }
        .status-message.alert-danger { color: #721c24; background-color: #f8d7da; border-color: #f5c6cb; text-align: right; }
         .status-message.alert-danger i { margin-left: var(--spacing-sm); }

        /* Mini Cart Popup */
        .mini-cart-popup {
            /* Desktop styles */
            position: absolute; top: calc(100% + 10px); left: 0; width: 340px; max-width: calc(100vw - 2rem); background: var(--card-bg); border-radius: var(--border-radius); box-shadow: var(--shadow-lg); z-index: 1150; opacity: 0; visibility: hidden; transform: translateY(15px); transition: opacity 0.3s ease, transform 0.3s ease, visibility 0s 0.3s linear; display: flex; flex-direction: column; max-height: 450px;
        }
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

        /* Notification Popup */
        .popup { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%) translateY(100px); background: var(--text-color); color: #fff; padding: 0.8rem 1.5rem; border-radius: var(--border-radius); box-shadow: var(--shadow-lg); display: flex; align-items: center; gap: 0.75rem; z-index: 1300; opacity: 0; visibility: hidden; transition: transform 0.4s ease-in-out, opacity 0.4s ease-in-out, visibility 0s 0.4s linear; min-width: 280px; max-width: 90%; text-align: center; }
        .popup.show { opacity: 1; visibility: visible; transform: translateX(-50%) translateY(0); transition: transform 0.4s ease-in-out, opacity 0.4s ease-in-out; }
        .popup.success { background-color: var(--secondary-color); }
        .popup.error { background-color: #E53E3E; }
        .popup i { font-size: 1.2rem; }
        .popup-message { flex-grow: 1; font-size: 0.9rem; }
        .popup-close { font-size: 1.5rem; color: rgba(255, 255, 255, 0.7); margin-right: -0.5rem; padding: 0.25rem; background: none; border: none; }
        .popup-close:hover { color: #fff; }

        /* Footer */
        .footer { background: var(--text-color); color: #A0AEC0; text-align: center; padding: 1.5rem 1rem; margin-top: auto; font-size: 0.9rem; }

        /* --- Cart Specific Styles --- */
        .cart-container { margin-top: var(--spacing-xl); margin-bottom: var(--spacing-xl); }
        .cart-container h2 { text-align: center; margin-bottom: var(--spacing-xl); font-weight: var(--font-weight-bold); color: var(--dark-color); }
        #cart-items-container { margin-bottom: var(--spacing-xl); border: 1px solid var(--border-color); border-radius: var(--border-radius-lg); background-color: var(--card-bg); box-shadow: var(--box-shadow-sm); overflow: hidden; }
        #cart-items { padding: 0; }
        .cart-item { display: flex; align-items: center; padding: var(--spacing-md); border-bottom: 1px solid var(--border-color); gap: var(--spacing-md); }
        #cart-items .cart-item:last-child { border-bottom: none; }
        .cart-item-image img { width: 90px; height: 90px; object-fit: contain; border-radius: var(--border-radius-sm); border: 1px solid var(--border-color); background-color: #fff; flex-shrink: 0; }
        .cart-item-details { flex-grow: 1; display: flex; flex-direction: column; justify-content: center; padding: 0 var(--spacing-sm); min-width: 150px; }
        .cart-item-details h3 { font-size: var(--font-size-base); font-weight: var(--font-weight-medium); margin: 0 0 var(--spacing-sm) 0; color: var(--text-color); line-height: 1.4; }
        .cart-item-details .price { font-size: var(--font-size-sm); color: var(--text-muted-color); }
        .cart-item-details .price strong { color: var(--text-color); font-weight: var(--font-weight-medium); }
        .cart-item-quantity { display: flex; align-items: center; gap: var(--spacing-sm); font-size: var(--font-size-sm); min-width: 130px; justify-content: center; }
        .quantity-btn { background-color: #fff; border: 1px solid var(--border-color); color: var(--primary-color); cursor: pointer; font-size: 1.1rem; font-weight: bold; width: 30px; height: 30px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; line-height: 1; transition: background-color 0.2s, color 0.2s, border-color 0.2s; padding: 0; user-select: none; }
        .quantity-btn:hover:not(:disabled) { background-color: var(--primary-color); color: white; border-color: var(--primary-color); }
        .quantity-btn:disabled { opacity: 0.5; cursor: not-allowed; background-color: var(--muted-bg); color: var(--muted-text); border-color: var(--muted-border); }
        .quantity-value { font-weight: var(--font-weight-medium); color: var(--text-color); min-width: 30px; text-align: center; font-size: var(--font-size-base); padding: 0 5px; }
        .cart-item-total { font-weight: var(--font-weight-bold); min-width: 120px; text-align: left; font-size: var(--font-size-base); color: var(--primary-color); }
        .cart-item-remove button { background: none; border: none; color: var(--accent-color); cursor: pointer; font-size: var(--font-size-lg); padding: var(--spacing-sm); transition: color 0.2s ease, transform 0.2s ease; line-height: 1; }
        .cart-item-remove button:hover:not(:disabled),
        .cart-item-remove button:focus:not(:disabled) { color: #a02330; transform: scale(1.1); outline: none; }
        .cart-item-remove button:disabled { opacity: 0.5; cursor: not-allowed; color: var(--muted-text); transform: none; }
        .cart-summary { background-color: var(--card-bg); border-radius: var(--border-radius-lg); padding: var(--spacing-lg) var(--spacing-xl); max-width: 450px; margin: var(--spacing-xl) auto 0 auto; box-shadow: var(--box-shadow-sm); border: 1px solid var(--border-color); }
        .cart-summary h3 { font-size: var(--font-size-lg); margin-bottom: var(--spacing-lg); text-align: center; font-weight: 600; color: var(--dark-color); }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: var(--spacing-md); font-size: var(--font-size-sm); color: var(--text-muted-color); }
        .summary-row span:last-child { font-weight: var(--font-weight-medium); color: var(--text-color); }
        .summary-row.total-row { font-weight: var(--font-weight-bold); font-size: var(--font-size-lg); color: var(--text-color); padding-top: var(--spacing-md); border-top: 1px solid var(--border-color); margin-top: var(--spacing-md); }
        .total-row strong { color: var(--primary-color); font-weight: var(--font-weight-bold); }
        .checkout-btn { width: 100%; margin-top: var(--spacing-lg); padding: var(--spacing-md) var(--spacing-lg); font-size: var(--font-size-lg); background-color: var(--secondary-color); border: none; font-weight: var(--font-weight-bold); }
        .checkout-btn:hover:not(:disabled),
        .checkout-btn:focus:not(:disabled) { background-color: #218838; box-shadow: var(--box-shadow-md); }
        .checkout-btn i { margin-left: var(--spacing-sm); }
        #empty-cart-message { padding: var(--spacing-xxl) var(--spacing-lg); }
        #empty-cart-message .button { margin-top: var(--spacing-lg); }
        .cart-message1 { padding: var(--spacing-xxxl) 0; }

        /* --- Responsive Design Adjustments --- */
        @media (min-width: 768px) {
            /* Restore desktop header elements if hidden by default */
             .hamburger { display: none; }
             .nav-menu { display: block; }
             .search-bar { display: flex; }
             .header-actions .button { display: inline-flex; }
        }
         @media (max-width: 992px) {
             .header-center { justify-content: flex-end; }
             .search-bar { max-width: 350px; }
        }
        @media (max-width: 767px) {
             :root { --header-height: 60px; }
             .top-bar .container { flex-wrap: nowrap; justify-content: space-between; }
             .header-center { display: none; }
             .search-bar { display: none; }
             .nav-menu { display: none; }
             .hamburger { display: block; margin-right: 0; }
             .header-left { order: 1; }
             .header-right { order: 2; gap: 0.5rem; }
             .logo { margin-left: 0.5rem; font-size: 1.5rem; }
             .action-link { font-size: 1.1rem; padding: 0.4rem; }
             .header-actions .button { display: none; }
             .header-actions .cart-icon-wrapper { margin-left: 0; }
             .main-content { padding: 1rem 0.75rem; }

             /* Cart Item Responsive Layout */
            .cart-item { flex-wrap: wrap; position: relative; align-items: flex-start; padding-bottom: calc(var(--spacing-md) + 40px); gap: var(--spacing-sm); }
            .cart-item-image { width: 70px; margin-left: var(--spacing-sm); }
            .cart-item-image img { width: 100%; height: 70px; }
            .cart-item-details { flex-grow: 1; width: calc(100% - 80px); text-align: right; padding: 0; order: 1; }
            .cart-item-details h3 { font-size: var(--font-size-sm); }
            .cart-item-details .price { font-size: var(--font-size-xs); }
            .cart-item-quantity { width: 50%; justify-content: flex-start; min-width: auto; order: 2; padding: var(--spacing-sm) 0; font-size: var(--font-size-xs); }
            .cart-item-total { width: 50%; display: flex; justify-content: flex-end; align-items: center; text-align: left; min-width: auto; order: 3; padding: var(--spacing-sm) 0; font-size: var(--font-size-sm); }
            .cart-item-remove { position: absolute; bottom: var(--spacing-sm); left: var(--spacing-sm); order: 4; }
            .cart-item-remove button { font-size: var(--font-size-base); padding: 5px; }
            .cart-summary { max-width: none; padding: var(--spacing-lg); }
            .summary-row, .summary-row.total-row { font-size: var(--font-size-sm); }
            .checkout-btn { font-size: var(--font-size-base); }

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
            .cart-item { padding: var(--spacing-sm); padding-bottom: calc(var(--spacing-sm) + 40px); }
            .cart-item-image { width: 60px; }
            .cart-item-image img { height: 60px; }
            .cart-item-details { width: calc(100% - 70px); }
            .cart-item-quantity, .cart-item-total { width: 100%; padding: var(--spacing-xs) 0; justify-content: space-between; }
            .cart-item-quantity { order: 2; }
            .cart-item-total { order: 3; }
            .quantity-btn { width: 24px; height: 24px; font-size: 1rem; }
            .quantity-value { font-size: var(--font-size-sm); }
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
         <nav class="sidebar-mobile-nav" aria-label="Mobile Navigation">
              <ul>
                  <li><a href="index.php"><i class="fas fa-home"></i> الرئيسية</a></li>
                  <li><a href="index.php#products-section"><i class="fas fa-box-open"></i> كل المنتجات</a></li>
                  <li><a href="cart.php" class="active"><i class="fas fa-shopping-cart"></i> السلة</a></li> 
                  <li><a href="orders.php"><i class="fas fa-receipt"></i> طلباتي</a></li>
                  <li><a href="chatbot.php"><i class="fas fa-robot"></i> مساعد التسوق</a></li>
                  <li><a href="index.php#contact"><i class="fas fa-envelope"></i> اتصل بنا</a></li>
             </ul>
         </nav>
          <div class="mobile-sidebar-actions">
             <?php if (isset($_SESSION['user_id'])): ?>
                 <a href="logout.php" class="button button-outline">تسجيل الخروج</a>
             <?php else: ?>
                 <a href="login.php" class="button button-primary">تسجيل الدخول</a>
                 <a href="register.php" class="button button-outline">إنشاء حساب</a>
             <?php endif; ?>
         </div>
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
                         <li><a href="orders.php">طلباتي</a></li>
                         <li><a href="chatbot.php">مساعد التسوق</a></li>
                         <li><a href="index.php#contact">اتصل بنا</a></li>
                     </ul>
                 </nav>
                 <div class="header-actions">
                     <?php if (isset($_SESSION['user_id'])): ?>
                         <a href="logout.php" class="button button-outline">خروج</a>
                     <?php else: ?>
                         <a href="login.php" class="button button-primary">دخول</a>
                         <a href="register.php" class="button button-outline">حساب جديد</a>
                     <?php endif; ?>
                     <div class="cart-icon-wrapper">
                         <a href="cart.php" class="action-link cart-icon active-page" id="cart-icon-link" aria-current="page" aria-label="عربة التسوق (الحالية)">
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

    <main class="container cart-container">
        <h2>عربة التسوق الخاصة بك</h2>

        <!-- Error display area -->
        <div id="cart-error" class="status-message alert-danger" style="display: none;"></div>

        <div id="cart-items-container">
            <!-- Item List Area -->
            <div id="cart-items">
                <!-- Initial Loading Message -->
                <p class="cart-message1 status-message info">
                    <i class="fas fa-spinner fa-spin"></i> جاري تحميل محتويات العربة...
                </p>
            </div>

            <!-- Message for empty cart (inside the container) -->
            <div id="empty-cart-message" class="status-message muted" style="display: none;">
                <i class="fas fa-shopping-basket fa-4x"></i>
                <p>عربة التسوق فارغة حالياً.</p>
                <a href="index.php#products-section" class="button">اكتشف المنتجات</a>
            </div>
        </div>

        <!-- Cart Summary (Initially hidden, shown by JS if cart not empty) -->
        <div id="cart-summary" class="cart-summary" style="display: none;">
            <h3>ملخص الطلب</h3>
            <div class="summary-row">
                <span>الإجمالي الفرعي للمنتجات:</span>
                <span id="cart-subtotal">0.00 ج.م</span>
            </div>
            <div class="summary-row">
                <span>رسوم الشحن:</span>
                <span id="cart-shipping"><small>(سيتم حسابها لاحقاً)</small></span>
            </div>
            <div class="summary-row total-row">
                <span>الإجمالي:</span>
                <strong id="cart-total">0.00 ج.م</strong>
            </div>
            <button id="checkout-button" class="button button-primary checkout-btn" disabled>
               <i class="fas fa-shield-alt"></i> المتابعة للدفع الآمن
            </button>
             <p style="font-size: var(--font-size-xs); text-align: center; margin-top: var(--spacing-sm); color: var(--text-muted-color);">
                 سيتم توجيهك لصفحة إكمال الطلب الآمنة.
             </p>
        </div>

    </main>

    <footer class="footer">
        <p>© <?php echo date("Y"); ?> سوق. جميع الحقوق محفوظة.</p>
    </footer>

    <!-- Popup for notifications -->
    <div class="popup" id="cartPopup" role="alert" aria-live="polite">
         <span id="popup-icon"><i class="fas fa-check-circle"></i></span>
        <span class="popup-message" id="popup-message">تم تحديث السلة!</span>
        <button class="popup-close" aria-label="إغلاق الإشعار" type="button"><i class="fas fa-times"></i></button>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // --- DOM Elements ---
            const cartItemsContainer = document.getElementById('cart-items');
            const cartSummarySection = document.getElementById('cart-summary');
            const emptyCartMessage = document.getElementById('empty-cart-message');
            const loadingMessage = document.querySelector('.cart-message1');
            const cartSubtotalElement = document.getElementById('cart-subtotal');
            const cartTotalElement = document.getElementById('cart-total');
            const checkoutButton = document.getElementById('checkout-button');
            const headerCartCountElement = document.getElementById('header-cart-count'); // Separate ID for header
            const cartErrorElement = document.getElementById('cart-error');

            // Notification Popup Elements
            const notificationPopup = document.getElementById('cartPopup');
            const notificationMessage = document.getElementById('popup-message');
            const notificationPopupIcon = document.getElementById('popup-icon'); // Target the span
            const notificationCloseButton = notificationPopup ? notificationPopup.querySelector('.popup-close') : null;
            let notificationTimeout;

            // Shared Header/Sidebar/MiniCart Elements & Logic
            const cartIconLink = document.getElementById('cart-icon-link');
            const cartIconWrapper = cartIconLink?.parentElement;
            const miniCartPopup = document.getElementById('miniCartPopup');
            const miniCartItemsContainer = document.getElementById('miniCartItems');
            const miniCartSubtotalElement = document.getElementById('miniCartSubtotal');
            const miniCartCloseButton = miniCartPopup?.querySelector('.mini-cart-close');
            const miniCartViewCartBtn = miniCartPopup?.querySelector('.view-cart-btn');
            const miniCartCheckoutBtn = miniCartPopup?.querySelector('.checkout-btn');
            const hamburgerBtn = document.getElementById('hamburger-btn');
            const mobileSidebar = document.getElementById('mobile-sidebar');
            const closeSidebarBtn = document.getElementById('close-sidebar-btn');
            const sidebarOverlay = document.getElementById('sidebar-overlay');
            const body = document.body;


            // --- Helper Functions (Copied from previous versions) ---
            const formatPrice = (price) => { const numericPrice = Number(price) || 0; try { return numericPrice.toLocaleString('ar-EG', { style: 'currency', currency: 'EGP', minimumFractionDigits: 2 }); } catch(e) { return parseFloat(price).toFixed(2) + ' ج.م'; } };
            const showNotification = (message, type = 'success', duration = 3500) => { if (!notificationPopup || !notificationMessage || !notificationPopupIcon) return; notificationMessage.textContent = message; notificationPopup.classList.remove('success', 'error', 'show'); void notificationPopup.offsetWidth; if (type === 'success') { notificationPopup.classList.add('success'); notificationPopupIcon.innerHTML = '<i class="fas fa-check-circle"></i>'; } else if (type === 'error') { notificationPopup.classList.add('error'); notificationPopupIcon.innerHTML = '<i class="fas fa-exclamation-triangle"></i>'; } else { notificationPopup.classList.remove('success', 'error'); notificationPopupIcon.innerHTML = '<i class="fas fa-info-circle"></i>'; } notificationPopup.classList.add('show'); clearTimeout(notificationTimeout); notificationTimeout = setTimeout(hideNotification, duration); };
            const hideNotification = () => { if (notificationPopup) notificationPopup.classList.remove('show'); };
            const updateHeaderCartCount = (count) => { if (headerCartCountElement) { const numCount = Number(count) || 0; headerCartCountElement.textContent = numCount; headerCartCountElement.style.display = numCount > 0 ? 'inline-block' : 'none'; } };
            const updateMiniCartDisplay = (cartData) => { if (!miniCartItemsContainer || !miniCartSubtotalElement || !miniCartPopup || !miniCartCheckoutBtn || !miniCartViewCartBtn) return; const { cart_items = [], subtotal = '0.00', total_count = 0 } = cartData; miniCartItemsContainer.innerHTML = ''; const isEmpty = total_count === 0; miniCartPopup.setAttribute('data-empty', isEmpty.toString()); if (isEmpty) { miniCartItemsContainer.innerHTML = '<p class="mini-cart-empty">سلتك فارغة حالياً.</p>'; } else { cart_items.forEach(item => { const itemElement = document.createElement('div'); itemElement.classList.add('mini-cart-item'); itemElement.innerHTML = `<img src="${item.image}" alt="" loading="lazy" width="60" height="60" onerror="this.onerror=null; this.src='<?php echo DEFAULT_PRODUCT_IMG; ?>';"><div class="mini-cart-item-details"><h5></h5><span class="price">${formatPrice(item.price)}</span><span class="quantity">الكمية: ${item.quantity}</span></div><button class="mini-cart-item-remove" data-product-id="${item.id}" title="إزالة"><i class="fas fa-trash-alt"></i></button>`; itemElement.querySelector('h5').textContent = item.name; itemElement.querySelector('img').alt = item.name; miniCartItemsContainer.appendChild(itemElement); }); } miniCartSubtotalElement.textContent = formatPrice(subtotal); };
            const isMobileView = () => window.innerWidth <= 767;
            const toggleMiniCart = (show) => { if (!miniCartPopup) return; const shouldShow = show === undefined ? !miniCartPopup.classList.contains('show') : show; if (shouldShow) { miniCartPopup.classList.add('show'); if (isMobileView() && sidebarOverlay) { sidebarOverlay.classList.add('show'); if (!mobileSidebar?.classList.contains('open')) { body.classList.add('body-no-scroll'); } } } else { miniCartPopup.classList.remove('show'); if (sidebarOverlay && !mobileSidebar?.classList.contains('open')) { sidebarOverlay.classList.remove('show'); body.classList.remove('body-no-scroll'); } } };
            const toggleMobileSidebar = (show) => { if (!mobileSidebar || !sidebarOverlay || !hamburgerBtn) return; const isOpen = mobileSidebar.classList.contains('open'); let newState; if (show === true) newState = true; else if (show === false) newState = false; else newState = !isOpen; if (newState) { mobileSidebar.classList.add('open'); sidebarOverlay.classList.add('show'); mobileSidebar.setAttribute('aria-hidden', 'false'); hamburgerBtn.setAttribute('aria-expanded', 'true'); body.classList.add('body-no-scroll'); } else { mobileSidebar.classList.remove('open'); if (sidebarOverlay && !(isMobileView() && miniCartPopup?.classList.contains('show'))) { sidebarOverlay.classList.remove('show'); body.classList.remove('body-no-scroll'); } mobileSidebar.setAttribute('aria-hidden', 'true'); hamburgerBtn.setAttribute('aria-expanded', 'false'); } };


            function showLoading() {
                if (loadingMessage) loadingMessage.style.display = 'block';
                cartItemsContainer.innerHTML = ''; // Clear only item area
                cartSummarySection.style.display = 'none';
                emptyCartMessage.style.display = 'none';
                cartErrorElement.style.display = 'none';
            }

            function hideLoading() {
                if (loadingMessage) loadingMessage.style.display = 'none';
            }

             function showError(message) {
                 cartErrorElement.textContent = message;
                 cartErrorElement.style.display = 'block';
                 cartItemsContainer.innerHTML = '';
                 cartSummarySection.style.display = 'none';
                 emptyCartMessage.style.display = 'none';
                 hideLoading();
                 if (checkoutButton) checkoutButton.disabled = true; // Disable checkout on error
             }

            // --- API Call Function (Points to cart.php for cart actions) ---
            async function cartApiRequest(action, data = {}) {
                const url = `cart.php?ajax=cart&action=${action}`; // <<< POINTS TO ITSELF (cart.php) >>>
                const options = {
                    method: action === 'get' ? 'GET' : 'POST', // Use GET for 'get' action
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                };
                if (action !== 'get') options.body = JSON.stringify(data);

                // Disable relevant buttons during request
                const allButtons = document.querySelectorAll('#cart-items button, #checkout-button');
                allButtons.forEach(btn => btn.disabled = true);

                try {
                    const response = await fetch(url, options);
                    const responseData = await response.json();
                    if (!response.ok) throw new Error(responseData.message || `Network error (${response.status})`);
                    return responseData; // Includes success, message, cart_items, etc.
                } catch (error) {
                    console.error(`Cart API Error (${action}):`, error);
                    const errorMsg = error.message || `فشل ${action === 'get' ? 'جلب' : 'تحديث'} السلة.`;
                    showError(errorMsg); // Display error in dedicated area
                    return { success: false, message: errorMsg, cart_items: [], total_count: 0, subtotal: '0.00' }; // Return standard failure object
                } finally {
                    // Re-enable buttons (state will be corrected by renderCart anyway)
                     const currentButtons = document.querySelectorAll('#cart-items button, #checkout-button');
                     currentButtons.forEach(btn => btn.disabled = false);
                     // Actual enabled state determined by renderCart based on cart content
                }
            }

            // --- Render Cart Items & Summary ---
            function renderCart(cartData) {
                 hideLoading();
                 cartErrorElement.style.display = 'none';
                 cartItemsContainer.innerHTML = '';
                 updateHeaderCartCount(cartData.total_count);
                 updateMiniCartDisplay(cartData); // Update the mini-cart as well

                 if (cartData.total_count === 0 || !cartData.cart_items || cartData.cart_items.length === 0) {
                     emptyCartMessage.style.display = 'block';
                     cartSummarySection.style.display = 'none';
                     if(checkoutButton) checkoutButton.disabled = true;
                 } else {
                     emptyCartMessage.style.display = 'none';
                     cartSummarySection.style.display = 'block';
                     if(checkoutButton) checkoutButton.disabled = false;

                     cartData.cart_items.forEach(item => {
                         const itemElement = document.createElement('div');
                         itemElement.classList.add('cart-item');
                         itemElement.dataset.productId = item.id;

                         const itemTotal = item.price * item.quantity;

                         itemElement.innerHTML = `
                             <div class="cart-item-image">
                                 <img src="${item.image}" alt="${item.name}" loading="lazy" onerror="this.onerror=null; this.src='<?php echo DEFAULT_PRODUCT_IMG; ?>';">
                             </div>
                             <div class="cart-item-details">
                                 <h3>${item.name}</h3>
                                 <p class="price">السعر: <strong>${formatPrice(item.price)}</strong></p>
                             </div>
                             <div class="cart-item-quantity">
                                 <button class="quantity-btn decrease" data-product-id="${item.id}" aria-label="تقليل الكمية لـ ${item.name}" ${item.quantity <= 1 ? 'disabled' : ''}>-</button>
                                 <span class="quantity-value">${item.quantity}</span>
                                 <button class="quantity-btn increase" data-product-id="${item.id}" aria-label="زيادة الكمية لـ ${item.name}">+</button>
                             </div>
                             <div class="cart-item-total">
                                 ${formatPrice(itemTotal)}
                             </div>
                             <div class="cart-item-remove">
                                 <button class="remove-item-btn" data-product-id="${item.id}" aria-label="إزالة ${item.name} من السلة">
                                     <i class="fas fa-trash-alt"></i>
                                 </button>
                             </div>
                         `;
                         cartItemsContainer.appendChild(itemElement);
                     });

                     cartSubtotalElement.textContent = formatPrice(cartData.subtotal);
                     cartTotalElement.textContent = formatPrice(cartData.subtotal); // Update total (add shipping later)
                 }
            }

            // --- Event Handlers ---
            async function handleQuantityChange(productId, change) {
                 const itemElement = cartItemsContainer.querySelector(`.cart-item[data-product-id="${productId}"]`);
                 if (!itemElement) return;
                 const quantityElement = itemElement.querySelector('.quantity-value');
                 const currentQuantity = parseInt(quantityElement.textContent);
                 const newQuantity = currentQuantity + change;
                 if (newQuantity < 0) return;

                 const result = await cartApiRequest('update', { product_id: productId, quantity: newQuantity });
                 if (result.success) {
                     renderCart(result);
                     showNotification(result.message || 'تم تحديث الكمية.', 'success', 2000);
                 } else { /* Error handled by cartApiRequest */ }
            }

            async function handleRemoveItem(productId, buttonElement) {
                 const originalIconHTML = buttonElement.innerHTML;
                 buttonElement.disabled = true;
                 buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

                 const result = await cartApiRequest('remove', { product_id: productId });
                 if (result.success) {
                     renderCart(result);
                     showNotification(result.message || 'تمت إزالة المنتج.');
                 } else {
                      buttonElement.disabled = false; // Re-enable only on error
                      buttonElement.innerHTML = originalIconHTML;
                 }
            }

            // --- Event Listeners ---
            cartItemsContainer.addEventListener('click', function(event) {
                const target = event.target;
                if (target.matches('.quantity-btn.decrease')) handleQuantityChange(target.dataset.productId, -1);
                else if (target.matches('.quantity-btn.increase')) handleQuantityChange(target.dataset.productId, 1);
                else if (target.closest('.remove-item-btn')) handleRemoveItem(target.closest('.remove-item-btn').dataset.productId, target.closest('.remove-item-btn'));
            });

            checkoutButton?.addEventListener('click', () => { window.location.href = 'checkout.php'; });
            notificationCloseButton?.addEventListener('click', hideNotification);

            // Add listeners for shared components (Sidebar, MiniCart toggle, Overlay)
            cartIconLink?.addEventListener('click', (e) => {
                 // On cart page, clicking main cart icon might do nothing or refresh, not toggle mini-cart
                 // Let's prevent toggling here. Can still link to cart.php if needed.
                 e.preventDefault();
                 console.log("Already on cart page.");
                 // Or maybe refresh the cart display: loadCart();
            });
             miniCartCloseButton?.addEventListener('click', () => toggleMiniCart(false));
             // Add remove listener for mini-cart items as well
            miniCartItemsContainer?.addEventListener('click', async (e) => {
                const btn = e.target.closest('.mini-cart-item-remove');
                if (btn && !btn.disabled) {
                    const pid = btn.dataset.productId;
                    const originalIconHTML = btn.innerHTML;
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                    const res = await cartApiRequest('remove', { product_id: pid });
                    if (res.success) {
                         renderCart(res); // Re-render main cart as well
                         showNotification(res.message || 'تمت إزالة المنتج.');
                     } else {
                        btn.disabled = false;
                        btn.innerHTML = originalIconHTML;
                     }
                 }
             });
            hamburgerBtn?.addEventListener('click', () => toggleMobileSidebar());
            closeSidebarBtn?.addEventListener('click', () => toggleMobileSidebar(false));
            const sidebarLinks = mobileSidebar?.querySelectorAll('.mobile-sidebar-nav a');
            sidebarLinks?.forEach(link => { link.addEventListener('click', (e) => { if (!link.getAttribute('href').startsWith('#')) { toggleMobileSidebar(false); } else { setTimeout(() => toggleMobileSidebar(false), 300); } }); });
            if (sidebarOverlay) { sidebarOverlay.addEventListener('click', () => { if (mobileSidebar?.classList.contains('open')) toggleMobileSidebar(false); if (isMobileView() && miniCartPopup?.classList.contains('show')) toggleMiniCart(false); }); }
            document.addEventListener('click', (e) => { if (miniCartPopup?.classList.contains('show')) { if (!miniCartPopup.contains(e.target) && !cartIconWrapper?.contains(e.target)) { if (!isMobileView()) { toggleMiniCart(false); } } } });
             // Image error handling
             document.addEventListener('error', (e) => { if (e.target.tagName === 'IMG' && e.target.src !== '<?php echo DEFAULT_PRODUCT_IMG; ?>') { console.warn(`Failed to load image: ${e.target.src}. Replacing with default.`); e.target.onerror = null; e.target.src = '<?php echo DEFAULT_PRODUCT_IMG; ?>'; } }, true);


            // --- Initial Cart Load ---
            async function loadCart() {
                showLoading();
                const cartData = await cartApiRequest('get');
                // Render based on the fetched data, handles success/empty/error within renderCart/showError
                renderCart(cartData);
            }
            loadCart();

        });
    </script>

</body>
</html>