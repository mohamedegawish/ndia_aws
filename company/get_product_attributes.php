<?php
header('Content-Type: application/json');
include '../conn.php';

$product_id = filter_input(INPUT_GET, 'product_id', FILTER_SANITIZE_NUMBER_INT);

$query = "SELECT attribute_id, value FROM product_attributes WHERE product_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$attributes = [];
while ($row = mysqli_fetch_assoc($result)) {
    $attributes[] = $row;
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

echo json_encode($attributes);
?>