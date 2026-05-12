<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الشركات</title>
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/admin-sidebar.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" integrity="sha512-..." crossorigin="anonymous" referrerpolicy="no-referrer" />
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
            --gradient-bg: linear-gradient(135deg, #f5f7fa 0%, #e4e7eb 100%);
        }

        *,
        *::before,
        *::after {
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

        .add-company-btn,
        .add-company-admin-btn {
            background-color: var(--primary-color);
            color: #fff;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: clamp(0.9rem, 3vw, 1rem);
            margin-bottom: 1rem;
            margin-left: 0.5rem;
            transition: var(--transition);
            box-shadow: var(--shadow);
        }

        .add-company-btn:hover,
        .add-company-admin-btn:hover {
            background-color: #7b5bb8;
            transform: translateY(-2px);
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
            padding: clamp(1.5rem, 4vw, 2rem);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            text-align: right;
            max-width: 600px;
            width: 90%;
            position: relative;
            border: 1px solid #e2e8f0;
        }

        .modal-content h3 {
            font-size: clamp(1.4rem, 4vw, 1.6rem);
            margin-bottom: 1.5rem;
            color: var(--text-color);
        }

        .modal-content form label {
            display: block;
            font-size: clamp(0.9rem, 3vw, 1rem);
            margin-bottom: 0.5rem;
            color: var(--text-color);
            font-weight: 500;
        }

        .modal-content form input,
        .modal-content form select,
        .modal-content form textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: clamp(0.9rem, 3vw, 1rem);
            margin-bottom: 1.2rem;
            background-color: #f9fafb;
            transition: border-color 0.2s;
        }

        .modal-content form input:focus,
        .modal-content form select:focus,
        .modal-content form textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(86, 58, 156, 0.1);
        }

        .modal-content form textarea {
            resize: vertical;
            min-height: 120px;
        }

        .modal-buttons {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
        }

        .modal-buttons button {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-size: clamp(0.9rem, 3vw, 1rem);
            cursor: pointer;
            transition: var(--transition);
            flex: 1;
        }

        .modal-buttons .confirm-btn {
            background: var(--primary-color);
            color: #fff;
            border: none;
        }

        .modal-buttons .confirm-btn:hover {
            background: #7b5bb8;
            transform: translateY(-2px);
        }

        .modal-buttons .cancel-btn {
            background: #e2e8f0;
            color: var(--text-color);
            border: none;
        }

        .modal-buttons .cancel-btn:hover {
            background: #cbd5e0;
            transform: translateY(-2px);
        }

        .view-companies {
            margin-top: 2rem;
            padding: 1.5rem;
            background: var(--gradient-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
        }

        .view-companies h2 {
            font-size: clamp(1.6rem, 5vw, 1.8rem);
            margin-bottom: 1.5rem;
            color: var(--primary-color);
            font-weight: 600;
        }

        .companies-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .company-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        .company-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .company-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            opacity: 0.8;
        }

        .company-logo {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 50%;
            margin-bottom: 1rem;
            border: 3px solid #e2e8f0;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .company-info {
            display: flex;
            flex-direction: column;
            text-align: right;
        }

        .company-info h3 {
            font-size: clamp(1.2rem, 4vw, 1.4rem);
            color: var(--text-color);
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .company-info p {
            font-size: clamp(0.85rem, 3vw, 0.95rem);
            color: #4a5568;
            margin-bottom: 1rem;
            line-height: 1.6;
        }

        .company-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            justify-content: flex-end;
        }

        .view-details-btn,
        .edit-details-btn,
        .add-admin-btn,
        .delete-button {
            padding: 0.5rem 1.25rem;
            border-radius: 6px;
            font-size: clamp(0.85rem, 3vw, 0.9rem);
            cursor: pointer;
            transition: var(--transition);
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .view-details-btn {
            background-color: var(--primary-color);
            color: #fff;
        }

        .view-details-btn:hover {
            background-color: #7b5bb8;
            transform: translateY(-2px);
        }

        .edit-details-btn {
            background-color: var(--secondary-color);
            color: #fff;
        }

        .edit-details-btn:hover {
            background-color: #218838;
            transform: translateY(-2px);
        }

        .add-admin-btn {
            background-color: #6b7280;
            color: #fff;
        }

        .add-admin-btn:hover {
            background-color: #4b5563;
            transform: translateY(-2px);
        }

        .delete-button {
            background-color: #dc3545;
            color: #fff;
        }

        .delete-button:hover {
            background-color: #c82333;
            transform: translateY(-2px);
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

            .toggle-sidebar {
                display: flex;
            }

            .modal-content {
                width: 95%;
            }

            .companies-list {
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

            .sidebar.collapsed {
                width: 70px;
            }

            .sidebar.collapsed .sidebar-header h2,
            .sidebar.collapsed ul li a span {
                display: none;
            }

            .main-content {
                margin-right: var(--sidebar-width);
            }

            .sidebar.collapsed~.main-content {
                margin-right: 70px;
            }

            .toggle-sidebar {
                display: none;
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

            .sidebar.collapsed {
                width: 70px;
            }

            .sidebar.collapsed~.main-content {
                margin-right: 70px;
            }

            .sidebar.collapsed .sidebar-header h2,
            .sidebar.collapsed ul li a span {
                display: none;
            }

            .toggle-sidebar {
                display: none;
            }
        }

        .close-modal {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 1.5rem;
            font-weight: bold;
            color: #4a5568;
            cursor: pointer;
            transition: var(--transition);
        }

        .close-modal:hover {
            color: var(--primary-color);
        }
    </style>
</head>

<body>
    <?php
    include_once '../conn.php';
    function truncateDescription($description, $wordLimit = 20) {
        $words = explode(' ', $description);
        if (count($words) > $wordLimit) {
            $truncated = implode(' ', array_slice($words, 0, $wordLimit));
            return $truncated . '...';
        }
        return $description;
    }

    // Handle company admin addition
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_company_admin'])) {
        include_once '../conn.php';
        $response = ['success' => false, 'message' => ''];

        $company_id = filter_input(INPUT_POST, 'company_id', FILTER_VALIDATE_INT);
        $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
        $title = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_STRING);
        $phone_number = filter_input(INPUT_POST, 'phone_number', FILTER_SANITIZE_STRING);
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'];

        // Validation
        if (!$company_id || !$name || !$title || !$phone_number || !$email || !$password) {
            $response['message'] = 'جميع الحقول مطلوبة';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $response['message'] = 'البريد الإلكتروني غير صالح';
        } elseif (strlen($password) < 8) {
            $response['message'] = 'كلمة المرور يجب أن تكون 8 أحرف على الأقل';
        } elseif (!preg_match('/^[0-9]{10,15}$/', $phone_number)) {
            $response['message'] = 'رقم الهاتف غير صالح';
        } else {
            // Check if company exists
            $company_check = mysqli_query($conn, "SELECT id FROM companies WHERE id = $company_id");
            if (mysqli_num_rows($company_check) === 0) {
                $response['message'] = 'الشركة غير موجودة';
            } else {
                // Check if email already exists
                $email_check = mysqli_query($conn, "SELECT id FROM company_admins WHERE email = '$email'");
                if (mysqli_num_rows($email_check) > 0) {
                    $response['message'] = 'البريد الإلكتروني مستخدم بالفعل';
                } else {
                    // Insert admin
                    $query = "INSERT INTO company_admins (company_id, name, title, phone_number, email, password) 
                              VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt = mysqli_prepare($conn, $query);
                    mysqli_stmt_bind_param($stmt, 'isssss', $company_id, $name, $title, $phone_number, $email, $password);

                    if (mysqli_stmt_execute($stmt)) {
                        $response['success'] = true;
                        $response['message'] = 'تمت إضافة مسؤول الشركة بنجاح';
                    } else {
                        $response['message'] = 'حدث خطأ أثناء إضافة مسؤول الشركة';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }
        // mysqli_close($conn);
    }
    ?>

    <div class="container">
        <?php include '../includes/sidebar.php'; ?>

        <main class="main-content">
            <h1>إدارة الشركات</h1>
            <div style="display: flex; gap: 1rem;">
                <button class="add-company-btn" onclick="showAddCompanyModal()">إضافة شركة جديدة</button>
                <button class="add-company-admin-btn" onclick="showAddCompanyAdminModal()">إضافة مسؤول شركة</button>
            </div>

            <section class="view-companies">
                <h2>الشركات</h2>
                <div class="companies-list">
                    <?php
                    include_once '../conn.php';
                    $getCompanies = "SELECT * FROM companies";
                    $result = mysqli_query($conn, $getCompanies);
                    if (mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                            $logo = $row['logoName'] ? $row['logoName'] : '../storage/img/default_logo.png';
                            $description = truncateDescription($row['description']);
                            echo '
                            <div class="company-card">
                                <img src="../storage/img/' . htmlspecialchars($logo) . '" alt="Logo of ' . htmlspecialchars($row['name']) . '" class="company-logo">
                                <div class="company-info">
                                    <h3>' . htmlspecialchars($row['name']) . '</h3>
                                    <p>' . htmlspecialchars($description) . ' <span class="more-text" style="display:none;">' . htmlspecialchars($row['description']) . '</span> <a href="#" class="view-more" onclick="toggleMoreText(this)">عرض المزيد</a></p>
                                    <div class="company-actions">
                                        <button class="view-details-btn" onclick="viewCompanyDetails(' . $row['id'] . ')"><i class="fas fa-eye"></i> عرض التفاصيل</button>
                                        <button class="edit-details-btn" onclick="showEditCompanyModal(' . htmlspecialchars(json_encode($row)) . ')"><i class="fas fa-edit"></i> تعديل</button>
                                        <button class="add-admin-btn" onclick="showAddCompanyAdminModal(' . $row['id'] . ')"><i class="fas fa-user-plus"></i> إضافة مسؤول</button>
                                        <button type="button" class="delete-button" onclick="confirmDeleteCompany(' . $row['id'] . ')"><i class="fas fa-trash"></i> حذف الشركة</button>
                                    </div>
                                </div>
                            </div>';
                        }
                    } else {
                        echo '<p style="text-align: center; color: #4a5568;">لا توجد شركات لعرضها.</p>';
                    }
                    mysqli_free_result($result);
                    // mysqli_close($conn);
                    ?>
                </div>
            </section>
        </main>
    </div>

    <div class="popup" id="dashboardPopup">
        <i class="fas fa-check-circle"></i>
        <span id="popupMessage"></span>
        <i class="fas fa-times popup-close" onclick="closePopup()"></i>
    </div>

    <div class="modal" id="confirmModal">
        <div class="modal-content">
            <h3>تأكيد الإجراء</h3>
            <p id="modalMessage"></p>
            <ul id="modalItems"></ul>
            <div class="modal-buttons">
                <button class="confirm-btn" onclick="confirmAction()">تأكيد</button>
                <button class="cancel-btn" onclick="closeConfirmModal()">إلغاء</button>
            </div>
        </div>
    </div>

    <div class="modal" id="addCompanyModal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeAddCompanyModal()">×</span>
            <h3>إضافة شركة جديدة</h3>
            <form id="addCompanyForm">
                <label for="companyName">اسم الشركة:</label>
                <input type="text" id="companyName" name="name" required>

                <label for="fieldOfWork">مجال العمل:</label>
                <input type="text" id="fieldOfWork" name="field_of_work" required>
                
                <label for="categorySelect">الفئة:</label>
                <select id="categorySelect" name="category_id" required>
                    <option value="">اختر الفئة</option>
                    <?php
                    include_once '../conn.php';
                    $categories = mysqli_query($conn, "SELECT id, name FROM categories");
                    while ($category = mysqli_fetch_assoc($categories)) {
                        echo '<option value="' . $category['id'] . '">' . htmlspecialchars($category['name']) . '</option>';
                    }  
                    ?>
                </select>

                <label for="description">الوصف:</label>
                <textarea id="description" name="description" required></textarea>

                <label for="yearFounded">سنة التأسيس:</label>
                <input type="number" id="yearFounded" name="year_founded" required>

                <label for="founder">المؤسس:</label>
                <input type="text" id="founder" name="founder" required>

                <label for="website">الموقع الإلكتروني:</label>
                <input type="url" id="website" name="website">

                <label for="facebookPage">صفحة الفيسبوك:</label>
                <input type="url" id="facebookPage" name="facebook_page">

                <label for="location">الموقع:</label>
                <textarea id="location" name="location" required></textarea>

                <label for="companyLogo">شعار الشركة:</label>
                <input type="file" id="companyLogo" name="logo" accept="image/*" required>

                <div class="modal-buttons">
                    <button type="submit" class="confirm-btn">إضافة</button>
                    <button type="button" class="cancel-btn" onclick="closeAddCompanyModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="editCompanyModal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeEditCompanyModal()">×</span>
            <h3>تعديل تفاصيل الشركة</h3>
            <form id="editCompanyForm">
                <input type="hidden" id="editCompanyId" name="id">

                <label for="editCompanyName">اسم الشركة:</label>
                <input type="text" id="editCompanyName" name="name" required>

                <label for="editFieldOfWork">مجال العمل:</label>
                <input type="text" id="editFieldOfWork" name="field_of_work" required>
                
                <label for="editCategorySelect">الفئة:</label>
                <select id="editCategorySelect" name="category_id" required>
                    <option value="">اختر الفئة</option>
                    <?php
                    include_once '../conn.php';
                    $categories = mysqli_query($conn, "SELECT id, name FROM categories");
                    while ($category = mysqli_fetch_assoc($categories)) {
                        echo '<option value="' . $category['id'] . '">' . htmlspecialchars($category['name']) . '</option>';
                    }  
                    ?>
                </select>
                <label for="editDescription">الوصف:</label>
                <textarea id="editDescription" name="description" required></textarea>

                <label for="editYearFounded">سنة التأسيس:</label>
                <input type="number" id="editYearFounded" name="year_founded" required>

                <label for="editFounder">المؤسس:</label>
                <input type="text" id="editFounder" name="founder" required>

                <label for="editWebsite">الموقع الإلكتروني:</label>
                <input type="url" id="editWebsite" name="website">

                <label for="editFacebookPage">صفحة الفيسبوك:</label>
                <input type="url" id="editFacebookPage" name="facebook_page">

                <label for="editLocation">الموقع:</label>
                <textarea id="editLocation" name="location" required></textarea>

                <label for="editCompanyLogo">شعار الشركة:</label>
                <input type="file" id="editCompanyLogo" name="logo" accept="image/*">
                
                <div class="modal-buttons">
                    <button type="submit" class="confirm-btn">حفظ التعديلات</button>
                    <button type="button" class="cancel-btn" onclick="closeEditCompanyModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="addCompanyAdminModal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeAddCompanyAdminModal()">×</span>
            <h3>إضافة مسؤول شركة</h3>
            <form id="addCompanyAdminForm" method="POST">
                <input type="hidden" name="add_company_admin" value="1">
                <label for="adminCompanyId">الشركة:</label>
                <select id="adminCompanyId" name="company_id" required>
                    <option value="">اختر الشركة</option>
                    <?php
                    include_once '../conn.php';
                    $companies = mysqli_query($conn, "SELECT id, name FROM companies");
                    while ($company = mysqli_fetch_assoc($companies)) {
                        echo '<option value="' . $company['id'] . '">' . htmlspecialchars($company['name']) . '</option>';
                    }
                    mysqli_free_result($companies);
                    // mysqli_close($conn);
                    ?>
                </select>

                <label for="adminName">الاسم:</label>
                <input type="text" id="adminName" name="name" required>

                <label for="adminTitle">اللقب:</label>
                <input type="text" id="adminTitle" name="title" required>

                <label for="adminPhoneNumber">رقم الهاتف:</label>
                <input type="tel" id="adminPhoneNumber" name="phone_number" pattern="[0-9]{10,15}" required>

                <label for="adminEmail">البريد الإلكتروني:</label>
                <input type="email" id="adminEmail" name="email" required>

                <label for="adminPassword">كلمة المرور:</label>
                <input type="password" id="adminPassword" name="password" minlength="8" required>

                <div class="modal-buttons">
                    <button type="submit" class="confirm-btn">إضافة</button>
                    <button type="button" class="cancel-btn" onclick="closeAddCompanyAdminModal()">إلغاء</button>
                </div>
            </form>
        </div>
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

        function confirmDeleteCompany(companyId) {
            showConfirmModal('هل أنت متأكد من رغبتك في حذف هذه الشركة؟ سيتم حذف جميع المسؤولين والبيانات المرتبطة بها.', [], function() {
                fetch(`delete_company.php?id=${companyId}`, {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showPopup('تم حذف الشركة بنجاح');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showPopup(data.message || 'حدث خطأ أثناء حذف الشركة', true);
                    }
                })
                .catch(error => {
                    showPopup('حدث خطأ أثناء الاتصال بالسيرفر', true);
                });
            });
        }

        function showConfirmModal(message, items = [], confirmCallback) {
            const modal = document.getElementById('confirmModal');
            const modalMessage = document.getElementById('modalMessage');
            const modalItems = document.getElementById('modalItems');
            modalMessage.textContent = message;
            modalItems.innerHTML = '';
            items.forEach(item => {
                const li = document.createElement('li');
                li.textContent = item;
                modalItems.appendChild(li);
            });
            modal.style.display = 'flex';
            
            // تخزين دالة التأكيد ليتم استدعاؤها لاحقاً
            window.currentConfirmCallback = confirmCallback;
        }

        function closeConfirmModal() {
            const modal = document.getElementById('confirmModal');
            modal.style.display = 'none';
        }

        function confirmAction() {
            if (window.currentConfirmCallback) {
                window.currentConfirmCallback();
            }
            closeConfirmModal();
        }

        function showAddCompanyModal() {
            const modal = document.getElementById('addCompanyModal');
            modal.style.display = 'flex';
        }

        function closeAddCompanyModal() {
            const modal = document.getElementById('addCompanyModal');
            modal.style.display = 'none';
        }

        function viewCompanyDetails(companyId) {
            window.location.href = `company_details.php?id=${companyId}`;
        }

        function showEditCompanyModal(company) {
            const modal = document.getElementById('editCompanyModal');
            document.getElementById('editCompanyId').value = company.id;
            document.getElementById('editCompanyName').value = company.name;
            document.getElementById('editFieldOfWork').value = company.field_of_work;
            document.getElementById('editDescription').value = company.description;
            document.getElementById('editYearFounded').value = company.year_founded;
            document.getElementById('editFounder').value = company.founder;
            document.getElementById('editWebsite').value = company.website;
            document.getElementById('editFacebookPage').value = company.facebook_page;
            document.getElementById('editLocation').value = company.location;
            document.getElementById('editCategorySelect').value = company.category_id;
            modal.style.display = 'flex';
        }

        function closeEditCompanyModal() {
            const modal = document.getElementById('editCompanyModal');
            modal.style.display = 'none';
        }

        function toggleMoreText(link) {
            const moreText = link.previousElementSibling;
            if (moreText.style.display === 'none') {
                moreText.style.display = 'inline';
                link.textContent = 'عرض أقل';
            } else {
                moreText.style.display = 'none';
                link.textContent = 'عرض المزيد';
            }
        }

        function showAddCompanyAdminModal(companyId = null) {
            const modal = document.getElementById('addCompanyAdminModal');
            const companySelect = document.getElementById('adminCompanyId');
            if (companyId) {
                companySelect.value = companyId;
            } else {
                companySelect.value = '';
            }
            modal.style.display = 'flex';
        }

        function closeAddCompanyAdminModal() {
            const modal = document.getElementById('addCompanyAdminModal');
            modal.style.display = 'none';
        }

        document.getElementById('addCompanyForm').addEventListener('submit', function(event) {
            event.preventDefault();
            const formData = new FormData(this);
            fetch('actions/add_company.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showPopup(data.message || 'تمت إضافة الشركة بنجاح');
                        closeAddCompanyModal();
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showPopup(data.message || 'حدث خطأ أثناء إضافة الشركة', true);
                    }
                })
                .catch(error => {
                    showPopup('حدث خطأ أثناء إضافة الشركة', true);
                });
        });

        document.getElementById('editCompanyForm').addEventListener('submit', function(event) {
            event.preventDefault();
            const formData = new FormData(this);
            fetch('actions/edit_company.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showPopup(data.message || 'تم تعديل الشركة بنجاح');
                    closeEditCompanyModal();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showPopup(data.message || 'حدث خطأ أثناء تعديل الشركة', true);
                }
            })
            .catch(error => {
                showPopup('حدث خطأ أثناء تعديل الشركة', true);
            });
        });

        <?php
        if (isset($response)) {
            echo "window.addEventListener('load', function() {";
            echo "showPopup('" . addslashes($response['message']) . "', " . ($response['success'] ? 'false' : 'true') . ");";
            if ($response['success']) {
                echo "setTimeout(() => location.reload(), 2000);";
            }
            echo "});";
        }
        ?>
        <?php
        if (isset($conn)) {
            mysqli_close($conn);
        }
        ?>
    </script>
</body>

</html>