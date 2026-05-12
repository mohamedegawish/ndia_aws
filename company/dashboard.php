<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'company') {
    header('Location: ../login.php?error=' . urlencode('يرجى تسجيل الدخول أولاً'));
    exit;
}

require_once '../conn.php';

$company_id = $_SESSION['company_id'] ?? null;
$admin_name = htmlspecialchars($_SESSION['name'] ?? 'مستخدم الشركة');
$company_name = 'الشركة';
$error = '';

$total_products = 0;
$total_orders = 0;
$pending_orders = 0;
$total_sales = 0.0;
$current_month_sales = 0.0;
$last_month_sales = 0.0;
$monthly_profit_change = 0.0;
$unique_customers = 0;

$sales_labels = [];
$sales_data = [];
$status_labels = [];
$status_data = [];
$top_products_labels = [];
$top_products_data = [];
$low_products_labels = [];
$low_products_data = [];
$top_customers_labels = [];
$top_customers_data = [];

$latest_orders = [];
$products_table = [];

$new_orders_today = 0;
$delayed_orders = 0;
$low_movement_products = 0;

try {
    if (!$company_id) {
        throw new Exception('معرف الشركة غير متوفر');
    }

    $stmt = $conn->prepare("SELECT name FROM companies WHERE id = ?");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $company_name = htmlspecialchars($row['name']);
    }
    $stmt->close();

    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM products WHERE company_id = ?");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $total_products = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT
            COUNT(DISTINCT o.order_id) AS total_orders,
            COUNT(DISTINCT CASE WHEN o.status = 'pending' THEN o.order_id END) AS pending_orders,
            COUNT(DISTINCT o.customer_id) AS unique_customers,
            COALESCE(SUM(CASE WHEN o.status = 'delivered' THEN oi.quantity * oi.price_at_order ELSE 0 END), 0) AS total_sales
        FROM orders o
        JOIN order_items oi ON o.order_id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE p.company_id = ?
    ");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $metrics = $stmt->get_result()->fetch_assoc();
    $total_orders = (int)($metrics['total_orders'] ?? 0);
    $pending_orders = (int)($metrics['pending_orders'] ?? 0);
    $unique_customers = (int)($metrics['unique_customers'] ?? 0);
    $total_sales = (float)($metrics['total_sales'] ?? 0);
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN DATE_FORMAT(o.order_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
                              AND o.status = 'delivered'
                         THEN oi.quantity * oi.price_at_order ELSE 0 END), 0) AS this_month_sales,
            COALESCE(SUM(CASE WHEN DATE_FORMAT(o.order_date, '%Y-%m') = DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m')
                              AND o.status = 'delivered'
                         THEN oi.quantity * oi.price_at_order ELSE 0 END), 0) AS last_month_sales
        FROM orders o
        JOIN order_items oi ON o.order_id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE p.company_id = ?
    ");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $monthSales = $stmt->get_result()->fetch_assoc();
    $current_month_sales = (float)($monthSales['this_month_sales'] ?? 0);
    $last_month_sales = (float)($monthSales['last_month_sales'] ?? 0);
    $stmt->close();

    if ($last_month_sales > 0) {
        $monthly_profit_change = (($current_month_sales - $last_month_sales) / $last_month_sales) * 100;
    } elseif ($current_month_sales > 0) {
        $monthly_profit_change = 100;
    } else {
        $monthly_profit_change = 0;
    }

    $stmt = $conn->prepare("
        SELECT DATE(o.order_date) AS day_label, COALESCE(SUM(oi.quantity * oi.price_at_order), 0) AS sales_total
        FROM orders o
        JOIN order_items oi ON o.order_id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE p.company_id = ?
          AND o.status = 'delivered'
          AND o.order_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(o.order_date)
        ORDER BY DATE(o.order_date)
    ");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $salesRes = $stmt->get_result();
    while ($row = $salesRes->fetch_assoc()) {
        $sales_labels[] = $row['day_label'];
        $sales_data[] = (float)$row['sales_total'];
    }
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT o.status, COUNT(DISTINCT o.order_id) AS c
        FROM orders o
        JOIN order_items oi ON o.order_id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE p.company_id = ?
        GROUP BY o.status
    ");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $statusRes = $stmt->get_result();
    while ($row = $statusRes->fetch_assoc()) {
        $status_labels[] = $row['status'];
        $status_data[] = (int)$row['c'];
    }
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT p.name, COALESCE(SUM(oi.quantity), 0) AS sold_qty
        FROM products p
        LEFT JOIN order_items oi ON p.id = oi.product_id
        LEFT JOIN orders o ON oi.order_id = o.order_id
        WHERE p.company_id = ?
        GROUP BY p.id, p.name
        ORDER BY sold_qty DESC, p.name ASC
        LIMIT 5
    ");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $topRes = $stmt->get_result();
    while ($row = $topRes->fetch_assoc()) {
        $top_products_labels[] = $row['name'];
        $top_products_data[] = (int)$row['sold_qty'];
    }
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT p.name, COALESCE(SUM(oi.quantity), 0) AS sold_qty
        FROM products p
        LEFT JOIN order_items oi ON p.id = oi.product_id
        LEFT JOIN orders o ON oi.order_id = o.order_id
        WHERE p.company_id = ?
        GROUP BY p.id, p.name
        ORDER BY sold_qty ASC, p.name ASC
        LIMIT 5
    ");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $lowRes = $stmt->get_result();
    while ($row = $lowRes->fetch_assoc()) {
        $low_products_labels[] = $row['name'];
        $low_products_data[] = (int)$row['sold_qty'];
    }
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT u.name, COALESCE(SUM(oi.quantity * oi.price_at_order), 0) AS total_spent
        FROM users u
        JOIN orders o ON u.id = o.customer_id
        JOIN order_items oi ON o.order_id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE p.company_id = ?
        GROUP BY u.id, u.name
        ORDER BY total_spent DESC
        LIMIT 5
    ");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $custRes = $stmt->get_result();
    while ($row = $custRes->fetch_assoc()) {
        $top_customers_labels[] = $row['name'];
        $top_customers_data[] = (float)$row['total_spent'];
    }
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT
            o.order_id,
            u.name AS customer_name,
            o.status,
            o.order_date,
            COALESCE(SUM(oi.quantity * oi.price_at_order), 0) AS company_subtotal
        FROM orders o
        JOIN users u ON o.customer_id = u.id
        JOIN order_items oi ON o.order_id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE p.company_id = ?
        GROUP BY o.order_id, u.name, o.status, o.order_date
        ORDER BY o.order_date DESC
        LIMIT 10
    ");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $ordersRes = $stmt->get_result();
    while ($row = $ordersRes->fetch_assoc()) {
        $latest_orders[] = $row;
    }
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT
            p.name,
            p.price,
            COALESCE(SUM(oi.quantity), 0) AS total_sales_count,
            COALESCE(SUM(oi.quantity * oi.price_at_order), 0) AS total_sales_value
        FROM products p
        LEFT JOIN order_items oi ON p.id = oi.product_id
        LEFT JOIN orders o ON oi.order_id = o.order_id
        WHERE p.company_id = ?
        GROUP BY p.id, p.name, p.price
        ORDER BY total_sales_count DESC, p.name ASC
        LIMIT 10
    ");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $productsRes = $stmt->get_result();
    while ($row = $productsRes->fetch_assoc()) {
        $products_table[] = $row;
    }
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT o.order_id) AS c
        FROM orders o
        JOIN order_items oi ON o.order_id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE p.company_id = ? AND o.status = 'pending' AND DATE(o.order_date) = CURDATE()
    ");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $new_orders_today = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT o.order_id) AS c
        FROM orders o
        JOIN order_items oi ON o.order_id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE p.company_id = ? AND o.status = 'pending' AND o.order_date < DATE_SUB(NOW(), INTERVAL 48 HOUR)
    ");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $delayed_orders = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS c
        FROM (
            SELECT p.id, COALESCE(SUM(oi.quantity), 0) AS sold_qty
            FROM products p
            LEFT JOIN order_items oi ON p.id = oi.product_id
            LEFT JOIN orders o ON oi.order_id = o.order_id
            WHERE p.company_id = ?
            GROUP BY p.id
            HAVING sold_qty <= 1
        ) t
    ");
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $low_movement_products = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();
} catch (Exception $e) {
    $error = 'خطأ: ' . htmlspecialchars($e->getMessage());
}

if (!isset($conn) || !$conn) {
    $error = 'تعذر الاتصال بقاعدة البيانات';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الشركة | <?php echo $company_name; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Noto Kufi Arabic', sans-serif;
            background-color: #f8fafc;
            min-height: 100vh;
            color: var(--text-color);
            line-height: 1.5;
            overflow-x: hidden;
        }
        .container { display: flex; width: 100%; transition: var(--transition); position: relative; }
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
        .sidebar.active { right: 0; }
        .sidebar-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1rem 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .sidebar-header h2 { margin: 0; font-size: clamp(1.2rem, 4vw, 1.4rem); }
        .sidebar ul { list-style: none; width: 100%; }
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
        .main-content {
            flex: 1;
            padding: clamp(1rem, 5vw, 2rem);
            background-color: #f8fafc;
            transition: var(--transition);
            width: 100%;
            margin-right: 0;
        }
        .header-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; gap: .8rem; }
        .header-row h1 { font-size: clamp(1.5rem, 6vw, 1.8rem); font-weight: 600; margin: 0; }
        .subtitle { color: #64748b; font-size: .95rem; margin-top: .25rem; }
        .toggle-sidebar {
            background: var(--primary-color);
            color: #fff;
            border: none;
            padding: .5rem;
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
        .toggle-sidebar:hover { background: #7b5bb8; }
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
        .sidebar-overlay.active { opacity: 1; visibility: visible; }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.25rem;
            margin: 1rem 0 1.5rem;
        }
        .card {
            background: var(--card-bg);
            padding: 1.2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
            text-align: right;
            border-left: 4px solid var(--primary-color);
            border: 1px solid #e2e8f0;
        }
        .card:hover { transform: translateY(-4px); }
        .card .label {
            color: #4a5568;
            font-size: .95rem;
            margin-bottom: .55rem;
            display: flex;
            gap: .45rem;
            align-items: center;
            justify-content: flex-end;
        }
        .card .label i { color: var(--primary-color); }
        .card .value { font-size: 1.4rem; font-weight: 700; color: var(--text-color); }
        .card .small { font-size: .8rem; color: #64748b; margin-top: .25rem; }
        .up { color: var(--secondary-color); }
        .down { color: #dc3545; }

        .alerts,
        .chart-box,
        .table-box {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            border: 1px solid #e2e8f0;
        }
        .alerts { padding: 1rem; margin-bottom: 1.2rem; }
        .alerts h2,
        .chart-box h3,
        .table-box h3 {
            font-size: 1.1rem;
            margin-bottom: .8rem;
            color: var(--text-color);
        }
        .alert-list { display: grid; gap: .6rem; }
        .alert-item {
            border-radius: 10px;
            padding: .6rem .75rem;
            font-size: .9rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid transparent;
        }
        .alert-info { background: #eef2ff; color: #3730a3; border-color: #c7d2fe; }
        .alert-warn { background: #fff7ed; color: #9a3412; border-color: #fed7aa; }
        .alert-danger { background: #fef2f2; color: #991b1b; border-color: #fecaca; }

        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.25rem;
            margin-bottom: 1.2rem;
        }
        .charts-grid.secondary { grid-template-columns: repeat(3, 1fr); }
        .chart-box, .table-box { padding: 1rem; }
        canvas { width: 100% !important; height: 290px !important; display: block; }

        table { width: 100%; border-collapse: collapse; text-align: right; }
        th, td { padding: .75rem .55rem; border-bottom: 1px solid #edf2f7; font-size: .86rem; }
        th { color: #475569; font-weight: 600; background: #f9fafb; }

        .status-pill { border-radius: 999px; padding: .15rem .5rem; font-size: .75rem; }
        .status-pending { background: #fff7ed; color: #9a3412; }
        .status-delivered { background: #ecfdf3; color: #166534; }
        .status-cancelled { background: #fef2f2; color: #991b1b; }
        .status-other { background: #eef2ff; color: #3730a3; }
        .empty { color: #64748b; font-size: .9rem; padding: .5rem 0; }
        .error-box {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
            border-radius: var(--border-radius);
            padding: .7rem .8rem;
            margin-bottom: 1rem;
        }

        @media (max-width: 1024px) {
            .charts-grid, .charts-grid.secondary { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .sidebar {
                width: var(--sidebar-mobile-width);
                right: -100%;
            }
            .sidebar.active { right: 0; }
            .main-content { padding-top: 4rem; }
            .cards { grid-template-columns: 1fr; }
            canvas { height: 250px !important; }
        }
        @media (min-width: 1025px) {
            .sidebar { width: var(--sidebar-width); right: 0; }
            .main-content { margin-right: var(--sidebar-width); }
            .toggle-sidebar { display: none; }
        }
    </style>
</head>
<body>
<div class="container">
    <button class="toggle-sidebar" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
    <?php include '../includes/sidebarCompany.php'; ?>

    <main class="main-content">
        <div class="header-row">
            <div>
                <h1>مرحباً، <?php echo $admin_name; ?></h1>
                <p class="subtitle">لوحة أداء شركة <?php echo $company_name; ?></p>
            </div>
        </div>

        <?php if ($error) { ?>
            <div class="error-box"><?php echo $error; ?></div>
        <?php } ?>

        <section class="cards">
            <div class="card"><div class="label"><i class="fas fa-box"></i> عدد المنتجات</div><div class="value"><?php echo number_format($total_products); ?></div></div>
            <div class="card"><div class="label"><i class="fas fa-shopping-cart"></i> عدد الطلبات</div><div class="value"><?php echo number_format($total_orders); ?></div><div class="small">Pending + Completed + باقي الحالات</div></div>
            <div class="card"><div class="label"><i class="fas fa-hourglass-half"></i> الطلبات المعلقة</div><div class="value"><?php echo number_format($pending_orders); ?></div></div>
            <div class="card"><div class="label"><i class="fas fa-coins"></i> إجمالي المبيعات</div><div class="value"><?php echo number_format($total_sales, 2); ?> ج.م</div><div class="small">للطلبات المسلَّمة</div></div>
            <div class="card">
                <div class="label"><i class="fas fa-chart-line"></i> أرباح هذا الشهر</div>
                <div class="value"><?php echo number_format($current_month_sales, 2); ?> ج.م</div>
                <div class="small <?php echo $monthly_profit_change >= 0 ? 'up' : 'down'; ?>">
                    <?php echo ($monthly_profit_change >= 0 ? '▲' : '▼') . ' ' . number_format(abs($monthly_profit_change), 1); ?>%
                    مقارنة بالشهر الماضي
                </div>
            </div>
            <div class="card"><div class="label"><i class="fas fa-users"></i> عدد العملاء</div><div class="value"><?php echo number_format($unique_customers); ?></div><div class="small">Unique Customers</div></div>
        </section>

        <section class="alerts">
            <h2>التنبيهات</h2>
            <div class="alert-list">
                <div class="alert-item alert-info"><span>طلبات جديدة اليوم</span><strong><?php echo $new_orders_today; ?></strong></div>
                <div class="alert-item alert-warn"><span>منتجات منخفضة الحركة (مبيعات <= 1)</span><strong><?php echo $low_movement_products; ?></strong></div>
                <div class="alert-item alert-danger"><span>طلبات متأخرة (Pending > 48 ساعة)</span><strong><?php echo $delayed_orders; ?></strong></div>
            </div>
        </section>

        <section class="charts-grid">
            <div class="chart-box">
                <h3>المبيعات عبر الزمن (آخر 30 يوم)</h3>
                <canvas id="salesTimelineChart"></canvas>
            </div>
            <div class="chart-box">
                <h3>الطلبات حسب الحالة</h3>
                <canvas id="orderStatusChart"></canvas>
            </div>
        </section>

        <section class="charts-grid secondary">
            <div class="chart-box">
                <h3>أفضل المنتجات مبيعًا (Top 5)</h3>
                <canvas id="topProductsChart"></canvas>
            </div>
            <div class="chart-box">
                <h3>المنتجات الأقل مبيعًا</h3>
                <canvas id="lowProductsChart"></canvas>
            </div>
            <div class="chart-box">
                <h3>العملاء الأكثر شراءً</h3>
                <canvas id="topCustomersChart"></canvas>
            </div>
        </section>

        <section class="charts-grid">
            <div class="table-box">
                <h3>آخر الطلبات</h3>
                <?php if (empty($latest_orders)) { ?>
                    <p class="empty">لا توجد طلبات بعد.</p>
                <?php } else { ?>
                    <table>
                        <thead>
                            <tr><th>رقم الطلب</th><th>العميل</th><th>الحالة</th><th>السعر</th><th>التاريخ</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($latest_orders as $order) {
                            $status = strtolower($order['status']);
                            $cls = 'status-other';
                            if ($status === 'pending') { $cls = 'status-pending'; }
                            if ($status === 'delivered') { $cls = 'status-delivered'; }
                            if ($status === 'cancelled') { $cls = 'status-cancelled'; }
                        ?>
                            <tr>
                                <td>#<?php echo (int)$order['order_id']; ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td><span class="status-pill <?php echo $cls; ?>"><?php echo htmlspecialchars($order['status']); ?></span></td>
                                <td><?php echo number_format((float)$order['company_subtotal'], 2); ?> ج.م</td>
                                <td><?php echo htmlspecialchars($order['order_date']); ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                <?php } ?>
            </div>

            <div class="table-box">
                <h3>المنتجات</h3>
                <?php if (empty($products_table)) { ?>
                    <p class="empty">لا توجد منتجات لعرضها.</p>
                <?php } else { ?>
                    <table>
                        <thead>
                            <tr><th>اسم المنتج</th><th>السعر</th><th>عدد المبيعات</th><th>إجمالي البيع</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($products_table as $product) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                <td><?php echo number_format((float)$product['price'], 2); ?> ج.م</td>
                                <td><?php echo (int)$product['total_sales_count']; ?></td>
                                <td><?php echo number_format((float)$product['total_sales_value'], 2); ?> ج.م</td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                <?php } ?>
            </div>
        </section>
    </main>
</div>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (sidebar) sidebar.classList.toggle('active');
        if (overlay) overlay.classList.toggle('active');
    }

    if (typeof Chart !== 'undefined') {
        Chart.defaults.font.family = "'Noto Kufi Arabic', sans-serif";
        const salesLabels = <?php echo json_encode($sales_labels, JSON_UNESCAPED_UNICODE); ?>;
        const salesData = <?php echo json_encode($sales_data); ?>;
        const statusLabels = <?php echo json_encode($status_labels, JSON_UNESCAPED_UNICODE); ?>;
        const statusData = <?php echo json_encode($status_data); ?>;
        const topLabels = <?php echo json_encode($top_products_labels, JSON_UNESCAPED_UNICODE); ?>;
        const topData = <?php echo json_encode($top_products_data); ?>;
        const lowLabels = <?php echo json_encode($low_products_labels, JSON_UNESCAPED_UNICODE); ?>;
        const lowData = <?php echo json_encode($low_products_data); ?>;
        const customerLabels = <?php echo json_encode($top_customers_labels, JSON_UNESCAPED_UNICODE); ?>;
        const customerData = <?php echo json_encode($top_customers_data); ?>;

        new Chart(document.getElementById('salesTimelineChart'), {
            type: 'line',
            data: {
                labels: salesLabels,
                datasets: [{
                    label: 'المبيعات',
                    data: salesData,
                    borderColor: '#563A9C',
                    backgroundColor: 'rgba(86, 58, 156, .16)',
                    fill: true,
                    tension: .35
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        new Chart(document.getElementById('orderStatusChart'), {
            type: 'pie',
            data: {
                labels: statusLabels,
                datasets: [{ data: statusData, backgroundColor: ['#f59e0b', '#22c55e', '#ef4444', '#6366f1', '#8b5cf6', '#06b6d4', '#64748b'] }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });

        new Chart(document.getElementById('topProductsChart'), {
            type: 'bar',
            data: { labels: topLabels, datasets: [{ label: 'الكمية المباعة', data: topData, backgroundColor: '#4f46e5' }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });

        new Chart(document.getElementById('lowProductsChart'), {
            type: 'bar',
            data: { labels: lowLabels, datasets: [{ label: 'الكمية المباعة', data: lowData, backgroundColor: '#f59e0b' }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });

        new Chart(document.getElementById('topCustomersChart'), {
            type: 'bar',
            data: { labels: customerLabels, datasets: [{ label: 'إجمالي الشراء', data: customerData, backgroundColor: '#16a34a' }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    }
</script>
</body>
</html>