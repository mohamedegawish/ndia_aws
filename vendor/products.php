<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المنتجات | سوق</title>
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

        .modal {
            display: none;
            position: fixed;
            top: 0;
            right: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1200;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--card-bg);
            padding: clamp(1.5rem, 5vw, 2rem);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            width: min(90%, 600px);
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
            text-align: right;
        }

        .modal-content h2 {
            font-size: clamp(1.2rem, 4vw, 1.5rem);
            margin-bottom: 1rem;
            color: var(--text-color);
        }

        .modal-content .close-modal {
            position: absolute;
            left: 1rem;
            top: 1rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: #6b7280;
            transition: var(--transition);
        }

        .modal-content .close-modal:hover {
            color: var(--primary-color);
        }

        .modal-content form {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .modal-content label {
            font-size: clamp(0.9rem, 3vw, 1rem);
            font-weight: 500;
            color: var(--text-color);
        }

        .modal-content input,
        .modal-content textarea,
        .modal-content select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: clamp(0.9rem, 3vw, 1rem);
            font-family: 'Noto Kufi Arabic', sans-serif;
            transition: var(--transition);
        }

        .modal-content input:focus,
        .modal-content textarea:focus,
        .modal-content select:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(86, 58, 156, 0.1);
        }

        .modal-content textarea {
            resize: vertical;
            min-height: 100px;
        }

        .modal-content select[multiple] {
            height: 120px;
        }

        .modal-content .image-preview {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .modal-content .image-preview img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }

        .modal-content button[type="submit"] {
            background: var(--primary-color);
            color: #fff;
            padding: 0.75rem;
            border: none;
            border-radius: 8px;
            font-size: clamp(0.9rem, 3vw, 1rem);
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
        }

        .modal-content button[type="submit"]:hover {
            background: #7b5bb8;
        }

        .add-product-btn {
            background: var(--secondary-color);
            color: #fff;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: clamp(0.9rem, 3vw, 1rem);
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }

        .add-product-btn:hover {
            background: #218838;
        }

        /* تنسيقات جديدة لعرض المنتجات */
        .products-section {
            margin-top: 2rem;
        }

        .filter-container {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .filter-container label {
            font-size: clamp(0.9rem, 3vw, 1rem);
            font-weight: 500;
        }

        .filter-container select {
            padding: 0.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: clamp(0.9rem, 3vw, 1rem);
            min-width: 200px;
            background-color: #fff;
            transition: var(--transition);
        }

        .filter-container select:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(86, 58, 156, 0.1);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .product-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 1rem;
            transition: var(--transition);
            text-align: center;
            position: relative;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .product-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .product-card h3 {
            font-size: clamp(1rem, 3.5vw, 1.2rem);
            color: var(--text-color);
            margin-bottom: 0.5rem;
        }

        .product-card .price {
            font-size: clamp(0.9rem, 3vw, 1.1rem);
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .product-card .category {
            font-size: clamp(0.8rem, 2.5vw, 0.9rem);
            color: #6b7280;
            background: #f1f5f9;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            display: inline-block;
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

            .modal-content {
                width: 95%;
                padding: 1rem;
            }

            .products-grid {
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
            <h1>إدارة المنتجات</h1>
            <button class="add-product-btn" onclick="openModal()">
                <i class="fas fa-plus"></i> إضافة منتج جديد
            </button>
            
            <!-- قسم عرض المنتجات -->
            <section class="products-section">
                <div class="filter-container">
                    <label for="categoryFilter">تصفية حسب التصنيف</label>
                    <select id="categoryFilter" onchange="filterProducts()">
                        <option value="all">جميع التصنيفات</option>
                        <option value="electronics">إلكترونيات</option>
                        <option value="clothing">ملابس</option>
                        <option value="books">كتب</option>
                        <option value="home">أدوات منزلية</option>
                    </select>
                </div>

                <div class="products-grid" id="productsGrid">
                    <!-- سيتم إضافة المنتجات هنا ديناميكيًا -->
                </div>
            </section>
        </main>
    </div>

    <!-- نموذج إضافة المنتج -->
    <div class="modal" id="addProductModal">
        <div class="modal-content">
            <i class="fas fa-times close-modal" onclick="closeModal()"></i>
            <h2>إضافة منتج جديد</h2>
            <form id="addProductForm" enctype="multipart/form-data">
                <div>
                    <label for="productName">اسم المنتج</label>
                    <input type="text" id="productName" name="name" required>
                </div>
                <div>
                    <label for="productDescription">الوصف</label>
                    <textarea id="productDescription" name="description" required></textarea>
                </div>
                <div>
                    <label for="productPrice">السعر</label>
                    <input type="number" id="productPrice" name="price" min="0" step="0.01" required>
                </div>
                <div>
                    <label for="productImages">الصور</label>
                    <input type="file" id="productImages" name="images[]" accept="image/*" multiple>
                    <div class="image-preview" id="imagePreview"></div>
                </div>
                <div>
                    <label for="productCategories">التصنيفات</label>
                    <select id="productCategories" name="categories[]" multiple required>
                        <option value="electronics">إلكترونيات</option>
                        <option value="clothing">ملابس</option>
                        <option value="books">كتب</option>
                        <option value="home">أدوات منزلية</option>
                    </select>
                </div>
                <button type="submit">إضافة المنتج</button>
            </form>
        </div>
    </div>

    <div class="popup" id="dashboardPopup">
        <i class="fas fa-check-circle"></i>
        <span id="popupMessage"></span>
        <i class="fas fa-times popup-close" onclick="closePopup()"></i>
    </div>

    <script>
        // بيانات المنتجات (مثال)
        const products = [
            {
                id: 1,
                name: "هاتف ذكي",
                price: 299.99,
                category: "electronics",
                image: "../storage/img/mobile.webp"
            },
            {
                id: 2,
                name: "قميص رجالي",
                price: 49.99,
                category: "clothing",
                image: "../storage/img/mobile.webp"
            },
            {
                id: 3,
                name: "كتاب تعليمي",
                price: 29.99,
                category: "books",
                image: "../storage/img/mobile.webp"
            },
            {
                id: 4,
                name: "مقلاة كهربائية",
                price: 89.99,
                category: "home",
                image: "../storage/img/mobile.webp"
            }
        ];

        function displayProducts(filteredProducts) {
            const productsGrid = document.getElementById('productsGrid');
            productsGrid.innerHTML = '';

            filteredProducts.forEach(product => {
                const productCard = document.createElement('div');
                productCard.className = 'product-card';
                productCard.setAttribute('data-category', product.category);
                productCard.innerHTML = `
                    <img src="${product.image}" alt="${product.name}">
                    <h3>${product.name}</h3>
                    <div class="price">${product.price} ر.س</div>
                    <div class="category">${getCategoryName(product.category)}</div>
                `;
                productsGrid.appendChild(productCard);
            });
        }

        function getCategoryName(category) {
            const categories = {
                electronics: 'إلكترونيات',
                clothing: 'ملابس',
                books: 'كتب',
                home: 'أدوات منزلية'
            };
            return categories[category] || category;
        }

        function filterProducts() {
            const filterValue = document.getElementById('categoryFilter').value;
            const filteredProducts = filterValue === 'all' 
                ? products 
                : products.filter(product => product.category === filterValue);
            
            displayProducts(filteredProducts);
        }

        // عرض المنتجات عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', () => {
            displayProducts(products);
        });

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

        // التحكم في نموذج إضافة المنتج
        function openModal() {
            document.getElementById('addProductModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('addProductModal').style.display = 'none';
            document.getElementById('addProductForm').reset();
            document.getElementById('imagePreview').innerHTML = '';
        }

        // معاينة الصور المرفوعة
        document.getElementById('productImages').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '';
            const files = e.target.files;
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                if (file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    preview.appendChild(img);
                }
            }
        });

        // التحكم في إرسال النموذج
        document.getElementById('addProductForm').addEventListener('submit', function(e) {
            e.preventDefault();
            // هنا يمكن إضافة منطق إرسال البيانات إلى الخادم
            showPopup('تمت إضافة المنتج بنجاح!');
            closeModal();
        });
    </script>
</body>
</html>