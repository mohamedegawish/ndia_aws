<?php
require_once '../conn.php';
$category_name = $_POST['category_name'];
$attributes = isset($_POST['attributes']) ? array_filter($_POST['attributes']) : [];

$conn->begin_transaction();
try {
    // Insert category
    $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
    $stmt->bind_param("s", $category_name);
    $stmt->execute();
    $category_id = $conn->insert_id;
    
    // Insert attributes
    if (!empty($attributes)) {
        $stmt = $conn->prepare("INSERT INTO category_attributes (category_id, name) VALUES (?, ?)");
        foreach ($attributes as $attribute) {
            $stmt->bind_param("is", $category_id, $attribute);
            $stmt->execute();
        }
    }
    
    $conn->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>