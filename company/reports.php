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

// --- Data for Reports ---

// 1. Monthly Sales (Last 6 Months)
$monthly_sales_query = "
    SELECT 
        DATE_FORMAT(o.order_date, '%Y-%m') as month,
        SUM(oi.quantity * oi.price_at_order) as total_sales
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    WHERE p.company_id = ? AND o.status != 'cancelled'
    GROUP BY month
    ORDER BY month ASC
    LIMIT 6
";
$stmt = $conn->prepare($monthly_sales_query);
$stmt->bind_param("i", $company_id);
$stmt->execute();
$res = $stmt->get_result();
$months = [];
$sales_data = [];
while ($row = $res->fetch_assoc()) {
    $months[] = $row['month'];
    $sales_data[] = $row['total_sales'];
}
$stmt->close();

// 2. Top Selling Products
$top_products_query = "
    SELECT 
        p.name,
        SUM(oi.quantity) as total_qty
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.order_id
    WHERE p.company_id = ? AND o.status != 'cancelled'
    GROUP BY p.id
    ORDER BY total_qty DESC
    LIMIT 5
";
$stmt = $conn->prepare($top_products_query);
$stmt->bind_param("i", $company_id);
$stmt->execute();
$res = $stmt->get_result();
$product_names = [];
$product_sales = [];
while ($row = $res->fetch_assoc()) {
    $product_names[] = $row['name'];
    $product_sales[] = $row['total_qty'];
}
$stmt->close();

// 3. Order Status Distribution
$status_query = "
    SELECT 
        o.status,
        COUNT(DISTINCT o.order_id) as count
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    WHERE p.company_id = ?
    GROUP BY o.status
";
$stmt = $conn->prepare($status_query);
$stmt->bind_param("i", $company_id);
$stmt->execute();
$res = $stmt->get_result();
$statuses = [];
$status_counts = [];
while ($row = $res->fetch_assoc()) {
    $statuses[] = $row['status'];
    $status_counts[] = $row['count'];
}
$stmt->close();

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التقارير والإحصائيات | <?php echo $company_name; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            margin-bottom: 2rem;
            text-align: right;
        }

        .page-header h1 {
            font-size: clamp(1.5rem, 6vw, 1.8rem);
            font-weight: 600;
            margin: 0;
        }

        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 2rem;
        }

        .chart-card {
            background: #fff;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            border: 1px solid #e2e8f0;
        }

        .chart-card h3 {
            margin-top: 0;
            margin-bottom: 1.5rem;
            font-size: 1.1rem;
            border-bottom: 2px solid #f7fafc;
            padding-bottom: 0.5rem;
            text-align: right;
        }

        canvas {
            max-width: 100%;
            height: 300px !important;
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
                <h1>التقارير والإحصائيات</h1>
                <p>نظرة عامة على أداء مبيعات <?php echo $company_name; ?></p>
            </div>

            <div class="report-grid">
                <!-- Sales Trend -->
                <div class="chart-card">
                    <h3><i class="fas fa-chart-line"></i> مبيعات الستة أشهر الأخيرة (ج.م)</h3>
                    <canvas id="salesChart"></canvas>
                </div>

                <!-- Top Products -->
                <div class="chart-card">
                    <h3><i class="fas fa-trophy"></i> المنتجات الأكثر مبيعاً (كمية)</h3>
                    <canvas id="productsChart"></canvas>
                </div>

                <!-- Status Distribution -->
                <div class="chart-card">
                    <h3><i class="fas fa-tasks"></i> توزيع حالات الطلبات</h3>
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </main>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }
        // Charts Styling
        Chart.defaults.font.family = "'Noto Kufi Arabic', sans-serif";

        // 1. Sales Chart
        new Chart(document.getElementById('salesChart'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode($months); ?>,
                datasets: [{
                    label: 'إجمالي المبيعات',
                    data: <?php echo json_encode($sales_data); ?>,
                    borderColor: '#563A9C',
                    backgroundColor: 'rgba(86, 58, 156, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });

        // 2. Products Chart
        new Chart(document.getElementById('productsChart'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($product_names); ?>,
                datasets: [{
                    label: 'الكمية المباعة',
                    data: <?php echo json_encode($product_sales); ?>,
                    backgroundColor: '#28a745'
                }]
            },
            options: {
                responsive: true,
                indexAxis: 'y',
                scales: {
                    x: { beginAtZero: true }
                }
            }
        });

        // 3. Status Chart
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: <?php 
                    $status_names = [
                        'pending' => 'قيد الانتظار',
                        'processing' => 'جاري التجهيز',
                        'assigned' => 'تم التعيين',
                        'on_the_way' => 'في الطريق',
                        'delivered' => 'تم التوصيل',
                        'failed' => 'فشل',
                        'cancelled' => 'ملغي'
                    ];
                    $mapped_statuses = array_map(function($s) use ($status_names) {
                        return $status_names[$s] ?? $s;
                    }, $statuses);
                    echo json_encode($mapped_statuses); 
                ?>,
                datasets: [{
                    data: <?php echo json_encode($status_counts); ?>,
                    backgroundColor: ['#f4b400', '#4285f4', '#34a853', '#ea4335', '#9b59b6', '#34495e', '#7f8c8d']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    </script>
</body>
</html>
