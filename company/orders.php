<?php
session_start();

// Redirect to login if not authenticated or not a company role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'company') {
    header('Location: ../login.php?error=' . urlencode('يرجى تسجيل الدخول أولاً'));
    exit;
}

require_once '../conn.php';

$company_id = $_SESSION['company_id'];
$admin_name = htmlspecialchars($_SESSION['name'] ?? 'مستخدم الشركة');
$company_name = '';

// Fetch company name
$stmt = $conn->prepare("SELECT name FROM companies WHERE id = ?");
$stmt->bind_param("i", $company_id);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $company_name = htmlspecialchars($row['name']);
}
$stmt->close();

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];
    
    // Simple validation
    $valid_statuses = ['pending', 'processing', 'assigned', 'on_the_way', 'delivered', 'failed', 'cancelled'];
    if (in_array($new_status, $valid_statuses)) {
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->bind_param("si", $new_status, $order_id);
        if ($stmt->execute()) {
            $success_msg = "تم تحديث حالة الطلب بنجاح.";
        } else {
            $error_msg = "فشل تحديث الحالة.";
        }
        $stmt->close();
    }
}

// Fetch Orders for this company
// We only want orders that have items from this company
$query = "
    SELECT 
        o.order_id, 
        o.order_date, 
        o.status, 
        o.tracking_code,
        u.name as customer_name,
        SUM(oi.quantity * oi.price_at_order) as company_subtotal,
        COUNT(oi.item_id) as items_count
    FROM orders o
    JOIN users u ON o.customer_id = u.id
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    WHERE p.company_id = ?
    GROUP BY o.order_id
    ORDER BY o.order_date DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $company_id);
$stmt->execute();
$orders_res = $stmt->get_result();
$orders = [];
while ($row = $orders_res->fetch_assoc()) {
    $orders[] = $row;
}
$stmt->close();

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الطلبات | <?php echo $company_name; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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

        /* ── Sidebar Styles ── */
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

        /* ── Main Content ── */
        .main-content {
            flex: 1;
            padding: clamp(1rem, 5vw, 2rem);
            background-color: #f8fafc;
            transition: var(--transition);
            width: 100%;
            margin-right: 0;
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

        @media (max-width: 768px) {
            .main-content {
                padding-top: 4rem;
            }
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: clamp(1.5rem, 6vw, 1.8rem);
            font-weight: 600;
            margin: 0;
        }

        .table-container {
            background: #fff;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow-x: auto;
            border: 1px solid #e2e8f0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: right;
            min-width: 800px;
        }

        th, td {
            padding: 1rem;
            border-bottom: 1px solid #edf2f7;
        }

        th {
            background: #f7fafc;
            color: #4a5568;
            font-weight: 600;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-block;
        }

        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-delivered { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .status-assigned { background: #e2e8f0; color: #4a5568; }
        .status-on_the_way { background: #d1ecf1; color: #0c5460; }

        .btn-action {
            padding: 0.5rem;
            border: none;
            background: none;
            cursor: pointer;
            color: var(--primary-color);
            transition: var(--transition);
            font-size: 1.1rem;
        }

        .btn-action:hover { color: #7b5bb8; }

        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background: #fff;
            padding: 2rem;
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            text-align: right;
        }
        .close-modal {
            position: absolute;
            top: 1rem;
            left: 1rem;
            cursor: pointer;
            font-size: 1.5rem;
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
            <div class="page-header">
                <h1>إدارة الطلبات</h1>
                <div class="user-info">مرحباً، <?php echo $admin_name; ?></div>
            </div>

            <?php if (isset($success_msg)): ?>
                <div class="alert alert-success"><?php echo $success_msg; ?></div>
            <?php endif; ?>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>رقم الطلب</th>
                            <th>التاريخ</th>
                            <th>العميل</th>
                            <th>عدد المنتجات</th>
                            <th>الإجمالي الخاص بك</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?php echo $order['order_id']; ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($order['order_date'])); ?></td>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td><?php echo $order['items_count']; ?></td>
                            <td><?php echo number_format($order['company_subtotal'], 2); ?> ج.م</td>
                            <td>
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <?php 
                                    $status_map = [
                                        'pending' => 'قيد الانتظار',
                                        'processing' => 'جاري التجهيز',
                                        'assigned' => 'تم التعيين',
                                        'on_the_way' => 'في الطريق',
                                        'delivered' => 'تم التوصيل',
                                        'failed' => 'فشل',
                                        'cancelled' => 'ملغي'
                                    ];
                                    echo $status_map[$order['status']] ?? $order['status'];
                                    ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn-action" title="عرض التفاصيل" onclick="viewOrder(<?php echo $order['order_id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn-action" title="تغيير الحالة" onclick="openStatusModal(<?php echo $order['order_id']; ?>, '<?php echo $order['status']; ?>')">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center;">لا توجد طلبات حالياً.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- View Order Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('viewModal')">&times;</span>
            <div id="orderDetailsContent">
                جاري التحميل...
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content" style="max-width: 400px;">
            <span class="close-modal" onclick="closeModal('statusModal')">&times;</span>
            <h3>تحديث حالة الطلب</h3>
            <form method="POST">
                <input type="hidden" name="order_id" id="status_order_id">
                <input type="hidden" name="update_status" value="1">
                <div style="margin-bottom: 1rem;">
                    <label>الحالة الجديدة:</label>
                    <select name="status" id="status_select" style="width: 100%; padding: 0.5rem; margin-top: 0.5rem; border-radius: 8px; border: 1px solid #ddd;">
                        <option value="pending">قيد الانتظار</option>
                        <option value="processing">جاري التجهيز</option>
                        <option value="assigned">تم التعيين</option>
                        <option value="on_the_way">في الطريق</option>
                        <option value="delivered">تم التوصيل</option>
                        <option value="failed">فشل</option>
                        <option value="cancelled">ملغي</option>
                    </select>
                </div>
                <button type="submit" class="status-badge status-delivered" style="border: none; cursor: pointer; width: 100%; padding: 0.75rem; border-radius: 8px;">حفظ التغييرات</button>
            </form>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        function openStatusModal(id, currentStatus) {
            document.getElementById('status_order_id').value = id;
            document.getElementById('status_select').value = currentStatus;
            document.getElementById('statusModal').style.display = 'flex';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function viewOrder(id) {
            const modal = document.getElementById('viewModal');
            const content = document.getElementById('orderDetailsContent');
            modal.style.display = 'flex';
            content.innerHTML = 'جاري التحميل...';

            fetch(`get_order_details.php?id=${id}`)
                .then(response => response.text())
                .then(data => {
                    content.innerHTML = data;
                })
                .catch(err => {
                    content.innerHTML = 'حدث خطأ أثناء تحميل البيانات.';
                });
        }

        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>
