<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الطلبات | سوق</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" integrity="sha512-..." crossorigin="anonymous" referrerpolicy="no-referrer" />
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
            --success-color: #28a745;
            --pending-color: #f39c12;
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
            position: fixed;
            top: 1rem;
            right: 1rem;
            z-index: 1100;
        }

        .toggle-sidebar:hover {
            background: #7b5bb8;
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

        .main-content {
            flex: 1;
            padding: clamp(1rem, 5vw, 2rem);
            background-color: #f8fafc;
            transition: var(--transition);
            width: 100%;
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
        }

        .filters select {
            padding: 0.5rem;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            font-size: clamp(0.8rem, 3vw, 0.9rem);
            cursor: pointer;
            transition: var(--transition);
            min-width: 150px;
        }

        .filters select:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .table-container {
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

        td select {
            padding: 0.5rem;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            font-size: clamp(0.8rem, 3vw, 0.9rem);
            cursor: pointer;
            transition: var(--transition);
            width: 100%;
        }

        td select:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .status-pending {
            color: #f39c12;
            font-weight: 500;
        }

        .status-approved {
            color: var(--secondary-color);
            font-weight: 500;
        }

        .status-rejected {
            color: #dc3545;
            font-weight: 500;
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

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1200;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            width: 90%;
            max-width: 600px;
            padding: 2rem;
            position: relative;
            animation: slideIn 0.3s ease-out;
        }

        .modal-content h2 {
            font-size: clamp(1.4rem, 4vw, 1.8rem);
            color: var(--primary-color);
            margin-bottom: 2rem;
            text-align: center;
            font-weight: 600;
        }

        .modal-content .close {
            position: absolute;
            top: 1rem;
            left: 1rem;
            font-size: 1.8rem;
            color: #666;
            cursor: pointer;
            transition: var(--transition);
        }

        .modal-content .close:hover {
            color: var(--primary-color);
        }

        .modal-content .timeline {
            position: relative;
            padding: 1rem 0;
        }

        .modal-content .timeline-item {
            display: flex;
            align-items: center;
            margin-bottom: 2rem;
            position: relative;
        }

        .modal-content .timeline-item:last-child {
            margin-bottom: 0;
        }

        .modal-content .timeline-icon {
            width: 40px;
            height: 40px;
            background-color: var(--success-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1.2rem;
            margin-left: 1rem;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            cursor: pointer;
            transition: var(--transition);
        }

        .modal-content .timeline-icon:hover {
            transform: scale(1.1);
        }

        .modal-content .timeline-content {
            flex: 1;
        }

        .modal-content .timeline-content h3 {
            font-size: clamp(1rem, 3vw, 1.1rem);
            color: var(--text-color);
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .modal-content .timeline-content p {
            font-size: clamp(0.9rem, 2.5vw, 1rem);
            color: #666;
        }

        .modal-content .timeline::before {
            content: '';
            position: absolute;
            top: 0;
            bottom: 0;
            right: 18px;
            width: 4px;
            background-color: #e2e8f0;
        }

        .modal-content .timeline-item.pending .timeline-icon {
            background-color: var(--pending-color);
        }

        /* Live Location Modal */
        .live-location-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1300;
            align-items: center;
            justify-content: center;
        }

        .live-location-content {
            background-color: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            width: 90%;
            max-width: 800px;
            height: 80vh;
            padding: 2rem;
            position: relative;
            animation: slideIn 0.3s ease-out;
        }

        .live-location-content h2 {
            font-size: clamp(1.4rem, 4vw, 1.8rem);
            color: var(--primary-color);
            margin-bottom: 1rem;
            text-align: center;
        }

        .live-location-content .close {
            position: absolute;
            top: 1rem;
            left: 1rem;
            font-size: 1.8rem;
            color: #666;
            cursor: pointer;
            transition: var(--transition);
        }

        .live-location-content .close:hover {
            color: var(--primary-color);
        }

        #map {
            width: 100%;
            height: calc(100% - 4rem);
            border-radius: 8px;
            overflow: hidden;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* Mobile-specific styles */
        @media (max-width: 768px) {
            .sidebar {
                width: var(--sidebar-mobile-width);
                right: -100%;
            }

            .sidebar.active {
                right: 0;
            }

            .main-content {
                padding: clamp(0.75rem, 4vw, 1rem);
                padding-top: 4rem;
            }

            .toggle-sidebar {
                display: flex;
            }

            .filters {
                flex-direction: column;
                align-items: flex-end;
            }

            .filters select {
                width: 100%;
                min-width: unset;
            }

            .table-container {
                padding: clamp(0.5rem, 3vw, 0.75rem);
            }

            table {
                font-size: clamp(0.7rem, 2.5vw, 0.8rem);
            }

            th, td {
                padding: clamp(0.3rem, 1.5vw, 0.5rem);
            }

            td select {
                font-size: clamp(0.7rem, 2.5vw, 0.8rem);
                padding: 0.3rem;
            }

            .modal-content {
                width: 95%;
                padding: 1.5rem;
            }

            .modal-content .timeline-icon {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }

            .live-location-content {
                width: 95%;
                height: 85vh;
                padding: 1.5rem;
            }
        }

        /* Tablet styles */
        @media (min-width: 769px) and (max-width: 1024px) {
            :root {
                --sidebar-width: 240px;
            }

            .sidebar {
                width: var(--sidebar-width);
                right: 0;
                position: fixed;
            }

            .sidebar.collapsed {
                width: 70px;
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

            .toggle-sidebar {
                display: none;
            }

            .table-container {
                padding: clamp(0.75rem, 3vw, 1rem);
            }
        }

        /* Desktop styles */
        @media (min-width: 1025px) {
            .sidebar {
                width: var(--sidebar-width);
                right: 0;
                position: fixed;
            }

            .main-content {
                margin-right: var(--sidebar-width);
            }

            .sidebar.collapsed {
                width: 70px;
            }

            .sidebar.collapsed ~ .main-content {
                margin-right: 70px;
            }

            .sidebar.collapsed .sidebar-header h2,
            .sidebar.collapsed ul li a span {
                display: none;
            }

            .toggle-sidebar {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <button class="toggle-sidebar" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        
        <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
        
        <?php include('../includes/sidebar.php'); ?>
        
        <main class="main-content">
            <h1>إدارة الطلبات</h1>
            <div class="filters">
                <select id="orderTypeFilter" onchange="filterOrders()">
                    <option value="all">جميع الطلبات</option>
                    <option value="my_orders">طلباتي من الموردين</option>
                    <option value="customer_orders">طلبات العملاء</option>
                </select>
            </div>

            <!-- قسم طلبات العملاء -->
            <div class="table-container" id="customerOrdersTable">
                <h2>طلبات العملاء</h2>
                <table>
                    <thead>
                        <tr>
                            <th>رقم الطلب</th>
                            <th>اسم العميل</th>
                            <th>المبلغ</th>
                            <th>العملة</th>
                            <th>التاريخ</th>
                            <th>الحالة</th>
                            <th>إجراء</th>
                            <th>تتبع</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // بيانات تجريبية لطلبات العملاء
                        $customer_orders = [
                            ['id' => '#12345', 'name' => 'أحمد محمد', 'amount' => 500, 'currency' => 'جنيه', 'date' => '2025-04-10', 'status' => 'pending', 'type' => 'customer', 'delivery_date' => '2025-04-15', 'shipping_date' => '2025-04-12', 'receipt_date' => '2025-04-16', 'lat' => 24.7136, 'lng' => 46.6753],
                            ['id' => '#12346', 'name' => 'سارة عبدالله', 'amount' => 1000, 'currency' => 'جنيه', 'date' => '2025-04-11', 'status' => 'approved', 'type' => 'customer', 'delivery_date' => '2025-04-16', 'shipping_date' => '2025-04-13', 'receipt_date' => '2025-04-17', 'lat' => 24.7743, 'lng' => 46.7382],
                            ['id' => '#12347', 'name' => 'خالد علي', 'amount' => 750, 'currency' => 'جنيه', 'date' => '2025-04-12', 'status' => 'rejected', 'type' => 'customer', 'delivery_date' => '2025-04-17', 'shipping_date' => '2025-04-14', 'receipt_date' => '2025-04-18', 'lat' => 24.6537, 'lng' => 46.7127],
                        ];

                        foreach ($customer_orders as $order) {
                            $statusText = $order['status'] == 'pending' ? 'قيد الانتظار' : ($order['status'] == 'approved' ? 'مقبول' : 'مرفوض');
                            $statusClass = "status-{$order['status']}";
                            echo "<tr data-type='customer'>
                                <td>{$order['id']}</td>
                                <td>{$order['name']}</td>
                                <td>{$order['amount']}</td>
                                <td>{$order['currency']}</td>
                                <td>{$order['date']}</td>
                                <td><span class='$statusClass'>$statusText</span></td>
                                <td>
                                    <select onchange=\"updateStatus(this, '{$order['id']}')\">
                                        <option value='pending'" . ($order['status'] == 'pending' ? ' selected' : '') . ">قيد الانتظار</option>
                                        <option value='approved'" . ($order['status'] == 'approved' ? ' selected' : '') . ">مقبول</option>
                                        <option value='rejected'" . ($order['status'] == 'rejected' ? ' selected' : '') . ">مرفوض</option>
                                    </select>
                                </td>
                                <td>
                                    <a href='#' onclick=\"showModal('{$order['id']}', '{$order['delivery_date']}', '{$order['shipping_date']}', '{$order['receipt_date']}', {$order['lat']}, {$order['lng']})\"><i class='fas fa-eye'></i></a>
                                </td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <!-- قسم طلباتي من الموردين والمصانع -->
            <div class="table-container" id="myOrdersTable">
                <h2>طلباتي من الموردين والمصانع</h2>
                <table>
                    <thead>
                        <tr>
                            <th>رقم الطلب</th>
                            <th>المورد/المصنع</th>
                            <th>المنتجات</th>
                            <th>الكمية</th>
                            <th>التاريخ</th>
                            <th>الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // بيانات تجريبية لطلباتي من الموردين
                        $my_orders = [
                            [
                                'id' => 'ORD-10001',
                                'supplier' => 'مورد أ',
                                'products' => 'منتج 1, منتج 2',
                                'quantity' => 5,
                                'date' => '2025-04-10',
                                'status' => 'pending',
                                'type' => 'my_order'
                            ],
                            [
                                'id' => 'ORD-10002',
                                'supplier' => 'مصنع ج',
                                'products' => 'منتج 3',
                                'quantity' => 3,
                                'date' => '2025-04-11',
                                'status' => 'approved',
                                'type' => 'my_order'
                            ],
                            [
                                'id' => 'ORD-10003',
                                'supplier' => 'مورد ب',
                                'products' => 'منتج 4, منتج 1',
                                'quantity' => 7,
                                'date' => '2025-04-12',
                                'status' => 'rejected',
                                'type' => 'my_order'
                            ],
                        ];

                        foreach ($my_orders as $order) {
                            $statusText = $order['status'] == 'pending' ? 'قيد الانتظار' : ($order['status'] == 'approved' ? 'مقبول' : 'مرفوض');
                            $statusClass = "status-{$order['status']}";
                            echo "<tr data-type='my_order'>
                                <td>{$order['id']}</td>
                                <td>{$order['supplier']}</td>
                                <td>{$order['products']}</td>
                                <td>{$order['quantity']}</td>
                                <td>{$order['date']}</td>
                                <td><span class='$statusClass'>$statusText</span></td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <div class="popup" id="dashboardPopup">
        <i class="fas fa-check-circle"></i>
        <span id="popupMessage"></span>
        <i class="fas fa-times popup-close" onclick="closePopup()"></i>
    </div>

    <!-- Modal for order details -->
    <div class="modal" id="orderModal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">×</span>
            <h2>تفاصيل تتبع الطلب</h2>
            <div class="timeline">
                <div class="timeline-item" id="deliveryItem">
                    <div class="timeline-icon" onclick="showLiveLocation()">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="timeline-content">
                        <h3>معاد تسليم الشحنة من المورد</h3>
                        <p id="modalDeliveryDate"></p>
                    </div>
                </div>
                <div class="timeline-item" id="shippingItem">
                    <div class="timeline-icon" onclick="showLiveLocation()">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="timeline-content">
                        <h3>موعد تحرك الشحنة في الشحن</h3>
                        <p id="modalShippingDate"></p>
                    </div>
                </div>
                <div class="timeline-item" id="receiptItem">
                    <div class="timeline-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="timeline-content">
                        <h3>موعد استلام العميل الشحنة</h3>
                        <p id="modalReceiptDate"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Location Modal -->
    <div class="live-location-modal" id="liveLocationModal">
        <div class="live-location-content">
            <span class="close" onclick="closeLiveLocation()">×</span>
            <h2>تتبع الموقع الحي</h2>
            <div id="map"></div>
        </div>
    </div>

    <!-- Replace YOUR_API_KEY with your actual Google Maps API key -->
    <script src="https://maps.googleapis.com/maps/api/js?key=YOUR_API_KEY&callback=initMap" async defer></script>
    <script>
        let map, marker;
        let currentLat, currentLng;

        // Initialize Google Map
        function initMap() {
            // This function is called after the Google Maps API is loaded
            // Map will be initialized when showLiveLocation is called
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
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

        function updateStatus(select, orderId) {
            const status = select.value;
            const statusCell = select.parentElement.previousElementSibling.querySelector('span');
            
            if (status === 'pending') {
                statusCell.textContent = 'قيد الانتظار';
                statusCell.className = 'status-pending';
            } else if (status === 'approved') {
                statusCell.textContent = 'مقبول';
                statusCell.className = 'status-approved';
            } else if (status === 'rejected') {
                statusCell.textContent = 'مرفوض';
                statusCell.className = 'status-rejected';
            }

            showPopup(`تم تحديث حالة الطلب ${orderId} بنجاح`);
        }

        function filterOrders() {
            const filter = document.getElementById('orderTypeFilter').value;
            const customerTable = document.getElementById('customerOrdersTable');
            const myOrdersTable = document.getElementById('myOrdersTable');

            if (filter === 'all') {
                customerTable.style.display = 'block';
                myOrdersTable.style.display = 'block';
            } else if (filter === 'my_orders') {
                customerTable.style.display = 'none';
                myOrdersTable.style.display = 'block';
            } else if (filter === 'customer_orders') {
                customerTable.style.display = 'block';
                myOrdersTable.style.display = 'none';
            }

            showPopup('تم تحديث عرض الطلبات');
        }

        function showModal(orderId, deliveryDate, shippingDate, receiptDate, lat, lng) {
            const modal = document.getElementById('orderModal');
            document.getElementById('modalDeliveryDate').textContent = deliveryDate;
            document.getElementById('modalShippingDate').textContent = shippingDate;
            document.getElementById('modalReceiptDate').textContent = receiptDate;

            // Store coordinates for live location
            currentLat = lat;
            currentLng = lng;

            // Update timeline item status based on dates
            const currentDate = new Date();
            const deliveryItem = document.getElementById('deliveryItem');
            const shippingItem = document.getElementById('shippingItem');
            const receiptItem = document.getElementById('receiptItem');

            deliveryItem.classList.toggle('pending', new Date(deliveryDate) > currentDate);
            shippingItem.classList.toggle('pending', new Date(shippingDate) > currentDate);
            receiptItem.classList.toggle('pending', new Date(receiptDate) > currentDate);

            modal.style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('orderModal').style.display = 'none';
        }

        function showLiveLocation() {
            const modal = document.getElementById('liveLocationModal');
            modal.style.display = 'flex';

            // Initialize Google Map
            try {
                map = new google.maps.Map(document.getElementById('map'), {
                    center: { lat: currentLat, lng: currentLng },
                    zoom: 15
                });

                // Add marker
                marker = new google.maps.Marker({
                    position: { lat: currentLat, lng: currentLng },
                    map: map,
                    title: 'موقع الشحنة'
                });

                // Simulate live location updates (for demo purposes)
                let offset = 0.0001;
                setInterval(() => {
                    currentLat += offset;
                    currentLng += offset;
                    marker.setPosition({ lat: currentLat, lng: currentLng });
                    map.setCenter({ lat: currentLat, lng: currentLng });
                }, 2000);
            } catch (error) {
                console.error('Error initializing map:', error);
                showPopup('خطأ في تحميل الخريطة. يرجى التحقق من مفتاح API.', true);
            }
        }

        function closeLiveLocation() {
            document.getElementById('liveLocationModal').style.display = 'none';
        }

        // إغلاق الشريط الجانبي عند النقر خارج الشريط على الهواتف
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const toggleBtn = document.querySelector('.toggle-sidebar');
            
            if (window.innerWidth <= 768 && 
                !sidebar.contains(event.target) && 
                event.target !== toggleBtn && 
                !toggleBtn.contains(event.target)) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            }
        });

        // ضمان إغلاق الشريط الجانبي عند تغيير حجم النافذة
        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            if (window.innerWidth > 768) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            }
        });

        // إغلاق المودال عند النقر خارج المحتوى
        document.getElementById('orderModal').addEventListener('click', function(event) {
            if (event.target === this) {
                closeModal();
            }
        });

        // إغلاق مودال الموقع الحي عند النقر خارج المحتوى
        document.getElementById('liveLocationModal').addEventListener('click', function(event) {
            if (event.target === this) {
                closeLiveLocation();
            }
        });
    </script>
</body>
</html>