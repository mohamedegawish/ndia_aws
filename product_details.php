<?php
session_start();

// Define base paths for images
define('LOGO_BASE_PATH', 'storage/img/');
define('PRODUCT_IMG_BASE_PATH', 'company/uploads/products/');
define('DEFAULT_PRODUCT_IMG', 'images/default-product.jpg');
define('COMPANY_LOGO_BASE_PATH', 'storage/img/'); // Assuming company logos are here
define('DEFAULT_COMPANY_LOGO', 'images/default-company.png'); // Default company logo

// --- Database Connection ---
function getDbConnection() {
    static $conn = null;
    if ($conn === null) {
        require_once 'conn.php';
        if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
            error_log("Database connection failed: " . ($conn->connect_error ?? 'Unknown error'));
            return null;
        }
        mysqli_set_charset($conn, "utf8mb4");
    }
    return $conn;
}

// --- AJAX CART HANDLER (Copied from index.php - Should ideally be in a separate included file) ---
if (isset($_GET['ajax']) && $_GET['ajax'] === 'cart') {
    header('Content-Type: application/json; charset=utf-8');
    $conn = getDbConnection();

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    $action = $_GET['action'] ?? '';
    $response = ['success' => false, 'message' => 'Invalid action', 'cart_items' => [], 'total_count' => 0, 'subtotal' => 0.00];

    switch ($action) {
        case 'get':
            $response['success'] = true;
            $response['message'] = 'Cart data retrieved.';
            break;

        case 'add':
            $input = json_decode(file_get_contents('php://input'), true);
            $productId = isset($input['product_id']) ? filter_var($input['product_id'], FILTER_VALIDATE_INT) : 0;
            // <<< CHANGE: Get quantity from input, default to 1 >>>
            $quantity = isset($input['quantity']) ? max(1, filter_var($input['quantity'], FILTER_VALIDATE_INT)) : 1;

            if ($productId > 0 && $conn) {
                 $query = "SELECT p.name, p.price, COALESCE(pi_primary.image_name, pi_any.image_name) as image_name
                          FROM products p
                          LEFT JOIN product_images pi_primary ON p.id = pi_primary.product_id AND pi_primary.is_primary = 1
                          LEFT JOIN (SELECT product_id, image_name FROM product_images ORDER BY id LIMIT 1) pi_any ON p.id = pi_any.product_id
                          WHERE p.id = ?
                          LIMIT 1";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "i", $productId);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $product_data = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);

                if ($product_data) {
                    $image_path = $product_data['image_name'] ? PRODUCT_IMG_BASE_PATH . $product_data['image_name'] : DEFAULT_PRODUCT_IMG;
                    $productName = htmlspecialchars($product_data['name']);
                    if (isset($_SESSION['cart'][$productId])) {
                        $_SESSION['cart'][$productId]['quantity'] += $quantity;
                    } else {
                        $_SESSION['cart'][$productId] = [
                            'id' => $productId,
                            'name' => $productName,
                            'price' => (float)$product_data['price'],
                            'image' => htmlspecialchars($image_path),
                            'quantity' => $quantity // Use the provided quantity
                        ];
                    }
                    $response['success'] = true;
                    $response['message'] = 'تمت إضافة "' . $productName . '" للسلة!';
                } else {
                    $response['message'] = 'لم يتم العثور على المنتج.';
                }
            } elseif ($productId <= 0) {
                $response['message'] = 'معرف المنتج غير صالح.';
            } else {
                $response['message'] = 'خطأ في الاتصال بقاعدة البيانات.';
            }
            break;

        case 'remove':
            $input = json_decode(file_get_contents('php://input'), true);
            $productId = isset($input['product_id']) ? filter_var($input['product_id'], FILTER_VALIDATE_INT) : 0;
            if ($productId > 0 && isset($_SESSION['cart'][$productId])) {
                $productName = $_SESSION['cart'][$productId]['name'];
                unset($_SESSION['cart'][$productId]);
                $response['success'] = true;
                $response['message'] = 'تمت إزالة "' . $productName . '" من السلة.';
            } else {
                $response['message'] = 'المنتج غير موجود في السلة أو معرف غير صالح.';
            }
            break;

        case 'update':
             $input = json_decode(file_get_contents('php://input'), true);
             $productId = isset($input['product_id']) ? filter_var($input['product_id'], FILTER_VALIDATE_INT) : 0;
             $quantity = isset($input['quantity']) ? filter_var($input['quantity'], FILTER_VALIDATE_INT) : 0;
             if ($productId > 0 && isset($_SESSION['cart'][$productId])) {
                 if ($quantity > 0) {
                     $_SESSION['cart'][$productId]['quantity'] = $quantity;
                     $response['success'] = true;
                     $response['message'] = 'تم تحديث كمية المنتج.';
                 } elseif ($quantity <= 0) {
                     $productName = $_SESSION['cart'][$productId]['name'];
                     unset($_SESSION['cart'][$productId]);
                     $response['success'] = true;
                     $response['message'] = 'تمت إزالة "' . $productName . '" من السلة.';
                 }
             } else {
                 $response['message'] = 'المنتج غير موجود في السلة أو معرف غير صالح.';
             }
             break;
    }

    if ($response['success'] || $action === 'get') {
        $total_count = 0;
        $subtotal = 0.00;
        foreach ($_SESSION['cart'] as $item) {
            $total_count += $item['quantity'];
            $subtotal += $item['price'] * $item['quantity'];
        }
        $response['cart_items'] = array_values($_SESSION['cart']);
        $response['total_count'] = $total_count;
        $response['subtotal'] = number_format($subtotal, 2, '.', '');
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// --- PRODUCT DETAILS PAGE LOGIC ---
$product = null;
$product_images = [];
$company_details = null;
$similar_products = [];
$product_subcategories = []; // Store subcategories for this product
$error = '';

// Get Product ID from URL
$product_id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;

if ($product_id <= 0) {
    $error = 'معرف المنتج غير صالح أو مفقود.';
    // Optionally redirect: header('Location: index.php'); exit;
} else {
    $conn = getDbConnection();
    if (!$conn) {
        $error = 'فشل الاتصال بقاعدة البيانات.';
    } else {
        try {
            // 1. Fetch Product Details
            $query_product = "SELECT p.*, c.id as company_id, c.name AS company_name, c.logoName as company_logo, f.name AS factory_name
                              FROM products p
                              JOIN companies c ON p.company_id = c.id
                              LEFT JOIN factories f ON p.factory_id = f.id
                              WHERE p.id = ?";
            $stmt = mysqli_prepare($conn, $query_product);
            mysqli_stmt_bind_param($stmt, "i", $product_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $product = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if (!$product) {
                $error = 'لم يتم العثور على المنتج المطلوب.';
            } else {
                // Sanitize product data
                $product['name'] = htmlspecialchars($product['name']);
                $product['description'] = !empty($product['description']) ? nl2br(htmlspecialchars($product['description'])) : 'لا يوجد وصف متاح لهذا المنتج.';
                $product['price_formatted'] = number_format((float)$product['price'], 2, '.', '');
                $product['company_name'] = htmlspecialchars($product['company_name']);
                $product['factory_name'] = $product['factory_name'] ? htmlspecialchars($product['factory_name']) : null;
                 $product['company_logo'] = $product['company_logo'] ? COMPANY_LOGO_BASE_PATH . htmlspecialchars($product['company_logo']) : DEFAULT_COMPANY_LOGO;

                // 2. Fetch Product Images
                $query_images = "SELECT image_name, is_primary FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, id ASC";
                $stmt_img = mysqli_prepare($conn, $query_images);
                mysqli_stmt_bind_param($stmt_img, "i", $product_id);
                mysqli_stmt_execute($stmt_img);
                $result_img = mysqli_stmt_get_result($stmt_img);
                while ($row_img = mysqli_fetch_assoc($result_img)) {
                    $product_images[] = [
                        'url' => PRODUCT_IMG_BASE_PATH . htmlspecialchars($row_img['image_name']),
                        'is_primary' => (int)$row_img['is_primary']
                    ];
                }
                mysqli_stmt_close($stmt_img);
                // Ensure there's at least a default image
                if (empty($product_images)) {
                    $product_images[] = ['url' => DEFAULT_PRODUCT_IMG, 'is_primary' => 1];
                }

                // 3. Fetch Company Details (already partially fetched with product)
                $company_details = [
                    'id' => $product['company_id'],
                    'name' => $product['company_name'],
                    'logo' => $product['company_logo']
                ];
                // Add link to filter by this company on index page
                 $company_details['filter_url'] = 'index.php?' . http_build_query(['company' => $company_details['id']]) . '#products-section';


                // 4. Fetch Product Subcategories
                $query_subcat = "SELECT s.id, s.name
                                 FROM product_subcategories ps
                                 JOIN subcategories s ON ps.subcategory_id = s.id
                                 WHERE ps.product_id = ?";
                $stmt_subcat = mysqli_prepare($conn, $query_subcat);
                mysqli_stmt_bind_param($stmt_subcat, "i", $product_id);
                mysqli_stmt_execute($stmt_subcat);
                $result_subcat = mysqli_stmt_get_result($stmt_subcat);
                while($row_subcat = mysqli_fetch_assoc($result_subcat)) {
                    $product_subcategories[] = [
                        'id' => $row_subcat['id'],
                        'name' => htmlspecialchars($row_subcat['name'])
                    ];
                }
                mysqli_stmt_close($stmt_subcat);


                // 5. Fetch Similar Products (based on the first subcategory)
                if (!empty($product_subcategories)) {
                    $first_subcategory_id = $product_subcategories[0]['id'];

                    $query_similar = "SELECT DISTINCT p.id, p.name, p.price,
                                             c.name AS company_name,
                                             COALESCE(pi_primary.image_name, pi_any.image_name) as image_name
                                      FROM products p
                                      JOIN product_subcategories ps ON p.id = ps.product_id
                                      JOIN companies c ON p.company_id = c.id
                                      LEFT JOIN product_images pi_primary ON p.id = pi_primary.product_id AND pi_primary.is_primary = 1
                                      LEFT JOIN (SELECT product_id, MIN(image_name) as image_name FROM product_images GROUP BY product_id) pi_any ON p.id = pi_any.product_id
                                      WHERE ps.subcategory_id = ? AND p.id != ?
                                      ORDER BY RAND() -- Or some other logic like p.date_added DESC
                                      LIMIT 6"; // Limit number of similar products

                    $stmt_similar = mysqli_prepare($conn, $query_similar);
                    mysqli_stmt_bind_param($stmt_similar, "ii", $first_subcategory_id, $product_id);
                    mysqli_stmt_execute($stmt_similar);
                    $result_similar = mysqli_stmt_get_result($stmt_similar);

                    while ($row_similar = mysqli_fetch_assoc($result_similar)) {
                        $image_path = $row_similar['image_name'] ? PRODUCT_IMG_BASE_PATH . htmlspecialchars($row_similar['image_name']) : DEFAULT_PRODUCT_IMG;
                        $similar_products[] = [
                            'id' => $row_similar['id'],
                            'name' => htmlspecialchars($row_similar['name']),
                            'price' => number_format((float)$row_similar['price'], 2, '.', ''),
                            'image' => $image_path,
                            'company_name' => htmlspecialchars($row_similar['company_name'])
                            // Add factory if needed, similar to index.php
                        ];
                    }
                    mysqli_stmt_close($stmt_similar);
                }
            }
        } catch (Exception $e) {
            $error = 'حدث خطأ أثناء تحميل تفاصيل المنتج: ' . htmlspecialchars($e->getMessage());
            error_log("Product Details Error (ID: $product_id): " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString());
            $product = null; // Ensure product is null on error
        }
    }
}

// --- Sidebar Data Fetching (Copied from index.php - Ideally refactor) ---
$subcategories = [];
$companies = [];
$factories = [];
$conn_sidebar = getDbConnection(); // Use existing connection function

// Default values for filters on this page (usually not active unless passed)
$search_query = '';
$subcategory_filter = 0;
$company_filter = 0;
$factory_filter = 0;
$current_page = 1; // Not used for filtering here, but needed for build_filter_url

if ($conn_sidebar) {
    try {
         // Fetch Filters Data for sidebars
         $stmt = mysqli_prepare($conn_sidebar, "SELECT id, name FROM subcategories ORDER BY name");
         mysqli_stmt_execute($stmt);
         $result = mysqli_stmt_get_result($stmt);
         while ($row = mysqli_fetch_assoc($result)) {
             $subcategories[] = ['id' => $row['id'], 'name' => htmlspecialchars($row['name'])];
         }
         mysqli_stmt_close($stmt);

         $stmt = mysqli_prepare($conn_sidebar, "SELECT id, name, logoName FROM companies ORDER BY name");
         mysqli_stmt_execute($stmt);
         $result = mysqli_stmt_get_result($stmt);
         while ($row = mysqli_fetch_assoc($result)) {
             $companies[] = ['id' => $row['id'], 'name' => htmlspecialchars($row['name']), 'logo' => $row['logoName'] ? LOGO_BASE_PATH . htmlspecialchars($row['logoName']) : null];
         }
         mysqli_stmt_close($stmt);

         $stmt = mysqli_prepare($conn_sidebar, "SELECT f.id, f.name, c.name AS company_name FROM factories f JOIN companies c ON f.companyID = c.id ORDER BY c.name, f.name");
         mysqli_stmt_execute($stmt);
         $result = mysqli_stmt_get_result($stmt);
         while ($row = mysqli_fetch_assoc($result)) {
             $factories[] = ['id' => $row['id'], 'name' => htmlspecialchars($row['name']), 'company_name' => htmlspecialchars($row['company_name'])];
         }
         mysqli_stmt_close($stmt);

    } catch (Exception $e) {
         error_log("Sidebar Data Fetch Error on Product Details: " . $e->getMessage());
         // Don't set the main $error variable, just log it. Sidebars might be empty.
    }
}

// Helper function (copied from index.php)
function build_filter_url(array $current_params, array $new_params): string {
     // On product details page, we always want to go back to page 1 of index
     $base_params = []; // Start fresh for filter links
     $merged_params = array_merge($base_params, $new_params);
     $filtered_params = array_filter($merged_params, function($value) {
         return $value !== '' && $value !== null && $value !== 0;
     });
     $filtered_params['page'] = 1; // Always go to page 1
     ksort($filtered_params);
     return 'index.php?' . http_build_query($filtered_params) . '#products-section';
}

// --- Determine company theme ---
$company_theme = '';
if ($product && isset($product['company_id'])) {
    $theme_map = [
        1  => 'aldomiaty',
        17 => 'katilo',
        3  => 'shouman',
        15 => 'rima',
        22 => 'rima',
        2  => 'elhelb',
    ];
    $company_id = (int)$product['company_id'];
    $company_theme = $theme_map[$company_id] ?? '';
}

// Define current URL params for sidebar links (they link back to index)
$current_url_params = []; // Keep it empty so links build from scratch
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl"<?php echo $company_theme ? ' data-theme="' . htmlspecialchars($company_theme) . '"' : ''; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Dynamic Title -->
    <title><?php echo $product ? $product['name'] . ' | سوق' : 'تفاصيل المنتج | سوق'; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        /* --- PASTE THE ENTIRE <style> block from index.php here --- */
        /* --- ... (Your existing extensive CSS rules) ... --- */
        :root {
            --primary-color: #4A3AFF; /* Vibrant Blue/Purple */
            --secondary-color: #34C759; /* Green for success/price */
            --accent-color: #FF9500; /* Orange for accents/promotions (Example) */
            --text-color: #1A202C; /* Dark Gray */
            --text-light: #4A5568; /* Medium Gray */
            --bg-color: #F7FAFC; /* Very Light Gray */
            --card-bg: #FFFFFF; /* White */
            --border-color: #E2E8F0; /* Light Gray Border */
            --border-radius-sm: 4px;
            --border-radius: 8px;
            --border-radius-lg: 12px;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 20px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s ease-in-out;
            --font-sans: 'Noto Kufi Arabic', sans-serif;
            --sidebar-width-desktop: 280px;
            --header-height: 70px; /* Adjusted header height */
        }

        /* Reset and Base Styles */
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
            font-size: 16px; /* Base font size */
        }

        body {
            font-family: var(--font-sans);
            background-color: var(--bg-color);
            color: var(--text-color);
            line-height: 1.6;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            position: relative; /* Needed for absolute positioning context if required later */
            overflow-x: hidden; /* Prevent horizontal scroll */
        }

        img {
            max-width: 100%;
            height: auto;
            display: block;
        }

        a {
            color: var(--primary-color);
            text-decoration: none;
            transition: var(--transition);
        }
        a:hover {
            color: #3a2ddc; /* Slightly darker primary */
        }

        button {
            font-family: inherit;
            cursor: pointer;
            border: none;
            background: none;
            padding: 0;
            color: inherit;
        }

        input, select, textarea {
            font-family: inherit;
            font-size: 1rem;
        }

        .container {
            width: 100%;
            max-width: 1440px; /* Wider max-width */
            margin: 0 auto;
            padding: 0 1rem; /* Standard padding */
        }

        /* Layout Structure */
        .page-wrapper {
            display: flex;
            flex: 1; /* Allows footer to stick to bottom */
        }

        .sidebar {
            width: var(--sidebar-width-desktop);
            background: var(--card-bg);
            border-left: 1px solid var(--border-color);
            position: sticky;
            top: var(--header-height); /* Stick below header */
            height: calc(100vh - var(--header-height));
            overflow-y: auto;
            padding: 1.5rem 1rem;
            transition: var(--transition);
            flex-shrink: 0; /* Prevent shrinking */
        }

        .main-content {
            flex: 1; /* Takes remaining space */
            padding: 1.5rem 1rem;
            min-width: 0; /* Prevent flex item overflow */
        }

        /* Header Styles */
        .top-bar {
            background: var(--card-bg);
            box-shadow: var(--shadow-sm);
            padding: 0.5rem 0; /* Reduced vertical padding */
            position: sticky;
            top: 0;
            z-index: 1100; /* High z-index */
            height: var(--header-height);
        }
        .top-bar .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            position: relative; /* Context for mini cart absolute positioning */
        }

        .header-left { display: flex; align-items: center; gap: 1rem; }
        .header-center { flex: 1; display: flex; justify-content: center; min-width: 0; }
        .header-right { display: flex; align-items: center; gap: 1rem; }


        .hamburger {
            display: none; /* Hidden by default */
            font-size: 1.5rem;
            color: var(--text-color);
            padding: 0.5rem;
            margin-right: -0.5rem; /* Align edge */
        }
        .hamburger:hover { color: var(--primary-color); }

        .logo {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--primary-color);
            flex-shrink: 0;
            margin-left: 1rem;
            display: flex;
            align-items: center;
        }

        .logo img {
            height: 80px; /* Increased from 60px */
            width: auto;
        }

        .logo img.small-logo {
            height: 60px; /* Increased from 45px */
            display: none;
        }

        /* Adjust mobile sidebar logo */
        .sidebar-mobile .logo {
            margin: 0;
        }

        .sidebar-mobile .logo img.big-logo {
            height: 70px; /* Increased from 50px */
            display: none;
        }

        .sidebar-mobile .logo img.small-logo {
            height: 120px; /* Increased from 40px */
            display: block;
        }

        /* Show small logo on mobile devices */
        @media (max-width: 767px) {
            .logo img.big-logo {
                display: none;
            }
            .logo img.small-logo {
                display: block;
                height: 60px; /* Increased from 40px */
            }
        }

        .nav-menu { display: none; } /* Hidden by default on mobile, shown via media query */
        .nav-menu ul { list-style: none; display: flex; gap: 1.5rem; }
        .nav-menu a { color: var(--text-light); font-size: 1rem; font-weight: 500; padding: 0.5rem 0; }
        .nav-menu a:hover, .nav-menu a.active { color: var(--primary-color); border-bottom: 2px solid var(--primary-color); }

        .search-bar {
            display: flex;
            max-width: 500px; /* Limit width */
            width: 100%; /* Take available space */
        }
        .search-bar input {
            flex: 1;
            padding: 0.6rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius) 0 0 var(--border-radius);
            font-size: 0.9rem;
            transition: var(--transition);
            min-width: 100px; /* Prevent collapsing too much */
        }
        .search-bar input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(74, 58, 255, 0.2);
            z-index: 1; /* Bring above button border */
        }
        .search-bar button {
            background: var(--primary-color);
            color: #fff;
            padding: 0.6rem 1rem;
            border-radius: 0 var(--border-radius) var(--border-radius) 0;
            font-size: 1rem;
            transition: var(--transition);
            margin-right: -1px; /* Overlap border */
        }
        .search-bar button:hover { background: #3a2ddc; }

        .header-actions { display: flex; align-items: center; gap: 1rem; }

        .action-link {
            color: var(--text-light);
            font-size: 1.25rem;
            position: relative; /* Needed for child absolute positioning */
            padding: 0.5rem;
        }
        .action-link:hover { color: var(--primary-color); }

        .cart-icon-wrapper { position: relative; } /* Crucial for mini-cart positioning */
        .cart-count {
            position: absolute;
            top: 0px;
            left: -8px; /* Adjusted for RTL */
            background: var(--secondary-color);
            color: #fff;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.7rem;
            font-weight: bold;
            line-height: 1;
            min-width: 18px;
            text-align: center;
        }

        /* Button Styles */
        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.6rem 1.2rem;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            font-weight: 500;
            text-align: center;
            transition: var(--transition);
            cursor: pointer;
            border: 1px solid transparent;
            white-space: nowrap; /* Prevent wrapping */
        }
        .button-primary {
            background: var(--primary-color);
            color: #fff;
            border-color: var(--primary-color);
        }
        .button-primary:hover { background: #3a2ddc; border-color: #3a2ddc; }
        .button-primary:disabled { background: #a5a0ff; border-color: #a5a0ff; cursor: not-allowed; }

        .button-outline {
            background: transparent;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
        }
        .button-outline:hover { background: rgba(74, 58, 255, 0.1); }
        .button-outline:disabled { color: #a5a0ff; border-color: #a5a0ff; cursor: not-allowed; }

        .button-secondary {
            background: var(--secondary-color);
            color: #fff;
            border-color: var(--secondary-color);
        }
        .button-secondary:hover { background: #2aa547; border-color: #2aa547; }


        /* Sidebar Styles */
        .sidebar-section { margin-bottom: 1.5rem; }
        .sidebar-section:last-child { margin-bottom: 0; }

        .sidebar-section h3 {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 0.75rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--border-color);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .sidebar-section h3 i { transition: transform 0.3s ease; }
        .sidebar-section h3.collapsed i { transform: rotate(-90deg); }

        .sidebar-items {
            max-height: 300px; /* Initial max height */
            overflow: hidden;
            transition: max-height 0.4s ease-out;
        }
        .sidebar-items.collapsed { max-height: 0; }

        .sidebar-item {
            display: flex;
            align-items: center;
            padding: 0.5rem 0.75rem;
            margin-bottom: 0.25rem;
            text-decoration: none;
            color: var(--text-light);
            font-size: 0.9rem;
            border-radius: var(--border-radius-sm);
            transition: var(--transition);
        }
        .sidebar-item:hover, .sidebar-item.active {
            background: rgba(74, 58, 255, 0.1);
            color: var(--primary-color);
            font-weight: 500;
        }
        .sidebar-item img.filter-logo {
            width: 30px; /* Smaller logo */
            height: 30px;
            object-fit: contain;
            margin-left: 0.75rem;
            border-radius: var(--border-radius-sm);
        }

        /* Mobile Sidebar (Off-canvas) */
        .sidebar-mobile {
            position: fixed;
            top: 0;
            right: -100%; /* Start off-screen */
            width: 85%;
            max-width: 320px;
            height: 100%;
            background: var(--card-bg);
            box-shadow: -2px 0 15px rgba(0, 0, 0, 0.15);
            z-index: 1200;
            transition: right 0.4s ease-in-out;
            padding: 1.5rem 1rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        .sidebar-mobile.open { right: 0; }

        .sidebar-mobile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 1rem;
            margin-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }
        .sidebar-mobile-header .logo { font-size: 1.5rem; margin: 0;}
        .close-sidebar-btn { font-size: 1.75rem; color: var(--text-light); }
        .close-sidebar-btn:hover { color: var(--primary-color); }

        .sidebar-mobile-nav { margin-bottom: 1.5rem; }
        .sidebar-mobile-nav ul { list-style: none; }
        .sidebar-mobile-nav li { margin-bottom: 0.5rem; }
        .sidebar-mobile-nav a {
            display: block;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            font-weight: 500;
            color: var(--text-color);
            border-radius: var(--border-radius-sm);
        }
        .sidebar-mobile-nav a:hover, .sidebar-mobile-nav a.active {
             background: rgba(74, 58, 255, 0.1);
             color: var(--primary-color);
        }
        .sidebar-mobile-nav a i { margin-left: 0.75rem; width: 20px; text-align: center; }

        .sidebar-mobile .sidebar-section { /* Use same sections as desktop */ }

        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1150; /* Below sidebar, above content */
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.4s ease-in-out, visibility 0s 0.4s linear;
        }
        .sidebar-overlay.show {
            opacity: 1;
            visibility: visible;
            transition: opacity 0.4s ease-in-out;
        }


        /* Hero Section (Keep styles for consistency, maybe hide/replace on this page) */
        .hero-section {
            background: linear-gradient(135deg, rgba(74, 58, 255, 0.85), rgba(52, 199, 89, 0.7)), url('storage/img/back.jpg') no-repeat center center/cover;
            color: #fff;
            text-align: center;
            padding: 4rem 1.5rem;
            border-radius: var(--border-radius-lg);
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }
        /* ... (rest of hero styles) ... */


        /* Products Section & Grid (Used for Similar Products) */
        #products-section { margin-bottom: 2rem; }
        .section-title {
            font-size: 1.75rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            text-align: center;
            position: relative;
            padding-bottom: 0.5rem;
        }
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background-color: var(--primary-color);
            border-radius: 2px;
        }

        /* Active Filters (Keep for consistency, maybe hide on this page) */
        .active-filters {
             background: rgba(74, 58, 255, 0.05);
             padding: 1rem;
             border-radius: var(--border-radius);
             margin-bottom: 1.5rem;
             border: 1px solid rgba(74, 58, 255, 0.2);
             display: flex;
             flex-wrap: wrap;
             gap: 0.75rem;
             align-items: center;
             font-size: 0.9rem;
        }
        /* ... (rest of filter tag styles) ... */

        /* Product Grid */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1.5rem;
        }

        /* Product Card (Used for Similar Products) */
        .product-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            border: 1px solid var(--border-color);
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
        }
        .product-image-link {
             display: block;
             overflow: hidden;
             position: relative;
             border-bottom: 1px solid var(--border-color);
         }
        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        .product-card:hover .product-image { transform: scale(1.05); }
        .product-info {
            padding: 1rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .product-info h3 {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-color);
            margin: 0;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            min-height: 2.8em;
        }
         .product-info h3 a { color: inherit; text-decoration: none;}
         .product-info h3 a:hover { color: var(--primary-color); }
        .product-price {
            color: var(--secondary-color);
            font-size: 1.2rem;
            font-weight: 700;
            margin: 0.25rem 0;
        }
        .product-price::after {
            content: ' ج.م';
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--text-light);
        }
        .product-meta {
            font-size: 0.8rem;
            color: var(--text-light);
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
            margin-bottom: 0.5rem;
        }
         .product-meta p { display: flex; align-items: center; gap: 0.4rem; }
         .product-meta i { width: 12px; text-align: center; }

        .add-to-cart-button {
            margin-top: auto; /* Push to bottom */
            width: 100%;
            padding: 0.7rem 1rem;
        }
        .add-to-cart-button .fa-spinner { margin-left: 0.5rem; }

        /* Status Messages (Error, Info) */
        .status-message {
            padding: 1rem 1.5rem;
            border-radius: var(--border-radius);
            margin: 1.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
        }
        .status-message i { font-size: 1.2em; }
        .status-message.error { background-color: #FFF5F5; color: #C53030; border: 1px solid #FC8181; }
        .status-message.info { background-color: #EBF8FF; color: #3182CE; border: 1px solid #90CDF4; }
        .status-message a { font-weight: 600; text-decoration: underline; }

        /* Pagination (Keep styles if needed elsewhere, not used directly on this page) */
        .pagination-controls { /* ... */ }

        /* Mini Cart Popup */
        .mini-cart-popup {
             position: fixed; /* Changed from absolute to fixed */
             top: 50%;
             left: 50%;
             transform: translate(-50%, -50%) translateY(-100vh); /* Change to -100vh to start above */
             width: 340px;
             max-width: calc(100vw - 2rem);
             background: var(--card-bg);
             border-radius: var(--border-radius);
             box-shadow: var(--shadow-lg);
             z-index: 1500; /* Increased z-index */
             opacity: 0;
             visibility: hidden;
             transition: opacity 0.3s ease, transform 0.3s ease, visibility 0s 0.3s linear;
             display: flex;
             flex-direction: column;
             max-height: 90vh;
        }
        .mini-cart-popup.show {
            opacity: 1;
            visibility: visible;
            transform: translate(-50%, -50%); /* Center */
            transition: opacity 0.3s ease, transform 0.3s ease;
        }
        /* ... (rest of mini-cart styles) ... */
        .mini-cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--border-color);
        }
        .mini-cart-header h4 { font-size: 1rem; font-weight: 600; margin: 0; display: flex; align-items: center; gap: 0.5rem;}
        .mini-cart-close { font-size: 1.5rem; color: var(--text-light); line-height: 1; }
        .mini-cart-close:hover { color: var(--primary-color); }

        .mini-cart-items {
            padding: 0.5rem 1rem;
            max-height: 300px;
            overflow-y: auto;
            flex-grow: 1; /* Allow items list to take space */
        }
        .mini-cart-empty {
            text-align: center;
            color: var(--text-light);
            padding: 2rem 1rem;
        }

        .mini-cart-item {
            display: flex;
            gap: 1rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--border-color);
        }
        .mini-cart-item:last-child { border-bottom: none; }

        .mini-cart-item img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: var(--border-radius-sm);
            flex-shrink: 0;
        }
        .mini-cart-item-details { flex-grow: 1; }
        .mini-cart-item-details h5 {
            font-size: 0.9rem;
            font-weight: 500;
            margin: 0 0 0.25rem 0;
             /* Clamp long titles */
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .mini-cart-item-details .price { color: var(--secondary-color); font-weight: 600; font-size: 0.9rem; }
        .mini-cart-item-details .quantity { font-size: 0.8rem; color: var(--text-light); display: block; margin-top: 0.25rem; }

        .mini-cart-item-remove {
            color: #E53E3E;
            font-size: 1rem;
            align-self: center; /* Center vertically */
            padding: 0.25rem;
            flex-shrink: 0;
        }
        .mini-cart-item-remove:hover { color: #C53030; }
        .mini-cart-item-remove .fa-spinner { font-size: 0.9em; }

        .mini-cart-footer {
            padding: 1rem;
            border-top: 1px solid var(--border-color);
            background-color: var(--bg-color); /* Slightly different background */
            border-radius: 0 0 var(--border-radius) var(--border-radius);
        }
        .mini-cart-subtotal {
            display: flex;
            justify-content: space-between;
            font-weight: 600;
            margin-bottom: 1rem;
            font-size: 1rem;
        }
        .mini-cart-subtotal span:last-child { color: var(--primary-color); }
        .mini-cart-actions { display: flex; gap: 0.75rem; }
        .mini-cart-actions .button { flex: 1; font-size: 0.9rem; padding: 0.6rem 0.5rem; }

        /* Enhanced Checkout Button (Keep styles for consistency, might hide on this page) */
        .checkout-button-wrapper { /* ... */ }

        /* Success/Notification Popup */
        .popup { /* ... */ }
        /* ... (rest of popup styles) ... */

        /* Floating Mobile Cart Button */
        .mobile-cart-button { /* ... */ }
         /* ... (rest of mobile cart button styles) ... */


        /* --- NEW Styles for Product Details Page --- */
        .product-details-container {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        .product-main-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem; /* Increased gap */
            margin-bottom: 2rem;
        }

        .product-gallery .main-image-container {
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            overflow: hidden;
            margin-bottom: 1rem;
            position: relative; /* For potential zoom later */
        }
        .product-gallery #main-product-image {
            width: 100%;
            height: auto;
            aspect-ratio: 1 / 1; /* Maintain square aspect ratio */
            object-fit: cover; /* Changed from contain */
            display: block;
            transition: transform 0.3s ease; /* For zoom effect if added */
        }

        .product-thumbnails {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap; /* Allow wrapping on small screens */
            justify-content: center; /* Center thumbnails */
        }
        .product-thumbnails .thumbnail {
            width: 70px;
            height: 70px;
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius-sm);
            overflow: hidden;
            cursor: pointer;
            transition: border-color 0.3s ease;
            flex-shrink: 0;
        }
        .product-thumbnails .thumbnail:hover,
        .product-thumbnails .thumbnail.active {
            border-color: var(--primary-color);
        }
        .product-thumbnails .thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .product-data h1 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.75rem;
            color: var(--text-color);
            line-height: 1.3;
        }

        .product-data .product-price { /* Use existing style */
            font-size: 1.6rem; /* Larger price */
            margin-bottom: 1rem;
        }

         .product-data .product-meta { /* Use existing style */
             margin-bottom: 1rem;
             font-size: 0.9rem; /* Slightly larger meta */
         }

        .product-description {
            margin: 1.5rem 0;
            color: var(--text-light);
            line-height: 1.7;
        }
        .product-description h3 { /* Style headings within description */
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-color);
            margin: 1rem 0 0.5rem 0;
        }

        .add-to-cart-section {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 1.5rem;
            flex-wrap: wrap; /* Allow wrapping */
        }
        .quantity-selector {
            display: flex;
            align-items: center;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
        }
        .quantity-selector button {
            width: 40px;
            height: 40px;
            font-size: 1.2rem;
            color: var(--primary-color);
            transition: background-color 0.2s;
        }
        .quantity-selector button:hover { background-color: rgba(74, 58, 255, 0.1); }
        .quantity-selector button:disabled { color: var(--border-color); cursor: not-allowed; }
        .quantity-selector input[type="number"] {
            width: 50px;
            height: 40px;
            text-align: center;
            border: none;
            border-right: 1px solid var(--border-color);
            border-left: 1px solid var(--border-color);
            font-size: 1rem;
            font-weight: 500;
            padding: 0 0.25rem;
            appearance: textfield; /* Remove spinner arrows */
            -moz-appearance: textfield; /* Firefox */
        }
        .quantity-selector input[type="number"]::-webkit-outer-spin-button,
        .quantity-selector input[type="number"]::-webkit-inner-spin-button {
             -webkit-appearance: none;
             margin: 0;
        }

        .add-to-cart-section .add-to-cart-button {
            flex-grow: 1; /* Allow button to take space */
            padding: 0.8rem 1.5rem; /* Larger button */
            font-size: 1rem;
            margin-top: 0; /* Reset margin */
        }

        .company-info-section {
            background: var(--bg-color);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin-top: 2rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
            border: 1px solid var(--border-color);
        }
        .company-logo-container {
            flex-shrink: 0;
            width: 80px;
            height: 80px;
            border: 1px solid var(--border-color);
            border-radius: 50%; /* Circular logo */
            overflow: hidden;
            background-color: #fff;
        }
        .company-logo-container img {
            width: 100%;
            height: 100%;
            object-fit: contain; /* Use contain for logos */
            padding: 5px; /* Small padding inside circle */
        }
        .company-details h3 {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 0 0 0.25rem 0;
        }
        .company-details a {
            font-size: 0.9rem;
            color: var(--primary-color);
            text-decoration: underline;
        }
        .company-details a:hover { color: #3a2ddc; }

        .similar-products-section {
            margin-top: 3rem;
        }
        .similar-products-section .section-title {
            margin-bottom: 2rem;
        }


        /* Responsive Adjustments for Product Details */
        @media (max-width: 992px) {
            .product-main-grid {
                gap: 1.5rem;
            }
            .product-data h1 { font-size: 1.6rem; }
            .product-data .product-price { font-size: 1.4rem; }
        }

         @media (max-width: 767px) {
             .product-details-container { padding: 1rem; }
             .product-main-grid {
                 grid-template-columns: 1fr; /* Stack image and data */
                 gap: 1.5rem;
             }
             .product-gallery { order: 1; }
             .product-data { order: 2; }

             .product-data h1 { font-size: 1.4rem; }
             .add-to-cart-section { flex-direction: column; align-items: stretch; }
             .quantity-selector { justify-content: center; }
             .add-to-cart-section .add-to-cart-button { width: 100%; }

             .company-info-section { flex-direction: column; text-align: center; gap: 1rem;}
         }

         @media (max-width: 480px) {
             .product-thumbnails .thumbnail { width: 60px; height: 60px; }
             .quantity-selector input[type="number"] { width: 40px; }
             .quantity-selector button { width: 35px; height: 35px; font-size: 1rem;}
         }


        /* --- End of NEW Product Details Styles --- */

        /* --- Keep ALL Responsive rules from index.php below this --- */
        /* ... (Your existing @media queries) ... */
        /* Large Tablets & Small Laptops */
        @media (max-width: 1200px) {
            .sidebar {
                display: none; /* Hide desktop sidebar */
            }
            .hamburger {
                display: block; /* Show hamburger */
            }
            .main-content {
                padding-left: 1.5rem;
                padding-right: 1.5rem;
            }
             .nav-menu { display: none; } /* Ensure nav menu is hidden */
        }

        /* Tablets */
        @media (max-width: 992px) {
            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); /* Adjust min size */
                gap: 1rem;
            }
            .header-center { justify-content: flex-end; } /* Move search towards right */
            .search-bar { max-width: 350px; }
            .hero-section { padding: 3rem 1rem; } /* Adjust hero if shown */
        }

        /* Mobile Devices */
        @media (max-width: 767px) {
             :root { --header-height: 60px; } /* Slightly smaller header */
             .top-bar .container { flex-wrap: wrap; } /* Allow wrapping */

             .header-center {
                 order: 3; /* Move search below logo/actions */
                 width: 100%; /* Full width */
                 padding: 0.5rem 0 0.2rem 0; /* Add spacing when wrapped */
                 margin: 0;
                 justify-content: center;
             }
             .search-bar { max-width: none; } /* Allow full width */
             .header-left { order: 1; }
             .header-right { order: 2; gap: 0.5rem;}
             .logo { margin-left: 0.5rem; font-size: 1.5rem; }
             .action-link { font-size: 1.1rem; padding: 0.4rem; }
             .header-actions .button { display: none; } /* Hide login/register buttons in header on mobile */
             .hamburger { margin-right: 0; } /* Adjust hamburger spacing */


            .main-content { padding: 1rem 0.75rem; }
            .hero-section { padding: 2.5rem 1rem; display: none; } /* Hide hero section on details page */

            .section-title { font-size: 1.5rem; margin-bottom: 1rem; }
            .active-filters { flex-direction: column; align-items: flex-start; }
            .clear-all-filters { margin-right: 0; margin-top: 0.5rem; }

            .product-grid { /* For similar products */
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); /* Smaller cards for similar */
                gap: 1rem; /* Reduced gap */
            }
             .product-card .product-image { height: 160px; } /* Adjust similar product image height */

            /* Mini cart positioning on mobile: rely on default left:0 relative to wrapper */
            .mini-cart-popup {
                width: 90%;
                max-height: 80vh;
            }

            .mini-cart-items {
                max-height: calc(80vh - 140px); /* Account for header and footer */
            }

            .checkout-button-wrapper {
                display: none; /* Hide fixed checkout on product page, use regular add to cart */
            }

            .mobile-cart-button {
                display: flex;
            }

            /* Adjust bottom padding to account for fixed checkout button IF it were shown */
            /* .page-wrapper { padding-bottom: calc(4rem + env(safe-area-inset-bottom)); } */
        }

        /* Very Small Mobile Devices */
        @media (max-width: 480px) {
             .product-grid { /* For similar products */
                grid-template-columns: repeat(2, 1fr); /* Two columns */
                gap: 0.75rem;
            }
             .product-card .product-info h3 { font-size: 0.9rem; min-height: 2.6em;}
             .product-card .product-price { font-size: 1rem;}
             .product-card .add-to-cart-button { font-size: 0.8rem; padding: 0.5rem 0.8rem;}


            .popup { width: 95%; left: 2.5%; transform: translateX(0) translateY(100px); } /* Adjust popup position */
             .popup.show { transform: translateX(0) translateY(0); }
        }


    </style>
</head>
<body>

    <div class="sidebar-overlay" id="sidebar-overlay"></div>

    <!-- Mobile Sidebar (Include structure from index.php) -->
    <aside class="sidebar-mobile" id="sidebar-mobile">
        <div class="sidebar-mobile-header">
             <a href="index.php" class="logo">
                 <img src="storage/img/big-logo.png" alt="Logo" class="small-logo">
                 <img src="storage/img/big-logo.png" alt="Logo" class="big-logo">
             </a>
            <button class="close-sidebar-btn" id="close-sidebar-btn" aria-label="إغلاق القائمة"><i class="fas fa-times"></i></button>
        </div>
        <!-- Mobile Navigation -->
        <nav class="sidebar-mobile-nav" aria-label="Mobile Navigation">
             <ul>
                 <li><a href="index.php"><i class="fas fa-home"></i> الرئيسية</a></li>
                 <li><a href="index.php#products-section"><i class="fas fa-box-open"></i> المنتجات</a></li>
                 <li><a href="cart.php"><i class="fas fa-shopping-cart"></i> السلة</a></li>
                 <li><a href="orders.php"><i class="fas fa-receipt"></i> طلباتي</a></li>
                 <li><a href="chatbot.php"><i class="fas fa-robot"></i> مساعد التسوق</a></li>
                 <!-- Add other relevant links -->
                 <hr style="border: none; border-top: 1px solid var(--border-color); margin: 1rem 0;">
                 <?php if (isset($_SESSION['user_id'])): ?>
                     <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
                 <?php else: ?>
                     <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> تسجيل الدخول</a></li>
                     <li><a href="register.php"><i class="fas fa-user-plus"></i> إنشاء حساب</a></li>
                 <?php endif; ?>
             </ul>
        </nav>
        <!-- Mobile Filters (Links point back to index.php) -->
         <div class="sidebar-section">
            <h3 data-toggle="collapse">الفئات <i class="fas fa-chevron-down"></i></h3>
            <div class="sidebar-items collapsed">
                <a href="<?php echo build_filter_url($current_url_params, ['subcategory' => 0]); ?>" class="sidebar-item">كل الفئات</a>
                <?php foreach ($subcategories as $subcategory): ?>
                    <a href="<?php echo build_filter_url($current_url_params, ['subcategory' => $subcategory['id']]); ?>" class="sidebar-item">
                        <?php echo $subcategory['name']; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="sidebar-section">
            <h3 data-toggle="collapse">العلامات التجارية <i class="fas fa-chevron-down"></i></h3>
            <div class="sidebar-items collapsed">
                <a href="<?php echo build_filter_url($current_url_params, ['company' => 0]); ?>" class="sidebar-item">كل الشركات</a>
                <?php foreach ($companies as $company): ?>
                    <a href="<?php echo build_filter_url($current_url_params, ['company' => $company['id']]); ?>" class="sidebar-item">
                        <?php if ($company['logo']): ?>
                            <img src="<?php echo $company['logo']; ?>" alt="شعار <?php echo $company['name']; ?>" class="filter-logo">
                        <?php endif; ?>
                        <?php echo $company['name']; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="sidebar-section">
            <h3 data-toggle="collapse">المصانع <i class="fas fa-chevron-down"></i></h3>
            <div class="sidebar-items collapsed">
                <a href="<?php echo build_filter_url($current_url_params, ['factory' => 0]); ?>" class="sidebar-item">كل المصانع</a>
                <?php foreach ($factories as $factory): ?>
                    <a href="<?php echo build_filter_url($current_url_params, ['factory' => $factory['id']]); ?>" class="sidebar-item">
                        <?php echo $factory['name']; ?> <small>(<?php echo $factory['company_name']; ?>)</small>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </aside>

    <!-- Header (Include structure from index.php) -->
    <header class="top-bar">
        <div class="container">
             <div class="header-left">
                 <button class="hamburger" id="hamburger-btn" aria-label="فتح القائمة" aria-expanded="false" aria-controls="sidebar-mobile">
                     <i class="fas fa-bars"></i>
                 </button>
                 <a href="index.php" class="logo">
                      <img src="storage/img/big-logo.png" alt="Logo" class="small-logo">
                      <img src="storage/img/big-logo.png" alt="Logo" class="big-logo">
                 </a>
             </div>
             <div class="header-center">
                 <form class="search-bar" method="GET" action="index.php#products-section" role="search">
                     <input type="search" name="search" id="search-input" placeholder="ابحث عن المنتجات..." value="" aria-label="Search Products">
                     <button class="search-button" type="submit" aria-label="Submit Search"><i class="fas fa-search"></i></button>
                 </form>
             </div>
             <div class="header-right">
                 <!-- Desktop Nav (Hidden on mobile) -->
                  <nav class="nav-menu" aria-label="Main Navigation">
                     <ul>
                          <li><a href="index.php">الرئيسية</a></li>
                          <li><a href="index.php#products-section">المنتجات</a></li>
                          <li><a href="orders.php">طلباتي</a></li>
                          <li><a href="chatbot.php">مساعد التسوق</a></li>
                          <!-- Add other relevant links -->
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
                          <a href="cart.php" class="action-link cart-icon" id="cart-icon-link" aria-label="Shopping Cart">
                              <i class="fas fa-shopping-cart"></i>
                              <span class="cart-count" id="cart-item-count">0</span>
                          </a>
                          <!-- Mini Cart Popup (Include structure from index.php) -->
                          <div class="mini-cart-popup" id="miniCartPopup">
                             <div class="mini-cart-header">
                                <h4><i class="fas fa-shopping-cart"></i> سلة التسوق</h4>
                                <button class="mini-cart-close" aria-label="إغلاق السلة المصغرة">×</button>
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
                                    <a href="cart.php" class="button button-outline">عرض السلة</a>
                                    <a href="checkout.php" class="button button-primary" id="miniCartCheckoutBtn">الدفع</a>
                                 </div>
                             </div>
                          </div>
                     </div>
                 </div>
             </div>
        </div>
    </header>

    <div class="page-wrapper container">
        <!-- Desktop Sidebar (Include structure from index.php) -->
        <aside class="sidebar" id="sidebar-desktop">
             <div class="sidebar-section">
                 <h3 data-toggle="collapse">الفئات <i class="fas fa-chevron-down"></i></h3>
                 <div class="sidebar-items collapsed">
                     <a href="<?php echo build_filter_url($current_url_params, ['subcategory' => 0]); ?>" class="sidebar-item">كل الفئات</a>
                     <?php foreach ($subcategories as $subcategory): ?>
                         <a href="<?php echo build_filter_url($current_url_params, ['subcategory' => $subcategory['id']]); ?>" class="sidebar-item">
                             <?php echo $subcategory['name']; ?>
                         </a>
                     <?php endforeach; ?>
                 </div>
             </div>
             <div class="sidebar-section">
                 <h3 data-toggle="collapse">العلامات التجارية <i class="fas fa-chevron-down"></i></h3>
                 <div class="sidebar-items collapsed">
                     <a href="<?php echo build_filter_url($current_url_params, ['company' => 0]); ?>" class="sidebar-item">كل الشركات</a>
                     <?php foreach ($companies as $company): ?>
                         <a href="<?php echo build_filter_url($current_url_params, ['company' => $company['id']]); ?>" class="sidebar-item">
                             <?php if ($company['logo']): ?>
                                 <img src="<?php echo $company['logo']; ?>" alt="شعار <?php echo $company['name']; ?>" class="filter-logo">
                             <?php endif; ?>
                             <?php echo $company['name']; ?>
                         </a>
                     <?php endforeach; ?>
                 </div>
             </div>
             <div class="sidebar-section">
                 <h3 data-toggle="collapse">المصانع <i class="fas fa-chevron-down"></i></h3>
                 <div class="sidebar-items collapsed">
                     <a href="<?php echo build_filter_url($current_url_params, ['factory' => 0]); ?>" class="sidebar-item">كل المصانع</a>
                     <?php foreach ($factories as $factory): ?>
                         <a href="<?php echo build_filter_url($current_url_params, ['factory' => $factory['id']]); ?>" class="sidebar-item">
                             <?php echo $factory['name']; ?> <small>(<?php echo $factory['company_name']; ?>)</small>
                         </a>
                     <?php endforeach; ?>
                 </div>
             </div>
        </aside>

        <!-- Main Content Area -->
        <main class="main-content">

            <?php if (!empty($error)): ?>
                <div class="status-message error">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    <a href="index.php" style="margin-right: auto;">العودة للمتجر</a>
                </div>
            <?php elseif ($product): ?>
                <div class="product-details-container">
                    <div class="product-main-grid">
                        <!-- Product Gallery -->
                        <div class="product-gallery">
                            <div class="main-image-container">
                                <img src="<?php echo !empty($product_images) ? $product_images[0]['url'] : DEFAULT_PRODUCT_IMG; ?>"
                                     alt="صورة المنتج الرئيسية لـ <?php echo $product['name']; ?>"
                                     id="main-product-image">
                            </div>
                            <?php if (count($product_images) > 1): ?>
                                <div class="product-thumbnails" id="product-thumbnails">
                                    <?php foreach ($product_images as $index => $image): ?>
                                        <div class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>"
                                             data-image-src="<?php echo $image['url']; ?>">
                                            <img src="<?php echo $image['url']; ?>"
                                                 alt="صورة مصغرة <?php echo $index + 1; ?> لـ <?php echo $product['name']; ?>"
                                                 loading="lazy">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Product Information -->
                        <div class="product-data">
                            <h1><?php echo $product['name']; ?></h1>

                            <div class="product-price"><?php echo $product['price_formatted']; ?></div>

                            <div class="product-meta">
                                <p><i class="fas fa-building"></i> الشركة: <?php echo $product['company_name']; ?></p>
                                <?php if ($product['factory_name']): ?>
                                    <p><i class="fas fa-industry"></i> المصنع: <?php echo $product['factory_name']; ?></p>
                                <?php endif; ?>
                                <?php if (!empty($product_subcategories)): ?>
                                    <p><i class="fas fa-tags"></i> الفئات:
                                        <?php
                                        $cat_links = [];
                                        foreach($product_subcategories as $sc) {
                                            $cat_links[] = '<a href="' . build_filter_url([], ['subcategory' => $sc['id']]) . '">' . $sc['name'] . '</a>';
                                        }
                                        echo implode(', ', $cat_links);
                                        ?>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <div class="product-description">
                                <h3>وصف المنتج:</h3>
                                <?php echo $product['description']; ?>
                            </div>

                            <!-- Add to Cart Section -->
                            <div class="add-to-cart-section">
                                <div class="quantity-selector">
                                    <button type="button" class="quantity-decrease" aria-label="تقليل الكمية">-</button>
                                    <input type="number" id="quantity-input" name="quantity" value="1" min="1" max="99" aria-label="الكمية">
                                    <button type="button" class="quantity-increase" aria-label="زيادة الكمية">+</button>
                                </div>
                                <button type="button" class="button button-primary add-to-cart-button" data-product-id="<?php echo $product['id']; ?>">
                                    <i class="fas fa-cart-plus"></i> إضافة للسلة
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Company Information Section -->
                    <?php if ($company_details): ?>
                    <div class="company-info-section">
                         <div class="company-logo-container">
                             <img src="<?php echo $company_details['logo']; ?>" alt="شعار <?php echo $company_details['name']; ?>" loading="lazy">
                         </div>
                         <div class="company-details">
                             <h3>مقدم بواسطة: <?php echo $company_details['name']; ?></h3>
                             <a href="<?php echo $company_details['filter_url']; ?>">عرض جميع منتجات الشركة <i class="fas fa-arrow-left"></i></a>
                         </div>
                    </div>
                    <?php endif; ?>

                </div> <!-- End Product Details Container -->


                 <!-- Similar Products Section -->
                 <?php if (!empty($similar_products)): ?>
                     <section class="similar-products-section">
                         <h2 class="section-title">منتجات مشابهة قد تعجبك</h2>
                         <div class="product-grid">
                             <?php foreach ($similar_products as $similar_product): ?>
                                 <div class="product-card">
                                     <a href="product_details.php?id=<?php echo $similar_product['id']; ?>" class="product-image-link">
                                         <img src="<?php echo $similar_product['image']; ?>" alt="صورة <?php echo $similar_product['name']; ?>" class="product-image" loading="lazy">
                                     </a>
                                     <div class="product-info">
                                         <h3>
                                             <a href="product_details.php?id=<?php echo $similar_product['id']; ?>">
                                                 <?php echo $similar_product['name']; ?>
                                             </a>
                                         </h3>
                                         <div class="product-price"><?php echo $similar_product['price']; ?></div>
                                         <div class="product-meta">
                                              <p><i class="fas fa-building"></i> <?php echo $similar_product['company_name']; ?></p>
                                         </div>
                                         <button type="button" class="button button-primary add-to-cart-button" data-product-id="<?php echo $similar_product['id']; ?>">
                                             <i class="fas fa-cart-plus"></i> إضافة للسلة
                                         </button>
                                     </div>
                                 </div>
                             <?php endforeach; ?>
                         </div>
                     </section>
                 <?php endif; ?>


            <?php else: ?>
                <?php // This case should be covered by the $error message block above, but as a fallback: ?>
                <div class="status-message info">
                    <i class="fas fa-info-circle"></i> المنتج غير متوفر حالياً.
                     <a href="index.php" style="margin-right: auto;">العودة للمتجر</a>
                </div>
            <?php endif; ?>

        </main>
    </div>

    <!-- Footer (Include structure from index.php) -->
    <footer class="footer" style="text-align: center; padding: 1.5rem 1rem; margin-top: 2rem; background-color: var(--card-bg); border-top: 1px solid var(--border-color);">
        <p>© <?php echo date("Y"); ?> سوق. جميع الحقوق محفوظة.</p>
    </footer>

    <!-- Mobile Cart Button (Include structure from index.php) -->
    <a href="cart.php" class="mobile-cart-button" id="mobileCartButton" aria-label="عرض السلة">
        <i class="fas fa-shopping-cart"></i>
        <span class="mobile-cart-count" id="mobileCartCount">0</span>
    </a>

    <!-- Notification Popup (Include structure from index.php) -->
    <div class="popup" id="cartPopup" role="alert" aria-live="polite">
        <span id="popup-icon"></span>
        <span class="popup-message" id="popup-message">تم تحديث السلة!</span>
        <button class="popup-close" aria-label="إغلاق الإشعار">×</button>
    </div>

    <!-- Include the JavaScript from index.php -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- Element Selectors (Keep existing ones) ---
        const cartCountElement = document.getElementById('cart-item-count');
        const cartIconLink = document.getElementById('cart-icon-link');
        const miniCartPopup = document.getElementById('miniCartPopup');
        const miniCartItemsContainer = document.getElementById('miniCartItems');
        const miniCartSubtotalElement = document.getElementById('miniCartSubtotal');
        const miniCartCloseButton = miniCartPopup?.querySelector('.mini-cart-close');
        const miniCartCheckoutBtn = document.getElementById('miniCartCheckoutBtn');
        // <<< CHANGE: Get product grid for similar products, and the main add-to-cart button >>>
        const productGrid = document.querySelector('.similar-products-section .product-grid'); // Target similar grid
        const mainAddToCartButton = document.querySelector('.product-data .add-to-cart-button'); // Target main button
        const notificationPopup = document.getElementById('cartPopup');
        const notificationPopupMessage = document.getElementById('popup-message');
        const notificationPopupIcon = document.getElementById('popup-icon');
        const notificationPopupCloseButton = notificationPopup?.querySelector('.popup-close');
        const hamburgerBtn = document.getElementById('hamburger-btn');
        const sidebarMobile = document.getElementById('sidebar-mobile');
        const closeSidebarBtn = document.getElementById('close-sidebar-btn');
        const sidebarOverlay = document.getElementById('sidebar-overlay');
        const body = document.body;
        const mobileCartButton = document.getElementById('mobileCartButton');
        const mobileCartCount = document.getElementById('mobileCartCount');

        // --- NEW Selectors for Product Details Page ---
        const mainProductImage = document.getElementById('main-product-image');
        const thumbnailContainer = document.getElementById('product-thumbnails');
        const quantityInput = document.getElementById('quantity-input');
        const quantityIncreaseBtn = document.querySelector('.quantity-increase');
        const quantityDecreaseBtn = document.querySelector('.quantity-decrease');


        let notificationPopupTimeout;

        // --- Helper Functions (Keep existing ones) ---
        const formatPrice = (price) => { /* ... same as index.php ... */
             const numericPrice = Number(price) || 0;
            return numericPrice.toLocaleString('ar-EG', { style: 'currency', currency: 'EGP', minimumFractionDigits: 2 });
        };
        const showNotification = (message, type = 'success', duration = 3500) => { /* ... same as index.php ... */
            if (!notificationPopup || !notificationPopupMessage || !notificationPopupIcon) return;

            notificationPopupMessage.textContent = message;
            notificationPopup.classList.remove('success', 'error');

            if (type === 'success') {
                notificationPopup.classList.add('success');
                notificationPopupIcon.innerHTML = '<i class="fas fa-check-circle"></i>';
            } else if (type === 'error') {
                notificationPopup.classList.add('error');
                 notificationPopupIcon.innerHTML = '<i class="fas fa-exclamation-triangle"></i>';
            } else {
                notificationPopupIcon.innerHTML = '<i class="fas fa-info-circle"></i>';
            }

            notificationPopup.classList.add('show');
            clearTimeout(notificationPopupTimeout);
            notificationPopupTimeout = setTimeout(hideNotification, duration);
        };
        const hideNotification = () => { /* ... same as index.php ... */
            if (!notificationPopup) return;
            notificationPopup.classList.remove('show');
         };
        const updateCartCountDisplay = (count) => { /* ... same as index.php ... */
             if (cartCountElement) {
                 cartCountElement.textContent = count;
                 cartCountElement.style.display = count > 0 ? 'inline-block' : 'none';
             }
             if (mobileCartCount) {
                 mobileCartCount.textContent = count;
                 mobileCartButton.classList.toggle('show', count > 0);
             }
         };
        const updateMiniCart = (cartData) => { /* ... same as index.php ... */
              if (!miniCartItemsContainer || !miniCartSubtotalElement || !miniCartPopup || !miniCartCheckoutBtn) return;

             const { cart_items = [], subtotal = '0.00', total_count = 0 } = cartData;

             miniCartItemsContainer.innerHTML = '';

             if (cart_items.length === 0) {
                 miniCartItemsContainer.innerHTML = '<p class="mini-cart-empty">سلتك فارغة حالياً.</p>';
                 miniCartCheckoutBtn.classList.add('button-outline');
                 miniCartCheckoutBtn.setAttribute('disabled', 'true');
                 miniCartCheckoutBtn.style.opacity = '0.6';
             } else {
                 cart_items.forEach(item => {
                     const itemElement = document.createElement('div');
                     itemElement.classList.add('mini-cart-item');
                     itemElement.innerHTML = `
                         <img src="${item.image}" alt="" loading="lazy" width="60" height="60">
                         <div class="mini-cart-item-details">
                             <h5></h5>
                             <span class="price">${formatPrice(item.price)}</span>
                             <span class="quantity">الكمية: ${item.quantity}</span>
                         </div>
                         <button class="mini-cart-item-remove" data-product-id="${item.id}" title="إزالة">
                             <i class="fas fa-trash-alt"></i>
                         </button>
                     `;
                      itemElement.querySelector('h5').textContent = item.name; // Set text content safely
                      itemElement.querySelector('img').alt = item.name; // Set alt text safely
                     miniCartItemsContainer.appendChild(itemElement);
                 });
                 miniCartCheckoutBtn.classList.remove('button-outline');
                 miniCartCheckoutBtn.removeAttribute('disabled');
                 miniCartCheckoutBtn.style.opacity = '1';
             }
             miniCartSubtotalElement.textContent = formatPrice(subtotal);
         };
        const toggleMiniCart = (show) => { /* ... same as index.php ... */
            if (!miniCartPopup) return;
             if (show === true) {
                 miniCartPopup.classList.add('show');
             } else if (show === false) {
                 miniCartPopup.classList.remove('show');
             } else {
                 miniCartPopup.classList.toggle('show');
             }
         };
        const toggleMobileSidebar = (show) => { /* ... same as index.php ... */
             if (!sidebarMobile || !sidebarOverlay || !hamburgerBtn) return;
             const isOpen = sidebarMobile.classList.contains('open');
             let newState;

             if (show === true) newState = true;
             else if (show === false) newState = false;
             else newState = !isOpen;

             if (newState) {
                 sidebarMobile.classList.add('open');
                 sidebarOverlay.classList.add('show');
                 hamburgerBtn.setAttribute('aria-expanded', 'true');
                 body.style.overflow = 'hidden'; // Prevent background scroll
             } else {
                 sidebarMobile.classList.remove('open');
                 sidebarOverlay.classList.remove('show');
                 hamburgerBtn.setAttribute('aria-expanded', 'false');
                  body.style.overflow = ''; // Restore scroll
             }
         };
        const cartApiRequest = async (action, data = {}) => { /* ... same as index.php ... */
            // <<< CHANGE: Use current page URL (product_details.php) for AJAX requests >>>
            const url = `product_details.php?ajax=cart&action=${action}`; // Point AJAX to self
            const options = {
                method: action === 'get' ? 'GET' : 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            };
            if (action !== 'get') options.body = JSON.stringify(data);

            try {
                const response = await fetch(url, options);
                const responseData = await response.json();

                if (!response.ok) {
                    throw new Error(responseData.message || `خطأ في الشبكة (${response.status})`);
                }
                return responseData;

            } catch (error) {
                console.error(`Cart API Error (${action}):`, error);
                showNotification(error.message || `فشل ${action === 'get' ? 'جلب' : 'تحديث'} السلة.`, 'error', 5000);
                return { success: false, message: error.message || 'API Request Failed' };
            }
        };
        const loadInitialCart = async () => { /* ... same as index.php ... */
            const cartData = await cartApiRequest('get');
            if (cartData && cartData.success) {
                updateCartCountDisplay(cartData.total_count);
                updateMiniCart(cartData);
            }
        };

        // <<< MODIFIED: Handle Add to Cart (from product grid OR details page) >>>
        const handleAddToCart = async (event) => {
             const button = event.target.closest('.add-to-cart-button');
             if (!button || button.disabled) return;

             event.preventDefault();
             const productId = button.dataset.productId;

             // <<< CHANGE: Get quantity from input if available (details page), default 1 >>>
             let quantity = 1;
             const qtyInput = document.getElementById('quantity-input'); // Check if quantity input exists
             if (qtyInput && button === mainAddToCartButton) { // Only use input if it's the main button
                 quantity = parseInt(qtyInput.value, 10) || 1;
             }

             const originalButtonContent = button.innerHTML;
             button.disabled = true;
             button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جار الإضافة...';

             // <<< CHANGE: Pass quantity to API >>>
             const result = await cartApiRequest('add', { product_id: productId, quantity: quantity });

             button.disabled = false;
             button.innerHTML = originalButtonContent;

             if (result.success) {
                 updateCartCountDisplay(result.total_count);
                 updateMiniCart(result);
                 showNotification(result.message || 'تمت إضافة المنتج بنجاح!', 'success');
                 toggleMiniCart(true);
                 setTimeout(() => toggleMiniCart(false), 4000);
             } else {
                  // Show error from response if available
                  showNotification(result.message || 'حدث خطأ أثناء إضافة المنتج.', 'error');
             }
        };

        const handleRemoveFromMiniCart = async (event) => { /* ... same as index.php ... */
            const removeButton = event.target.closest('.mini-cart-item-remove');
            if (!removeButton || removeButton.disabled) return;

            const productId = removeButton.dataset.productId;
            const originalIcon = removeButton.innerHTML;
            removeButton.disabled = true;
            removeButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            const result = await cartApiRequest('remove', { product_id: productId });

             removeButton.disabled = false;
             removeButton.innerHTML = originalIcon;

            if (result.success) {
                updateCartCountDisplay(result.total_count);
                updateMiniCart(result);
                // Optionally show a success message for removal
                // showNotification(result.message || 'تمت إزالة المنتج.', 'success');
            } else {
                 showNotification(result.message || 'خطأ في إزالة المنتج.', 'error');
            }
        };

        // --- NEW Event Handlers for Product Details ---
        const handleThumbnailClick = (event) => {
            const thumbnail = event.target.closest('.thumbnail');
            if (!thumbnail || !mainProductImage || !thumbnailContainer) return;

            const newSrc = thumbnail.dataset.imageSrc;
            if (newSrc) {
                mainProductImage.src = newSrc;

                // Update active state
                thumbnailContainer.querySelectorAll('.thumbnail').forEach(th => th.classList.remove('active'));
                thumbnail.classList.add('active');
            }
        };

        const handleQuantityChange = (change) => {
            if (!quantityInput) return;
            let currentValue = parseInt(quantityInput.value, 10);
            const min = parseInt(quantityInput.min, 10) || 1;
            const max = parseInt(quantityInput.max, 10) || 99;

            currentValue = isNaN(currentValue) ? 1 : currentValue;
            let newValue = currentValue + change;

            if (newValue < min) newValue = min;
            if (newValue > max) newValue = max;

            quantityInput.value = newValue;

            // Disable buttons if at min/max
            if(quantityDecreaseBtn) quantityDecreaseBtn.disabled = (newValue <= min);
            if(quantityIncreaseBtn) quantityIncreaseBtn.disabled = (newValue >= max);
        };

        // --- Initial Load & Event Listeners ---
        loadInitialCart();

        // Add to Cart Listeners (for similar products grid AND main button)
        if (productGrid) {
            productGrid.addEventListener('click', handleAddToCart);
        }
        if (mainAddToCartButton) {
             mainAddToCartButton.addEventListener('click', handleAddToCart);
        }

        // Mini Cart Listeners (same as index.php)
        if (cartIconLink) { /* ... */
            cartIconLink.addEventListener('click', (e) => {
                e.preventDefault();
                toggleMiniCart();
            });
        }
        if (miniCartCloseButton) { /* ... */
            miniCartCloseButton.addEventListener('click', () => toggleMiniCart(false));
         }
        if (miniCartItemsContainer) { /* ... */
             miniCartItemsContainer.addEventListener('click', handleRemoveFromMiniCart);
        }

        // Mobile Sidebar Listeners (same as index.php)
        if (hamburgerBtn) { /* ... */
            hamburgerBtn.addEventListener('click', () => toggleMobileSidebar());
        }
        if (closeSidebarBtn) { /* ... */
            closeSidebarBtn.addEventListener('click', () => toggleMobileSidebar(false));
         }
        if (sidebarOverlay) { /* ... */
            sidebarOverlay.addEventListener('click', () => toggleMobileSidebar(false));
        }
         if (sidebarMobile) { /* ... */
             sidebarMobile.addEventListener('click', (e) => {
                 // Close sidebar if a link (not a collapse toggle) is clicked
                 if (e.target.tagName === 'A' || e.target.closest('A')) {
                      if (!e.target.closest('[data-toggle="collapse"]')) {
                          toggleMobileSidebar(false);
                      }
                 }
             });
         }

        // Close Mini Cart on outside click (same as index.php)
        document.addEventListener('click', (event) => { /* ... */
            if (miniCartPopup && miniCartPopup.classList.contains('show')) {
                const isClickInsideCart = miniCartPopup.contains(event.target);
                // Check if click is on the cart icon or its wrapper
                const isClickOnCartIconArea = cartIconLink && (cartIconLink.contains(event.target) || cartIconLink.parentElement.contains(event.target));
                if (!isClickInsideCart && !isClickOnCartIconArea) {
                    toggleMiniCart(false);
                }
            }
        });

        // Notification Close Listener (same as index.php)
        if (notificationPopupCloseButton) { /* ... */
            notificationPopupCloseButton.addEventListener('click', hideNotification);
        }

        // Sidebar Collapse Toggle (same as index.php)
        document.querySelectorAll('[data-toggle="collapse"]').forEach(header => { /* ... */
            const items = header.nextElementSibling;
            // Initial state check
            if (items && items.classList.contains('sidebar-items') && !items.classList.contains('collapsed')) {
                 header.classList.remove('collapsed');
                 if (!items.style.maxHeight || items.style.maxHeight === '0px') { // Check if not already set or explicitly 0
                      items.style.maxHeight = items.scrollHeight + "px";
                 }
            } else if (items && items.classList.contains('sidebar-items')) {
                 header.classList.add('collapsed');
                 items.style.maxHeight = null;
            }
            // Click listener
            header.addEventListener('click', () => {
                 if (items && items.classList.contains('sidebar-items')) {
                     const isCollapsed = items.classList.contains('collapsed');
                     header.classList.toggle('collapsed', !isCollapsed);
                     items.classList.toggle('collapsed', !isCollapsed);

                     if (isCollapsed) { // If it *was* collapsed, expand it
                         // Set max-height to scroll height to start transition
                         items.style.maxHeight = items.scrollHeight + "px";
                         // Re-trigger layout to ensure transition works correctly if needed, though often not required
                         // requestAnimationFrame(() => { items.style.maxHeight = items.scrollHeight + "px"; });
                     } else { // If it *was* expanded, collapse it
                         items.style.maxHeight = null;
                     }
                 }
            });
            // Ensure initially collapsed items have no max-height set
             if (items && items.classList.contains('collapsed')) {
                 items.style.maxHeight = null;
             }
        });

        // Smooth Scroll for Anchors (keep for potential internal links, but less relevant here)
        document.querySelectorAll('a[href^="#"]').forEach(anchor => { /* ... */
             anchor.addEventListener('click', function (e) {
                 const href = this.getAttribute('href');
                 if (href.length > 1 && href.startsWith('#')) {
                     try {
                         const targetElement = document.querySelector(href);
                         if (targetElement) {
                             e.preventDefault();
                             const headerOffset = document.querySelector('.top-bar')?.offsetHeight || 60;
                             const elementPosition = targetElement.getBoundingClientRect().top;
                             const offsetPosition = elementPosition + window.pageYOffset - headerOffset - 20; // Extra 20px buffer

                             window.scrollTo({
                                 top: offsetPosition,
                                 behavior: 'smooth'
                             });

                             // Close popups/sidebars if open
                             toggleMiniCart(false);
                             toggleMobileSidebar(false);
                         }
                     } catch (error) {
                         console.warn("Smooth scroll target not found or invalid selector:", href);
                     }
                 }
             });
         });

        // --- NEW Event Listeners for Product Details ---
        if (thumbnailContainer) {
            thumbnailContainer.addEventListener('click', handleThumbnailClick);
        }

        if (quantityIncreaseBtn) {
            quantityIncreaseBtn.addEventListener('click', () => handleQuantityChange(1));
        }

        if (quantityDecreaseBtn) {
            quantityDecreaseBtn.addEventListener('click', () => handleQuantityChange(-1));
             // Initial state for decrease button
             if(quantityInput) {
                 quantityDecreaseBtn.disabled = (parseInt(quantityInput.value, 10) <= (parseInt(quantityInput.min, 10) || 1));
             }
        }
         // Prevent non-numeric input and handle manual changes
         if(quantityInput) {
             quantityInput.addEventListener('input', () => {
                 let value = parseInt(quantityInput.value, 10);
                 const min = parseInt(quantityInput.min, 10) || 1;
                 const max = parseInt(quantityInput.max, 10) || 99;
                 if (isNaN(value) || value < min) {
                     value = min;
                 } else if (value > max) {
                     value = max;
                 }
                 quantityInput.value = value; // Correct the value if needed

                 if(quantityDecreaseBtn) quantityDecreaseBtn.disabled = (value <= min);
                 if(quantityIncreaseBtn) quantityIncreaseBtn.disabled = (value >= max);
             });
         }

    });
    </script>

</body>
</html>