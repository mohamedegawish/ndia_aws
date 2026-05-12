<?php
session_start();

define('LOGO_BASE_PATH', '/NDIA/storage/img/');
define('PRODUCT_IMG_BASE_PATH', '/NDIA/company/uploads/products/');
define('DEFAULT_PRODUCT_IMG', '/NDIA/images/default-product.jpg');

function getDbConnection() {
    static $conn = null;
    if ($conn === null) {
        require_once __DIR__ . '/conn.php';
        if (!isset($conn) || !$conn instanceof mysqli) {
             error_log("Database connection failed: Connection object not established in conn.php");
             return null;
        }
        if ($conn->connect_error) {
             error_log("Database connection failed: " . $conn->connect_error);
             return null;
        }
        if (!mysqli_set_charset($conn, "utf8mb4")) {
            error_log("Error loading character set utf8mb4: " . mysqli_error($conn));
        }
    }
    return $conn;
}

// ── AJAX Cart Handler ──
if (isset($_GET['ajax']) && $_GET['ajax'] === 'cart') {
    header('Content-Type: application/json; charset=utf-8');
    $conn = getDbConnection();

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    $action = $_GET['action'] ?? '';
    $response = ['success' => false, 'message' => 'Invalid action.', 'cart_items' => [], 'total_count' => 0, 'subtotal' => 0.00];

    try {
        switch ($action) {
            case 'get':
                $response['success'] = true;
                $response['message'] = 'Cart data retrieved.';
                break;

            case 'add':
                $input = json_decode(file_get_contents('php://input'), true);
                $productId = isset($input['product_id']) ? filter_var($input['product_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : null;
                $quantity = isset($input['quantity']) ? filter_var($input['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : 1;

                if (!$productId) {
                    throw new InvalidArgumentException('معرف المنتج غير صالح.');
                }
                if (!$conn) {
                    throw new RuntimeException('خطأ في الاتصال بقاعدة البيانات.');
                }

                $query = "SELECT p.name, p.price,
                                 COALESCE(pi_primary.image_name, pi_any.image_name) as image_name
                          FROM products p
                          LEFT JOIN product_images pi_primary ON p.id = pi_primary.product_id AND pi_primary.is_primary = 1
                          LEFT JOIN (
                              SELECT product_id, image_name
                              FROM product_images
                              ORDER BY id
                              LIMIT 1
                          ) pi_any ON p.id = pi_any.product_id
                          WHERE p.id = ?
                          LIMIT 1";
                $stmt = mysqli_prepare($conn, $query);
                if (!$stmt) throw new RuntimeException("Prepare failed: " . mysqli_error($conn));
                mysqli_stmt_bind_param($stmt, "i", $productId);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $product_data = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);

                if ($product_data) {
                    $image_path = $product_data['image_name'] ? PRODUCT_IMG_BASE_PATH . rawurlencode($product_data['image_name']) : DEFAULT_PRODUCT_IMG;
                    $productName = htmlspecialchars($product_data['name']);
                    $price = (float)$product_data['price'];

                    if (isset($_SESSION['cart'][$productId])) {
                        $_SESSION['cart'][$productId]['quantity'] = max(1, $_SESSION['cart'][$productId]['quantity'] + $quantity);
                    } else {
                        $_SESSION['cart'][$productId] = [
                            'id' => $productId,
                            'name' => $productName,
                            'price' => $price,
                            'image' => htmlspecialchars($image_path),
                            'quantity' => $quantity
                        ];
                    }
                    $response['success'] = true;
                    $response['message'] = 'تمت إضافة "' . $productName . '" للسلة!';
                } else {
                    throw new InvalidArgumentException('لم يتم العثور على المنتج أو غير متوفر حالياً.');
                }
                break;

            case 'remove':
                $input = json_decode(file_get_contents('php://input'), true);
                $productId = isset($input['product_id']) ? filter_var($input['product_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : null;

                if (!$productId) {
                    throw new InvalidArgumentException('معرف المنتج غير صالح.');
                }
                if (isset($_SESSION['cart'][$productId])) {
                    $productName = $_SESSION['cart'][$productId]['name'];
                    unset($_SESSION['cart'][$productId]);
                    $response['success'] = true;
                    $response['message'] = 'تمت إزالة "' . $productName . '" من السلة.';
                } else {
                    throw new InvalidArgumentException('المنتج غير موجود في السلة.');
                }
                break;

            case 'update':
                $input = json_decode(file_get_contents('php://input'), true);
                $productId = isset($input['product_id']) ? filter_var($input['product_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : null;
                $quantity = isset($input['quantity']) ? filter_var($input['quantity'], FILTER_VALIDATE_INT) : null;

                if (!$productId) {
                    throw new InvalidArgumentException('معرف المنتج غير صالح.');
                }
                if ($quantity === null) {
                     throw new InvalidArgumentException('كمية غير صالحة.');
                }

                if (isset($_SESSION['cart'][$productId])) {
                    if ($quantity > 0) {
                        $_SESSION['cart'][$productId]['quantity'] = $quantity;
                        $response['success'] = true;
                        $response['message'] = 'تم تحديث كمية المنتج.';
                    } else {
                        $productName = $_SESSION['cart'][$productId]['name'];
                        unset($_SESSION['cart'][$productId]);
                        $response['success'] = true;
                        $response['message'] = 'تمت إزالة "' . $productName . '" من السلة.';
                    }
                } else {
                    throw new InvalidArgumentException('المنتج غير موجود في السلة لتحديثه.');
                }
                break;

            default:
                 break;
        }

        if ($response['success'] || $action === 'get') {
            $total_count = 0;
            $subtotal = 0.00;
            foreach ($_SESSION['cart'] as $item) {
                $item_qty = filter_var($item['quantity'] ?? 0, FILTER_VALIDATE_INT);
                $item_price = filter_var($item['price'] ?? 0, FILTER_VALIDATE_FLOAT);
                if ($item_qty > 0 && $item_price !== false) {
                    $total_count += $item_qty;
                    $subtotal += $item_price * $item_qty;
                } else {
                    error_log("Invalid cart item data found for product ID {$item['id']}: Qty={$item['quantity']}, Price={$item['price']}");
                }
            }
            $response['cart_items'] = array_values($_SESSION['cart']);
            $response['total_count'] = $total_count;
            $response['subtotal'] = number_format($subtotal, 2, '.', '');
        }

    } catch (InvalidArgumentException | RuntimeException $e) {
        $response['success'] = false;
        $response['message'] = $e->getMessage();
        if ($e instanceof RuntimeException) {
             error_log("Cart Action Error ({$action}): " . $e->getMessage());
             $response['message'] = 'حدث خطأ أثناء معالجة طلب السلة.';
        }
    } catch (Exception $e) {
        error_log("Unexpected Cart Action Error ({$action}): " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString());
        $response['success'] = false;
        $response['message'] = 'حدث خطأ غير متوقع.';
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK);
    exit;
}

// ── URL Builder Helper ──
function build_filter_url(array $current_params, array $new_params, string $anchor = 'products-section'): string {
    $reset_page = false;
    foreach ($new_params as $key => $value) {
        if ($key !== 'page' && (!isset($current_params[$key]) || $current_params[$key] != $value)) {
            $reset_page = true;
            break;
        }
    }

    $merged_params = array_merge($current_params, $new_params);

    if ($reset_page) {
        $merged_params['page'] = 1;
    } elseif (isset($new_params['page']) && empty($new_params['page'])) {
         unset($merged_params['page']);
    }

    $filtered_params = array_filter($merged_params, function($value) {
        return $value !== '' && $value !== null;
    });

    ksort($filtered_params);
    $query_string = http_build_query($filtered_params);

    $anchor_fragment = $anchor !== '' ? '#' . $anchor : '';
    return 'index.php' . ($query_string ? '?' . $query_string : '') . $anchor_fragment;
}

function normalize_company_location(?string $location): ?string {
    $location = trim((string) $location);
    if ($location === '' || $location === '-') {
        return null;
    }

    return $location;
}

function get_company_map_embed_url(?string $location): ?string {
    $location = normalize_company_location($location);
    if ($location === null || filter_var($location, FILTER_VALIDATE_URL)) {
        return null;
    }

    return 'https://maps.google.com/maps?q=' . rawurlencode($location) . '&z=15&output=embed';
}

function get_company_map_link(?string $location): ?string {
    $location = normalize_company_location($location);
    if ($location === null) {
        return null;
    }

    if (filter_var($location, FILTER_VALIDATE_URL)) {
        return $location;
    }

    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($location);
}

// ── Data Fetching ──
$subcategories = [];
$companies = [];
$factories = [];
$products = [];
$error = '';
$page_title = "سوق | متجر إلكتروني عصري";

$current_page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$products_per_page = 12;
$search_query = isset($_GET['search']) ? trim(filter_input(INPUT_GET, 'search', FILTER_SANITIZE_SPECIAL_CHARS)) : '';
$subcategory_filter = isset($_GET['subcategory']) ? max(0, (int)$_GET['subcategory']) : 0;
$company_filter = isset($_GET['company']) ? max(0, (int)$_GET['company']) : 0;
$factory_filter = isset($_GET['factory']) ? max(0, (int)$_GET['factory']) : 0;

$current_url_params = array_filter([
    'search' => $search_query,
    'subcategory' => $subcategory_filter,
    'company' => $company_filter,
    'factory' => $factory_filter,
    'page' => $current_page,
], function($value) { return $value !== '' && $value !== null && $value !== 0; });

$conn = getDbConnection();
$total_products = 0;
$total_pages = 1;

try {
    if (!$conn) {
        throw new RuntimeException("فشل الاتصال بقاعدة البيانات. يرجى المحاولة مرة أخرى لاحقاً.");
    }

    $stmt = mysqli_prepare($conn, "SELECT id, name FROM subcategories ORDER BY name");
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $subcategories[] = ['id' => $row['id'], 'name' => htmlspecialchars($row['name'])];
    }
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "SELECT id, name, field_of_work, description, year_founded, founder, website, facebook_page, location, logoName FROM companies ORDER BY name");
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $companies[] = [
            'id' => $row['id'],
            'name' => htmlspecialchars($row['name']),
            'field_of_work' => htmlspecialchars($row['field_of_work'] ?? ''),
            'description' => htmlspecialchars($row['description'] ?? ''),
            'year_founded' => (int) ($row['year_founded'] ?? 0),
            'founder' => htmlspecialchars($row['founder'] ?? ''),
            'website' => trim((string) ($row['website'] ?? '')),
            'facebook_page' => trim((string) ($row['facebook_page'] ?? '')),
            'location' => normalize_company_location($row['location'] ?? null),
            'logo' => $row['logoName'] ? LOGO_BASE_PATH . htmlspecialchars(rawurlencode($row['logoName'])) : null
        ];
    }
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "SELECT f.id, f.name, c.name AS company_name FROM factories f JOIN companies c ON f.companyID = c.id ORDER BY c.name, f.name");
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $factories[] = [
            'id' => $row['id'],
            'name' => htmlspecialchars($row['name']),
            'company_name' => htmlspecialchars($row['company_name'])
        ];
    }
    mysqli_stmt_close($stmt);

    $base_query = "FROM products p
                   JOIN companies c ON p.company_id = c.id
                   LEFT JOIN factories f ON p.factory_id = f.id
                   LEFT JOIN product_subcategories ps ON p.id = ps.product_id
                   LEFT JOIN product_images pi_primary ON p.id = pi_primary.product_id AND pi_primary.is_primary = 1
                   LEFT JOIN (
                       SELECT product_id, MIN(image_name) as image_name
                       FROM product_images GROUP BY product_id
                   ) pi_any ON p.id = pi_any.product_id";

    $conditions = ["p.status = 'active'"];
    $params = [];
    $types = '';

    if (!empty($search_query)) {
        $conditions[] = "(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)";
        $search_term = "%{$search_query}%";
        $params = array_merge($params, [$search_term, $search_term, $search_term]);
        $types .= 'sss';
    }
    if ($subcategory_filter > 0) {
        $conditions[] = "ps.subcategory_id = ?";
        $params[] = $subcategory_filter;
        $types .= 'i';
    }
    if ($company_filter > 0) {
        $conditions[] = "p.company_id = ?";
        $params[] = $company_filter;
        $types .= 'i';
    }
    if ($factory_filter > 0) {
        $conditions[] = "p.factory_id = ?";
        $params[] = $factory_filter;
        $types .= 'i';
    }
    $where_clause = " WHERE " . implode(" AND ", $conditions);

    $count_query = "SELECT COUNT(DISTINCT p.id) as total " . $base_query . $where_clause;
    $stmt = mysqli_prepare($conn, $count_query);
    if (!$stmt) throw new RuntimeException("Count Prepare failed: " . mysqli_error($conn));
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $total_products = (int) (mysqli_fetch_assoc($result)['total'] ?? 0);
    mysqli_stmt_close($stmt);

    $total_pages = $total_products > 0 ? ceil($total_products / $products_per_page) : 1;
    $current_page = max(1, min($current_page, $total_pages));
    $offset = ($current_page - 1) * $products_per_page;

    $product_query = "SELECT DISTINCT p.id, p.name, p.price, p.description,
                             p.company_id, c.name AS company_name, f.name AS factory_name,
                             COALESCE(pi_primary.image_name, pi_any.image_name) as image_name
                      " . $base_query . $where_clause . " ORDER BY p.id DESC LIMIT ? OFFSET ?";

    $stmt = mysqli_prepare($conn, $product_query);
    if (!$stmt) throw new RuntimeException("Product Fetch Prepare failed: " . mysqli_error($conn));

    $page_params = $params;
    $page_types = $types;
    $page_params[] = $products_per_page;
    $page_params[] = $offset;
    $page_types .= 'ii';

    if (!empty($page_params)) {
        mysqli_stmt_bind_param($stmt, $page_types, ...$page_params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $image_filename = $row['image_name'] ? rawurlencode($row['image_name']) : null;
        $image_path = $image_filename ? (PRODUCT_IMG_BASE_PATH . $image_filename) : DEFAULT_PRODUCT_IMG;

        $description_raw = strip_tags(htmlspecialchars_decode($row['description'] ?? ''));
        $description_short = mb_substr($description_raw, 0, 50);
        if (mb_strlen($description_raw) > 50) {
             $description_short .= '...';
        }

        $products[] = [
            'id' => $row['id'],
            'name' => htmlspecialchars($row['name']),
            'price' => number_format((float)($row['price'] ?? 0), 2, '.', ''),
            'image' => htmlspecialchars($image_path),
            'description_short' => htmlspecialchars($description_short),
            'company_id' => (int) ($row['company_id'] ?? 0),
            'factory_name' => $row['factory_name'] ? htmlspecialchars($row['factory_name']) : null,
            'company_name' => htmlspecialchars($row['company_name'])
        ];
    }
    mysqli_stmt_close($stmt);

} catch (RuntimeException | Exception $e) {
    $error = 'حدث خطأ أثناء تحميل البيانات: ' . htmlspecialchars($e->getMessage());
    error_log("Store Index Page Error: " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString());
    $products = [];
    $total_products = 0;
    $total_pages = 1;
    $current_page = 1;
}

function are_filters_active(array $params): bool {
    return !empty($params['search']) || !empty($params['subcategory']) || !empty($params['company']) || !empty($params['factory']);
}
$filters_active = are_filters_active($current_url_params);

if ($filters_active) {
    $page_title = "نتائج البحث - " . $page_title;
    if ($search_query) $page_title = "بحث عن '" . htmlspecialchars($search_query) . "' - " . $page_title;
}

// ── Determine company theme ──
$company_theme = '';
if ($company_filter > 0) {
    $theme_map = [
        1  => 'aldomiaty',
        17 => 'katilo',
        3  => 'shouman',
        15 => 'rima',
        22 => 'rima',
        2  => 'elhelb',
    ];
    $company_theme = $theme_map[$company_filter] ?? '';
}
$active_company = $company_filter ? current(array_filter($companies, fn($c) => $c['id'] == $company_filter)) : null;

// ── Page-specific settings for header ──
$show_search = true;
$page_css = ['/NDIA/public/css/pages/home.css'];

// ── SEO Configuration ──
$seo_desc = 'تسوق أفضل منتجات شركات ومصانع دمياط الجديدة. أثاث، مفروشات، منتجات منزلية بجودة عالية وأسعار تنافسية. تحت رعاية جمعية مستثمري دمياط الجديدة.';
$seo_kw = 'متجر إلكتروني, أثاث دمياط, مفروشات دمياط الجديدة, مصانع دمياط, أثاث مصري, منتجات منزلية, شركات دمياط الجديدة';

if ($search_query) {
    $seo_desc = 'نتائج البحث عن "' . $search_query . '" — ' . $total_products . ' منتج متاح في متجر سوق NDIA دمياط الجديدة.';
    $seo_kw .= ', ' . $search_query;
}
if ($company_filter && $active_company) {
    $seo_desc = 'منتجات شركة ' . $active_company['name'] . ' — تسوق أحدث العروض والمنتجات. ' . $total_products . ' منتج متاح.';
    $seo_kw .= ', ' . $active_company['name'];
}

$seo_breadcrumbs = [['name' => 'الرئيسية', 'url' => '/NDIA']];
if ($filters_active) {
    $seo_breadcrumbs[] = ['name' => 'المنتجات', 'url' => '/NDIA/index.php#products-section'];
    if ($search_query) $seo_breadcrumbs[] = ['name' => 'بحث: ' . $search_query, 'url' => ''];
}

$seo = [
    'title'       => $page_title,
    'description' => $seo_desc,
    'keywords'    => $seo_kw,
    'type'        => 'website',
    'breadcrumbs' => $seo_breadcrumbs,
];

// ── Include Header ──
include __DIR__ . '/views/partials/header.php';

// ── Include Mobile Sidebar ──
include __DIR__ . '/views/partials/mobile-sidebar.php';
?>

    <style>
        .company-details-card {
            background: var(--card-bg);
            border-radius: 18px;
            box-shadow: var(--shadow-lg);
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }

        .company-details-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }

        .company-details-logo {
            width: 72px;
            height: 72px;
            object-fit: contain;
            border-radius: 14px;
            border: 1px solid var(--border-color);
            background: #fff; /* Keep logo bg white or use var(--card-bg) if logo is transparent */
            padding: 0.35rem;
        }

        .company-details-card p {
            margin-bottom: 0.85rem;
        }

        .company-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
            margin: 1.25rem 0;
        }

        .company-details-item {
            background: var(--bg-color);
            border-radius: 14px;
            padding: 1rem;
            border: 1px solid var(--border-color);
        }

        .company-details-item strong {
            display: block;
            margin-bottom: 0.45rem;
        }

        .company-map {
            margin-top: 1.25rem;
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid var(--border-color);
            background: var(--bg-color);
        }

        .company-map iframe {
            display: block;
            width: 100%;
            height: 320px;
            border: 0;
        }

        .company-map-fallback {
            padding: 1rem;
        }
    </style>

    <div class="page-wrapper container">
        <aside class="sidebar" id="sidebar-desktop" aria-labelledby="desktop-sidebar-title">
             <h2 id="desktop-sidebar-title" class="sr-only">تصنيفات المنتجات</h2>
             <div class="sidebar-section">
                 <h3 id="cat-filter-title" data-toggle="collapse" aria-expanded="true" aria-controls="cat-items">الفئات <i class="fas fa-chevron-down"></i></h3>
                 <div class="sidebar-items" id="cat-items" role="region" aria-labelledby="cat-filter-title">
                     <a href="<?php echo build_filter_url($current_url_params, ['subcategory' => 0]); ?>" class="sidebar-item <?php echo !$subcategory_filter ? 'active' : ''; ?>" aria-current="<?php echo !$subcategory_filter ? 'page' : 'false'; ?>">كل الفئات</a>
                     <?php foreach ($subcategories as $subcategory): ?>
                         <a href="<?php echo build_filter_url($current_url_params, ['subcategory' => $subcategory['id']]); ?>" class="sidebar-item <?php echo $subcategory_filter == $subcategory['id'] ? 'active' : ''; ?>" aria-current="<?php echo $subcategory_filter == $subcategory['id'] ? 'page' : 'false'; ?>">
                             <?php echo $subcategory['name']; ?>
                         </a>
                     <?php endforeach; ?>
                 </div>
             </div>
             <div class="sidebar-section">
                 <h3 id="comp-filter-title" data-toggle="collapse" aria-expanded="true" aria-controls="comp-items">العلامات التجارية <i class="fas fa-chevron-down"></i></h3>
                 <div class="sidebar-items" id="comp-items" role="region" aria-labelledby="comp-filter-title">
                     <a href="<?php echo build_filter_url($current_url_params, ['company' => 0]); ?>" class="sidebar-item <?php echo !$company_filter ? 'active' : ''; ?>" aria-current="<?php echo !$company_filter ? 'page' : 'false'; ?>">كل الشركات</a>
                     <?php foreach ($companies as $company): ?>
                         <a href="<?php echo build_filter_url($current_url_params, ['company' => $company['id']], 'company-details'); ?>" class="sidebar-item <?php echo $company_filter == $company['id'] ? 'active' : ''; ?>" aria-current="<?php echo $company_filter == $company['id'] ? 'page' : 'false'; ?>">
                             <?php if ($company['logo']): ?>
                                 <img src="<?php echo $company['logo']; ?>" alt="" class="filter-logo">
                             <?php endif; ?>
                             <?php echo $company['name']; ?>
                         </a>
                     <?php endforeach; ?>
                 </div>
             </div>
             <div class="sidebar-section">
                 <h3 id="fact-filter-title" data-toggle="collapse" aria-expanded="true" aria-controls="fact-items">المصانع <i class="fas fa-chevron-down"></i></h3>
                 <div class="sidebar-items" id="fact-items" role="region" aria-labelledby="fact-filter-title">
                     <a href="<?php echo build_filter_url($current_url_params, ['factory' => 0]); ?>" class="sidebar-item <?php echo !$factory_filter ? 'active' : ''; ?>" aria-current="<?php echo !$factory_filter ? 'page' : 'false'; ?>">كل المصانع</a>
                     <?php foreach ($factories as $factory): ?>
                         <a href="<?php echo build_filter_url($current_url_params, ['factory' => $factory['id']]); ?>" class="sidebar-item <?php echo $factory_filter == $factory['id'] ? 'active' : ''; ?>" aria-current="<?php echo $factory_filter == $factory['id'] ? 'page' : 'false'; ?>">
                             <?php echo $factory['name']; ?> <small>(<?php echo $factory['company_name']; ?>)</small>
                         </a>
                     <?php endforeach; ?>
                 </div>
             </div>
        </aside>

        <main class="main-content" id="main-content">
            <section class="hero-section" id="home" aria-labelledby="hero-title">
                <h1 id="hero-title">اكتشف منتجات دمياط الجديدة</h1>
                <h2>تحت رعاية جمعية مستثمرى دمياط الجديدة - جودة وتميز</h2>
                <a href="#products-section" class="button button-secondary">تسوق الآن <i class="fas fa-arrow-left"></i></a>
            </section>

            <?php if ($active_company): ?>
                <?php
                    $company_map_embed = get_company_map_embed_url($active_company['location']);
                    $company_map_link = get_company_map_link($active_company['location']);
                ?>
                <section class="section" id="company-details" aria-labelledby="company-details-title">
                    <div class="company-details-card">
                        <div class="company-details-header">
                            <?php if ($active_company['logo']): ?>
                                <img src="<?php echo $active_company['logo']; ?>" alt="<?php echo $active_company['name']; ?>" class="company-details-logo">
                            <?php endif; ?>
                            <div>
                                <h2 class="section-title" id="company-details-title" style="margin-bottom: 0.35rem;"><?php echo $active_company['name']; ?></h2>
                                <p style="margin: 0; color: var(--text-light);">تفاصيل الشركة وموقعها</p>
                            </div>
                        </div>

                        <?php if (!empty($active_company['description'])): ?>
                            <p><?php echo nl2br($active_company['description']); ?></p>
                        <?php endif; ?>

                        <div class="company-details-grid">
                            <div class="company-details-item">
                                <strong>مجال العمل</strong>
                                <span><?php echo $active_company['field_of_work'] !== '' ? $active_company['field_of_work'] : 'غير متوفر'; ?></span>
                            </div>
                            <div class="company-details-item">
                                <strong>سنة التأسيس</strong>
                                <span><?php echo $active_company['year_founded'] > 0 ? $active_company['year_founded'] : 'غير متوفر'; ?></span>
                            </div>
                            <div class="company-details-item">
                                <strong>المؤسس</strong>
                                <span><?php echo $active_company['founder'] !== '' ? $active_company['founder'] : 'غير متوفر'; ?></span>
                            </div>
                            <div class="company-details-item">
                                <strong>الموقع</strong>
                                <span><?php echo $active_company['location'] ? htmlspecialchars($active_company['location']) : 'غير متوفر'; ?></span>
                            </div>
                        </div>

                        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                            <?php if (!empty($active_company['website'])): ?>
                                <a href="<?php echo htmlspecialchars($active_company['website']); ?>" class="button button-outline" target="_blank" rel="noopener noreferrer">
                                    <i class="fas fa-globe"></i> الموقع الإلكتروني
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($active_company['facebook_page'])): ?>
                                <a href="<?php echo htmlspecialchars($active_company['facebook_page']); ?>" class="button button-outline" target="_blank" rel="noopener noreferrer">
                                    <i class="fab fa-facebook-f"></i> صفحة فيسبوك
                                </a>
                            <?php endif; ?>
                            <?php if ($company_map_link): ?>
                                <a href="<?php echo htmlspecialchars($company_map_link); ?>" class="button button-primary" target="_blank" rel="noopener noreferrer">
                                    <i class="fas fa-map-marker-alt"></i> فتح الموقع على الخريطة
                                </a>
                            <?php endif; ?>
                        </div>

                        <?php if ($company_map_embed): ?>
                            <div class="company-map" aria-label="خريطة موقع الشركة">
                                <iframe src="<?php echo htmlspecialchars($company_map_embed); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="موقع <?php echo $active_company['name']; ?> على الخريطة"></iframe>
                            </div>
                        <?php elseif ($company_map_link): ?>
                            <div class="company-map">
                                <div class="company-map-fallback">
                                    <p style="margin: 0;">الخريطة التفاعلية غير متاحة لهذا الموقع داخل الصفحة، ويمكن فتحه مباشرة من الزر أعلاه.</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>

            <section class="section" id="products-section" aria-labelledby="products-title">
                <h2 class="section-title" id="products-title">المنتجات المميزة</h2>

                <?php if ($filters_active): ?>
                    <div class="active-filters" role="region" aria-label="الفلاتر النشطة حالياً">
                        <span class="active-filters-title">الفلاتر النشطة:</span>
                        <?php if ($search_query): ?>
                            <span class="filter-tag"><span>بحث:</span> <strong>"<?php echo htmlspecialchars($search_query); ?>"</strong> <a href="<?php echo build_filter_url($current_url_params, ['search' => '']); ?>" title="إزالة فلتر البحث" aria-label="إزالة فلتر البحث عن <?php echo htmlspecialchars($search_query); ?>">×</a></span>
                        <?php endif; ?>
                        <?php if ($subcategory_filter && ($sub = current(array_filter($subcategories, fn($s) => $s['id'] == $subcategory_filter)))): ?>
                            <span class="filter-tag"><span>الفئة:</span> <strong><?php echo $sub['name']; ?></strong> <a href="<?php echo build_filter_url($current_url_params, ['subcategory' => 0]); ?>" title="إزالة فلتر الفئة" aria-label="إزالة فلتر الفئة <?php echo $sub['name']; ?>">×</a></span>
                        <?php endif; ?>
                        <?php if ($company_filter && ($com = current(array_filter($companies, fn($c) => $c['id'] == $company_filter)))): ?>
                            <span class="filter-tag"><span>الشركة:</span> <strong><?php echo $com['name']; ?></strong> <a href="<?php echo build_filter_url($current_url_params, ['company' => 0]); ?>" title="إزالة فلتر الشركة" aria-label="إزالة فلتر شركة <?php echo $com['name']; ?>">×</a></span>
                        <?php endif; ?>
                        <?php if ($factory_filter && ($fac = current(array_filter($factories, fn($f) => $f['id'] == $factory_filter)))): ?>
                            <span class="filter-tag"><span>المصنع:</span> <strong><?php echo $fac['name']; ?></strong> <a href="<?php echo build_filter_url($current_url_params, ['factory' => 0]); ?>" title="إزالة فلتر المصنع" aria-label="إزالة فلتر مصنع <?php echo $fac['name']; ?>">×</a></span>
                        <?php endif; ?>
                        <a href="index.php#products-section" class="clear-all-filters">مسح كل الفلاتر</a>
                    </div>
                 <?php elseif (!$error && $total_products > 0 && !empty($subcategories)): ?>
                     <div class="no-filters-info" role="status">
                         <span><i class="fas fa-filter"></i> استخدم الفلاتر على اليمين (أو في القائمة <i class="fas fa-bars"></i> على الموبايل) لتخصيص البحث.</span>
                     </div>
                 <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <p class="status-message error" role="alert"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></p>
                <?php elseif ($total_products === 0): ?>
                    <div class="status-message info" role="status">
                        <i class="fas fa-info-circle"></i>
                        <div>
                            <p>لا توجد منتجات تطابق بحثك أو الفلاتر المحددة.</p>
                            <?php if ($filters_active): ?>
                                <p style="margin-top: 0.5rem;">حاول <a href="index.php#products-section">إزالة كل الفلاتر</a> أو تعديل بحثك.</p>
                            <?php else: ?>
                                 <p style="margin-top: 0.5rem;">تصفح <a href="index.php#products-section">جميع المنتجات</a> أو استخدم البحث أعلاه.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="product-grid" id="product-grid">
                        <?php foreach ($products as $product): ?>
                            <div class="product-card">
                                <a href="product_details.php?id=<?php echo $product['id']; ?>" class="product-image-link" aria-label="عرض تفاصيل <?php echo $product['name']; ?>">
                                    <img src="<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>" class="product-image" loading="lazy" width="230" height="220">
                                </a>
                                <div class="product-info">
                                    <h3>
                                        <a href="product_details.php?id=<?php echo $product['id']; ?>">
                                            <?php echo $product['name']; ?>
                                        </a>
                                    </h3>
                                    <div class="product-price" aria-label="السعر"><?php echo $product['price']; ?></div>
                                    <div class="product-meta">
                                        <p>
                                            <i class="fas fa-building fa-fw"></i>
                                            <a href="<?php echo build_filter_url($current_url_params, ['company' => $product['company_id']], 'company-details'); ?>">
                                                <?php echo $product['company_name']; ?>
                                            </a>
                                        </p>
                                        <?php if ($product['factory_name']): ?>
                                            <p><i class="fas fa-industry fa-fw"></i> <?php echo $product['factory_name']; ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" class="button button-primary add-to-cart-button" data-product-id="<?php echo $product['id']; ?>" aria-label="إضافة <?php echo $product['name']; ?> إلى السلة">
                                        <i class="fas fa-cart-plus"></i> إضافة للسلة
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($total_pages > 1): ?>
                        <nav class="pagination-controls" aria-label="Product Page Navigation">
                            <a href="<?php echo build_filter_url($current_url_params, ['page' => $current_page - 1]); ?>"
                               class="button button-outline" <?php if ($current_page <= 1) echo 'disabled aria-disabled="true"'; ?>>
                                <i class="fas fa-chevron-right"></i> السابق
                            </a>
                            <span id="page-info" role="status" aria-live="polite">صفحة <?php echo $current_page; ?> من <?php echo $total_pages; ?></span>
                            <a href="<?php echo build_filter_url($current_url_params, ['page' => $current_page + 1]); ?>"
                               class="button button-outline" <?php if ($current_page >= $total_pages) echo 'disabled aria-disabled="true"'; ?>>
                                التالي <i class="fas fa-chevron-left"></i>
                            </a>
                        </nav>
                    <?php endif; ?>

                <?php endif; ?>
            </section>

            <section id="contact" class="section">
                <h2 class="section-title">تواصل معنا</h2>
                <p style="color: var(--text-light); margin-bottom: 2rem; max-width: 500px; margin-left: auto; margin-right: auto;">هل لديك أي استفسارات أو اقتراحات؟ فريق خدمة العملاء لدينا جاهز للمساعدة!</p>
                <div style="display: flex; justify-content: center; gap: 2rem; flex-wrap: wrap;">
                     <p><i class="fas fa-envelope" style="color: var(--primary-color); margin-left: 8px;"></i> <a href="mailto:info@souq.test">info@souq.test</a></p>
                     <p><i class="fas fa-phone" style="color: var(--primary-color); margin-left: 8px;"></i> <a href="tel:9200XXXXX">9200XXXXX</a></p>
                     <p><i class="fab fa-whatsapp" style="color: var(--secondary-color2); margin-left: 8px;"></i> <a href="https://wa.me/966XXXXXXXXX" target="_blank" rel="noopener noreferrer">تواصل عبر واتساب</a></p>
                </div>
            </section>
        </main>
    </div>

    <a href="cart.php" class="mobile-cart-button" id="mobileCartButton" aria-label="عرض السلة">
        <i class="fas fa-shopping-cart"></i>
        <span class="mobile-cart-count" id="mobileCartCount">0</span>
    </a>

    <div class="mobile-cart-buttons">
        <button class="mobile-cart-button button-secondary" onclick="window.location.href='checkout.php'">الدفع الان</button>
        <button class="mobile-cart-button button-outline" onclick="window.location.href='cart.php'">
            السلة
            <span class="mobile-cart-count" id="mobileCartCount2">0</span>
        </button>
    </div>

<?php include __DIR__ . '/views/partials/footer.php'; ?>