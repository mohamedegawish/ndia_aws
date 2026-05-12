<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'company') {
    die('Unauthorized');
}

require_once '../conn.php';

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$company_id = $_SESSION['company_id'];

if ($order_id <= 0) {
    die('Invalid Order ID');
}

// Fetch order items belonging to this company
$query = "
    SELECT 
        p.name as product_name,
        oi.quantity,
        oi.price_at_order,
        (oi.quantity * oi.price_at_order) as subtotal
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ? AND p.company_id = ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $order_id, $company_id);
$stmt->execute();
$items_res = $stmt->get_result();

echo "<h3>تفاصيل الطلب #$order_id</h3>";
echo "<table style='width:100%; border-collapse: collapse; text-align:right;'>";
echo "<thead><tr style='background:#f7fafc;'>";
echo "<th style='padding:10px; border-bottom:1px solid #ddd;'>المنتج</th>";
echo "<th style='padding:10px; border-bottom:1px solid #ddd;'>الكمية</th>";
echo "<th style='padding:10px; border-bottom:1px solid #ddd;'>السعر</th>";
echo "<th style='padding:10px; border-bottom:1px solid #ddd;'>الإجمالي</th>";
echo "</tr></thead><tbody>";

$total = 0;
while ($item = $items_res->fetch_assoc()) {
    echo "<tr>";
    echo "<td style='padding:10px; border-bottom:1px solid #eee;'>" . htmlspecialchars($item['product_name']) . "</td>";
    echo "<td style='padding:10px; border-bottom:1px solid #eee;'>" . $item['quantity'] . "</td>";
    echo "<td style='padding:10px; border-bottom:1px solid #eee;'>" . number_format($item['price_at_order'], 2) . " ج.م</td>";
    echo "<td style='padding:10px; border-bottom:1px solid #eee;'>" . number_format($item['subtotal'], 2) . " ج.م</td>";
    echo "</tr>";
    $total += $item['subtotal'];
}

echo "</tbody><tfoot>";
echo "<tr style='font-weight:bold; background:#f7fafc;'>";
echo "<td colspan='3' style='padding:10px;'>الإجمالي النهائي للشركة</td>";
echo "<td style='padding:10px;'>" . number_format($total, 2) . " ج.م</td>";
echo "</tr></tfoot></table>";

$stmt->close();
?>
