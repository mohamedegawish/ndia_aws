<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقارير المتجر | سوق</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" integrity="sha512-..." crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.3/jspdf.plugin.autotable.min.js"></script>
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
            content: '\f00d';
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

        .filters {
            display: flex;
            gap: clamp(0.5rem, 2vw, 1rem);
            margin-bottom: clamp(1rem, 4vw, 1.5rem);
            flex-wrap: wrap;
            justify-content: flex-end;
            align-items: center;
        }

        .filters select, .filters button {
            padding: 0.5rem;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            font-size: clamp(0.8rem, 3vw, 0.9rem);
            cursor: pointer;
            transition: var(--transition);
            min-width: 150px;
        }

        .filters select:focus, .filters button:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .filters button {
            background: var(--primary-color);
            color: #fff;
            border: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filters button:hover {
            background: #7b5bb8;
        }

        .export-menu {
            position: relative;
            display: inline-block;
        }

        .export-menu-content {
            display: none;
            position: absolute;
            background-color: #fff;
            min-width: 120px;
            box-shadow: var(--shadow);
            z-index: 1;
            border-radius: 8px;
            right: 0;
            top: 100%;
        }

        .export-menu:hover .export-menu-content {
            display: block;
        }

        .export-menu-content a {
            color: var(--text-color);
            padding: 0.5rem 1rem;
            text-decoration: none;
            display: block;
            font-size: clamp(0.8rem, 3vw, 0.9rem);
            transition: var(--transition);
        }

        .export-menu-content a:hover {
            background-color: #e2e8f0;
        }

        .report-container {
            background: var(--card-bg);
            padding: clamp(1rem, 4vw, 1.5rem);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: clamp(1.5rem, 6vw, 2.5rem);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: right;
            min-width: 600px;
        }

        th, td {
            padding: clamp(0.5rem, 2vw, 0.75rem);
            border-bottom: 1px solid #e2e8f0;
            font-size: clamp(0.8rem, 3vw, 0.9rem);
        }

        th {
            background-color: var(--primary-color);
            color: #fff;
            font-weight: 600;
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
        }

        .card p {
            font-size: clamp(1.4rem, 5vw, 1.8rem);
            font-weight: 700;
            color: var(--text-color);
            margin: 0.75rem 0 0.25rem;
        }

        .popup {
            position: fixed;
            top: 1rem;
            right: 1rem;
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
            max-width: 90%;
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

            .filters {
                flex-direction: column;
                align-items: flex-end;
            }

            .filters select, .filters button {
                width: 100%;
                min-width: unset;
            }

            .export-menu-content {
                width: 100%;
            }

            .cards {
                grid-template-columns: 1fr;
            }

            .report-container {
                padding: clamp(0.5rem, 3vw, 0.75rem);
            }

            table {
                font-size: clamp(0.7rem, 2.5vw, 0.8rem);
            }

            th, td {
                padding: clamp(0.3rem, 1.5vw, 0.5rem);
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
            <h1>تقارير المتجر</h1>
            <div class="filters">
                <select id="reportType" onchange="updateReport()">
                    <option value="top_selling_products">أكثر المنتجات مبيعًا</option>
                    <option value="total_sales">إجمالي المبيعات</option>
                    <option value="invoices_issued">الفواتير الصادرة</option>
                    <option value="invoices_due">الفواتير المستحقة</option>
                    <option value="available_products">المنتجات المتوفرة</option>
                    <option value="out_of_stock_products">المنتجات نفدت كميتها</option>
                    <option value="suppliers_performance">أداء الموردين</option>
                    <option value="factories_performance">أداء المصانع</option>
                    <option value="customer_orders">طلبات العملاء</option>
                    <option value="order_cancellations">معدل إلغاء الطلبات</option>
                    <option value="top_customers">العملاء الأكثر شراءً</option>
                    <option value="product_reviews">تقييمات المنتجات</option>
                    <option value="website_visitors">إحصائيات زوار الموقع</option>
                    <option value="marketing_campaigns">أداء الحملات التسويقية</option>
                    <option value="cart_abandonment">معدل التخلي عن عربة التسوق</option>
                </select>
                <select id="timeRange" onchange="updateReport()">
                    <option value="daily">يومي</option>
                    <option value="weekly">أسبوعي</option>
                    <option value="monthly">شهري</option>
                    <option value="yearly">سنوي</option>
                </select>
                <div class="export-menu">
                    <button><i class="fas fa-download"></i> تصدير</button>
                    <div class="export-menu-content">
                        <a href="#" onclick="exportReport('csv')">CSV</a>
                        <a href="#" onclick="exportReport('pdf')">PDF</a>
                    </div>
                </div>
            </div>
            <div class="report-container" id="reportContainer"></div>
        </main>
    </div>

    <div class="popup" id="dashboardPopup">
        <i class="fas fa-check-circle"></i>
        <span id="popupMessage"></span>
        <i class="fas fa-times popup-close" onclick="closePopup()"></i>
    </div>

    <script>
        // دالة لعكس النصوص العربية لعرضها بشكل صحيح
        function reverseArabicText(text) {
            return text.split('').reverse().join('');
        }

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

        function updateReport() {
            const reportType = document.getElementById('reportType').value;
            const timeRange = document.getElementById('timeRange').value;
            const container = document.getElementById('reportContainer');
            container.innerHTML = '';

            // بيانات تجريبية للتقارير
            const reports = {
                top_selling_products: {
                    title: 'أكثر المنتجات مبيعًا',
                    type: 'table',
                    headers: ['اسم المنتج', 'التصنيف', 'الكمية المباعة', 'إجمالي المبيعات (جنية)'],
                    data: [
                        ['منتج 1', 'إلكترونيات', 150, 22500],
                        ['منتج 2', 'ملابس', 100, 15000],
                        ['منتج 3', 'كتب', 80, 8000],
                    ]
                },
                total_sales: {
                    title: 'إجمالي المبيعات',
                    type: 'card',
                    data: { value: '750,000 جنية', growth: '+12.5%' }
                },
                invoices_issued: {
                    title: 'الفواتير الصادرة',
                    type: 'table',
                    headers: ['رقم الفاتورة', 'العميل', 'المبلغ (جنية)', 'التاريخ'],
                    data: [
                        ['INV-001', 'أحمد محمد', 5000, '2025-04-10'],
                        ['INV-002', 'سارة عبدالله', 3000, '2025-04-11'],
                    ]
                },
                invoices_due: {
                    title: 'الفواتير المستحقة',
                    type: 'table',
                    headers: ['رقم الفاتورة', 'العميل', 'المبلغ (جنية)', 'تاريخ الاستحقاق'],
                    data: [
                        ['INV-003', 'خالد علي', 2000, '2025-04-15'],
                    ]
                },
                available_products: {
                    title: 'المنتجات المتوفرة',
                    type: 'table',
                    headers: ['اسم المنتج', 'التصنيف', 'الكمية', 'السعر (جنية)'],
                    data: [
                        ['منتج 4', 'أدوات منزلية', 50, 300],
                        ['منتج 5', 'إلكترونيات', 20, 1500],
                    ]
                },
                out_of_stock_products: {
                    title: 'المنتجات نفدت كميتها',
                    type: 'table',
                    headers: ['اسم المنتج', 'التصنيف', 'آخر تحديث'],
                    data: [
                        ['منتج 6', 'ملابس', '2025-04-12'],
                    ]
                },
                suppliers_performance: {
                    title: 'أداء الموردين',
                    type: 'table',
                    headers: ['اسم المورد', 'عدد المنتجات', 'إجمالي المشتريات (جنية)', 'متوسط التأخير (أيام)'],
                    data: [
                        ['مورد أ', 50, 100000, 2],
                        ['مورد ب', 30, 60000, 1],
                    ]
                },
                factories_performance: {
                    title: 'أداء المصانع',
                    type: 'table',
                    headers: ['اسم المصنع', 'عدد المنتجات', 'إجمالي المشتريات (جنية)', 'معدل الجودة (%)'],
                    data: [
                        ['مصنع ج', 40, 80000, 95],
                        ['مصنع د', 25, 50000, 90],
                    ]
                },
                customer_orders: {
                    title: 'طلبات العملاء',
                    type: 'table',
                    headers: ['رقم الطلب', 'العميل', 'المنتجات', 'المبلغ (جنية)', 'التاريخ'],
                    data: [
                        ['ORD-10001', 'أحمد محمد', 'منتج 1, منتج 2', 7000, '2025-04-10'],
                        ['ORD-10002', 'سارة عبدالله', 'منتج 3', 2000, '2025-04-11'],
                    ]
                },
                order_cancellations: {
                    title: 'معدل إلغاء الطلبات',
                    type: 'card',
                    data: { value: '5.2%', growth: '-1.3%' }
                },
                top_customers: {
                    title: 'العملاء الأكثر شراءً',
                    type: 'table',
                    headers: ['اسم العميل', 'عدد الطلبات', 'إجمالي المشتريات (جنية)'],
                    data: [
                        ['أحمد محمد', 15, 25000],
                        ['سارة عبدالله', 10, 18000],
                    ]
                },
                product_reviews: {
                    title: 'تقييمات المنتجات',
                    type: 'table',
                    headers: ['اسم المنتج', 'متوسط التقييم', 'عدد التقييمات'],
                    data: [
                        ['منتج 1', '4.5/5', 120],
                        ['منتج 2', '4.0/5', 80],
                    ]
                },
                website_visitors: {
                    title: 'إحصائيات زوار الموقع',
                    type: 'card',
                    data: { value: '10,500 زائر', growth: '+8.7%' }
                },
                marketing_campaigns: {
                    title: 'أداء الحملات التسويقية',
                    type: 'table',
                    headers: ['اسم الحملة', 'النقرات', 'التكلفة (جنية)', 'العائد (%)'],
                    data: [
                        ['حملة الصيف', 5000, 10000, 150],
                        ['حملة الشتاء', 3000, 8000, 120],
                    ]
                },
                cart_abandonment: {
                    title: 'معدل التخلي عن عربة التسوق',
                    type: 'card',
                    data: { value: '22.8%', growth: '-2.5%' }
                }
            };

            const report = reports[reportType];
            if (report.type === 'table') {
                let html = `<h2>${report.title}</h2><table><thead><tr>`;
                report.headers.forEach(header => html += `<th>${header}</th>`);
                html += '</tr></thead><tbody>';
                report.data.forEach(row => {
                    html += '<tr>';
                    row.forEach(cell => html += `<td>${cell}</td>`);
                    html += '</tr>';
                });
                html += '</tbody></table>';
                container.innerHTML = html;
            } else if (report.type === 'card') {
                container.innerHTML = `
                    <div class="cards">
                        <div class="card">
                            <h3>${report.title}</h3>
                            <p>${report.data.value}</p>
                            <div class="growth ${report.data.growth.startsWith('-') ? 'negative' : ''}">
                                ${report.data.growth}
                            </div>
                        </div>
                    </div>
                `;
            }

            showPopup(`تم تحديث التقرير: ${report.title}`);
        }

        function exportReport(format) {
            const reportType = document.getElementById('reportType').value;
            const timeRange = document.getElementById('timeRange').value;
            const reports = {
                top_selling_products: {
                    title: 'أكثر المنتجات مبيعًا',
                    type: 'table',
                    headers: ['اسم المنتج', 'التصنيف', 'الكمية المباعة', 'إجمالي المبيعات (جنية)'],
                    data: [
                        ['منتج 1', 'إلكترونيات', 150, 22500],
                        ['منتج 2', 'ملابس', 100, 15000],
                        ['منتج 3', 'كتب', 80, 8000],
                    ]
                },
                total_sales: {
                    title: 'إجمالي المبيعات',
                    type: 'card',
                    data: { value: '750,000 جنية', growth: '+12.5%' }
                },
                invoices_issued: {
                    title: 'الفواتير الصادرة',
                    type: 'table',
                    headers: ['رقم الفاتورة', 'العميل', 'المبلغ (جنية)', 'التاريخ'],
                    data: [
                        ['INV-001', 'أحمد محمد', 5000, '2025-04-10'],
                        ['INV-002', 'سارة عبدالله', 3000, '2025-04-11'],
                    ]
                },
                invoices_due: {
                    title: 'الفواتير المستحقة',
                    type: 'table',
                    headers: ['رقم الفاتورة', 'العميل', 'المبلغ (جنية)', 'تاريخ الاستحقاق'],
                    data: [
                        ['INV-003', 'خالد علي', 2000, '2025-04-15'],
                    ]
                },
                available_products: {
                    title: 'المنتجات المتوفرة',
                    type: 'table',
                    headers: ['اسم المنتج', 'التصنيف', 'الكمية', 'السعر (جنية)'],
                    data: [
                        ['منتج 4', 'أدوات منزلية', 50, 300],
                        ['منتج 5', 'إلكترونيات', 20, 1500],
                    ]
                },
                out_of_stock_products: {
                    title: 'المنتجات نفدت كميتها',
                    type: 'table',
                    headers: ['اسم المنتج', 'التصنيف', 'آخر تحديث'],
                    data: [
                        ['منتج 6', 'ملابس', '2025-04-12'],
                    ]
                },
                suppliers_performance: {
                    title: 'أداء الموردين',
                    type: 'table',
                    headers: ['اسم المورد', 'عدد المنتجات', 'إجمالي المشتريات (جنية)', 'متوسط التأخير (أيام)'],
                    data: [
                        ['مورد أ', 50, 100000, 2],
                        ['مورد ب', 30, 60000, 1],
                    ]
                },
                factories_performance: {
                    title: 'أداء المصانع',
                    type: 'table',
                    headers: ['اسم المصنع', 'عدد المنتجات', 'إجمالي المشتريات (جنية)', 'معدل الجودة (%)'],
                    data: [
                        ['مصنع ج', 40, 80000, 95],
                        ['مصنع د', 25, 50000, 90],
                    ]
                },
                customer_orders: {
                    title: 'طلبات العملاء',
                    type: 'table',
                    headers: ['رقم الطلب', 'العميل', 'المنتجات', 'المبلغ (جنية)', 'التاريخ'],
                    data: [
                        ['ORD-10001', 'أحمد محمد', 'منتج 1, منتج 2', 7000, '2025-04-10'],
                        ['ORD-10002', 'سارة عبدالله', 'منتج 3', 2000, '2025-04-11'],
                    ]
                },
                order_cancellations: {
                    title: 'معدل إلغاء الطلبات',
                    type: 'card',
                    data: { value: '5.2%', growth: '-1.3%' }
                },
                top_customers: {
                    title: 'العملاء الأكثر شراءً',
                    type: 'table',
                    headers: ['اسم العميل', 'عدد الطلبات', 'إجمالي المشتريات (جنية)'],
                    data: [
                        ['أحمد محمد', 15, 25000],
                        ['سارة عبدالله', 10, 18000],
                    ]
                },
                product_reviews: {
                    title: 'تقييمات المنتجات',
                    type: 'table',
                    headers: ['اسم المنتج', 'متوسط التقييم', 'عدد التقييمات'],
                    data: [
                        ['منتج 1', '4.5/5', 120],
                        ['منتج 2', '4.0/5', 80],
                    ]
                },
                website_visitors: {
                    title: 'إحصائيات زوار الموقع',
                    type: 'card',
                    data: { value: '10,500 زائر', growth: '+8.7%' }
                },
                marketing_campaigns: {
                    title: 'أداء الحملات التسويقية',
                    type: 'table',
                    headers: ['اسم الحملة', 'النقرات', 'التكلفة (جنية)', 'العائد (%)'],
                    data: [
                        ['حملة الصيف', 5000, 10000, 150],
                        ['حملة الشتاء', 3000, 8000, 120],
                    ]
                },
                cart_abandonment: {
                    title: 'معدل التخلي عن عربة التسوق',
                    type: 'card',
                    data: { value: '22.8%', growth: '-2.5%' }
                }
            };

            const report = reports[reportType];
            const timeRangeText = {
                daily: 'يومي',
                weekly: 'أسبوعي',
                monthly: 'شهري',
                yearly: 'سنوي'
            }[timeRange];

            if (format === 'csv' && report.type === 'table') {
                let csv = '\ufeff'; // BOM for UTF-8
                csv += report.headers.join(',') + '\n';
                report.data.forEach(row => {
                    csv += row.map(cell => `"${cell}"`).join(',') + '\n';
                });
                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = `${report.title}_${timeRangeText}.csv`;
                link.click();
                showPopup(`تم تصدير التقرير بصيغة CSV. لفتحه، استخدم Google Sheets أو افتحه بـ Notepad أولاً`);
            } else if (format === 'pdf') {
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });

                // إعداد خط Arial بدلاً من Amiri لضمان التوافق
                doc.setFont('Arial', 'normal');
                doc.setFontSize(16);
                doc.text(report.title, 200, 10, { align: 'right' });
                doc.setFontSize(12);
                doc.text(`النطاق الزمني: ${timeRangeText}`, 200, 20, { align: 'right' });

                if (report.type === 'table') {
                    // عكس النصوص العربية للجداول
                    const reversedHeaders = report.headers.map(header => reverseArabicText(header));
                    const reversedData = report.data.map(row => row.map(cell => reverseArabicText(cell.toString())));

                    doc.autoTable({
                        head: [reversedHeaders],
                        body: reversedData,
                        startY: 30,
                        styles: { font: 'Arial', halign: 'right', fontSize: 10 },
                        headStyles: { fillColor: [86, 58, 156] },
                        margin: { right: 10, left: 10 },
                        didDrawCell: (data) => {
                            // عكس النص بعد الرسم لضمان المحاذاة
                            if (data.section === 'body' || data.section === 'head') {
                                const text = data.cell.text;
                                data.cell.text = text.map(t => reverseArabicText(t));
                            }
                        }
                    });
                } else {
                    doc.setFontSize(14);
                    doc.text(`القيمة: ${report.data.value}`, 200, 30, { align: 'right' });
                    doc.text(`النمو: ${report.data.growth}`, 200, 40, { align: 'right' });
                }

                doc.save(`${report.title}_${timeRangeText}.pdf`);
                showPopup(`تم تصدير التقرير بصيغة PDF`);
            } else {
                showPopup('صيغة غير مدعومة لهذا التقرير', true);
            }
        }

        // تحديث التقرير عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', updateReport);
    </script>
</body>
</html>