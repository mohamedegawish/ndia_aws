<?php
header('Content-Type: application/json');
include '../conn.php';

session_start();
$company_id = $_SESSION['company_id'] ?? null;

// Fetch company's category_id
$category_id = null;
if ($company_id) {
    $query = "SELECT category_id FROM companies WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $company_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($result)) {
            $category_id = $row['category_id'];
        }
        mysqli_stmt_close($stmt);
    }
}

$subcategories = [];
if ($category_id) {
    $query = "SELECT id, name FROM subcategories WHERE category_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $category_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $subcategories[] = $row;
    }
    mysqli_stmt_close($stmt);
}

mysqli_close($conn);
echo json_encode($subcategories);
?>