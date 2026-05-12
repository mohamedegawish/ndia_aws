<?php
include '../conn.php';

$error = '';
$success = '';
$company = [];
$products = [];
$upload_dir = '../company/uploads/products/';

// Validate and sanitize id
$company_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($company_id === false || $company_id === null) {
    $error = 'رقم الشركة غير صالح';
} else {
    // Fetch company details
    $query = "SELECT * FROM companies WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $company_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($result)) {
        $company = $row;
    } else {
        $error = 'الشركة غير موجودة';
    }
    mysqli_stmt_close($stmt);

    // Fetch products based on company id
    if (empty($error)) {
        $query = "SELECT p.id, p.name, p.description, p.price, pi.image_name 
                  FROM products p 
                  LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                  WHERE p.company_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'i', $company_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $products[] = $row;
        }
        mysqli_stmt_close($stmt);
        
        // If no products found in unified table, try fallback for specific companies if they have their own tables
        if (empty($products)) {
            if ($company['name'] === 'الدمياطي') {
                // تحقق أولاً من وجود الجدول
                $check_table = mysqli_query($conn, "SHOW TABLES LIKE 'alban'");
                if (mysqli_num_rows($check_table) > 0) {
                    $query = "SELECT a.id, a.name, a.description, a.price, ai.photoName as image_name 
                              FROM alban a 
                              LEFT JOIN alban_images ai ON a.id = ai.alban_id 
                              WHERE a.companyID = ?";
                    $stmt = mysqli_prepare($conn, $query);
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'i', $company_id);
                        mysqli_stmt_execute($stmt);
                        $result = mysqli_stmt_get_result($stmt);
                        while ($row = mysqli_fetch_assoc($result)) {
                            $products[] = $row;
                        }
                        mysqli_stmt_close($stmt);
                    }
                }
            } elseif ($company['name'] === 'هيلب جروب') {
                // تحقق أولاً من وجود الجدول
                $check_table = mysqli_query($conn, "SHOW TABLES LIKE 'medcine'");
                if (mysqli_num_rows($check_table) > 0) {
                    $query = "SELECT id, name, description, price, image as image_name 
                              FROM medcine 
                              WHERE companyID = ?";
                    $stmt = mysqli_prepare($conn, $query);
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'i', $company_id);
                        mysqli_stmt_execute($stmt);
                        $result = mysqli_stmt_get_result($stmt);
                        while ($row = mysqli_fetch_assoc($result)) {
                            $products[] = $row;
                        }
                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل الشركة | سوق</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" integrity="sha512-..." crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/admin-sidebar.css">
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

        .company-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            border: 1px solid #e2e8f0;
        }

        .company-card h2 {
            font-size: clamp(1.3rem, 5vw, 1.5rem);
            color: var(--text-color);
            margin-bottom: 1rem;
        }

        .company-card p {
            font-size: clamp(0.9rem, 3vw, 1rem);
            color: #4a5568;
            margin-bottom: 0.5rem;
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
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <h1>تفاصيل الشركة</h1>

            <?php if ($error) { ?>
                <script>
                    showPopup('<?php echo addslashes($error); ?>', true);
                </script>
            <?php } elseif (empty($company)) { ?>
                <p>لا توجد بيانات للشركة</p>
            <?php } else { ?>
                <div class="company-card">
                    <div style="display: flex; align-items: center; gap: 1.5rem; margin-bottom: 1rem;">
                        <?php if ($company['logoName']) { ?>
                            <img src="../storage/img/<?php echo htmlspecialchars($company['logoName']); ?>" alt="شعار الشركة" style="width: 80px; height: 80px; object-fit: contain; border-radius: 8px; border: 1px solid #e2e8f0;">
                        <?php } ?>
                        <h2><?php echo htmlspecialchars($company['name']); ?></h2>
                    </div>
                    <p><strong>المجال:</strong> <?php echo htmlspecialchars($company['field_of_work']); ?></p>
                    <p><strong>الموقع:</strong> <?php echo htmlspecialchars($company['location'] ?: 'غير متوفر'); ?></p>
                    <p><strong>سنة التأسيس:</strong> <?php echo htmlspecialchars($company['year_founded']); ?></p>
                    <p><strong>المؤسس:</strong> <?php echo htmlspecialchars($company['founder']); ?></p>
                </div>

                <h2>المنتجات</h2>
                <?php if (empty($products)) { ?>
                    <p>لا توجد منتجات لعرضها</p>
                <?php } else { ?>
                    <div class="products-grid">
                        <?php foreach ($products as $product) { ?>
                            <div class="product-card">
                                <?php 
                                $image_path = $product['image_name'] ? $upload_dir . htmlspecialchars($product['image_name']) : 'https://via.placeholder.com/150';
                                ?>
                                <img src="<?php echo $image_path; ?>" alt="صورة المنتج">
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                <p><strong>الوصف:</strong> <?php echo htmlspecialchars($product['description'] ?: 'غير متوفر'); ?></p>
                                <p><strong>السعر:</strong> <?php echo number_format($product['price'], 2); ?> جنيه</p>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            <?php } ?>
        </main>
    </div>

    <div class="popup" id="dashboardPopup">
        <i class="fas fa-check-circle"></i>
        <span id="popupMessage"></span>
        <i class="fas fa-times popup-close" onclick="closePopup()"></i>
    </div>

    <script>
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
    </script>
</body>
</html>