<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم التاجر | سوق</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" integrity="sha512-9usAa10IRO0HhonpyAIVpjrylPvoDwiPUiKdWk5t3PyolY1cOd4DSE0Ga+ri4AuTroPR5aQvXU9xC6qOPnzFeg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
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
            --sidebar-collapsed-width: 0;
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
            right: 0;
            z-index: 1000;
        }

        .sidebar.collapsed {
            width: var(--sidebar-collapsed-width);
            transform: translateX(100%);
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

        .sidebar ul li a span {
            transition: var(--transition);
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
        }

        .toggle-sidebar:hover {
            background: #7b5bb8;
        }

        .sidebar.collapsed .toggle-sidebar i.fa-bars::before {
            content: '\f00d'; /* fa-times */
        }

        .main-content {
            flex: 1;
            padding: clamp(1rem, 5vw, 2rem);
            background-color: #f8fafc;
            transition: var(--transition);
            width: 100%;
            margin-right: 0;
        }

        .sidebar.collapsed ~ .main-content {
            margin-right: 0;
        }

        .main-content h1 {
            font-size: clamp(1.5rem, 6vw, 1.8rem);
            font-weight: 600;
            margin-bottom: clamp(1rem, 4vw, 1.5rem);
            text-align: right;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(clamp(160px, 45vw, 220px), 1fr));
            gap: clamp(0.75rem, 3vw, 1.25rem);
            margin-bottom: clamp(1.5rem, 6vw, 2.5rem);
        }

        .card {
            background: var(--card-bg);
            padding: clamp(1rem, 4vw, 1.5rem);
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
            font-size: clamp(0.9rem, 3.5vw, 1.1rem);
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.5rem;
        }

        .card h3 i {
            color: #fff;
            font-size: clamp(0.8rem, 3vw, 1rem);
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
            font-size: clamp(1.4rem, 5vw, 1.8rem);
            font-weight: 700;
            color: var(--text-color);
            margin: 0.75rem 0 0.25rem;
        }

        .card .growth {
            font-size: clamp(0.7rem, 2.5vw, 0.9rem);
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.25rem;
            color: var(--secondary-color);
        }

        .card .growth.negative {
            color: #dc3545;
        }

        .charts-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(clamp(250px, 80vw, 300px), 1fr));
            gap: clamp(0.75rem, 3vw, 1.25rem);
        }

        .chart-card {
            background: var(--card-bg);
            padding: clamp(1rem, 4vw, 1.5rem);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .chart-card h3 {
            margin-bottom: 1rem;
            font-size: clamp(0.9rem, 3.5vw, 1.1rem);
        }

        .popup {
            position: fixed;
            top: 1rem;
            left: 1rem; /* Changed from right: 1rem to left: 1rem */
            background-color: var(--secondary-color);
            color: #fff;
            padding: clamp(0.5rem, 2vw, 0.75rem) clamp(1rem, 3vw, 1.5rem);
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

        .popup i.fa-check-circle,
        .popup i.fa-exclamation-triangle {
            font-size: clamp(1.2rem, 4vw, 1.4rem);
        }

        .popup .popup-close {
            cursor: pointer;
            font-size: clamp(1rem, 3.5vw, 1.2rem);
            transition: var(--transition);
        }

        .popup .popup-close:hover {
            color: #e2e8f0;
        }

        /* Mobile-specific styles */
        @media (max-width: 768px) {
            .sidebar {
                width: 260px;
                transform: translateX(100%);
            }

            .sidebar.collapsed {
                transform: translateX(100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                padding: 1rem;
            }

            .toggle-sidebar {
                position: fixed;
                top: 1rem;
                right: 1rem;
                z-index: 1100;
                padding: 0.5rem 0.75rem;
            }

            .sidebar.collapsed .toggle-sidebar {
                display: block;
            }

            .cards {
                grid-template-columns: 1fr;
            }

            .charts-container {
                grid-template-columns: 1fr;
            }
        }

        /* Tablet styles */
        @media (min-width: 769px) and (max-width: 1024px) {
            :root {
                --sidebar-width: 240px;
            }

            .sidebar {
                width: var(--sidebar-width);
                transform: translateX(0);
            }

            .sidebar.collapsed {
                width: 70px;
                transform: translateX(0);
            }

            .sidebar.collapsed .sidebar-header h2,
            .sidebar.collapsed ul li a span {
                display: none;
            }

            .main-content {
                margin-right: var(--sidebar-width);
            }

            .sidebar.collapsed ~ .main-content {
                margin-right: 70px;
            }

            .cards {
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            }
        }

        /* Desktop styles */
        @media (min-width: 1025px) {
            .main-content {
                margin-right: var(--sidebar-width);
            }

            .sidebar.collapsed ~ .main-content {
                margin-right: 70px;
            }

            .sidebar.collapsed {
                width: 70px;
                transform: translateX(0);
            }

            .sidebar.collapsed .sidebar-header h2,
            .sidebar.collapsed ul li a span {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include '../includes/sidebar.php'; ?>
        <main class="main-content">
            <h1>مرحبًا، <?php echo htmlspecialchars($_SESSION['vendor_name'] ?? 'تاجر'); ?></h1>
            <div class="cards">
                <div class="card">
                    <h3><i class="fas fa-chart-line"></i> إجمالي المبيعات</h3>
                    <p>5,230 جنية</p>
                    <div class="growth"><i class="fas fa-arrow-up"></i> 12%</div>
                </div>
                <div class="card">
                    <h3><i class="fas fa-box"></i> المنتجات النشطة</h3>
                    <p>42</p>
                    <div class="growth"><i class="fas fa-arrow-up"></i> 5%</div>
                </div>
                <div class="card">
                    <h3><i class="fas fa-truck"></i> الطلبات الجديدة</h3>
                    <p>15</p>
                    <div class="growth negative"><i class="fas fa-arrow-down"></i> 3%</div>
                </div>
                <div class="card">
                    <h3><i class="fas fa-exclamation-triangle"></i> المخزون المنخفض</h3>
                    <p>3</p>
                </div>
                <div class="card">
                    <h3><i class="fas fa-money-bill-wave"></i> متوسط قيمة الطلب</h3>
                    <p>348.67 جنية</p>
                </div>
                <div class="card">
                    <h3><i class="fas fa-eye"></i> زوار اليوم</h3>
                    <p>125</p>
                </div>
                <div class="card">
                    <h3><i class="fas fa-users"></i> العملاء الجدد</h3>
                    <p>8</p>
                </div>
            </div>
            <div class="charts-container">
                <div class="chart-card">
                    <h3><i class="fas fa-medal"></i> المنتجات الأكثر مبيعًا</h3>
                    <canvas id="topProductsChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3><i class="fas fa-user-crown"></i> أفضل العملاء</h3>
                    <canvas id="topCustomersChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3><i class="fas fa-coins"></i> إحصائيات المال</h3>
                    <canvas id="salesChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie"></i> حالة الطلبات</h3>
                    <canvas id="orderStatusChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3><i class="fas fa-chart-area"></i> اتجاه المبيعات</h3>
                    <canvas id="monthlySalesChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3><i class="fas fa-users"></i> الاحتفاظ بالعملاء</h3>
                    <canvas id="retentionChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3><i class="fas fa-boxes"></i> أداء الفئات</h3>
                    <canvas id="categoryPerformanceChart"></canvas>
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
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('collapsed');
            sidebar.classList.toggle('active');
        }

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

            const charts = [
                {
                    id: 'topProductsChart',
                    type: 'bar',
                    data: {
                        labels: ['المنتج أ', 'المنتج ب', 'المنتج ج', 'المنتج د', 'المنتج هـ'],
                        datasets: [{
                            label: 'عدد المبيعات',
                            data: [120, 95, 80, 70, 60],
                            backgroundColor: ['#563A9C', '#7B5BB8', '#A68CD1', '#28a745', '#f4b400'],
                            borderRadius: 4
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        scales: { x: { beginAtZero: true, grid: { display: false } }, y: { grid: { display: false } } },
                        plugins: { legend: { display: false } }
                    }
                },
                {
                    id: 'topCustomersChart',
                    type: 'bar',
                    data: {
                        labels: ['العميل 1', 'العميل 2', 'العميل 3', 'العميل 4'],
                        datasets: [{
                            label: 'إجمالي الإنفاق (ريال)',
                            data: [1500, 1250, 900, 750],
                            backgroundColor: ['#563A9C', '#7B5BB8', '#A68CD1', '#28a745'],
                            borderRadius: 4
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        scales: { x: { beginAtZero: true, grid: { display: false } }, y: { grid: { display: false } } },
                        plugins: { legend: { display: false } }
                    }
                },
                {
                    id: 'salesChart',
                    type: 'line',
                    data: {
                        labels: ['1', '5', '10', '15', '20', '25', '30'],
                        datasets: [{
                            label: 'المبيعات (ريال)',
                            data: [200, 350, 280, 420, 300, 480, 550],
                            fill: true,
                            backgroundColor: 'rgba(86, 58, 156, 0.1)',
                            borderColor: '#563A9C',
                            tension: 0.4,
                            pointBackgroundColor: '#563A9C'
                        }]
                    },
                    options: {
                        scales: { y: { beginAtZero: true, grid: { color: '#e2e8f0' } }, x: { grid: { display: false } } },
                        plugins: { legend: { display: false } }
                    }
                },
                {
                    id: 'orderStatusChart',
                    type: 'pie',
                    data: {
                        labels: ['قيد المعالجة', 'تم الشحن', 'تم التوصيل', 'ملغى'],
                        datasets: [{
                            data: [30, 25, 40, 5],
                            backgroundColor: ['#563A9C', '#7B5BB8', '#28a745', '#f4b400'],
                            hoverOffset: 12
                        }]
                    },
                    options: {
                        plugins: { legend: { position: 'bottom', labels: { font: { size: 12 }, padding: 15 } } }
                    }
                },
                {
                    id: 'monthlySalesChart',
                    type: 'line',
                    data: {
                        labels: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو'],
                        datasets: [{
                            label: 'المبيعات (ريال)',
                            data: [3200, 4500, 3800, 5200, 4700, 6000],
                            fill: true,
                            backgroundColor: 'rgba(86, 58, 156, 0.1)',
                            borderColor: '#563A9C',
                            tension: 0.3,
                            pointBackgroundColor: '#563A9C'
                        }]
                    },
                    options: {
                        scales: { y: { beginAtZero: true, grid: { color: '#e2e8f0' } }, x: { grid: { display: false } } },
                        plugins: { legend: { display: false } }
                    }
                },
                {
                    id: 'retentionChart',
                    type: 'line',
                    data: {
                        labels: ['الأسبوع 1', 'الأسبوع 2', 'الأسبوع 3', 'الأسبوع 4'],
                        datasets: [{
                            label: 'معدل الاحتفاظ (%)',
                            data: [85, 78, 82, 90],
                            backgroundColor: '#563A9C',
                            borderColor: '#563A9C',
                            fill: false,
                            tension: 0.3
                        }]
                    },
                    options: {
                        scales: { y: { beginAtZero: true, max: 100, grid: { color: '#e2e8f0' } }, x: { grid: { display: false } } },
                        plugins: { legend: { display: false } }
                    }
                },
                {
                    id: 'categoryPerformanceChart',
                    type: 'bar',
                    data: {
                        labels: ['إلكترونيات', 'ملابس', 'أدوات منزلية', 'مستحضرات تجميل'],
                        datasets: [{
                            label: 'المبيعات (ريال)',
                            data: [2500, 1800, 1500, 1200],
                            backgroundColor: ['#563A9C', '#7B5BB8', '#A68CD1', '#28a745'],
                            borderRadius: 4
                        }]
                    },
                    options: {
                        scales: { y: { beginAtZero: true, grid: { color: '#e2e8f0' } }, x: { grid: { display: false } } },
                        plugins: { legend: { display: false } }
                    }
                }
            ];

            charts.forEach(chart => {
                new Chart(document.getElementById(chart.id).getContext('2d'), {
                    type: chart.type,
                    data: chart.data,
                    options: chart.options
                });
            });
        }

        window.addEventListener('load', () => {
            showPopup('مرحبًا بك في لوحة تحكم التاجر!');
            renderCharts();
        });
    </script>
</body>
</html>