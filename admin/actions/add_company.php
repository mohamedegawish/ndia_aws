<?php
header('Content-Type: application/json');
include '../../conn.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = !empty($_POST['name']) ? $_POST['name'] : null;
    $field_of_work = !empty($_POST['field_of_work']) ? $_POST['field_of_work'] : null;
    $description = !empty($_POST['description']) ? $_POST['description'] : null;
    $year_founded = !empty($_POST['year_founded']) ? $_POST['year_founded'] : null;
    $founder = !empty($_POST['founder']) ? $_POST['founder'] : null;
    $website = !empty($_POST['website']) ? $_POST['website'] : null;
    $facebook_page = !empty($_POST['facebook_page']) ? $_POST['facebook_page'] : null;
    $location = !empty($_POST['location']) ? $_POST['location'] : null;
    $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
    $logoPath = null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../../storage/img/';
        $logoName = basename($_FILES['logo']['name']);
        $uploadFile = $uploadDir . $logoName;

        if (move_uploaded_file($_FILES['logo']['tmp_name'], $uploadFile)) {
            $logoPath = $logoName;
        } else {
            echo json_encode(['success' => false, 'message' => 'فشل في رفع الشعار']);
            exit;
        }
    }

    $sql = "INSERT INTO companies (name, field_of_work, description, year_founded, founder, website, facebook_page, location, logoName, category_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'حدث خطأ في تحضير الاستعلام: ' . mysqli_error($conn)]);
        exit;
    }
    
    // تأكد من أن category_id ليس فارغاً
    $category_id = intval($category_id);
    
    mysqli_stmt_bind_param($stmt, 'sssssssssi', $name, $field_of_work, $description, $year_founded, $founder, $website, $facebook_page, $location, $logoPath, $category_id);

    try {
        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => 'تمت إضافة الشركة بنجاح']);
        } else {
            echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء إضافة الشركة: ' . mysqli_stmt_error($stmt)]);
        }
    } catch (mysqli_sql_exception $e) {
        $error_message = $e->getMessage();
        if (strpos($error_message, 'Duplicate entry') !== false) {
            if (strpos($error_message, 'website') !== false) {
                echo json_encode(['success' => false, 'message' => 'خطأ: الموقع الإلكتروني موجود بالفعل لشركة أخرى']);
            } elseif (strpos($error_message, 'facebook_page') !== false) {
                echo json_encode(['success' => false, 'message' => 'خطأ: صفحة الفيسبوك موجودة بالفعل لشركة أخرى']);
            } else {
                echo json_encode(['success' => false, 'message' => 'خطأ: هذه البيانات موجودة مسبقاً']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'حدث خطأ في قاعدة البيانات: ' . $error_message]);
        }
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
} else {
    echo json_encode(['success' => false, 'message' => 'طلب غير صالح']);
}
?>