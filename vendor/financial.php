<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الحسابات المالية | سوق</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" integrity="sha512-..." crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Flatpickr for Advanced Date Picker -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/ar.js"></script>
    <!-- SheetJS for Excel Export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <!-- jsPDF for PDF Export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.23/jspdf.plugin.autotable.min.js"></script>
    <!-- Chart.js for Charts -->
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
            --sidebar-collapsed-width: 0;
            --dark-bg: #121212;
            --dark-card-bg: #1e1e1e;
            --dark-text: #e0e0e0;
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
            line-height: 1.6;
            overflow-x: hidden;
            transition: var(--transition);
        }

        body.dark-mode {
            background-color: var(--dark-bg);
            color: var(--dark-text);
        }

        body.dark-mode .card,
        body.dark-mode .table-container,
        body.dark-mode .chart-card,
        body.dark-mode .budget-container,
        body.dark-mode .reports-container,
        body.dark-mode .modal-content {
            background-color: var(--dark-card-bg);
            color: var(--dark-text);
        }

        body.dark-mode th {
            background-color: #2a2a2a;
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
            padding: 1.5rem 0;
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

        body.dark-mode .sidebar {
            background-color: #1a1a1a;
        }

        .sidebar.collapsed {
            width: var(--sidebar-collapsed-width);
            transform: translateX(100%);
            display: none;
        }

        .sidebar-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h2 {
            font-size: clamp(1.2rem, 4vw, 1.4rem);
        }

        .sidebar ul {
            list-style: none;
            width: 100%;
        }

        .sidebar ul li a {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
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
            padding: 0.6rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.2rem;
            transition: var(--transition);
            display: flex;
            align-items: center;
            position: fixed;
            top: 1.5rem;
            right: 1.5rem;
            z-index: 1100;
        }

        .toggle-sidebar:hover {
            background: #7b5bb8;
        }

        .main-content {
            flex: 1;
            padding: clamp(1.5rem, 5vw, 2.5rem);
            background-color: #f8fafc;
            transition: var(--transition);
            width: 100%;
            margin-right: 0;
        }

        body.dark-mode .main-content {
            background-color: var(--dark-bg);
        }

        .sidebar.collapsed ~ .main-content {
            margin-right: 0;
        }

        .main-content h1 {
            font-size: clamp(1.8rem, 6vw, 2rem);
            font-weight: 600;
            margin-bottom: clamp(1.5rem, 4vw, 2rem);
            text-align: right;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(clamp(180px, 45vw, 240px), 1fr));
            gap: clamp(1rem, 3vw, 1.5rem);
            margin-bottom: clamp(2rem, 6vw, 3rem);
        }

        .card {
            background: var(--card-bg);
            padding: clamp(1.5rem, 4vw, 2rem);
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
            margin-bottom: 1rem;
            font-size: clamp(1rem, 3.5vw, 1.2rem);
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.5rem;
        }

        body.dark-mode .card h3 {
            color: #e0e0e0;
        }

        .card h3 i {
            color: #fff;
            font-size: clamp(0.9rem, 3vw, 1rem);
            background: var(--primary-color);
            padding: 0.6rem;
            border-radius: 50%;
            width: 2.2rem;
            height: 2.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .card p {
            font-size: clamp(1.6rem, 5vw, 2rem);
            font-weight: 700;
            color: var(--text-color);
            margin: 1rem 0 0.5rem;
        }

        .table-container {
            background: var(--card-bg);
            padding: clamp(1.5rem, 4vw, 2rem);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        .filters {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .filters input,
        .filters select {
            padding: 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: clamp(0.9rem, 3vw, 1rem);
            font-family: 'Noto Kufi Arabic', sans-serif;
            background-color: #fff;
        }

        body.dark-mode .filters input,
        body.dark-mode .filters select {
            background-color: #2a2a2a;
            color: #e0e0e0;
            border-color: #444;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: clamp(0.9rem, 3vw, 1rem);
        }

        th, td {
            padding: 1rem;
            text-align: right;
            border-bottom: 1px solid #e2e8f0;
        }

        body.dark-mode th,
        body.dark-mode td {
            border-bottom: 1px solid #444;
        }

        th {
            background-color: var(--primary-color);
            color: #fff;
            font-weight: 600;
        }

        td {
            color: var(--text-color);
        }

        body.dark-mode td {
            color: var(--dark-text);
        }

        .actions {
            display: flex;
            gap: 0.75rem;
            justify-content: flex-end;
        }

        .btn {
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            text-decoration: none;
            font-size: clamp(0.9rem, 2.5vw, 1rem);
            transition: var(--transition);
            cursor: pointer;
            border: none;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: #fff;
        }

        .btn-primary:hover {
            background-color: #7b5bb8;
        }

        .btn-danger {
            background-color: #dc3545;
            color: #fff;
        }

        .btn-danger:hover {
            background-color: #c82333;
        }

        .btn-export {
            background-color: #17a2b8;
            color: #fff;
            margin-left: 0.75rem;
        }

        .btn-export:hover {
            background-color: #138496;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1200;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--card-bg);
            padding: clamp(1.5rem, 4vw, 2rem);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            width: min(90%, 600px);
            text-align: right;
        }

        .modal-content h2 {
            margin-bottom: 1.5rem;
            font-size: clamp(1.4rem, 4vw, 1.6rem);
        }

        .modal-content form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .modal-content label {
            font-weight: 500;
            font-size: clamp(1rem, 3vw, 1.1rem);
        }

        .modal-content input,
        .modal-content select,
        .modal-content textarea {
            padding: 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: clamp(0.9rem, 3vw, 1rem);
            font-family: 'Noto Kufi Arabic', sans-serif;
        }

        body.dark-mode .modal-content input,
        body.dark-mode .modal-content select,
        body.dark-mode .modal-content textarea {
            background-color: #2a2a2a;
            color: #e0e0e0;
            border-color: #444;
        }

        .modal-content .btn {
            align-self: flex-end;
        }

        .modal-close {
            background: #dc3545;
            color: #fff;
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            cursor: pointer;
            text-align: center;
            margin-top: 1rem;
        }

        .modal-close:hover {
            background: #c82333;
        }

        .popup {
            position: fixed;
            top: 1.5rem;
            right: 1.5rem;
            background-color: var(--secondary-color);
            color: #fff;
            padding: clamp(0.75rem, 2vw, 1rem) clamp(1.5rem, 3vw, 2rem);
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            gap: 1rem;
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
            font-size: clamp(1.4rem, 4vw, 1.6rem);
        }

        .popup .popup-close {
            cursor: pointer;
            font-size: clamp(1.2rem, 3.5vw, 1.4rem);
            transition: var(--transition);
        }

        .popup .popup-close:hover {
            color: #e2e8f0;
        }

        .charts-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(clamp(280px, 80vw, 320px), 1fr));
            gap: clamp(1rem, 3vw, 1.5rem);
            margin-bottom: 2rem;
        }

        .chart-card {
            background: var(--card-bg);
            padding: clamp(1.5rem, 4vw, 2rem);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .chart-card h3 {
            margin-bottom: 1.5rem;
            font-size: clamp(1rem, 3.5vw, 1.2rem);
            text-align: right;
        }

        .budget-container {
            background: var(--card-bg);
            padding: clamp(1.5rem, 4vw, 2rem);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        .budget-table {
            width: 100%;
            border-collapse: collapse;
        }

        .budget-table th, .budget-table td {
            padding: 1rem;
            text-align: right;
            border-bottom: 1px solid #e2e8f0;
        }

        .budget-table th {
            background-color: var(--primary-color);
            color: #fff;
        }

        .budget-warning {
            color: #dc3545;
            font-weight: bold;
        }

        .reports-container {
            background: var(--card-bg);
            padding: clamp(1.5rem, 4vw, 2rem);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        .reports-container select {
            margin-bottom: 1.5rem;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
        }

        .report-table th, .report-table td {
            padding: 1rem;
            text-align: right;
            border-bottom: 1px solid #e2e8f0;
        }

        .report-table th {
            background-color: var(--primary-color);
            color: #fff;
        }

        .theme-toggle {
            position: fixed;
            top: 1.5rem;
            left: 1.5rem;
            background: var(--primary-color);
            color: #fff;
            border: none;
            padding: 0.6rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.2rem;
            transition: var(--transition);
            z-index: 1100;
        }

        .theme-toggle:hover {
            background: #7b5bb8;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 260px;
                transform: translateX(100%);
            }

            .sidebar.active {
                transform: translateX(0);
                display: flex;
            }

            .main-content {
                padding: 1.5rem;
            }

            .cards {
                grid-template-columns: 1fr;
            }

            .filters {
                flex-direction: column;
                align-items: flex-end;
            }

            .charts-container {
                grid-template-columns: 1fr;
            }

            table {
                font-size: 0.85rem;
            }

            th, td {
                padding: 0.75rem;
            }

            .actions {
                flex-direction: column;
                gap: 0.5rem;
            }
        }

        @media (min-width: 769px) {
            .toggle-sidebar {
                display: none;
            }

            .sidebar {
                width: var(--sidebar-width);
            }

            .main-content {
                margin-right: var(--sidebar-width);
            }

            .cards {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php 
            include '../includes/sidebar.php'; 
        ?>

        <!-- Main Content -->
        <main class="main-content">
            <button class="toggle-sidebar" onclick="toggleSidebar()" aria-label="تبديل الشريط الجانبي">
                <i class="fas fa-bars"></i>
            </button>
            <h1>إدارة الحسابات المالية</h1>
            <!-- Theme Toggle -->
            <button class="theme-toggle" onclick="toggleTheme()" aria-label="تبديل الوضع">
                <i class="fas fa-moon"></i>
            </button>
            <!-- Financial Summary -->
            <div class="cards">
                <div class="card">
                    <h3><i class="fas fa-money-bill-wave"></i>إجمالي الإيرادات</h3>
                    <p id="totalRevenue">0 جنيه</p>
                </div>
                <div class="card">
                    <h3><i class="fas fa-shopping-cart"></i>إجمالي المصروفات</h3>
                    <p id="totalExpenses">0 جنيه</p>
                </div>
                <div class="card">
                    <h3><i class="fas fa-balance-scale"></i>الرصيد الصافي</h3>
                    <p id="netBalance">0 جنيه</p>
                </div>
                <div class="card">
                    <h3><i class="fas fa-percentage"></i>نسبة المصروفات</h3>
                    <p id="expenseRatio">0%</p>
                </div>
            </div>

            <!-- Charts -->
            <div class="charts-container">
                <div class="chart-card">
                    <h3>الإيرادات مقابل المصروفات</h3>
                    <canvas id="revenueVsExpenseChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3>توزيع المصروفات حسب الفئة</h3>
                    <canvas id="expenseCategoryChart"></canvas>
                </div>
            </div>

            <!-- Budget Management -->
            <div class="budget-container">
                <h2>إدارة الميزانية</h2>
                <table class="budget-table">
                    <thead>
                        <tr>
                            <th>الفئة</th>
                            <th>الميزانية (جنيه)</th>
                            <th>الإنفاق (جنيه)</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody id="budgetTable">
                        <!-- Populated dynamically -->
                    </tbody>
                </table>
                <button class="btn btn-primary" style="margin-top: 1.5rem;" onclick="openBudgetModal()">إضافة ميزانية</button>
            </div>

            <!-- Financial Reports -->
            <div class="reports-container">
                <h2>التقارير المالية</h2>
                <select id="reportPeriod" onchange="generateReport()">
                    <option value="daily">يومي</option>
                    <option value="weekly">أسبوعي</option>
                    <option value="monthly" selected>شهري</option>
                </select>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>الفترة</th>
                            <th>الإيرادات (جنيه)</th>
                            <th>المصروفات (جنيه)</th>
                            <th>الرصيد الصافي (جنيه)</th>
                        </tr>
                    </thead>
                    <tbody id="reportTable">
                        <!-- Populated dynamically -->
                    </tbody>
                </table>
                <button class="btn btn-export" style="margin-top: 1.5rem;" onclick="exportReport()">تصدير التقرير</button>
            </div>

            <!-- Transactions Table -->
            <div class="table-container">
                <div class="filters">
                    <input type="text" id="searchDateRange" placeholder="نطاق التاريخ" aria-label="البحث بنطاق التاريخ">
                    <input type="text" id="searchDescription" placeholder="البحث بالوصف" aria-label="البحث بالوصف">
                    <select id="searchType" onchange="filterTransactions()" aria-label="تصفية حسب النوع">
                        <option value="">جميع الأنواع</option>
                        <option value="revenue">إيرادات</option>
                        <option value="expense">مصروفات</option>
                    </select>
                    <select id="searchCategory" onchange="filterTransactions()" aria-label="تصفية حسب الفئة">
                        <option value="">جميع الفئات</option>
                        <option value="rent">إيجار</option>
                        <option value="salaries">رواتب</option>
                        <option value="purchases">مشتريات</option>
                        <option value="utilities">خدمات</option>
                        <option value="other">أخرى</option>
                    </select>
                    <select id="currency" onchange="changeCurrency()" aria-label="اختيار العملة">
                        <option value="EGP">جنيه مصري</option>
                        <option value="USD">دولار أمريكي</option>
                        <option value="EUR">يورو</option>
                    </select>
                    <button class="btn btn-primary" onclick="openModal()">إضافة معاملة جديدة</button>
                    <button class="btn btn-export" onclick="exportToExcel()">تصدير إلى Excel</button>
                    <button class="btn btn-export" onclick="exportToPDF()">تصدير إلى PDF</button>
                </div>
                <table id="transactionsTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>التاريخ</th>
                            <th>الوصف</th>
                            <th>النوع</th>
                            <th>الفئة</th>
                            <th>المبلغ</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Populated dynamically -->
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Transaction Modal -->
    <div class="modal" id="transactionModal">
        <div class="modal-content">
            <h2 id="modalTitle">إضافة معاملة جديدة</h2>
            <form id="transactionForm">
                <label for="date">التاريخ</label>
                <input type="text" id="date" name="date" required aria-required="true">

                <label for="description">الوصف</label>
                <textarea id="description" name="description" required rows="3" aria-required="true"></textarea>

                <label for="type">النوع</label>
                <select id="type" name="type" required onchange="toggleCategory()" aria-required="true">
                    <option value="revenue">إيراد</option>
                    <option value="expense">مصروف</option>
                </select>

                <label for="category" id="categoryLabel" style="display: none;">الفئة</label>
                <select id="category" name="category" style="display: none;" aria-required="false">
                    <option value="">اختر الفئة</option>
                    <option value="rent">إيجار</option>
                    <option value="salaries">رواتب</option>
                    <option value="purchases">مشتريات</option>
                    <option value="utilities">خدمات</option>
                    <option value="other">أخرى</option>
                </select>

                <label for="amount">المبلغ</label>
                <input type="number" id="amount" name="amount" step="0.01" min="0" required aria-required="true">

                <input type="hidden" id="transactionId">
                <button type="submit" class="btn btn-primary">حفظ</button>
            </form>
            <div class="modal-close" onclick="closeModal()">إغلاق</div>
        </div>
    </div>

    <!-- Budget Modal -->
    <div class="modal" id="budgetModal">
        <div class="modal-content">
            <h2 id="budgetModalTitle">إضافة ميزانية</h2>
            <form id="budgetForm">
                <label for="budgetCategory">الفئة</label>
                <select id="budgetCategory" name="budgetCategory" required aria-required="true">
                    <option value="rent">إيجار</option>
                    <option value="salaries">رواتب</option>
                    <option value="purchases">مشتريات</option>
                    <option value="utilities">خدمات</option>
                    <option value="other">أخرى</option>
                </select>

                <label for="budgetAmount">الميزانية</label>
                <input type="number" id="budgetAmount" name="budgetAmount" step="0.01" min="0" required aria-required="true">

                <input type="hidden" id="budgetId">
                <button type="submit" class="btn btn-primary">حفظ</button>
            </form>
            <div class="modal-close" onclick="closeBudgetModal()">إغلاق</div>
        </div>
    </div>

    <!-- Notification Popup -->
    <div class="popup" id="dashboardPopup" role="alert" aria-live="assertive">
        <i class="fas fa-check-circle"></i>
        <span id="popupMessage"></span>
        <i class="fas fa-times popup-close" onclick="closePopup()" aria-label="إغلاق الإشعار"></i>
    </div>

    <script>
        // Sample Data
        let transactions = [
            { id: 1, date: "2025-04-01", description: "بيع منتجات", type: "revenue", category: "", amount: 5000, currency: "EGP" },
            { id: 2, date: "2025-04-02", description: "دفع إيجار", type: "expense", category: "rent", amount: 2000, currency: "EGP" },
            { id: 3, date: "2025-04-03", description: "رواتب الموظفين", type: "expense", category: "salaries", amount: 3000, currency: "EGP" }
        ];

        let budgets = [
            { id: 1, category: "rent", amount: 2500, currency: "EGP" },
            { id: 2, category: "salaries", amount: 5000, currency: "EGP" }
        ];

        let revenueVsExpenseChart = null;
        let expenseCategoryChart = null;
        let currentCurrency = "EGP";
        const exchangeRates = {
            EGP: 1,
            USD: 0.021, // 1 EGP = 0.021 USD
            EUR: 0.019  // 1 EGP = 0.019 EUR
        };

        // Initialize Flatpickr
        flatpickr("#date", {
            dateFormat: "Y-m-d",
            locale: "ar",
            maxDate: "today"
        });

        flatpickr("#searchDateRange", {
            mode: "range",
            dateFormat: "Y-m-d",
            locale: "ar",
            onChange: function(selectedDates) {
                if (selectedDates.length === 2) {
                    filterTransactions();
                }
            }
        });

        // Theme Toggle
        function toggleTheme() {
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('theme', document.body.classList.contains('dark-mode') ? 'dark' : 'light');
        }

        // Load Theme
        if (localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
        }

        // Sidebar Toggle
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const toggleIcon = document.querySelector('.toggle-sidebar i');
            sidebar.classList.toggle('collapsed');
            sidebar.classList.toggle('active');
            
            // تحديث الأيقونة بناءً على حالة الشريط الجانبي
            if (sidebar.classList.contains('collapsed')) {
                toggleIcon.classList.remove('fa-times');
                toggleIcon.classList.add('fa-bars');
            } else {
                toggleIcon.classList.remove('fa-bars');
                toggleIcon.classList.add('fa-times');
            }
        }

        // Popup Notifications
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

        // Transaction Modal
        function toggleCategory() {
            const type = document.getElementById('type').value;
            const categoryLabel = document.getElementById('categoryLabel');
            const categorySelect = document.getElementById('category');
            if (type === 'expense') {
                categoryLabel.style.display = 'block';
                categorySelect.style.display = 'block';
                categorySelect.required = true;
            } else {
                categoryLabel.style.display = 'none';
                categorySelect.style.display = 'none';
                categorySelect.required = false;
            }
        }

        function openModal(transaction = null) {
            const modal = document.getElementById('transactionModal');
            const form = document.getElementById('transactionForm');
            const title = document.getElementById('modalTitle');

            if (transaction) {
                title.textContent = 'تعديل المعاملة';
                form.date.value = transaction.date;
                form.description.value = transaction.description;
                form.type.value = transaction.type;
                form.category.value = transaction.category || '';
                form.amount.value = transaction.amount;
                form.transactionId.value = transaction.id;
                toggleCategory();
            } else {
                title.textContent = 'إضافة معاملة جديدة';
                form.reset();
                form.transactionId.value = '';
                form.date.value = new Date().toISOString().split('T')[0];
                toggleCategory();
            }

            modal.style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('transactionModal').style.display = 'none';
        }

        // Budget Modal
        function openBudgetModal(budget = null) {
            const modal = document.getElementById('budgetModal');
            const form = document.getElementById('budgetForm');
            const title = document.getElementById('budgetModalTitle');

            if (budget) {
                title.textContent = 'تعديل الميزانية';
                form.budgetCategory.value = budget.category;
                form.budgetAmount.value = budget.amount;
                form.budgetId.value = budget.id;
            } else {
                title.textContent = 'إضافة ميزانية';
                form.reset();
                form.budgetId.value = '';
            }

            modal.style.display = 'flex';
        }

        function closeBudgetModal() {
            document.getElementById('budgetModal').style.display = 'none';
        }

        // Currency Conversion
        function convertAmount(amount, fromCurrency, toCurrency) {
            if (fromCurrency === toCurrency) return amount;
            const amountInEGP = amount / exchangeRates[fromCurrency];
            return amountInEGP * exchangeRates[toCurrency];
        }

        function changeCurrency() {
            currentCurrency = document.getElementById('currency').value;
            transactions = transactions.map(t => ({
                ...t,
                amount: convertAmount(t.amount, t.currency, currentCurrency),
                currency: currentCurrency
            }));
            budgets = budgets.map(b => ({
                ...b,
                amount: convertAmount(b.amount, b.currency, currentCurrency),
                currency: currentCurrency
            }));
            filterTransactions();
            renderBudgets();
            generateReport();
        }

        // Financial Calculations
        function calculateSummary(filteredTransactions = transactions) {
            try {
                const totalRevenue = filteredTransactions
                    .filter(t => t.type === 'revenue')
                    .reduce((sum, t) => sum + parseFloat(t.amount), 0);
                const totalExpenses = filteredTransactions
                    .filter(t => t.type === 'expense')
                    .reduce((sum, t) => sum + parseFloat(t.amount), 0);
                const netBalance = totalRevenue - totalExpenses;
                const expenseRatio = totalRevenue ? (totalExpenses / totalRevenue) * 100 : 0;

                document.getElementById('totalRevenue').textContent = `${totalRevenue.toFixed(2)} ${currentCurrency}`;
                document.getElementById('totalExpenses').textContent = `${totalExpenses.toFixed(2)} ${currentCurrency}`;
                document.getElementById('netBalance').textContent = `${netBalance.toFixed(2)} ${currentCurrency}`;
                document.getElementById('expenseRatio').textContent = `${expenseRatio.toFixed(2)}%`;

                if (totalRevenue > convertAmount(10000, 'EGP', currentCurrency)) {
                    showPopup('تم تسجيل إيرادات كبيرة!', false);
                }
                if (netBalance < 0) {
                    showPopup('الرصيد الصافي سلبي!', true);
                }
            } catch (error) {
                showPopup('خطأ في حساب الملخص المالي', true);
            }
        }

        // Filter Transactions
        function filterTransactions() {
            let filteredTransactions = transactions;
            const dateRange = document.getElementById('searchDateRange').value.split(' to ');
            const searchDescription = document.getElementById('searchDescription').value.toLowerCase();
            const searchType = document.getElementById('searchType').value;
            const searchCategory = document.getElementById('searchCategory').value;

            if (dateRange.length === 2) {
                const startDate = new Date(dateRange[0]);
                const endDate = new Date(dateRange[1]);
                filteredTransactions = filteredTransactions.filter(t => {
                    const tDate = new Date(t.date);
                    return tDate >= startDate && tDate <= endDate;
                });
            }

            if (searchDescription) {
                filteredTransactions = filteredTransactions.filter(t => 
                    t.description.toLowerCase().includes(searchDescription)
                );
            }

            if (searchType) {
                filteredTransactions = filteredTransactions.filter(t => t.type === searchType);
            }

            if (searchCategory) {
                filteredTransactions = filteredTransactions.filter(t => t.category === searchCategory);
            }

            renderTransactions(filteredTransactions);
            calculateSummary(filteredTransactions);
            updateCharts(filteredTransactions);
        }

        // Render Transactions
        function renderTransactions(filteredTransactions = transactions) {
            const tbody = document.querySelector('#transactionsTable tbody');
            tbody.innerHTML = '';

            filteredTransactions.forEach((transaction, index) => {
                const categoryText = transaction.category ? {
                    rent: 'إيجار',
                    salaries: 'رواتب',
                    purchases: 'مشتريات',
                    utilities: 'خدمات',
                    other: 'أخرى'
                }[transaction.category] || '' : '';

                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${index + 1}</td>
                    <td>${transaction.date}</td>
                    <td>${transaction.description}</td>
                    <td>${transaction.type === 'revenue' ? 'إيراد' : 'مصروف'}</td>
                    <td>${categoryText}</td>
                    <td>${parseFloat(transaction.amount).toFixed(2)} ${currentCurrency}</td>
                    <td class="actions">
                        <button class="btn btn-primary" onclick="openModal(transactions[${transactions.indexOf(transaction)}])" aria-label="تعديل المعاملة">تعديل</button>
                        <button class="btn btn-danger" onclick="deleteTransaction(${transaction.id})" aria-label="حذف المعاملة">حذف</button>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }

        // Render Budgets
        function renderBudgets() {
            const tbody = document.getElementById('budgetTable');
            tbody.innerHTML = '';

            budgets.forEach((budget, index) => {
                const categoryText = {
                    rent: 'إيجار',
                    salaries: 'رواتب',
                    purchases: 'مشتريات',
                    utilities: 'خدمات',
                    other: 'أخرى'
                }[budget.category];

                const spent = transactions
                    .filter(t => t.type === 'expense' && t.category === budget.category)
                    .reduce((sum, t) => sum + parseFloat(convertAmount(t.amount, t.currency, currentCurrency)), 0);

                const status = spent > budget.amount ? 'تجاوز الميزانية' : 'ضمن الميزانية';
                const statusClass = spent > budget.amount ? 'budget-warning' : '';

                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${categoryText}</td>
                    <td>${parseFloat(budget.amount).toFixed(2)} ${currentCurrency}</td>
                    <td>${parseFloat(spent).toFixed(2)} ${currentCurrency}</td>
                    <td class="${statusClass}">${status}</td>
                    <td class="actions">
                        <button class="btn btn-primary" onclick="openBudgetModal(budgets[${index}])" aria-label="تعديل الميزانية">تعديل</button>
                        <button class="btn btn-danger" onclick="deleteBudget(${budget.id})" aria-label="حذف الميزانية">حذف</button>
                    </td>
                `;
                tbody.appendChild(tr);

                if (spent > budget.amount) {
                    showPopup(`تم تجاوز ميزانية ${categoryText} بقيمة ${(spent - budget.amount).toFixed(2)} ${currentCurrency}!`, true);
                }
            });
        }

        // Delete Transaction
        function deleteTransaction(id) {
            if (confirm('هل أنت متأكد من حذف هذه المعاملة؟')) {
                transactions = transactions.filter(transaction => transaction.id !== id);
                filterTransactions();
                renderBudgets();
                showPopup('تم حذف المعاملة بنجاح');
            }
        }

        // Delete Budget
        function deleteBudget(id) {
            if (confirm('هل أنت متأكد من حذف هذه الميزانية؟')) {
                budgets = budgets.filter(budget => budget.id !== id);
                renderBudgets();
                showPopup('تم حذف الميزانية بنجاح');
            }
        }

        // Update Charts
        function updateCharts(filteredTransactions = transactions) {
            try {
                const revenue = filteredTransactions
                    .filter(t => t.type === 'revenue')
                    .reduce((sum, t) => sum + parseFloat(t.amount), 0);
                const expense = filteredTransactions
                    .filter(t => t.type === 'expense')
                    .reduce((sum, t) => sum + parseFloat(t.amount), 0);

                if (revenueVsExpenseChart) {
                    revenueVsExpenseChart.destroy();
                }

                revenueVsExpenseChart = new Chart(document.getElementById('revenueVsExpenseChart'), {
                    type: 'bar',
                    data: {
                        labels: ['الإيرادات', 'المصروفات'],
                        datasets: [{
                            label: `المبلغ (${currentCurrency})`,
                            data: [revenue, expense],
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderColor: ['#28a745', '#dc3545'],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        plugins: {
                            legend: { display: false },
                            title: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return `${context.raw.toFixed(2)} ${currentCurrency}`;
                                    }
                                }
                            }
                        },
                        scales: {
                            y: { beginAtZero: true }
                        }
                    }
                });

                const expenseByCategory = {
                    rent: 0,
                    salaries: 0,
                    purchases: 0,
                    utilities: 0,
                    other: 0
                };

                filteredTransactions
                    .filter(t => t.type === 'expense')
                    .forEach(t => {
                        if (expenseByCategory.hasOwnProperty(t.category)) {
                            expenseByCategory[t.category] += parseFloat(t.amount);
                        }
                    });

                if (expenseCategoryChart) {
                    expenseCategoryChart.destroy();
                }

                expenseCategoryChart = new Chart(document.getElementById('expenseCategoryChart'), {
                    type: 'pie',
                    data: {
                        labels: ['إيجار', 'رواتب', 'مشتريات', 'خدمات', 'أخرى'],
                        datasets: [{
                            data: [
                                expenseByCategory.rent,
                                expenseByCategory.salaries,
                                expenseByCategory.purchases,
                                expenseByCategory.utilities,
                                expenseByCategory.other
                            ],
                            backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF']
                        }]
                    },
                    options: {
                        plugins: {
                            legend: { position: 'right' },
                            title: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return `${context.raw.toFixed(2)} ${currentCurrency}`;
                                    }
                                }
                            }
                        }
                    }
                });
            } catch (error) {
                showPopup('خطأ في تحديث الرسوم البيانية', true);
            }
        }

        // Generate Report
        function generateReport() {
            try {
                const period = document.getElementById('reportPeriod').value;
                const tbody = document.getElementById('reportTable');
                tbody.innerHTML = '';

                const today = new Date();
                let periods = [];

                if (period === 'daily') {
                    for (let i = 0; i < 7; i++) {
                        const date = new Date(today);
                        date.setDate(today.getDate() - i);
                        periods.push(date.toISOString().split('T')[0]);
                    }
                } else if (period === 'weekly') {
                    for (let i = 0; i < 4; i++) {
                        const date = new Date(today);
                        date.setDate(today.getDate() - i * 7);
                        periods.push(date.toISOString().split('T')[0]);
                    }
                } else if (period === 'monthly') {
                    for (let i = 0; i < 6; i++) {
                        const date = new Date(today);
                        date.setMonth(today.getMonth() - i);
                        periods.push(`${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`);
                    }
                }

                periods.forEach(p => {
                    let filtered;
                    if (period === 'daily') {
                        filtered = transactions.filter(t => t.date === p);
                    } else if (period === 'weekly') {
                        const start = new Date(p);
                        const end = new Date(start);
                        end.setDate(start.getDate() + 6);
                        filtered = transactions.filter(t => {
                            const tDate = new Date(t.date);
                            return tDate >= start && tDate <= end;
                        });
                    } else if (period === 'monthly') {
                        filtered = transactions.filter(t => t.date.startsWith(p));
                    }

                    const revenue = filtered
                        .filter(t => t.type === 'revenue')
                        .reduce((sum, t) => sum + parseFloat(t.amount), 0);
                    const expense = filtered
                        .filter(t => t.type === 'expense')
                        .reduce((sum, t) => sum + parseFloat(t.amount), 0);
                    const net = revenue - expense;

                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${p}</td>
                        <td>${revenue.toFixed(2)} ${currentCurrency}</td>
                        <td>${expense.toFixed(2)} ${currentCurrency}</td>
                        <td>${net.toFixed(2)} ${currentCurrency}</td>
                    `;
                    tbody.appendChild(tr);
                });
            } catch (error) {
                showPopup('خطأ في إنشاء التقرير', true);
            }
        }

        // Export Report
        function exportReport() {
            try {
                const period = document.getElementById('reportPeriod').value;
                const periods = Array.from(document.querySelectorAll('#reportTable tr')).map(tr => {
                    const cells = tr.querySelectorAll('td');
                    return {
                        period: cells[0].textContent,
                        revenue: cells[1].textContent.replace(` ${currentCurrency}`, ''),
                        expenses: cells[2].textContent.replace(` ${currentCurrency}`, ''),
                        net: cells[3].textContent.replace(` ${currentCurrency}`, '')
                    };
                });

                const { jsPDF } = window.jspdf;
                const doc = new jsPDF();

                doc.addFileToVFS('Amiri-Regular.ttf', '/* Amiri Font Base64 */');
                doc.addFont('Amiri-Regular.ttf', 'Amiri', 'normal');
                doc.setFont('Amiri');
                doc.setFontSize(16);
                doc.text(`التقرير المالي (${period === 'daily' ? 'يومي' : period === 'weekly' ? 'أسبوعي' : 'شهري'})`, 190, 10, { align: 'right' });

                doc.autoTable({
                    head: [['الفترة', `الإيرادات (${currentCurrency})`, `المصروفات (${currentCurrency})`, `الرصيد الصافي (${currentCurrency})`]],
                    body: periods.map(p => [p.period, p.revenue, p.expenses, p.net]),
                    startY: 20,
                    styles: { font: 'Amiri', halign: 'right', fontSize: 10 },
                    headStyles: { fillColor: [86, 58, 156] },
                    margin: { right: 10, left: 10 }
                });

                doc.save(`تقرير_مالي_${period}.pdf`);
            } catch (error) {
                showPopup('خطأ في تصدير التقرير', true);
            }
        }

        // Export to Excel
        function exportToExcel() {
            try {
                const filteredTransactions = getFilteredTransactions();
                const data = filteredTransactions.map((t, index) => ({
                    '#': index + 1,
                    'التاريخ': t.date,
                    'الوصف': t.description,
                    'النوع': t.type === 'revenue' ? 'إيراد' : 'مصروف',
                    'الفئة': t.category ? {
                        rent: 'إيجار',
                        salaries: 'رواتب',
                        purchases: 'مشتريات',
                        utilities: 'خدمات',
                        other: 'أخرى'
                    }[t.category] : '',
                    [`المبلغ (${currentCurrency})`]: parseFloat(t.amount).toFixed(2)
                }));

                const worksheet = XLSX.utils.json_to_sheet(data);
                const workbook = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(workbook, worksheet, 'المعاملات');
                XLSX.writeFile(workbook, 'المعاملات_المالية.xlsx');
            } catch (error) {
                showPopup('خطأ في تصدير Excel', true);
            }
        }

        // Export to PDF
        function exportToPDF() {
            try {
                const filteredTransactions = getFilteredTransactions();
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF();

                doc.addFileToVFS('Amiri-Regular.ttf', '/* Amiri Font Base64 */');
                doc.addFont('Amiri-Regular.ttf', 'Amiri', 'normal');
                doc.setFont('Amiri');
                doc.setFontSize(16);
                doc.text('المعاملات المالية', 190, 10, { align: 'right' });

                const tableData = filteredTransactions.map((t, index) => [
                    index + 1,
                    t.date,
                    t.description,
                    t.type === 'revenue' ? 'إيراد' : 'مصروف',
                    t.category ? {
                        rent: 'إيجار',
                        salaries: 'رواتب',
                        purchases: 'مشتريات',
                        utilities: 'خدمات',
                        other: 'أخرى'
                    }[t.category] : '',
                    `${parseFloat(t.amount).toFixed(2)} ${currentCurrency}`
                ]);

                doc.autoTable({
                    head: [['#', 'التاريخ', 'الوصف', 'النوع', 'الفئة', `المبلغ (${currentCurrency})`]],
                    body: tableData,
                    startY: 20,
                    styles: { font: 'Amiri', halign: 'right', fontSize: 10 },
                    headStyles: { fillColor: [86, 58, 156] },
                    margin: { right: 10, left: 10 }
                });

                doc.save('المعاملات_المالية.pdf');
            } catch (error) {
                showPopup('خطأ في تصدير PDF', true);
            }
        }

        // Get Filtered Transactions
        function getFilteredTransactions() {
            let filteredTransactions = transactions;
            const dateRange = document.getElementById('searchDateRange').value.split(' to ');
            const searchDescription = document.getElementById('searchDescription').value.toLowerCase();
            const searchType = document.getElementById('searchType').value;
            const searchCategory = document.getElementById('searchCategory').value;

            if (dateRange.length === 2) {
                const startDate = new Date(dateRange[0]);
                const endDate = new Date(dateRange[1]);
                filteredTransactions = filteredTransactions.filter(t => {
                    const tDate = new Date(t.date);
                    return tDate >= startDate && tDate <= endDate;
                });
            }

            if (searchDescription) {
                filteredTransactions = filteredTransactions.filter(t => 
                    t.description.toLowerCase().includes(searchDescription)
                );
            }

            if (searchType) {
                filteredTransactions = filteredTransactions.filter(t => t.type === searchType);
            }

            if (searchCategory) {
                filteredTransactions = filteredTransactions.filter(t => t.category === searchCategory);
            }

            return filteredTransactions;
        }

        // Form Validation
        function validateForm(form) {
            const amount = form.amount ? parseFloat(form.amount.value) : parseFloat(form.budgetAmount.value);
            if (isNaN(amount) || amount <= 0) {
                showPopup('يرجى إدخال مبلغ صالح وأكبر من صفر', true);
                return false;
            }
            return true;
        }

        // Transaction Form Submission
        document.getElementById('transactionForm').addEventListener('submit', (e) => {
            e.preventDefault();
            const form = e.target;
            if (!validateForm(form)) return;

            const id = form.transactionId.value;
            const transactionData = {
                date: form.date.value,
                description: form.description.value,
                type: form.type.value,
                category: form.type.value === 'expense' ? form.category.value : '',
                amount: parseFloat(form.amount.value),
                currency: currentCurrency
            };

            try {
                if (id) {
                    transactions = transactions.map(transaction =>
                        transaction.id === parseInt(id) ? { ...transaction, ...transactionData } : transaction
                    );
                    showPopup('تم تعديل المعاملة بنجاح');
                } else {
                    transactionData.id = transactions.length ? Math.max(...transactions.map(t => t.id)) + 1 : 1;
                    transactions.push(transactionData);
                    showPopup('تم إضافة المعاملة بنجاح');
                }

                if (transactionData.amount > convertAmount(10000, 'EGP', currentCurrency)) {
                    showPopup(`تم تسجيل معاملة كبيرة بقيمة ${transactionData.amount.toFixed(2)} ${currentCurrency}!`, false);
                }

                filterTransactions();
                renderBudgets();
                closeModal();
            } catch (error) {
                showPopup('خطأ في حفظ المعاملة', true);
            }
        });

        // Budget Form Submission
        document.getElementById('budgetForm').addEventListener('submit', (e) => {
            e.preventDefault();
            const form = e.target;
            if (!validateForm(form)) return;

            const id = form.budgetId.value;
            const budgetData = {
                category: form.budgetCategory.value,
                amount: parseFloat(form.budgetAmount.value),
                currency: currentCurrency
            };

            try {
                if (id) {
                    budgets = budgets.map(budget =>
                        budget.id === parseInt(id) ? { ...budget, ...budgetData } : budget
                    );
                    showPopup('تم تعديل الميزانية بنجاح');
                } else {
                    budgetData.id = budgets.length ? Math.max(...budgets.map(b => b.id)) + 1 : 1;
                    budgets.push(budgetData);
                    showPopup('تم إضافة الميزانية بنجاح');
                }

                renderBudgets();
                closeBudgetModal();
            } catch (error) {
                showPopup('خطأ في حفظ الميزانية', true);
            }
        });

        // Keyboard Shortcuts
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                const transactionModal = document.getElementById('transactionModal');
                const budgetModal = document.getElementById('budgetModal');
                if (transactionModal.style.display === 'flex') {
                    document.getElementById('transactionForm').dispatchEvent(new Event('submit'));
                } else if (budgetModal.style.display === 'flex') {
                    document.getElementById('budgetForm').dispatchEvent(new Event('submit'));
                }
            }
            if (e.key === 'Escape') {
                closeModal();
                closeBudgetModal();
            }
        });

        // Lazy Load Charts
        function lazyLoadCharts() {
            const chartsSection = document.querySelector('.charts-container');
            const observer = new IntersectionObserver((entries) => {
                if (entries[0].isIntersecting) {
                    updateCharts();
                    observer.disconnect();
                }
            }, { threshold: 0.1 });
            observer.observe(chartsSection);
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', () => {
            filterTransactions();
            renderBudgets();
            generateReport();
            lazyLoadCharts();
        });
    </script>
</body>
</html>