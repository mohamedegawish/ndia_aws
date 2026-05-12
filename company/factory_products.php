<?php
session_start();

// Redirect to login if not authenticated or not a company role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'company') {
    header('Location: ../login.php?error=' . urlencode('يرجى تسجيل الدخول أولاً'));
    exit;
}

try {
    include '../conn.php';

    // Initialize variables
    $admin_name = htmlspecialchars($_SESSION['name'] ?? 'مستخدم الشركة');
    $company_id = $_SESSION['company_id'] ?? null;
    $company_name = '';
    $factory_name = '';
    $factory_id = isset($_GET['pid']) ? (int)$_GET['pid'] : null;
    $company_category_id = null;
    $products = [];
    $subcategories = [];
    $category_attributes = [];
    $product_attributes = [];
    $product_subcategories = [];
    $error = '';
    $success = '';

    if (!$company_id) {
        header('Location: ../login.php?error=' . urlencode('معرف الشركة غير موجود. يرجى التواصل مع المسؤول'));
        exit;
    }

    // Define upload directory
    $upload_dir = 'uploads/products/';
    $absolute_upload_dir = dirname(__FILE__) . '/' . $upload_dir;

    // Create upload directory if it doesn't exist
    if (!is_dir($absolute_upload_dir)) {
        if (!mkdir($absolute_upload_dir, 0755, true)) {
            throw new Exception('فشل إنشاء مجلد التحميل: ' . $absolute_upload_dir);
        }
    }

    // Verify directory is writable
    if (!is_writable($absolute_upload_dir)) {
        throw new Exception('مجلد التحميل غير قابل للكتابة: ' . $absolute_upload_dir);
    }

    // Fetch company_name and category_id
    $query = "SELECT category_id, name FROM companies WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $company_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($result)) {
        $company_category_id = $row['category_id'];
        $company_name = htmlspecialchars($row['name']);
    }
    mysqli_stmt_close($stmt);

    if (!$company_category_id) {
        header('Location: ../login.php?error=' . urlencode('الفئة غير موجودة. يرجى التواصل مع المسؤول'));
        exit;
    }

    // Validate factory_id and fetch factory name
    if (!$factory_id) {
        $error = 'معرف المصنع غير صالح';
    } else {
        $query = "SELECT name FROM factories WHERE id = ? AND companyID = ?";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            throw new Exception('فشل إعداد استعلام جلب المصنع');
        }
        mysqli_stmt_bind_param($stmt, 'ii', $factory_id, $company_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($result)) {
            $factory_name = htmlspecialchars($row['name']);
        } else {
            $error = 'المصنع غير موجود أو لا يتبع شركتك';
        }
        mysqli_stmt_close($stmt);
    }

    // Fetch subcategories
    if ($company_category_id && !$error) {
        $query = "SELECT id, name FROM subcategories WHERE category_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            throw new Exception('فشل إعداد استعلام جلب الفئات الفرعية');
        }
        mysqli_stmt_bind_param($stmt, 'i', $company_category_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $subcategories[] = ['id' => $row['id'], 'name' => htmlspecialchars($row['name'])];
        }
        mysqli_stmt_close($stmt);
    }

    // Fetch category attributes
    if ($company_category_id) {
        $query = "SELECT id, name FROM category_attributes WHERE category_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            throw new Exception('فشل إعداد استعلام جلب خصائص الفئة');
        }
        mysqli_stmt_bind_param($stmt, 'i', $company_category_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $category_attributes[] = ['id' => $row['id'], 'name' => htmlspecialchars($row['name'])];
        }
        mysqli_stmt_close($stmt);
    }

    // Fetch products with attributes and subcategories
    if (!$error) {
        $query = "SELECT p.id, p.name, p.description, p.price, pi.image_name, 
                         GROUP_CONCAT(CONCAT(ca.name, ': ', pa.value)) as attributes,
                         GROUP_CONCAT(sc.name) as subcategory_names
                  FROM products p 
                  LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                  LEFT JOIN product_attributes pa ON p.id = pa.product_id
                  LEFT JOIN category_attributes ca ON pa.attribute_id = ca.id
                  LEFT JOIN product_subcategories ps ON p.id = ps.product_id
                  LEFT JOIN subcategories sc ON ps.subcategory_id = sc.id
                  WHERE p.company_id = ? AND p.category_id = ? AND p.factory_id = ?
                  GROUP BY p.id";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            throw new Exception('فشل إعداد استعلام جلب المنتجات');
        }
        mysqli_stmt_bind_param($stmt, 'iii', $company_id, $company_category_id, $factory_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $row['attributes'] = $row['attributes'] ? explode(',', $row['attributes']) : [];
            $row['subcategories'] = $row['subcategory_names'] ? explode(',', $row['subcategory_names']) : [];
            $products[] = $row;
        }
        mysqli_stmt_close($stmt);

        // Fetch product attributes and subcategories for editing
        if (!empty($products)) {
            $product_ids = array_column($products, 'id');
            $query = "SELECT product_id, attribute_id, value FROM product_attributes WHERE product_id IN (" . implode(',', array_fill(0, count($product_ids), '?')) . ")";
            $stmt = mysqli_prepare($conn, $query);
            if (!$stmt) {
                throw new Exception('فشل إعداد استعلام جلب خصائص المنتجات');
            }
            mysqli_stmt_bind_param($stmt, str_repeat('i', count($product_ids)), ...$product_ids);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                $product_attributes[$row['product_id']][$row['attribute_id']] = $row['value'];
            }
            mysqli_stmt_close($stmt);

            $query = "SELECT product_id, subcategory_id FROM product_subcategories WHERE product_id IN (" . implode(',', array_fill(0, count($product_ids), '?')) . ")";
            $stmt = mysqli_prepare($conn, $query);
            if (!$stmt) {
                throw new Exception('فشل إعداد استعلام جلب الفئات الفرعية للمنتجات');
            }
            mysqli_stmt_bind_param($stmt, str_repeat('i', count($product_ids)), ...$product_ids);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                $product_subcategories[$row['product_id']][] = $row['subcategory_id'];
            }
            mysqli_stmt_close($stmt);
        }
    }

    // Handle add subcategory
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_subcategory']) && !$error) {
        $subcategory_name = filter_input(INPUT_POST, 'subcategory_name', FILTER_SANITIZE_STRING);
        $subcategory_name = $subcategory_name ? trim($subcategory_name) : '';

        if (empty($subcategory_name)) {
            $error = 'اسم التصنيف الفرعي مطلوب';
        } else {
            $query = "SELECT id FROM subcategories WHERE name = ? AND category_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            if (!$stmt) {
                throw new Exception('فشل إعداد استعلام التحقق من الفئة الفرعية');
            }
            mysqli_stmt_bind_param($stmt, 'si', $subcategory_name, $company_category_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if (mysqli_num_rows($result) > 0) {
                $error = 'التصنيف الفرعي موجود بالفعل';
            } else {
                $query = "INSERT INTO subcategories (name, category_id) VALUES (?, ?)";
                $stmt = mysqli_prepare($conn, $query);
                if (!$stmt) {
                    throw new Exception('فشل إعداد استعلام إضافة الفئة الفرعية');
                }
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
                        $subcategories[] = ['id' => $row['id'], 'name' => htmlspecialchars($row['name'])];
                    }
                } else {
                    $error = 'فشل إضافة التصنيف الفرعية';
                }
            }
            mysqli_stmt_close($stmt);
        }
    }

    // Handle add product
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product']) && !$error) {
        $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
        $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
        $price = filter_input(INPUT_POST, 'price', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        $image = $_FILES['image'] ?? null;
        $attributes = isset($_POST['attributes']) ? $_POST['attributes'] : [];
        $selected_subcategories = isset($_POST['subcategories']) ? $_POST['subcategories'] : [];

        $name = $name ? trim($name) : '';
        $description = $description ? trim($description) : '';
        $price = $price !== null && $price !== '' ? floatval($price) : null;

        if (empty($name) || empty($description) || ($price === null || $price === '')) {
            $error = 'جميع الحقول مطلوبة (اسم، وصف، سعر)';
        } elseif ($image === null || $image['error'] === UPLOAD_ERR_NO_FILE) {
            $error = 'يرجى رفع صورة المنتج';
        } elseif (empty($selected_subcategories)) {
            $error = 'يجب اختيار فئة فرعية واحدة على الأقل';
        } else {
            $allowed_types = ['image/jpeg', 'image/png'];
            $max_size = 2 * 1024 * 1024; // 2MB
            if (!in_array($image['type'], $allowed_types) || $image['size'] > $max_size) {
                $error = 'الصورة يجب أن تكون JPEG أو PNG وبحجم أقل من 2 ميجابايت';
            } elseif ($price < 0) {
                $error = 'السعر يجب أن يكون رقمًا إيجابيًا';
            } else {
                $image_name = uniqid() . '-' . basename($image['name']);
                $image_path = $absolute_upload_dir . $image_name;

                if (move_uploaded_file($image['tmp_name'], $image_path)) {
                    mysqli_begin_transaction($conn);
                    try {
                        $query = "INSERT INTO products (name, price, description, category_id, company_id, factory_id) VALUES (?, ?, ?, ?, ?, ?)";
                        $stmt = mysqli_prepare($conn, $query);
                        if (!$stmt) {
                            throw new Exception('فشل إعداد استعلام إضافة المنتج');
                        }
                        mysqli_stmt_bind_param($stmt, 'sdsiii', $name, $price, $description, $company_category_id, $company_id, $factory_id);
                        if (!mysqli_stmt_execute($stmt)) {
                            throw new Exception('فشل إضافة المنتج');
                        }
                        $product_id = mysqli_insert_id($conn);
                        mysqli_stmt_close($stmt);

                        $query = "INSERT INTO product_images (product_id, image_name, is_primary) VALUES (?, ?, 1)";
                        $stmt = mysqli_prepare($conn, $query);
                        if (!$stmt) {
                            throw new Exception('فشل إعداد استعلام إضافة الصورة');
                        }
                        mysqli_stmt_bind_param($stmt, 'is', $product_id, $image_name);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        if (!empty($attributes)) {
                            $query = "INSERT INTO product_attributes (product_id, attribute_id, value) VALUES (?, ?, ?)";
                            $stmt = mysqli_prepare($conn, $query);
                            if (!$stmt) {
                                throw new Exception('فشل إعداد استعلام إضافة الخصائص');
                            }
                            foreach ($attributes as $attr_id => $value) {
                                if ($value !== '') {
                                    $attr_id = (int)$attr_id;
                                    $value = filter_var($value, FILTER_SANITIZE_STRING);
                                    mysqli_stmt_bind_param($stmt, 'iis', $product_id, $attr_id, $value);
                                    mysqli_stmt_execute($stmt);
                                }
                            }
                            mysqli_stmt_close($stmt);
                        }

                        if (!empty($selected_subcategories)) {
                            $query = "INSERT INTO product_subcategories (product_id, subcategory_id) VALUES (?, ?)";
                            $stmt = mysqli_prepare($conn, $query);
                            if (!$stmt) {
                                throw new Exception('فشل إعداد استعلام إضافة الفئات الفرعية');
                            }
                            foreach ($selected_subcategories as $subcat_id) {
                                $subcat_id = (int)$subcat_id;
                                mysqli_stmt_bind_param($stmt, 'ii', $product_id, $subcat_id);
                                mysqli_stmt_execute($stmt);
                            }
                            mysqli_stmt_close($stmt);
                        }

                        mysqli_commit($conn);
                        $success = 'تم إضافة المنتج بنجاح';
                        header('Location: factory_products.php?pid=' . $factory_id); // Refresh page
                        exit;
                    } catch (Exception $e) {
                        mysqli_rollback($conn);
                        unlink($image_path);
                        $error = 'فشل إضافة المنتج: ' . htmlspecialchars($e->getMessage());
                    }
                } else {
                    $error = 'فشل رفع الصورة';
                }
            }
        }
    }

    // Handle edit product
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_product']) && !$error) {
        $product_id = filter_input(INPUT_POST, 'product_id', FILTER_SANITIZE_NUMBER_INT);
        $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
        $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
        $price = filter_input(INPUT_POST, 'price', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        $image = $_FILES['image'] ?? null;
        $attributes = isset($_POST['attributes']) ? $_POST['attributes'] : [];
        $selected_subcategories = isset($_POST['subcategories']) ? $_POST['subcategories'] : [];

        $name = $name ? trim($name) : '';
        $description = $description ? trim($description) : '';
        $price = $price !== null && $price !== '' ? floatval($price) : null;

        if (empty($name) || empty($description) || ($price === null || $price === '')) {
            $error = 'جميع الحقول مطلوبة (اسم، وصف، سعر)';
        } elseif (empty($selected_subcategories)) {
            $error = 'يجب اختيار فئة فرعية واحدة على الأقل';
        } elseif ($price < 0) {
            $error = 'السعر يجب أن يكون رقمًا إيجابيًا';
        } else {
            mysqli_begin_transaction($conn);
            try {
                $query = "UPDATE products SET name = ?, price = ?, description = ? WHERE id = ? AND company_id = ? AND factory_id = ?";
                $stmt = mysqli_prepare($conn, $query);
                if (!$stmt) {
                    throw new Exception('فشل إعداد استعلام تعديل المنتج');
                }
                mysqli_stmt_bind_param($stmt, 'sdsiii', $name, $price, $description, $product_id, $company_id, $factory_id);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception('فشل تعديل المنتج');
                }
                mysqli_stmt_close($stmt);

                if ($image && $image['error'] === UPLOAD_ERR_OK) {
                    $allowed_types = ['image/jpeg', 'image/png'];
                    $max_size = 2 * 1024 * 1024;
                    if (!in_array($image['type'], $allowed_types) || $image['size'] > $max_size) {
                        $error = 'الصورة يجب أن تكون JPEG أو PNG وبحجم أقل من 2 ميجابايت';
                    } else {
                        $query = "SELECT image_name FROM product_images WHERE product_id = ? AND is_primary = 1";
                        $stmt = mysqli_prepare($conn, $query);
                        mysqli_stmt_bind_param($stmt, 'i', $product_id);
                        mysqli_stmt_execute($stmt);
                        $result = mysqli_stmt_get_result($stmt);
                        if ($row = mysqli_fetch_assoc($result)) {
                            $old_image = $absolute_upload_dir . $row['image_name'];
                            if (file_exists($old_image)) {
                                unlink($old_image);
                            }
                        }
                        mysqli_stmt_close($stmt);

                        $image_name = uniqid() . '-' . basename($image['name']);
                        $image_path = $absolute_upload_dir . $image_name;
                        if (move_uploaded_file($image['tmp_name'], $image_path)) {
                            $query = "UPDATE product_images SET image_name = ? WHERE product_id = ? AND is_primary = 1";
                            $stmt = mysqli_prepare($conn, $query);
                            if (!$stmt) {
                                throw new Exception('فشل إعداد استعلام تحديث الصورة');
                            }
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

                $query = "DELETE FROM product_attributes WHERE product_id = ?";
                $stmt = mysqli_prepare($conn, $query);
                if (!$stmt) {
                    throw new Exception('فشل إعداد استعلام حذف الخصائص');
                }
                mysqli_stmt_bind_param($stmt, 'i', $product_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                if (!empty($attributes)) {
                    $query = "INSERT INTO product_attributes (product_id, attribute_id, value) VALUES (?, ?, ?)";
                    $stmt = mysqli_prepare($conn, $query);
                    if (!$stmt) {
                        throw new Exception('فشل إعداد استعلام إضافة الخصائص');
                    }
                    foreach ($attributes as $attr_id => $value) {
                        if ($value !== '') {
                            $attr_id = (int)$attr_id;
                            $value = filter_var($value, FILTER_SANITIZE_STRING);
                            mysqli_stmt_bind_param($stmt, 'iis', $product_id, $attr_id, $value);
                            mysqli_stmt_execute($stmt);
                        }
                    }
                    mysqli_stmt_close($stmt);
                }

                $query = "DELETE FROM product_subcategories WHERE product_id = ?";
                $stmt = mysqli_prepare($conn, $query);
                if (!$stmt) {
                    throw new Exception('فشل إعداد استعلام حذف الفئات الفرعية');
                }
                mysqli_stmt_bind_param($stmt, 'i', $product_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                if (!empty($selected_subcategories)) {
                    $query = "INSERT INTO product_subcategories (product_id, subcategory_id) VALUES (?, ?)";
                    $stmt = mysqli_prepare($conn, $query);
                    if (!$stmt) {
                        throw new Exception('فشل إعداد استعلام إضافة الفئات الفرعية');
                    }
                    foreach ($selected_subcategories as $subcat_id) {
                        $subcat_id = (int)$subcat_id;
                        mysqli_stmt_bind_param($stmt, 'ii', $product_id, $subcat_id);
                        mysqli_stmt_execute($stmt);
                    }
                    mysqli_stmt_close($stmt);
                }

                mysqli_commit($conn);
                if (!$error) {
                    $success = 'تم تعديل المنتج بنجاح';
                    header('Location: add_products.php?pid=' . $factory_id);
                    exit;
                }
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error = 'فشل تعديل المنتج: ' . htmlspecialchars($e->getMessage());
            }
        }
    }

    // Handle delete product
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product']) && !$error) {
        $product_id = filter_input(INPUT_POST, 'product_id', FILTER_SANITIZE_NUMBER_INT);

        mysqli_begin_transaction($conn);
        try {
            $query = "SELECT image_name FROM product_images WHERE product_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            if (!$stmt) {
                throw new Exception('فشل إعداد استعلام جلب الصور');
            }
            mysqli_stmt_bind_param($stmt, 'i', $product_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                $image_path = $absolute_upload_dir . $row['image_name'];
                if (file_exists($image_path)) {
                    unlink($image_path);
                }
            }
            mysqli_stmt_close($stmt);

            $query = "DELETE FROM products WHERE id = ? AND company_id = ? AND factory_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            if (!$stmt) {
                throw new Exception('فشل إعداد استعلام حذف المنتج');
            }
            mysqli_stmt_bind_param($stmt, 'iii', $product_id, $company_id, $factory_id);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('فشل حذف المنتج');
            }
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);
            $success = 'تم حذف المنتج بنجاح';
            header('Location: add_products.php?pid=' . $factory_id);
            exit;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = 'فشل حذف المنتج: ' . htmlspecialchars($e->getMessage());
        }
    }

    // Handle delete subcategory
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_subcategory']) && !$error) {
        $subcategory_id = filter_input(INPUT_POST, 'subcategory_id', FILTER_SANITIZE_NUMBER_INT);

        $query = "DELETE FROM subcategories WHERE id = ? AND category_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            throw new Exception('فشل إعداد استعلام حذف الفئة الفرعية');
        }
        mysqli_stmt_bind_param($stmt, 'ii', $subcategory_id, $company_category_id);
        if (mysqli_stmt_execute($stmt)) {
            $success = 'تم حذف التصنيف الفرعي بنجاح';
            $subcategories = [];
            $query = "SELECT id, name FROM subcategories WHERE category_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'i', $company_category_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                $subcategories[] = ['id' => $row['id'], 'name' => htmlspecialchars($row['name'])];
            }
        } else {
            $error = 'فشل حذف التصنيف الفرعي';
        }
        mysqli_stmt_close($stmt);
    }

} catch (Exception $e) {
    $error = 'خطأ: ' . htmlspecialchars($e->getMessage());
    error_log("Add Products Error: " . $e->getMessage());
} finally {
    if (isset($conn)) {
        mysqli_close($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المنتجات | <?php echo $company_name; ?> - <?php echo $factory_name; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" integrity="sha512-9usAa10IRO0HhonpyAIVpjrylPvoDwiPUiKdWk5t3PyolY1cOd4DSE0Ga+ri4AuTroPR5aQvXU9xC6qOPnzFeg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #563A9C;
            --secondary-color: #28a745;
            --accent-color: #6b7280;
            --sidebar-bg: #1e2a44;
            --card-bg: #ffffff;
            --text-color: #2d3748;
            --modal-bg: rgba(255, 255, 255, 0.98);
            --gradient-primary: linear-gradient(135deg, #563A9C, #7b5bb8);
            --gradient-accent: linear-gradient(135deg, #28a745, #48bb78);
            --border-radius: 12px;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            --shadow-hover: 0 8px 24px rgba(0, 0, 0, 0.15);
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
            line-height: 1.6;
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
            padding: 1.5rem 0;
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
            padding: 0 1.5rem 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h2 {
            margin: 0;
            font-size: clamp(1.3rem, 4vw, 1.5rem);
            font-weight: 600;
        }

        .sidebar ul {
            list-style: none;
            width: 100%;
        }

        .sidebar ul li a {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: #e2e8f0;
            text-decoration: none;
            font-size: clamp(0.95rem, 3vw, 1.05rem);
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
            height: 70%;
            background-color: #fff;
            border-radius: 0 4px 4px 0;
        }

        .sidebar ul li a i {
            margin-left: 0.75rem;
            width: 1.5rem;
            text-align: center;
        }

        .toggle-sidebar {
            background: var(--gradient-primary);
            color: #fff;
            border: none;
            padding: 0.6rem;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1.3rem;
            transition: var(--transition);
            display: flex;
            align-items: center;
            position: fixed;
            top: 1rem;
            right: 1rem;
            z-index: 1100;
            box-shadow: var(--shadow);
        }

        .toggle-sidebar:hover {
            transform: scale(1.05);
            filter: brightness(1.1);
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

        .main-content {
            flex: 1;
            padding: clamp(1.5rem, 5vw, 2.5rem);
            background-color: #f8fafc;
            transition: var(--transition);
            width: 100%;
            margin-right: 0;
        }

        .main-content h1 {
            font-size: clamp(1.8rem, 6vw, 2rem);
            font-weight: 700;
            margin-bottom: clamp(1.2rem, 4vw, 1.8rem);
            text-align: right;
            color: var(--text-color);
        }

        .products-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .add-product-btn, .back-btn {
            background: var(--gradient-primary);
            color: #fff;
            border: none;
            padding: 0.8rem 1.8rem;
            border-radius: 10px;
            cursor: pointer;
            font-size: clamp(0.95rem, 3vw, 1.05rem);
            font-weight: 600;
            transition: var(--transition);
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .back-btn {
            background: linear-gradient(135deg, #6b7280, #9ca3af);
        }

        .add-product-btn:hover, .back-btn:hover {
            transform: scale(1.05);
            filter: brightness(1.1);
            box-shadow: var(--shadow-hover);
        }

        .add-product-btn::after, .back-btn::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transition: left 0.3s ease;
        }

        .add-product-btn:hover::after, .back-btn:hover::after {
            left: 100%;
        }

        .add-product-btn[data-tooltip], .back-btn[data-tooltip] {
            position: relative;
        }

        .add-product-btn[data-tooltip]::before, .back-btn[data-tooltip]::before {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 120%;
            right: 50%;
            transform: translateX(50%);
            background: #2d3748;
            color: #fff;
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            font-size: 0.85rem;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
            white-space: nowrap;
            z-index: 10;
        }

        .add-product-btn[data-tooltip]::after, .back-btn[data-tooltip]::after {
            content: '';
            position: absolute;
            bottom: 100%;
            right: 50%;
            transform: translateX(50%);
            border: 6px solid transparent;
            border-top-color: #2d3748;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
        }

        .add-product-btn:hover[data-tooltip]::before, .back-btn:hover[data-tooltip]::before,
        .add-product-btn:hover[data-tooltip]::after, .back-btn:hover[data-tooltip]::after {
            opacity: 1;
            visibility: visible;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.8rem;
            margin-bottom: 2.5rem;
        }

        .product-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 1.8rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            border: 1px solid #e2e8f0;
            text-align: right;
            overflow: hidden;
        }

        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: var(--primary-color);
        }

        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: var(--gradient-primary);
            opacity: 0.9;
        }

        .product-card img {
            max-width: 100%;
            height: 160px;
            object-fit: contain;
            border-radius: 10px;
            margin-bottom: 1.2rem;
            background: #f1f5f9;
            padding: 0.5rem;
        }

        .product-card h3 {
            font-size: clamp(1.2rem, 4vw, 1.3rem);
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 0.8rem;
        }

        .product-card p {
            font-size: clamp(0.95rem, 3vw, 1rem);
            color: var(--accent-color);
            margin-bottom: 0.6rem;
            line-height: 1.6;
        }

        .product-card p strong {
            color: var(--text-color);
            font-weight: 500;
        }

        .product-card .actions {
            display: flex;
            gap: 0.8rem;
            justify-content: flex-end;
            margin-top: 1.2rem;
        }

        .action-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            background: #f1f5f9;
            cursor: pointer;
            font-size: 1.1rem;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .action-btn:hover {
            transform: scale(1.1);
            box-shadow: var(--shadow);
        }

        .edit-btn {
            color: var(--secondary-color);
        }

        .edit-btn:hover {
            background: #e6ffed;
            color: #1a7f37;
        }

        .delete-btn {
            color: #dc3545;
        }

        .delete-btn:hover {
            background: #ffe6e8;
            color: #b02a37;
        }

        .action-btn[data-tooltip]::before {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 120%;
            right: 50%;
            transform: translateX(50%);
            background: #2d3748;
            color: #fff;
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            font-size: 0.85rem;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
            white-space: nowrap;
            z-index: 10;
        }

        .action-btn[data-tooltip]::after {
            content: '';
            position: absolute;
            bottom: 100%;
            right: 50%;
            transform: translateX(50%);
            border: 6px solid transparent;
            border-top-color: #2d3748;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
        }

        .action-btn:hover[data-tooltip]::before,
        .action-btn:hover[data-tooltip]::after {
            opacity: 1;
            visibility: visible;
        }

        .action-btn::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.3s ease, height 0.3s ease;
        }

        .action-btn:active::after {
            width: 100px;
            height: 100px;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(3px);
            z-index: 1200;
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s ease;
        }

        .modal-content {
            background: var(--modal-bg);
            padding: clamp(1.5rem, 4vw, 2rem);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-hover);
            text-align: right;
            max-width: 550px;
            width: 90%;
            max-height: 85vh;
            overflow-y: auto;
            position: relative;
            border-top: 4px solid var(--primary-color);
            animation: fadeInScale 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes fadeInScale {
            from { opacity: 0; transform: scale(0.9); }
            to { opacity: 1; transform: scale(1); }
        }

        .modal-content h3 {
            font-size: clamp(1.4rem, 4vw, 1.6rem);
            font-weight: 700;
            color: var(--text-color);
            margin-bottom: 1.5rem;
        }

        .modal-content form {
            display: flex;
            flex-direction: column;
            gap: 1.2rem;
        }

        .modal-content fieldset {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 1rem;
            background: #f9fafb;
        }

        .modal-content legend {
            font-size: clamp(1rem, 3vw, 1.1rem);
            font-weight: 600;
            color: var(--text-color);
            padding: 0 0.5rem;
        }

        .modal-content label {
            font-size: clamp(0.95rem, 3vw, 1rem);
            color: var(--text-color);
            font-weight: 500;
            margin-bottom: 0.3rem;
            display: block;
        }

        .modal-content .input-group {
            position: relative;
        }

        .modal-content input,
        .modal-content textarea {
            width: 100%;
            padding: 0.9rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: clamp(0.95rem, 3vw, 1rem);
            background-color: #fff;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .modal-content textarea {
            resize: vertical;
            min-height: 120px;
        }

        .modal-content input:focus,
        .modal-content textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(86, 58, 156, 0.15);
        }

        .modal-content input[type="file"] {
            padding: 0.6rem;
            background: #f9fafb;
        }

        .modal-content input[type="number"] {
            -moz-appearance: textfield;
        }

        .modal-content input[type="number"]::-webkit-outer-spin-button,
        .modal-content input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .modal-content .input-group i {
            position: absolute;
            top: 50%;
            left: 1rem;
            transform: translateY(-50%);
            color: var(--accent-color);
            font-size: 1.1rem;
        }

        .modal-content .input-group input,
        .modal-content .input-group textarea {
            padding-left: 2.5rem;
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
            gap: 0.6rem;
            font-size: clamp(0.95rem, 3vw, 1rem);
            color: var(--text-color);
        }

        .modal-buttons {
            display: flex;
            gap: 0.8rem;
            justify-content: flex-end;
            margin-top: 1rem;
        }

        .modal-buttons button {
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            font-size: clamp(0.9rem, 3vw, 1rem);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: var(--shadow);
        }

        .modal-buttons .confirm-btn {
            background: var(--gradient-primary);
            color: #fff;
            border: none;
        }

        .modal-buttons .confirm-btn:hover {
            transform: scale(1.05);
            filter: brightness(1.1);
            box-shadow: var(--shadow-hover);
        }

        .modal-buttons .cancel-btn {
            background: linear-gradient(135deg, #e2e8f0, #cbd5e0);
            color: var(--text-color);
            border: none;
        }

        .modal-buttons .cancel-btn:hover {
            transform: scale(1.05);
            filter: brightness(1.1);
            box-shadow: var(--shadow-hover);
        }

        .popup {
            position: fixed;
            top: 1.5rem;
            left: 1.5rem;
            background: var(--gradient-accent);
            color: #fff;
            padding: clamp(0.6rem, 2vw, 0.9rem) clamp(1.2rem, 3vw, 1.8rem);
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            gap: 0.8rem;
            box-shadow: var(--shadow-hover);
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
            background: linear-gradient(135deg, #dc3545, #ef4444);
        }

        .popup i.fa-check-circle,
        .popup i.fa-exclamation-triangle {
            font-size: clamp(1.3rem, 4vw, 1.5rem);
        }

        .popup .popup-close {
            cursor: pointer;
            font-size: clamp(1.1rem, 3.5vw, 1.3rem);
            transition: var(--transition);
        }

        .popup .popup-close:hover {
            color: #f1f5f9;
        }

        .subcategory-list {
            margin-top: 1.2rem;
            max-height: 220px;
            overflow-y: auto;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 0.8rem;
            background: #f9fafb;
        }

        .subcategory-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.6rem;
            border-bottom: 1px solid #e2e8f0;
            transition: var(--transition);
        }

        .subcategory-item:hover {
            background: #f1f5f9;
        }

        .subcategory-item:last-child {
            border-bottom: none;
        }

        .btn {
            padding: 0.6rem 1.2rem;
            border-radius: 10px;
            font-size: clamp(0.9rem, 3vw, 1rem);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            box-shadow: var(--shadow);
        }

        .btn-primary {
            background: var(--gradient-primary);
            color: #fff;
        }

        .btn-primary:hover {
            transform: scale(1.05);
            filter: brightness(1.1);
            box-shadow: var(--shadow-hover);
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc3545, #ef4444);
            color: #fff;
        }

        .btn-danger:hover {
            transform: scale(1.05);
            filter: brightness(1.1);
            box-shadow: var(--shadow-hover);
        }

        .btn-small {
            padding: 0.4rem 0.8rem;
            font-size: clamp(0.8rem, 2.5vw, 0.9rem);
        }

        .close-modal-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            background: none;
            border: none;
            font-size: 1.8rem;
            color: var(--accent-color);
            cursor: pointer;
            transition: var(--transition);
        }

        .close-modal-btn:hover {
            color: #dc3545;
            transform: rotate(90deg);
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
                padding: clamp(1rem, 4vw, 1.5rem);
                padding-top: 4.5rem;
            }

            .products-grid {
                grid-template-columns: 1fr;
            }

            .modal-content {
                width: 95%;
                padding: 1.2rem;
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
                <h1>إدارة المنتجات لمصنع: <?php echo $factory_name; ?></h1>
                <?php if ($company_category_id && !$error) { ?>
                    <div>
                        <button class="add-product-btn" onclick="showAddProductModal()">إضافة منتج</button>
                        <a href="factories.php" class="back-btn">العودة إلى المصانع</a>
                    </div>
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
                                <button class="action-btn edit-btn" onclick='showEditProductModal(<?php echo json_encode($product); ?>, <?php echo json_encode($product_attributes[$product['id']] ?? []); ?>, <?php echo json_encode($product_subcategories[$product['id']] ?? []); ?>)'>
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
                <?php foreach ($subcategories as $subcategory) { ?>
                    <div class="subcategory-item">
                        <label>
                            <input type="checkbox" name="subcategories[]" value="<?php echo $subcategory['id']; ?>">
                            <?php echo htmlspecialchars($subcategory['name']); ?>
                        </label>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="delete_subcategory" value="1">
                            <input type="hidden" name="subcategory_id" value="<?php echo $subcategory['id']; ?>">
                            <button type="submit" class="btn btn-danger btn-small" onclick="return confirm('هل أنت متأكد من حذف التصنيف الفرعي؟')">حذف</button>
                        </form>
                    </div>
                <?php } ?>
            </div>
            <div class="modal-buttons">
                <button type="button" class="confirm-btn" onclick="saveSubcategories()">حفظ</button>
                <button type="button" class="cancel-btn" onclick="closeSubcategoryModal()">إلغاء</button>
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
            document.querySelector('#addProductModal form').reset();
        }

        function closeAddProductModal() {
            document.getElementById('addProductModal').style.display = 'none';
            document.querySelector('#addProductModal form').reset();
            document.getElementById('add_selected_subcategories').innerHTML = '';
        }

        function showEditProductModal(product, attributes, subcategories) {
            const modal = document.getElementById('editProductModal');
            document.getElementById('edit_product_id').value = product.id;
            document.getElementById('edit_name').value = product.name;
            document.getElementById('edit_description').value = product.description;
            document.getElementById('edit_price').value = product.price;

            // Reset attribute fields
            <?php foreach ($category_attributes as $attribute) { ?>
                document.getElementById('edit_attr_<?php echo $attribute['id']; ?>').value = '';
            <?php } ?>

            // Populate attributes
            for (let attr_id in attributes) {
                const input = document.getElementById('edit_attr_' + attr_id);
                if (input) input.value = attributes[attr_id];
            }

            // Populate selected subcategories
            const selectedSubcategoriesDiv = document.getElementById('edit_selected_subcategories');
            selectedSubcategoriesDiv.innerHTML = '';
            subcategories.forEach(subcat_id => {
                const subcat = <?php echo json_encode($subcategories); ?>.find(sc => sc.id == subcat_id);
                if (subcat) {
                    const label = document.createElement('label');
                    label.innerHTML = `<input type="checkbox" name="subcategories[]" value="${subcat_id}" checked> ${subcat.name}`;
                    selectedSubcategoriesDiv.appendChild(label);
                }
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
            const list = document.getElementById('subcategory_list');
            list.innerHTML = '';
            <?php foreach ($subcategories as $subcategory) { ?>
                const div = document.createElement('div');
                div.className = 'subcategory-item';
                div.innerHTML = `
                    <label>
                        <input type="checkbox" name="subcategories[]" value="<?php echo $subcategory['id']; ?>">
                        <?php echo htmlspecialchars($subcategory['name']); ?>
                    </label>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="delete_subcategory" value="1">
                        <input type="hidden" name="subcategory_id" value="<?php echo $subcategory['id']; ?>">
                        <button type="submit" class="btn btn-danger btn-small" onclick="return confirm('هل أنت متأكد من حذف التصنيف الفرعي؟')">حذف</button>
                    </form>
                `;
                list.appendChild(div);
            <?php } ?>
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