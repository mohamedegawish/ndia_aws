<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>منتجات الموردين والمصانع | سوق</title>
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

        .cart-actions {
            display: flex;
            justify-content: flex-end;
            margin-bottom: clamp(0.5rem, 2vw, 1rem);
        }

        .cart-actions button {
            background: var(--primary-color);
            color: #fff;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: clamp(0.8rem, 3vw, 0.9rem);
            transition: var(--transition);
        }

        .cart-actions button:hover {
            background: #7b5bb8;
        }

        .cart-actions button:disabled {
            background: #cbd5e0;
            cursor: not-allowed;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(clamp(200px, 30vw, 250px), 1fr));
            gap: clamp(0.75rem, 3vw, 1.25rem);
        }

        .product-card {
            background: var(--card-bg);
            padding: clamp(1rem, 4vw, 1.5rem);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
            text-align: right;
            border-left: 4px solid var(--primary-color);
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .product-card img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 0.75rem;
        }

        .product-card h3 {
            font-size: clamp(1rem, 3.5vw, 1.2rem);
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 0.5rem;
        }

        .product-card p {
            font-size: clamp(0.8rem, 3vw, 0.9rem);
            color: #4a5568;
            margin-bottom: 0.5rem;
        }

        .product-card .price {
            font-size: clamp(1rem, 3.5vw, 1.1rem);
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.75rem;
        }

        .product-card .purchase-section {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .product-card input[type="number"] {
            width: 80px;
            padding: 0.5rem;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            font-size: clamp(0.8rem, 3vw, 0.9rem);
        }

        .product-card input[type="number"]:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .product-card button {
            background: var(--primary-color);
            color: #fff;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: clamp(0.8rem, 3vw, 0.9rem);
            transition: var(--transition);
        }

        .product-card button:hover {
            background: #7b5bb8;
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

        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1200;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: var(--card-bg);
            padding: clamp(1rem, 4vw, 1.5rem);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            text-align: right;
            max-width: 500px;
            width: 90%;
        }

        .modal-content h3 {
            font-size: clamp(1.2rem, 4vw, 1.4rem);
            margin-bottom: 1rem;
            color: var(--text-color);
        }

        .modal-content p {
            font-size: clamp(0.9rem, 3vw, 1rem);
            color: #4a5568;
            margin-bottom: 0.75rem;
        }

        .modal-content ul {
            list-style: none;
            margin-bottom: 1rem;
        }

        .modal-content ul li {
            font-size: clamp(0.9rem, 3vw, 1rem);
            color: #4a5568;
            margin-bottom: 0.5rem;
        }

        .modal-buttons {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
        }

        .modal-buttons button {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: clamp(0.8rem, 3vw, 0.9rem);
            cursor: pointer;
            transition: var(--transition);
        }

        .modal-buttons .confirm-btn {
            background: var(--primary-color);
            color: #fff;
            border: none;
        }

        .modal-buttons .confirm-btn:hover {
            background: #7b5bb8;
        }

        .modal-buttons .cancel-btn {
            background: #e2e8f0;
            color: var(--text-color);
            border: none;
        }

        .modal-buttons .cancel-btn:hover {
            background: #cbd5e0;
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

            .products-grid {
                grid-template-columns: 1fr;
            }

            .product-card img {
                height: 120px;
            }

            .product-card .purchase-section {
                flex-direction: column;
                align-items: flex-end;
            }

            .product-card input[type="number"] {
                width: 100%;
            }

            .modal-content {
                width: 95%;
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

            .products-grid {
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            }
        }

        /* Desktop styles */
        @media (min-width: 1025px) {
            .sidebar {
                width: var(--sidebar-width);
                right: 0;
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
        
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <h1>منتجات الموردين والمصانع</h1>
            <div class="cart-actions">
                <button id="checkoutBtn" onclick="showConfirmModal()" disabled>إتمام الطلب (<span id="cartCount">0</span>)</button>
            </div>
            <div class="filters">
                <select id="supplierFilter" onchange="filterProducts()">
                    <option value="">جميع الموردين</option>
                    <option value="مورد أ">مورد أ</option>
                    <option value="مورد ب">مورد ب</option>
                </select>
                <select id="factoryFilter" onchange="filterProducts()">
                    <option value="">جميع المصانع</option>
                    <option value="مصنع ج">مصنع ج</option>
                    <option value="مصنع د">مصنع د</option>
                </select>
            </div>
            <div class="products-grid" id="productsGrid">
                <?php
                // بيانات تجريبية، يمكن استبدالها ببيانات من قاعدة بيانات
                $products = [
                    [
                        'name' => 'منتج 1',
                        'price' => 150,
                        'supplier' => 'مورد أ',
                        'factory' => 'مصنع ج',
                        'image' => 'https://via.placeholder.com/150'
                    ],
                    [
                        'name' => 'منتج 2',
                        'price' => 300,
                        'supplier' => 'مورد ب',
                        'factory' => 'مصنع د',
                        'image' => 'https://via.placeholder.com/150'
                    ],
                    [
                        'name' => 'منتج 3',
                        'price' => 200,
                        'supplier' => 'مورد أ',
                        'factory' => 'مصنع د',
                        'image' => 'https://via.placeholder.com/150'
                    ],
                    [
                        'name' => 'منتج 4',
                        'price' => 250,
                        'supplier' => 'مورد ب',
                        'factory' => 'مصنع ج',
                        'image' => 'https://via.placeholder.com/150'
                    ],
                ];

                foreach ($products as $index => $product) {
                    echo "<div class='product-card' data-supplier='{$product['supplier']}' data-factory='{$product['factory']}'>
                        <img src='{$product['image']}' alt='{$product['name']}'>
                        <h3>{$product['name']}</h3>
                        <p>المورد: {$product['supplier']}</p>
                        <p>المصنع: {$product['factory']}</p>
                        <p class='price'>{$product['price']} ريال</p>
                        <div class='purchase-section'>
                            <input type='number' min='1' value='1' id='quantity-{$index}'>
                            <button onclick=\"addToCart('{$product['name']}', {$index})\">إضافة إلى الطلب</button>
                        </div>
                    </div>";
                }
                ?>
            </div>
        </main>
    </div>

    <div class="popup" id="dashboardPopup">
        <i class="fas fa-check-circle"></i>
        <span id="popupMessage"></span>
        <i class="fas fa-times popup-close" onclick="closePopup()"></i>
    </div>

    <div class="modal" id="confirmModal">
        <div class="modal-content">
            <h3>تأكيد الطلب</h3>
            <p id="modalOrderNumber"></p>
            <ul id="modalItems"></ul>
            <div class="modal-buttons">
                <button class="confirm-btn" onclick="confirmPurchase()">تأكيد</button>
                <button class="cancel-btn" onclick="closeConfirmModal()">إلغاء</button>
            </div>
        </div>
    </div>

    <script>
        let cart = [];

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

        function filterProducts() {
            const supplierFilter = document.getElementById('supplierFilter').value;
            const factoryFilter = document.getElementById('factoryFilter').value;
            const products = document.querySelectorAll('.product-card');

            products.forEach(product => {
                const supplier = product.getAttribute('data-supplier');
                const factory = product.getAttribute('data-factory');
                const supplierMatch = supplierFilter === '' || supplier === supplierFilter;
                const factoryMatch = factoryFilter === '' || factory === factoryFilter;

                if (supplierMatch && factoryMatch) {
                    product.style.display = 'block';
                } else {
                    product.style.display = 'none';
                }
            });

            // تغيير رسالة التحديث لتظهر بالصيغة المطلوبة
            showPopup('تم تحديث التقرير: اسم التقرير');
        }

        function addToCart(productName, index) {
            const quantity = parseInt(document.getElementById(`quantity-${index}`).value);
            if (quantity <= 0) {
                showPopup('يرجى تحديد عدد صحيح أكبر من 0', true);
                return;
            }

            // تحقق مما إذا كان المنتج موجودًا بالفعل في الطلب
            const existingItem = cart.find(item => item.name === productName);
            if (existingItem) {
                existingItem.quantity += quantity;
            } else {
                cart.push({ name: productName, quantity });
            }

            updateCart();
            showPopup(`تم إضافة ${quantity} من ${productName} إلى الطلب`);
        }

        function updateCart() {
            const cartCount = cart.reduce((sum, item) => sum + item.quantity, 0);
            document.getElementById('cartCount').textContent = cartCount;
            const checkoutBtn = document.getElementById('checkoutBtn');
            checkoutBtn.disabled = cart.length === 0;
        }

        function showConfirmModal() {
            if (cart.length === 0) {
                showPopup('لا توجد منتجات في الطلب', true);
                return;
            }

            const orderNumber = 'ORD-' + Math.floor(100000 + Math.random() * 900000);
            const modal = document.getElementById('confirmModal');
            const modalItems = document.getElementById('modalItems');
            modalItems.innerHTML = '';
            cart.forEach(item => {
                const li = document.createElement('li');
                li.textContent = `${item.name}: ${item.quantity} قطعة`;
                modalItems.appendChild(li);
            });
            document.getElementById('modalOrderNumber').textContent = `رقم الطلب: ${orderNumber}`;
            modal.style.display = 'flex';

            // تخزين رقم الطلب لاستخدامه عند التأكيد
            modal.dataset.orderNumber = orderNumber;
        }

        function closeConfirmModal() {
            const modal = document.getElementById('confirmModal');
            modal.style.display = 'none';
        }

        function confirmPurchase() {
            const orderNumber = document.getElementById('confirmModal').dataset.orderNumber;
            closeConfirmModal();
            showPopup(`تم إتمام الطلب بنجاح (${cart.length} منتجات) - رقم الطلب: ${orderNumber}`);
            cart = [];
            updateCart();
            // يمكن إضافة رمز لإرسال الطلب إلى الخادم هنا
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
    </script>
</body>
</html>