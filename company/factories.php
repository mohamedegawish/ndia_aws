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
    $factories = [];
    $error = '';
    $success = '';

    if (!$company_id) {
        header('Location: ../login.php?error=' . urlencode('معرف الشركة غير موجود. يرجى التواصل مع المسؤول'));
        exit;
    }

    // Define upload directory
    $upload_dir = 'uploads/factories/';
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

    // Fetch company name
    $query = "SELECT name FROM companies WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        throw new Exception('فشل إعداد استعلام جلب اسم الشركة');
    }
    mysqli_stmt_bind_param($stmt, 'i', $company_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($result)) {
        $company_name = htmlspecialchars($row['name']);
    } else {
        throw new Exception('تعذر جلب بيانات الشركة');
    }
    mysqli_stmt_close($stmt);

    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'add_factory') {
                $factory_name = trim($_POST['factory_name']);
                $photo_name = null;

                if (empty($factory_name)) {
                    $error = 'اسم المصنع مطلوب';
                } else {
                    // Handle photo upload
                    if (isset($_FILES['factory_photo']) && $_FILES['factory_photo']['error'] === UPLOAD_ERR_OK) {
                        $file = $_FILES['factory_photo'];
                        $allowed_types = ['image/jpeg', 'image/png'];
                        $max_size = 5 * 1024 * 1024; // 5MB

                        if (!in_array($file['type'], $allowed_types)) {
                            $error = 'نوع الملف غير مدعوم. يرجى رفع صورة بصيغة JPG أو PNG';
                        } elseif ($file['size'] > $max_size) {
                            $error = 'حجم الصورة كبير جدًا. الحد الأقصى 5 ميجابايت';
                        } else {
                            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                            $photo_name = 'factory_' . time() . '.' . $ext;
                            $upload_path = $absolute_upload_dir . $photo_name;

                            if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
                                $error = 'فشل رفع الصورة إلى ' . $upload_path;
                            }
                        }
                    }

                    if (!$error) {
                        $query = "INSERT INTO factories (name, company_id, created_at, photo_name) VALUES (?, ?, NOW(), ?)";
                        $stmt = mysqli_prepare($conn, $query);
                        if (!$stmt) {
                            throw new Exception('فشل إعداد استعلام الإضافة: ' . mysqli_error($conn));
                        }
                        mysqli_stmt_bind_param($stmt, 'sis', $factory_name, $company_id, $photo_name);
                        if (mysqli_stmt_execute($stmt)) {
                            $success = 'تم إضافة المصنع بنجاح';
                        } else {
                            $error = 'فشل إضافة المصنع: ' . mysqli_error($conn);
                        }
                        mysqli_stmt_close($stmt);
                    }
                }
            } elseif ($_POST['action'] === 'edit_factory') {
                $factory_id = (int)$_POST['factory_id'];
                $factory_name = trim($_POST['factory_name']);
                $photo_name = null;

                if (empty($factory_name)) {
                    $error = 'اسم المصنع مطلوب';
                } else {
                    // Handle photo upload for edit
                    if (isset($_FILES['factory_photo']) && $_FILES['factory_photo']['error'] === UPLOAD_ERR_OK) {
                        $file = $_FILES['factory_photo'];
                        $allowed_types = ['image/jpeg', 'image/png'];
                        $max_size = 5 * 1024 * 1024; // 5MB

                        if (!in_array($file['type'], $allowed_types)) {
                            $error = 'نوع الملف غير مدعوم. يرجى رفع صورة بصيغة JPG أو PNG';
                        } elseif ($file['size'] > $max_size) {
                            $error = 'حجم الصورة كبير جدًا. الحد الأقصى 5 ميجابايت';
                        } else {
                            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                            $photo_name = 'factory_' . $factory_id . '_' . time() . '.' . $ext;
                            $upload_path = $absolute_upload_dir . $photo_name;

                            if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
                                $error = 'فشل رفع الصورة إلى ' . $upload_path;
                            } else {
                                // Delete old photo if exists
                                $query = "SELECT photo_name FROM factories WHERE id = ? AND company_id = ?";
                                $stmt = mysqli_prepare($conn, $query);
                                mysqli_stmt_bind_param($stmt, 'ii', $factory_id, $company_id);
                                mysqli_stmt_execute($stmt);
                                $result = mysqli_stmt_get_result($stmt);
                                $row = mysqli_fetch_assoc($result);
                                if ($row['photo_name'] && file_exists($absolute_upload_dir . $row['photo_name'])) {
                                    unlink($absolute_upload_dir . $row['photo_name']);
                                }
                                mysqli_stmt_close($stmt);
                            }
                        }
                    }

                    if (!$error) {
                        $query = "UPDATE factories SET name = ?, photo_name = COALESCE(?, photo_name) WHERE id = ? AND company_id = ?";
                        $stmt = mysqli_prepare($conn, $query);
                        if (!$stmt) {
                            throw new Exception('فشل إعداد استعلام التعديل: ' . mysqli_error($conn));
                        }
                        mysqli_stmt_bind_param($stmt, 'ssii', $factory_name, $photo_name, $factory_id, $company_id);
                        if (mysqli_stmt_execute($stmt)) {
                            $success = 'تم تعديل المصنع بنجاح';
                        } else {
                            $error = 'فشل تعديل المصنع: ' . mysqli_error($conn);
                        }
                        mysqli_stmt_close($stmt);
                    }
                }
            } elseif ($_POST['action'] === 'delete_factory') {
                $factory_id = (int)$_POST['factory_id'];

                // Delete photo if exists
                $query = "SELECT photo_name FROM factories WHERE id = ? AND company_id = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'ii', $factory_id, $company_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $row = mysqli_fetch_assoc($result);
                if ($row['photo_name'] && file_exists($absolute_upload_dir . $row['photo_name'])) {
                    unlink($absolute_upload_dir . $row['photo_name']);
                }
                mysqli_stmt_close($stmt);

                $query = "DELETE FROM factories WHERE id = ? AND company_id = ?";
                $stmt = mysqli_prepare($conn, $query);
                if (!$stmt) {
                    throw new Exception('فشل إعداد استعلام الحذف: ' . mysqli_error($conn));
                }
                mysqli_stmt_bind_param($stmt, 'ii', $factory_id, $company_id);
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'تم حذف المصنع بنجاح';
                } else {
                    $error = 'فشل حذف المصنع: ' . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
            }
        }
    }

    // Fetch factories
    $query = "SELECT id, name, created_at, photo_name FROM factories WHERE company_id = ? ORDER BY created_at DESC";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        throw new Exception('فشل إعداد استعلام جلب المصانع: ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, 'i', $company_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        throw new Exception('فشل جلب المصانع: ' . mysqli_error($conn));
    }
    while ($row = mysqli_fetch_assoc($result)) {
        $factories[] = [
            'id' => $row['id'],
            'name' => htmlspecialchars($row['name']),
            'created_at' => $row['created_at'],
            'photo_name' => $row['photo_name']
        ];
    }
    mysqli_stmt_close($stmt);

} catch (Exception $e) {
    $error = 'خطأ: ' . htmlspecialchars($e->getMessage());
    error_log("Factories Error: " . $e->getMessage());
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
    <title>إدارة المصانع | <?php echo $company_name; ?></title>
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

        .sidebar ul li a span {
            transition: var(--transition);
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

        .factories-section {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid #e2e8f0;
        }

        .factories-section h2 {
            font-size: clamp(1.1rem, 4vw, 1.2rem);
            margin-bottom: 1rem;
            text-align: right;
        }

        .add-factory-btn {
            background: var(--primary-color);
            color: #fff;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: clamp(0.9rem, 3vw, 1rem);
            transition: var(--transition);
            margin-bottom: 1rem;
            display: inline-block;
        }

        .add-factory-btn:hover {
            background: #7b5bb8;
        }

        .factories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1rem;
        }

        .factory-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            width: 300px;
            aspect-ratio: 1/1;
            display: flex;
            flex-direction: column;
            transition: var(--transition);
        }

        .factory-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
        }

        .factory-photo-container {
            width: 100%;
            height: 60%;
            background-color: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .factory-photo {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 50%;
            cursor: pointer;
            transition: var(--transition);
        }

        .factory-photo:hover {
            opacity: 0.8;
        }

        .no-photo {
            color: #718096;
            font-size: clamp(0.9rem, 3vw, 1rem);
            text-align: center;
        }

        .factory-info {
            padding: 1rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .factory-info h3 {
            font-size: clamp(1rem, 3.5vw, 1.1rem);
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-color);
            text-align: right;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .factory-info p {
            font-size: clamp(0.85rem, 3vw, 0.95rem);
            color: #718096;
            margin-bottom: 0.75rem;
            text-align: right;
        }

        .factory-actions {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
        }

        .action-btn {
            padding: 0.5rem;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 1.1rem;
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
        }

        .modal-content h3 {
            font-size: clamp(1.2rem, 4vw, 1.4rem);
            margin-bottom: 1rem;
            color: var(--text-color);
        }

        .modal-content form {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .modal-content label {
            font-size: clamp(0.9rem, 3vw, 1rem);
            color: #4a5568;
        }

        .modal-content input[type="text"],
        .modal-content input[type="file"] {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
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

        .photo-preview-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            z-index: 1300;
            justify-content: center;
            align-items: center;
        }

        .photo-preview-content {
            max-width: 90%;
            max-height: 90%;
            border-radius: 8px;
            overflow: hidden;
            position: relative;
        }

        .photo-preview-content img {
            width: 100%;
            height: auto;
            display: block;
        }

        .photo-preview-close {
            position: absolute;
            top: 10px;
            right: 10px;
            color: #fff;
            font-size: 1.5rem;
            cursor: pointer;
            transition: var(--transition);
        }

        .photo-preview-close:hover {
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

            .factories-grid {
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            }

            .factory-card {
                width: 220px;
            }

            .modal-content {
                width: 95%;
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

            .factories-grid {
                grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            }

            .factory-card {
                width: 260px;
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
            <h1>مرحباً، <?php echo $admin_name; ?></h1>

            <?php if ($error) { ?>
                <script>document.addEventListener('DOMContentLoaded', () => showPopup('<?php echo addslashes($error); ?>', true));</script>
            <?php } elseif ($success) { ?>
                <script>document.addEventListener('DOMContentLoaded', () => showPopup('<?php echo addslashes($success); ?>', false));</script>
            <?php } ?>

            <section class="factories-section">
                <h2>إدارة المصانع</h2>
                <button class="add-factory-btn" onclick="showAddFactoryModal()">إضافة مصنع جديد</button>
                <?php if (empty($factories)) { ?>
                    <p>لا توجد مصانع لعرضها</p>
                <?php } else { ?>
                    <div class="factories-grid">
                        <?php foreach ($factories as $factory) { ?>
                            <div class="factory-card">
                                <div class="factory-photo-container">
                                    <?php if ($factory['photo_name']) { ?>
                                        <img src="uploads/factories/<?php echo htmlspecialchars($factory['photo_name']); ?>" alt="صورة المصنع" class="factory-photo" onclick="showPhotoPreview('uploads/factories/<?php echo htmlspecialchars($factory['photo_name']); ?>')">
                                    <?php } else { ?>
                                        <span class="no-photo">بدون صورة</span>
                                    <?php } ?>
                                </div>
                                <div class="factory-info">
                                    <h3><?php echo $factory['name']; ?></h3>
                                    <p><?php echo $factory['created_at']; ?></p>
                                    <div class="factory-actions">
    <a href="factory_products.php?pid=<?php echo $factory['id']; ?>" class="action-btn products-btn" title="إدارة المنتجات">
        <i class="fas fa-box"></i>
    </a>
    <button class="action-btn edit-btn" onclick="showEditFactoryModal(<?php echo $factory['id']; ?>, '<?php echo addslashes($factory['name']); ?>')">
        <i class="fas fa-edit"></i>
    </button>
    <button class="action-btn delete-btn" onclick="showDeleteFactoryModal(<?php echo $factory['id']; ?>, '<?php echo addslashes($factory['name']); ?>')">
        <i class="fas fa-trash"></i>
    </button>
</div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </section>
        </main>
    </div>

    <div class="popup" id="dashboardPopup">
        <i class="fas fa-check-circle"></i>
        <span id="popupMessage"></span>
        <i class="fas fa-times popup-close" onclick="closePopup()"></i>
    </div>

    <div class="modal" id="addFactoryModal">
        <div class="modal-content">
            <h3>إضافة مصنع جديد</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_factory">
                <label>اسم المصنع:</label>
                <input type="text" name="factory_name" required>
                <label>صورة المصنع (اختياري):</label>
                <input type="file" name="factory_photo" accept="image/jpeg,image/png">
                <div class="modal-buttons">
                    <button type="submit" class="confirm-btn">إضافة</button>
                    <button type="button" class="cancel-btn" onclick="closeAddFactoryModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="editFactoryModal">
        <div class="modal-content">
            <h3>تعديل المصنع</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit_factory">
                <input type="hidden" name="factory_id" id="editFactoryId">
                <label>اسم المصنع:</label>
                <input type="text" name="factory_name" id="editFactoryName" required>
                <label>صورة المصنع (اختياري):</label>
                <input type="file" name="factory_photo" accept="image/jpeg,image/png">
                <div class="modal-buttons">
                    <button type="submit" class="confirm-btn">حفظ</button>
                    <button type="button" class="cancel-btn" onclick="closeEditFactoryModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="deleteFactoryModal">
        <div class="modal-content">
            <h3>تأكيد الحذف</h3>
            <p id="deleteFactoryMessage"></p>
            <form method="POST">
                <input type="hidden" name="action" value="delete_factory">
                <input type="hidden" name="factory_id" id="deleteFactoryId">
                <div class="modal-buttons">
                    <button type="submit" class="confirm-btn">تأكيد</button>
                    <button type="button" class="cancel-btn" onclick="closeDeleteFactoryModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <div class="photo-preview-modal" id="photoPreviewModal">
        <div class="photo-preview-content">
            <img id="previewImage" src="" alt="صورة المصنع">
            <i class="fas fa-times photo-preview-close" onclick="closePhotoPreview()"></i>
        </div>
    </div>

    <script>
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

        function showAddFactoryModal() {
            const modal = document.getElementById('addFactoryModal');
            modal.style.display = 'flex';
        }

        function closeAddFactoryModal() {
            const modal = document.getElementById('addFactoryModal');
            modal.style.display = 'none';
        }

        function showEditFactoryModal(id, name) {
            const modal = document.getElementById('editFactoryModal');
            document.getElementById('editFactoryId').value = id;
            document.getElementById('editFactoryName').value = name;
            modal.style.display = 'flex';
        }

        function closeEditFactoryModal() {
            const modal = document.getElementById('editFactoryModal');
            modal.style.display = 'none';
        }

        function showDeleteFactoryModal(id, name) {
            const modal = document.getElementById('deleteFactoryModal');
            const message = document.getElementById('deleteFactoryMessage');
            document.getElementById('deleteFactoryId').value = id;
            message.textContent = `هل أنت متأكد من حذف المصنع "${name}"؟`;
            modal.style.display = 'flex';
        }

        function closeDeleteFactoryModal() {
            const modal = document.getElementById('deleteFactoryModal');
            modal.style.display = 'none';
        }

        function showPhotoPreview(src) {
            const modal = document.getElementById('photoPreviewModal');
            const img = document.getElementById('previewImage');
            img.src = src;
            modal.style.display = 'flex';
        }

        function closePhotoPreview() {
            const modal = document.getElementById('photoPreviewModal');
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