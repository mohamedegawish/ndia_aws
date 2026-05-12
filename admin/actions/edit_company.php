<?php
include '../../conn.php';

$response = ["success" => false, "message" => ""];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $field_of_work = $_POST['field_of_work'];
    $description = $_POST['description'];
    $year_founded = $_POST['year_founded'];
    $founder = $_POST['founder'];
    $website = $_POST['website'];
    $facebook_page = $_POST['facebook_page'];
    $location = $_POST['location'];
    $category_id = $_POST['category_id'];

    $logoName = null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $logoTmpPath = $_FILES['logo']['tmp_name'];
        $logoName = basename($_FILES['logo']['name']);
        $uploadDir = '../../storage/img/';
        $uploadFilePath = $uploadDir . $logoName;

        if (!move_uploaded_file($logoTmpPath, $uploadFilePath)) {
            $response['message'] = 'Failed to upload logo.';
            echo json_encode($response);
            exit;
        }
    }

    $updateQuery = "UPDATE companies SET name = ?, field_of_work = ?, description = ?, year_founded = ?, founder = ?, website = ?, facebook_page = ?, location = ?, category_id = ?";

    if ($logoName) {
        $updateQuery .= ", logoName = ?";
    }

    $updateQuery .= " WHERE id = ?";

    $stmt = mysqli_prepare($conn, $updateQuery);

    if ($logoName) {
        mysqli_stmt_bind_param($stmt, 'sssssssssii', $name, $field_of_work, $description, $year_founded, $founder, $website, $facebook_page, $location, $category_id, $logoName, $id);
    } else {
        mysqli_stmt_bind_param($stmt, 'ssssssssii', $name, $field_of_work, $description, $year_founded, $founder, $website, $facebook_page, $location, $category_id, $id);
    }

    try {
        if (mysqli_stmt_execute($stmt)) {
            $response['success'] = true;
            $response['message'] = 'Company details updated successfully.';
        } else {
            $response['message'] = 'Failed to update company details: ' . mysqli_stmt_error($stmt);
        }
    } catch (mysqli_sql_exception $e) {
        $error_message = $e->getMessage();
        if (strpos($error_message, 'Duplicate entry') !== false) {
            if (strpos($error_message, 'website') !== false) {
                $response['message'] = 'خطأ: الموقع الإلكتروني موجود بالفعل لشركة أخرى';
            } elseif (strpos($error_message, 'facebook_page') !== false) {
                $response['message'] = 'خطأ: صفحة الفيسبوك موجودة بالفعل لشركة أخرى';
            } else {
                $response['message'] = 'خطأ: هذه البيانات موجودة مسبقاً';
            }
        } else {
            $response['message'] = 'حدث خطأ في قاعدة البيانات: ' . $error_message;
        }
    }

    mysqli_stmt_close($stmt);
} else {
    $response['message'] = 'Invalid request method.';
}

mysqli_close($conn);
echo json_encode($response);
?>