<?php
include '../conn.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['id'])) {
    $company_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if (!$company_id) {
        $response['message'] = 'معرف الشركة غير صالح';
        echo json_encode($response);
        exit;
    }

    // Check if company exists
    $check_query = "SELECT id FROM companies WHERE id = ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, 'i', $company_id);
    mysqli_stmt_execute($check_stmt);
    $result = mysqli_stmt_get_result($check_stmt);
    if (mysqli_num_rows($result) === 0) {
        $response['message'] = 'الشركة غير موجودة';
        echo json_encode($response);
        exit;
    }
    mysqli_stmt_close($check_stmt);

    // Delete related company admins (optional, depending on requirements)
    $delete_admins_query = "DELETE FROM company_admins WHERE company_id = ?";
    $delete_admins_stmt = mysqli_prepare($conn, $delete_admins_query);
    mysqli_stmt_bind_param($delete_admins_stmt, 'i', $company_id);
    mysqli_stmt_execute($delete_admins_stmt);
    mysqli_stmt_close($delete_admins_stmt);

    // Delete company
    $delete_query = "DELETE FROM companies WHERE id = ?";
    $delete_stmt = mysqli_prepare($conn, $delete_query);
    mysqli_stmt_bind_param($delete_stmt, 'i', $company_id);
    if (mysqli_stmt_execute($delete_stmt)) {
        $response['success'] = true;
        $response['message'] = 'تم حذف الشركة بنجاح';
    } else {
        $response['message'] = 'حدث خطأ أثناء حذف الشركة: ' . mysqli_error($conn);
        error_log('Delete company error: ' . mysqli_error($conn));
    }
    mysqli_stmt_close($delete_stmt);
} else {
    $response['message'] = 'طلب غير صالح';
}

echo json_encode($response);
mysqli_close($conn);
exit;
?>