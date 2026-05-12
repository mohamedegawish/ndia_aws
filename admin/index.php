<?php

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الأدمن | يعرب</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" integrity="sha512-9usAa10IRO0HhonpyAIVpjrylPvoDwiPUiKdWk5t3PyolY1cOd4DSE0Ga+ri4AuTroPR5aQvXU9xC6qOPnzFeg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/admin-sidebar.css">
    <style>
        :root {
            --primary-color: #563A9C;
            --secondary-color: #28a745;
            --card-bg: #ffffff;
            --text-color: #2d3748;
            --border-radius: 12px;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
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
        }

        .main-content {
            flex: 1;
            padding: 2rem;
            transition: var(--transition);
        }

        .main-content h1 {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            text-align: right;
        }

        .company-selector {
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .company-selector select {
            padding: 0.5rem;
            border-radius: var(--border-radius);
            border: 1px solid #e2e8f0;
            font-size: 1rem;
            width: 300px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.25rem;
            margin-bottom: 2.5rem;
        }

        .card {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
            text-align: right;
            border-left: 4px solid var(--primary-color);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .card h3 {
            color: #4a5568;
            margin-bottom: 0.75rem;
            font-size: 1.1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.5rem;
        }

        .card h3 i {
            color: #fff;
            font-size: 1rem;
            background: var(--primary-color);
            padding: 0.5rem;
            border-radius: 50%;
            width: 2rem;
            height: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .card p {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text-color);
            margin: 0.75rem 0 0.25rem;
        }

        .charts-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.25rem;
        }

        .chart-card {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .chart-card h3 {
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }

        .popup {
            position: fixed;
            top: 1rem;
            left: 1rem;
            background-color: var(--secondary-color);
            color: #fff;
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            box-shadow: var(--shadow);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-20px);
            transition: var(--transition);
            z-index: 1100;
        }

        .popup.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .popup.error {
            background-color: #dc3545;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-right: 0;
                padding: 1rem;
            }

            .toggle-sidebar {
                position: fixed;
                top: 1rem;
                right: 1rem;
                z-index: 1100;
            }

            .cards, .charts-container {
                grid-template-columns: 1fr;
            }

            .company-selector select {
                width: 100%;
            }
        }

        @media (min-width: 769px) and (max-width: 1024px) {
            .sidebar.collapsed {
                width: 70px;
            }

            .sidebar.collapsed .sidebar-header h2,
            .sidebar.collapsed ul li a span {
                display: none;
            }

            .main-content {
                margin-right: 280px;
            }

            .sidebar.collapsed ~ .main-content {
                margin-right: 70px;
            }
        }
    </style>
</head>
<body>
    <?php
    // Database connection
    $conn = new mysqli('127.0.0.1', 'root', '', 'ndia');
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");

    // Fetch all companies
    $companies_query = "SELECT id, name FROM companies";
    $companies_result = $conn->query($companies_query);

    // Selected company (default to all companies)
    $selected_company_id = isset($_GET['company_id']) ? intval($_GET['company_id']) : 0;

    // Metrics for selected company or all companies
    $total_sales_query = "SELECT SUM(total_amount) as total_sales FROM orders o 
                         JOIN order_items oi ON o.order_id = oi.order_id 
                         JOIN products p ON oi.product_id = p.id";
    if ($selected_company_id) {
        $total_sales_query .= " WHERE p.company_id = $selected_company_id";
    }
    $total_sales_result = $conn->query($total_sales_query);
    $total_sales = $total_sales_result->fetch_assoc()['total_sales'] ?? 0;

    $active_products_query = "SELECT COUNT(*) as active_products FROM products";
    if ($selected_company_id) {
        $active_products_query .= " WHERE company_id = $selected_company_id";
    }
    $active_products_result = $conn->query($active_products_query);
    $active_products = $active_products_result->fetch_assoc()['active_products'] ?? 0;

    $new_orders_query = "SELECT COUNT(*) as new_orders FROM orders WHERE status = 'pending'";
    if ($selected_company_id) {
        $new_orders_query .= " AND order_id IN (SELECT order_id FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE p.company_id = $selected_company_id)";
    }
    $new_orders_result = $conn->query($new_orders_query);
    $new_orders = $new_orders_result->fetch_assoc()['new_orders'] ?? 0;

    $factories_query = "SELECT COUNT(*) as factories FROM factories";
    if ($selected_company_id) {
        $factories_query .= " WHERE company_id = $selected_company_id";
    }
    $factories_result = $conn->query($factories_query);
    $factories = $factories_result->fetch_assoc()['factories'] ?? 0;

    // Top products query
    $top_products_query = "SELECT p.name, SUM(oi.quantity) as total_sold 
                          FROM order_items oi 
                          JOIN products p ON oi.product_id = p.id";
    if ($selected_company_id) {
        $top_products_query .= " WHERE p.company_id = $selected_company_id";
    }
    $top_products_query .= " GROUP BY p.id ORDER BY total_sold DESC LIMIT 5";
    $top_products_result = $conn->query($top_products_query);
    $top_products_labels = [];
    $top_products_data = [];
    while ($row = $top_products_result->fetch_assoc()) {
        $top_products_labels[] = $row['name'];
        $top_products_data[] = $row['total_sold'];
    }

    // Order status distribution
    $order_status_query = "SELECT status, COUNT(*) as count FROM orders o";
    if ($selected_company_id) {
        $order_status_query .= " WHERE o.order_id IN (SELECT order_id FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE p.company_id = $selected_company_id)";
    }
    $order_status_query .= " GROUP BY status";
    $order_status_result = $conn->query($order_status_query);
    $order_status_labels = [];
    $order_status_data = [];
    while ($row = $order_status_result->fetch_assoc()) {
        $order_status_labels[] = $row['status'];
        $order_status_data[] = $row['count'];
    }
    ?>

    <div class="container">
        <?php include '../includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <h1>مرحباً، <?php echo htmlspecialchars($_SESSION['name'] ?? 'الأدمن'); ?></h1>
            <div class="company-selector">
                <label for="company-select">اختر شركة:</label>
                <select id="company-select" onchange="window.location.href='?company_id='+this.value">
                    <option value="0" <?php echo $selected_company_id == 0 ? 'selected' : ''; ?>>جميع الشركات</option>
                    <?php while ($company = $companies_result->fetch_assoc()): ?>
                        <option value="<?php echo $company['id']; ?>" <?php echo $selected_company_id == $company['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($company['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="cards">
                <div class="card">
                    <h3><i class="fas fa-chart-line"></i> إجمالي المبيعات</h3>
                    <p><?php echo number_format($total_sales, 2); ?> جنيه</p>
                </div>
                <div class="card">
                    <h3><i class="fas fa-box"></i> المنتجات النشطة</h3>
                    <p><?php echo $active_products; ?></p>
                </div>
                <div class="card">
                    <h3><i class="fas fa-truck"></i> الطلبات الجديدة</h3>
                    <p><?php echo $new_orders; ?></p>
                </div>
                <div class="card">
                    <h3><i class="fas fa-industry"></i> عدد المصانع</h3>
                    <p><?php echo $factories; ?></p>
                </div>
            </div>
            <div class="charts-container">
                <div class="chart-card">
                    <h3><i class="fas fa-medal"></i> المنتجات الأكثر مبيعًا</h3>
                    <canvas id="topProductsChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie"></i> حالة الطلبات</h3>
                    <canvas id="orderStatusChart"></canvas>
                </div>
            </div>
        </main>
    </div>
    <div class="popup" id="dashboardPopup">
        <i class="fas fa-check-circle"></i>
        <span id="popupMessage"></span>
        <i class="fas fa-times popup-close" onclick="closePopup()"></i>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        function showPopup(message, isError = false) {
            const popup = document.getElementById('dashboardPopup');
            popup.querySelector('#popupMessage').textContent = message;
            popup.classList.toggle('error', isError);
            popup.classList.add('show');
            setTimeout(() => popup.classList.remove('show'), 4000);
        }

        function closePopup() {
            document.getElementById('dashboardPopup').classList.remove('show');
        }

        function renderCharts() {
            Chart.defaults.font.family = "'Noto Kufi Arabic', sans-serif";
            Chart.defaults.font.size = 12;

            // Top Products Chart
            new Chart(document.getElementById('topProductsChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($top_products_labels); ?>,
                    datasets: [{
                        label: 'عدد المبيعات',
                        data: <?php echo json_encode($top_products_data); ?>,
                        backgroundColor: ['#563A9C', '#7B5BB8', '#A68CD1', '#28a745', '#f4b400'],
                        borderRadius: 4
                    }]
                },
                options: {
                    indexAxis: 'y',
                    scales: { x: { beginAtZero: true, grid: { display: false } }, y: { grid: { display: false } } },
                    plugins: { legend: { display: false } }
                }
            });

            // Order Status Chart
            new Chart(document.getElementById('orderStatusChart').getContext('2d'), {
                type: 'pie',
                data: {
                    labels: <?php echo json_encode($order_status_labels); ?>,
                    datasets: [{
                        data: <?php echo json_encode($order_status_data); ?>,
                        backgroundColor: ['#563A9C', '#7B5BB8', '#28a745', '#f4b400'],
                        hoverOffset: 12
                    }]
                },
                options: {
                    plugins: { legend: { position: 'bottom', labels: { font: { size: 12 }, padding: 15 } } }
                }
            });
        }

        window.addEventListener('load', () => {
            showPopup('مرحبًا بك في لوحة تحكم الأدمن!');
            renderCharts();
        });
    </script>
</body>
</html>