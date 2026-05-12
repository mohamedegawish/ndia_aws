<?php
session_start();

// Redirect to login if not authenticated or not a company role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'company') {
    header('Location: ../login.php?error=' . urlencode('يرجى تسجيل الدخول أولاً'));
    exit;
}

include '../conn.php';

$admin_name = htmlspecialchars($_SESSION['name'] ?? 'مستخدم الشركة');
$company_id = $_SESSION['company_id'] ?? null;
$error = '';
$success = '';
$company_name = '';
$company_category_id = null;

if (!$company_id) {
    header('Location: ../login.php?error=' . urlencode('معرف الشركة غير موجود. يرجى التواصل مع المسؤول'));
    exit;
}


// Fetch company details and category
$query = "SELECT c.name, c.category_id FROM companies c WHERE c.id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $company_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if ($row = mysqli_fetch_assoc($result)) {
    $company_name = htmlspecialchars($row['name']);
    $company_category_id = $row['category_id'];
}
mysqli_stmt_close($stmt);

if (!$company_category_id) {
    $error = 'لم يتم تعيين نوع للشركة. يرجى التواصل مع الإدارة.';
}

// Create storage directory if it doesn't exist
$upload_dir = 'uploads/products/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Fetch category attributes
$category_attributes = [];
if ($company_category_id) {
    $query = "SELECT id, name FROM category_attributes WHERE category_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $company_category_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $category_attributes[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Fetch subcategories for the company's category
$subcategories = [];
if ($company_category_id) {
    $query = "SELECT id, name FROM subcategories WHERE category_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $company_category_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $subcategories[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Handle add subcategory
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_subcategory'])) {
    $subcategory_name = filter_input(INPUT_POST, 'subcategory_name', FILTER_SANITIZE_STRING);
    $subcategory_name = $subcategory_name ? trim($subcategory_name) : '';

    if (empty($subcategory_name)) {
        $error = 'اسم التصنيف الفرعي مطلوب';
    } else {
        $query = "SELECT id FROM subcategories WHERE name = ? AND category_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'si', $subcategory_name, $company_category_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($result) > 0) {
            $error = 'التصنيف الفرعي موجود بالفعل';
        } else {
            $query = "INSERT INTO subcategories (name, category_id) VALUES (?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'si', $subcategory_name, $company_category_id);
            if (mysqli_stmt_execute($stmt)) {
                $success = 'تم إضافة التصنيف الفرعي بنجاح';
                // Refresh subcategories
                $subcategories = [];
                $query = "SELECT id, name FROM subcategories WHERE category_id = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'i', $company_category_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                while ($row = mysqli_fetch_assoc($result)) {
                    $subcategories[] = $row;
                }
            } else {
                $error = 'فشل إضافة التصنيف الفرعي';
            }
        }
        mysqli_stmt_close($stmt);
    }
}

// Handle add product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
    $price = filter_input(INPUT_POST, 'price', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $image = $_FILES['image'] ?? null;
    $attributes = isset($_POST['attributes']) ? $_POST['attributes'] : [];
    $selected_subcategories = isset($_POST['subcategories']) ? $_POST['subcategories'] : [];

    // Trim inputs
    $name = $name ? trim($name) : '';
    $description = $description ? trim($description) : '';
    $price = $price !== null && $price !== '' ? floatval($price) : null;

    // Validate required fields
    if (empty($name) || empty($description) || ($price === null || $price === '')) {
        $error = 'جميع الحقول مطلوبة (اسم، وصف، سعر)';
    } elseif ($image === null || $image['error'] === UPLOAD_ERR_NO_FILE) {
        $error = 'يرجى رفع صورة المنتج';
    } else {
        // Validate image
        $allowed_types = ['image/jpeg', 'image/png'];
        $max_size = 2 * 1024 * 1024; // 2MB
        if (!in_array($image['type'], $allowed_types) || $image['size'] > $max_size) {
            $error = 'الصورة يجب أن تكون JPEG أو PNG وبحجم أقل من 2 ميجابايت';
        } elseif ($price < 0) {
            $error = 'السعر يجب أن يكون رقمًا إيجابيًا';
        } else {
            $image_name = uniqid() . '-' . basename($image['name']);
            $image_path = $upload_dir . $image_name;

            if (move_uploaded_file($image['tmp_name'], $image_path)) {
                mysqli_begin_transaction($conn);
                try {
                    // Insert product
                    $query = "INSERT INTO products (name, price, description, category_id, company_id) VALUES (?, ?, ?, ?, ?)";
                    $stmt = mysqli_prepare($conn, $query);
                    mysqli_stmt_bind_param($stmt, 'sdssi', $name, $price, $description, $company_category_id, $company_id);
                    $success = mysqli_stmt_execute($stmt);
                    $product_id = mysqli_insert_id($conn);
                    mysqli_stmt_close($stmt);

                    // Insert image
                    $query = "INSERT INTO product_images (product_id, image_name, is_primary) VALUES (?, ?, 1)";
                    $stmt = mysqli_prepare($conn, $query);
                    mysqli_stmt_bind_param($stmt, 'is', $product_id, $image_name);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    // Insert attributes
                    if (!empty($attributes)) {
                        $query = "INSERT INTO product_attributes (product_id, attribute_id, value) VALUES (?, ?, ?)";
                        $stmt = mysqli_prepare($conn, $query);
                        foreach ($attributes as $attr_id => $value) {
                            if ($value !== '') {
                                $attr_id = filter_var($attr_id, FILTER_SANITIZE_NUMBER_INT);
                                $value = filter_var($value, FILTER_SANITIZE_STRING);
                                mysqli_stmt_bind_param($stmt, 'iis', $product_id, $attr_id, $value);
                                mysqli_stmt_execute($stmt);
                            }
                        }
                        mysqli_stmt_close($stmt);
                    }

                    // Insert subcategories
                    if (!empty($selected_subcategories)) {
                        $query = "INSERT INTO product_subcategories (product_id, subcategory_id) VALUES (?, ?)";
                        $stmt = mysqli_prepare($conn, $query);
                        foreach ($selected_subcategories as $subcat_id) {
                            $subcat_id = filter_var($subcat_id, FILTER_SANITIZE_NUMBER_INT);
                            mysqli_stmt_bind_param($stmt, 'ii', $product_id, $subcat_id);
                            mysqli_stmt_execute($stmt);
                        }
                        mysqli_stmt_close($stmt);
                    }

                    mysqli_commit($conn);
                    $success = 'تم إضافة المنتج بنجاح';
                } catch (Exception $e) {
                    mysqli_rollback($conn);
                    $error = 'فشل إضافة المنتج: ' . $e->getMessage();
                    unlink($image_path);
                }
            } else {
                $error = 'فشل رفع الصورة';
            }
        }
    }
}

// Handle edit product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_product'])) {
    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_SANITIZE_NUMBER_INT);
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
    $price = filter_input(INPUT_POST, 'price', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $image = $_FILES['image'] ?? null;
    $attributes = isset($_POST['attributes']) ? $_POST['attributes'] : [];
    $selected_subcategories = isset($_POST['subcategories']) ? $_POST['subcategories'] : [];

    // Trim inputs
    $name = $name ? trim($name) : '';
    $description = $description ? trim($description) : '';
    $price = $price !== null && $price !== '' ? floatval($price) : null;

    // Validate required fields
    if (empty($name) || empty($description) || ($price === null || $price === '')) {
        $error = 'جميع الحقول مطلوبة (اسم، وصف، سعر)';
    } elseif ($price < 0) {
        $error = 'السعر يجب أن يكون رقمًا إيجابيًا';
    } else {
        mysqli_begin_transaction($conn);
        try {
            // Update product
            $query = "UPDATE products SET name = ?, price = ?, description = ? WHERE id = ? AND company_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'sdsii', $name, $price, $description, $product_id, $company_id);
            $success = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // Handle image update if provided
            if ($image && $image['error'] === UPLOAD_ERR_OK) {
                $allowed_types = ['image/jpeg', 'image/png'];
                $max_size = 2 * 1024 * 1024;
                if (!in_array($image['type'], $allowed_types) || $image['size'] > $max_size) {
                    $error = 'الصورة يجب أن تكون JPEG أو PNG وبحجم أقل من 2 ميجابايت';
                } else {
                    // Delete old image
                    $query = "SELECT image_name FROM product_images WHERE product_id = ? AND is_primary = 1";
                    $stmt = mysqli_prepare($conn, $query);
                    mysqli_stmt_bind_param($stmt, 'i', $product_id);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    if ($row = mysqli_fetch_assoc($result)) {
                        $old_image = $upload_dir . $row['image_name'];
                        if (file_exists($old_image)) {
                            unlink($old_image);
                        }
                    }
                    mysqli_stmt_close($stmt);

                    // Upload new image
                    $image_name = uniqid() . '-' . basename($image['name']);
                    $image_path = $upload_dir . $image_name;
                    if (move_uploaded_file($image['tmp_name'], $image_path)) {
                        $query = "UPDATE product_images SET image_name = ? WHERE product_id = ? AND is_primary = 1";
                        $stmt = mysqli_prepare($conn, $query);
                        mysqli_stmt_bind_param($stmt, 'si', $image_name, $product_id);
                        if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) == 0) {
                            $query = "INSERT INTO product_images (product_id, image_name, is_primary) VALUES (?, ?, 1)";
                            $stmt = mysqli_prepare($conn, $query);
                            mysqli_stmt_bind_param($stmt, 'is', $product_id, $image_name);
                            mysqli_stmt_execute($stmt);
                        }
                        mysqli_stmt_close($stmt);
                    } else {
                        $error = 'فشل رفع الصورة';
                    }
                }
            }

            // Update attributes
            $query = "DELETE FROM product_attributes WHERE product_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'i', $product_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if (!empty($attributes)) {
                $query = "INSERT INTO product_attributes (product_id, attribute_id, value) VALUES (?, ?, ?)";
                $stmt = mysqli_prepare($conn, $query);
                foreach ($attributes as $attr_id => $value) {
                    if ($value !== '') {
                        $attr_id = filter_var($attr_id, FILTER_SANITIZE_NUMBER_INT);
                        $value = filter_var($value, FILTER_SANITIZE_STRING);
                        mysqli_stmt_bind_param($stmt, 'iis', $product_id, $attr_id, $value);
                        mysqli_stmt_execute($stmt);
                    }
                }
                mysqli_stmt_close($stmt);
            }

            // Update subcategories
            $query = "DELETE FROM product_subcategories WHERE product_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'i', $product_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if (!empty($selected_subcategories)) {
                $query = "INSERT INTO product_subcategories (product_id, subcategory_id) VALUES (?, ?)";
                $stmt = mysqli_prepare($conn, $query);
                foreach ($selected_subcategories as $subcat_id) {
                    $subcat_id = filter_var($subcat_id, FILTER_SANITIZE_NUMBER_INT);
                    mysqli_stmt_bind_param($stmt, 'ii', $product_id, $subcat_id);
                    mysqli_stmt_execute($stmt);
                }
                mysqli_stmt_close($stmt);
            }

            mysqli_commit($conn);
            if (!$error) {
                $success = 'تم تعديل المنتج بنجاح';
            }
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = 'فشل تعديل المنتج: ' . $e->getMessage();
        }
    }
}

// Handle delete product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_SANITIZE_NUMBER_INT);

    mysqli_begin_transaction($conn);
    try {
        // Delete images
        $query = "SELECT image_name FROM product_images WHERE product_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'i', $product_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $image_path = $upload_dir . $row['image_name'];
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }
        mysqli_stmt_close($stmt);

        // Delete product (images, attributes, and subcategories will be deleted via ON DELETE CASCADE)
        $query = "DELETE FROM products WHERE id = ? AND company_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'ii', $product_id, $company_id);
        $success = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        if ($success) {
            $success = 'تم حذف المنتج بنجاح';
        } else {
            $error = 'فشل حذف المنتج';
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error = 'فشل حذف المنتج: ' . $e->getMessage();
    }
}

// Handle delete subcategory
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_subcategory'])) {
    $subcategory_id = filter_input(INPUT_POST, 'subcategory_id', FILTER_SANITIZE_NUMBER_INT);

    $query = "DELETE FROM subcategories WHERE id = ? AND category_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'ii', $subcategory_id, $company_category_id);
    if (mysqli_stmt_execute($stmt)) {
        $success = 'تم حذف التصنيف الفرعي بنجاح';
        // Refresh subcategories
        $subcategories = [];
        $query = "SELECT id, name FROM subcategories WHERE category_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'i', $company_category_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $subcategories[] = $row;
        }
    } else {
        $error = 'فشل حذف التصنيف الفرعي';
    }
    mysqli_stmt_close($stmt);
}

// Fetch products with attributes and subcategories
$products = [];
$query = "SELECT p.id, p.name, p.description, p.price, pi.image_name, 
                 GROUP_CONCAT(CONCAT(ca.name, ': ', pa.value)) as attributes,
                 GROUP_CONCAT(sc.name) as subcategory_names
          FROM products p 
          LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
          LEFT JOIN product_attributes pa ON p.id = pa.product_id
          LEFT JOIN category_attributes ca ON pa.attribute_id = ca.id
          LEFT JOIN product_subcategories ps ON p.id = ps.product_id
          LEFT JOIN subcategories sc ON ps.subcategory_id = sc.id
          WHERE p.company_id = ? AND p.category_id = ?
          GROUP BY p.id";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'ii', $company_id, $company_category_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($result)) {
    $row['attributes'] = $row['attributes'] ? explode(',', $row['attributes']) : [];
    $row['subcategories'] = $row['subcategory_names'] ? explode(',', $row['subcategory_names']) : [];
    $products[] = $row;
}
mysqli_stmt_close($stmt);

// Fetch existing product attributes and subcategories for editing
$product_attributes = [];
$product_subcategories = [];
if (!empty($products)) {
    $product_ids = array_column($products, 'id');
    // Fetch attributes
    $query = "SELECT product_id, attribute_id, value FROM product_attributes WHERE product_id IN (" . implode(',', array_fill(0, count($product_ids), '?')) . ")";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, str_repeat('i', count($product_ids)), ...$product_ids);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $product_attributes[$row['product_id']][$row['attribute_id']] = $row['value'];
    }
    mysqli_stmt_close($stmt);

    // Fetch subcategories
    $query = "SELECT product_id, subcategory_id FROM product_subcategories WHERE product_id IN (" . implode(',', array_fill(0, count($product_ids), '?')) . ")";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, str_repeat('i', count($product_ids)), ...$product_ids);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $product_subcategories[$row['product_id']][] = $row['subcategory_id'];
    }
    mysqli_stmt_close($stmt);
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المنتجات | سوق</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" integrity="sha512-9usAa10IRO0HhonpyAIVpjrylPvoDwiPUiKdWk5t3PyolY1cOd4DSE0Ga+ri4AuTroPR5aQvXU9xC6qOPnzFeg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #563A9C;
            --secondary-color: #28a745;
            --sidebar-bg: #1e2a44;
            --card-bg: #ffffff;
            --text-color: #2d3748;
            --border-radius: 12px;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
            --sidebar-width: 280px;
            --sidebar-mobile-width: 260px;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Noto Kufi Arabic', sans-serif;
            background-color: #f8fafc;
            min-height: 100vh;
            color: var(--text-color);
            line-height: 1.5;
            overflow-x: hidden;
        }

        .container {
            display: flex;
            width: 100%;
            transition: var(--transition);
            position: relative;
        }

        .sidebar {
            background-color: var(--sidebar-bg);
            color: #fff;
            width: var(--sidebar-width);
            padding: 1rem 0;
            display: flex;
            flex-direction: column;
            transition: var(--transition);
            box-shadow: 2px 0 8px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            bottom: 0;
            right: -100%;
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar.active {
            right: 0;
        }

        .sidebar-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1rem 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h2 {
            margin: 0;
            font-size: clamp(1.2rem, 4vw, 1.4rem);
        }

        .sidebar ul {
            list-style: none;
            width: 100%;
        }

        .sidebar ul li a {
            display: flex;
            align-items: center;
            padding: 0.875rem 1.5rem;
            color: #e2e8f0;
            text-decoration: none;
            font-size: clamp(0.9rem, 3vw, 1rem);
            font-weight: 500;
            transition: var(--transition);
        }

        .sidebar ul li a:hover {
            background-color: #2d3b55;
            color: #fff;
        }

        .sidebar ul li a.active {
            background-color: var(--primary-color);
            color: #fff;
            position: relative;
        }

        .sidebar ul li a.active::before {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 4px;
            height: 60%;
            background-color: #fff;
            border-radius: 0 4px 4px 0;
        }

        .sidebar ul li a i {
            margin-left: 0.75rem;
            width: 1.5rem;
            text-align: center;
        }

        .main-content {
            flex: 1;
            padding: clamp(1rem, 5vw, 2rem);
            background-color: #f8fafc;
            transition: var(--transition);
            width: 100%;
            margin-right: 0;
        }

        .main-content h1 {
            font-size: clamp(1.5rem, 6vw, 1.8rem);
            font-weight: 600;
            margin-bottom: clamp(1rem, 4vw, 1.5rem);
            text-align: right;
        }

        .products-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .add-product-btn {
            background: var(--primary-color);
            color: #fff;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: clamp(0.9rem, 3vw, 1rem);
            transition: var(--transition);
        }

        .add-product-btn:hover {
            background: #7b5bb8;
            transform: translateY(-2px);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .product-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            border: 1px solid #e2e8f0;
            text-align: right;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            opacity: 0.8;
        }

        .product-card img {
            max-width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .product-card h3 {
            font-size: clamp(1.1rem, 4vw, 1.2rem);
            color: var(--text-color);
            margin-bottom: 0.5rem;
        }

        .product-card p {
            font-size: clamp(0.9rem, 3vw, 1rem);
            color: #4a5568;
            margin-bottom: 0.5rem;
        }

        .product-card .actions {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
            margin-top: 1rem;
        }

        .action-btn {
            padding: 0.5rem;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 1.2rem;
            transition: var(--transition);
        }

        .edit-btn {
            color: var(--secondary-color);
        }

        .edit-btn:hover {
            color: #218838;
        }

        .delete-btn {
            color: #dc3545;
        }

        .delete-btn:hover {
            color: #c82333;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1200;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: var(--card-bg);
            padding: clamp(1rem, 4vw, 1.5rem);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            text-align: right;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
        }

        .modal-content form {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .modal-content label {
            font-size: clamp(0.9rem, 3vw, 1rem);
            color: var(--text-color);
            font-weight: 500;
        }

        .modal-content input,
        .modal-content textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: clamp(0.9rem, 3vw, 1rem);
            background-color: #f9fafb;
            transition: border-color 0.2s;
        }

        .modal-content textarea {
            resize: vertical;
            min-height: 100px;
        }

        .modal-content input:focus,
        .modal-content textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(86, 58, 156, 0.1);
        }

        .modal-content input[type="file"] {
            padding: 0.5rem;
        }

        .modal-content input[type="number"] {
            -moz-appearance: textfield;
        }

        .modal-content input[type="number"]::-webkit-outer-spin-button,
        .modal-content input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .modal-content .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .modal-content .checkbox-group label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: clamp(0.9rem, 3vw, 1rem);
        }

        .modal-buttons {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
        }

        .modal-buttons button {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: clamp(0.8rem, 3vw, 0.9rem);
            cursor: pointer;
            transition: var(--transition);
        }

        .modal-buttons .confirm-btn {
            background: var(--primary-color);
            color: #fff;
            border: none;
        }

        .modal-buttons .confirm-btn:hover {
            background: #7b5bb8;
        }

        .modal-buttons .cancel-btn {
            background: #e2e8f0;
            color: var(--text-color);
            border: none;
        }

        .modal-buttons .cancel-btn:hover {
            background: #cbd5e0;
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

        .toggle-sidebar {
            background: var(--primary-color);
            color: #fff;
            border: none;
            padding: 0.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.2rem;
            transition: var(--transition);
            display: flex;
            align-items: center;
            position: fixed;
            top: 1rem;
            right: 1rem;
            z-index: 1100;
        }

        .toggle-sidebar:hover {
            background: #7b5bb8;
        }

        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 999;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
        }

        .sidebar-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .subcategory-list {
            margin-top: 1rem;
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.5rem;
        }

        .subcategory-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .subcategory-item:last-child {
            border-bottom: none;
        }

        .btn {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: clamp(0.8rem, 3vw, 0.9rem);
            cursor: pointer;
            transition: var(--transition);
            border: none;
        }

        .btn-danger {
            background: #dc3545;
            color: #fff;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-small {
            padding: 0.3rem 0.6rem;
            font-size: clamp(0.7rem, 2.5vw, 0.8rem);
        }

        .close-modal-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #333;
            cursor: pointer;
            transition: color 0.3s;
        }

        .close-modal-btn:hover {
            color: #dc3545;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: var(--sidebar-mobile-width);
                right: -100%;
            }

            .sidebar.active {
                right: 0;
            }

            .main-content {
                padding: clamp(0.75rem, 4vw, 1rem);
                padding-top: 4rem;
            }

            .products-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (min-width: 769px) and (max-width: 1024px) {
            :root {
                --sidebar-width: 240px;
            }

            .sidebar {
                width: var(--sidebar-width);
                right: 0;
            }

            .main-content {
                margin-right: var(--sidebar-width);
            }
        }

        @media (min-width: 1025px) {
            .sidebar {
                width: var(--sidebar-width);
                right: 0;
            }

            .main-content {
                margin-right: var(--sidebar-width);
            }

            .toggle-sidebar {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <button class="toggle-sidebar" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>

        <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

        <?php include '../includes/sidebarCompany.php'; ?>

        <main class="main-content">
            <div class="products-header">
                <h1>إدارة المنتجات</h1>
                <?php if ($company_category_id) { ?>
                    <button class="add-product-btn" onclick="showAddProductModal()">إضافة منتج</button>
                <?php } ?>
            </div>

            <?php if ($error && !$success) { ?>
                <script>document.addEventListener('DOMContentLoaded', () => showPopup('<?php echo addslashes($error); ?>', true));</script>
            <?php } elseif ($success) { ?>
                <script>document.addEventListener('DOMContentLoaded', () => showPopup('<?php echo addslashes($success); ?>', false));</script>
            <?php } ?>

            <?php if (empty($products)) { ?>
                <p>لا توجد منتجات لعرضها</p>
            <?php } else { ?>
                <div class="products-grid">
                    <?php foreach ($products as $product) { ?>
                        <div class="product-card">
                            <?php if ($product['image_name']) { ?>
                                <img src="<?php echo $upload_dir . htmlspecialchars($product['image_name']); ?>" alt="صورة المنتج">
                            <?php } else { ?>
                                <img src="https://via.placeholder.com/150" alt="بدون صورة">
                            <?php } ?>
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p><strong>الوصف:</strong> <?php echo htmlspecialchars($product['description']); ?></p>
                            <p><strong>السعر:</strong> <?php echo number_format($product['price'], 2); ?> جنيه</p>
                            <?php if (!empty($product['attributes'])) { ?>
                                <p><strong>الخصائص:</strong> <?php echo htmlspecialchars(implode(', ', $product['attributes'])); ?></p>
                            <?php } ?>
                            <?php if (!empty($product['subcategories'])) { ?>
                                <p><strong>التصنيفات الفرعية:</strong> <?php echo htmlspecialchars(implode(', ', $product['subcategories'])); ?></p>
                            <?php } ?>
                            <div class="actions">
                                <button class="action-btn edit-btn" onclick='showEditProductModal(<?php echo json_encode($product); ?>)'>
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="action-btn delete-btn" onclick="showDeleteProductModal(<?php echo $product['id']; ?>, '<?php echo addslashes($product['name']); ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </main>
    </div>

    <div class="popup" id="dashboardPopup">
        <i class="fas fa-check-circle"></i>
        <span id="popupMessage"></span>
        <i class="fas fa-times popup-close" onclick="closePopup()"></i>
    </div>

    <div class="modal" id="addProductModal">
        <div class="modal-content">
            <button class="close-modal-btn" onclick="closeModal(this)">×</button>
            <h3>إضافة منتج جديد</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="add_product" value="1">
                <label for="add_name">اسم المنتج</label>
                <input type="text" id="add_name" name="name" required>
                <label for="add_description">الوصف</label>
                <textarea id="add_description" name="description" required></textarea>
                <label for="add_price">السعر (جنيه)</label>
                <input type="number" id="add_price" name="price" step="0.01" min="0" required>
                <?php if (!empty($category_attributes)) { ?>
                    <label>خصائص المنتج</label>
                    <?php foreach ($category_attributes as $attribute) { ?>
                        <label for="add_attr_<?php echo $attribute['id']; ?>"><?php echo htmlspecialchars($attribute['name']); ?></label>
                        <input type="text" id="add_attr_<?php echo $attribute['id']; ?>" name="attributes[<?php echo $attribute['id']; ?>]">
                    <?php } ?>
                <?php } ?>
                <label>التصنيفات الفرعية</label>
                <button type="button" class="btn btn-primary" onclick="showSubcategoryModal('add')">إدارة التصنيفات الفرعية</button>
                <div id="add_selected_subcategories" class="checkbox-group"></div>
                <label for="add_image">صورة المنتج</label>
                <input type="file" id="add_image" name="image" accept="image/jpeg,image/png" required>
                <div class="modal-buttons">
                    <button type="submit" class="confirm-btn">إضافة</button>
                    <button type="button" class="cancel-btn" onclick="closeAddProductModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="editProductModal">
        <div class="modal-content">
            <button class="close-modal-btn" onclick="closeModal(this)">×</button>
            <h3>تعديل المنتج</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="edit_product" value="1">
                <input type="hidden" name="product_id" id="edit_product_id">
                <label for="edit_name">اسم المنتج</label>
                <input type="text" id="edit_name" name="name" required>
                <label for="edit_description">الوصف</label>
                <textarea id="edit_description" name="description" required></textarea>
                <label for="edit_price">السعر (جنيه)</label>
                <input type="number" id="edit_price" name="price" step="0.01" min="0" required>
                <?php if (!empty($category_attributes)) { ?>
                    <label>خصائص المنتج</label>
                    <?php foreach ($category_attributes as $attribute) { ?>
                        <label for="edit_attr_<?php echo $attribute['id']; ?>"><?php echo htmlspecialchars($attribute['name']); ?></label>
                        <input type="text" id="edit_attr_<?php echo $attribute['id']; ?>" name="attributes[<?php echo $attribute['id']; ?>]">
                    <?php } ?>
                <?php } ?>
                <label>التصنيفات الفرعية</label>
                <button type="button" class="btn btn-primary" onclick="showSubcategoryModal('edit')">إدارة التصنيفات الفرعية</button>
                <div id="edit_selected_subcategories" class="checkbox-group"></div>
                <label for="edit_image">صورة المنتج (اختياري)</label>
                <input type="file" id="edit_image" name="image" accept="image/jpeg,image/png">
                <div class="modal-buttons">
                    <button type="submit" class="confirm-btn">حفظ</button>
                    <button type="button" class="cancel-btn" onclick="closeEditProductModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="subcategoryModal">
        <div class="modal-content">
            <button class="close-modal-btn" onclick="closeModal(this)">×</button>
            <h3>إدارة التصنيفات الفرعية</h3>
            <form method="POST" id="addSubcategoryForm">
                <input type="hidden" name="add_subcategory" value="1">
                <label for="subcategory_name">إضافة تصنيف فرعي جديد</label>
                <input type="text" id="subcategory_name" name="subcategory_name">
                <button type="submit" class="btn btn-primary">إضافة</button>
            </form>
<label style="margin-top: 1rem;">اختيار التصنيفات الفرعية</label>
<div class="subcategory-list" id="subcategory_list">

<?php foreach ($subcategories as $row) { ?>
    <div class="subcategory-item">
        <label>
            <input type="checkbox" name="subcategories[]" value="<?php echo $row['id']; ?>">
            <?php echo htmlspecialchars($row['name']); ?>
        </label>

        <form method="POST" style="display:inline;">
            <input type="hidden" name="delete_subcategory" value="1">
            <input type="hidden" name="subcategory_id" value="<?php echo $row['id']; ?>">
            <button type="submit" class="btn btn-danger btn-small"
                onclick="return confirm('هل أنت متأكد من حذف التصنيف الفرعي؟')">
                حذف
            </button>
        </form>
    </div>
<?php } ?>

</div>
            <div class="modal-buttons" style="margin-top: 1rem;">
                <button type="button" class="confirm-btn" onclick="saveSubcategories()">تأكيد الاختيار</button>
                <button type="button" class="cancel-btn" onclick="closeSubcategoryModal()">إغلاق</button>
            </div>
        </div>
    </div>
    <div class="modal" id="deleteProductModal">
        <div class="modal-content">
            <button class="close-modal-btn" onclick="closeModal(this)">×</button>
            <h3>تأكيد الحذف</h3>
            <p id="deleteMessage"></p>
            <form method="POST">
                <input type="hidden" name="delete_product" value="1">
                <input type="hidden" name="product_id" id="delete_product_id">
                <div class="modal-buttons">
                    <button type="submit" class="confirm-btn">حذف</button>
                    <button type="button" class="cancel-btn" onclick="closeDeleteProductModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentModal = '';

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }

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

        function showAddProductModal() {
            document.getElementById('addProductModal').style.display = 'flex';
            document.getElementById('add_selected_subcategories').innerHTML = '';
        }

        function closeAddProductModal() {
            document.getElementById('addProductModal').style.display = 'none';
            document.querySelector('#addProductModal form').reset();
            document.getElementById('add_selected_subcategories').innerHTML = '';
        }

        function showEditProductModal(product) {
            const modal = document.getElementById('editProductModal');
            document.getElementById('edit_product_id').value = product.id;
            document.getElementById('edit_name').value = product.name;
            document.getElementById('edit_description').value = product.description;
            document.getElementById('edit_price').value = product.price;

            // Reset attribute fields
            <?php foreach ($category_attributes as $attribute) { ?>
                document.getElementById('edit_attr_<?php echo $attribute['id']; ?>').value = '';
            <?php } ?>

            // Fetch and populate attributes and subcategories
            fetch('get_product_details.php?product_id=' + product.id)
                .then(response => response.json())
                .then(data => {
                    // Populate attributes
                    data.attributes.forEach(attr => {
                        const input = document.getElementById('edit_attr_' + attr.attribute_id);
                        if (input) input.value = attr.value;
                    });

                    // Populate selected subcategories
                    const selectedSubcategoriesDiv = document.getElementById('edit_selected_subcategories');
                    selectedSubcategoriesDiv.innerHTML = '';
                    data.subcategories.forEach(subcat_id => {
                        fetchSubcategoryName(subcat_id).then(name => {
                            const label = document.createElement('label');
                            label.innerHTML = `<input type="checkbox" name="subcategories[]" value="${subcat_id}" checked> ${name}`;
                            selectedSubcategoriesDiv.appendChild(label);
                        });
                    });
                });

            modal.style.display = 'flex';
        }

        function closeEditProductModal() {
            document.getElementById('editProductModal').style.display = 'none';
            document.querySelector('#editProductModal form').reset();
            document.getElementById('edit_selected_subcategories').innerHTML = '';
        }

        function showSubcategoryModal(mode) {
            currentModal = mode;
            document.getElementById('subcategoryModal').style.display = 'flex';
            // Refresh subcategory list
            fetchSubcategories();
        }

        function closeSubcategoryModal() {
            document.getElementById('subcategoryModal').style.display = 'none';
            document.getElementById('addSubcategoryForm').reset();
        }

        function saveSubcategories() {
            const checkboxes = document.querySelectorAll('#subcategory_list input[type="checkbox"]:checked');
            const targetDiv = document.getElementById(currentModal + '_selected_subcategories');
            targetDiv.innerHTML = '';
            checkboxes.forEach(checkbox => {
                const label = document.createElement('label');
                label.innerHTML = `<input type="checkbox" name="subcategories[]" value="${checkbox.value}" checked> ${checkbox.parentElement.textContent.trim()}`;
                targetDiv.appendChild(label);
            });
            closeSubcategoryModal();
        }

        function fetchSubcategories() {
            fetch('get_subcategories.php')
                .then(response => response.json())
                .then(data => {
                    const list = document.getElementById('subcategory_list');
                    list.innerHTML = '';
                    data.forEach(subcategory => {
                        const div = document.createElement('div');
                        div.className = 'subcategory-item';
                        div.innerHTML = `
                            <label>
                                <input type="checkbox" name="subcategories[]" value="${subcategory.id}">
                                ${subcategory.name}
                            </label>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="delete_subcategory" value="1">
                                <input type="hidden" name="subcategory_id" value="${subcategory.id}">
                                <button type="submit" class="btn btn-danger btn-small" onclick="return confirm('هل أنت متأكد من حذف التصنيف الفرعي؟')">حذف</button>
                            </form>
                        `;
                        list.appendChild(div);
                    });
                });
        }

        function fetchSubcategoryName(id) {
            return fetch('get_subcategories.php')
                .then(response => response.json())
                .then(data => {
                    const subcategory = data.find(sc => sc.id == id);
                    return subcategory ? subcategory.name : '';
                });
        }

        function showDeleteProductModal(id, name) {
            const modal = document.getElementById('deleteProductModal');
            document.getElementById('deleteMessage').textContent = `هل أنت متأكد أنك تريد حذف المنتج "${name}"؟`;
            document.getElementById('delete_product_id').value = id;
            modal.style.display = 'flex';
        }

        function closeDeleteProductModal() {
            document.getElementById('deleteProductModal').style.display = 'none';
        }

        function closeModal(button) {
            const modal = button.closest('.modal');
            modal.style.display = 'none';
        }

        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const toggleBtn = document.querySelector('.toggle-sidebar');
            
            if (window.innerWidth <= 768 && 
                !sidebar.contains(event.target) && 
                event.target !== toggleBtn && 
                !toggleBtn.contains(event.target)) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            }
        });

        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            if (window.innerWidth > 768) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            }
        });
    </script>
</body>
</html>