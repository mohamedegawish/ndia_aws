    // public/js/main.js
    document.addEventListener('DOMContentLoaded', () => {
        // UI Elements Caching
        const cartPopup = document.getElementById('cartPopup');
        const popupMessageSpan = document.getElementById('popup-message'); // Find span inside popup
        const popupIcon = cartPopup.querySelector('i:first-child'); // Icon inside popup
        const popupCloseButton = cartPopup.querySelector('.popup-close');
        const productGrid = document.getElementById('product-grid');
        const cartCountSpan = document.querySelector('.cart-count');
        const leftIconsContainer = document.querySelector('.left-icons');
        const loginLink = document.getElementById('login-link'); // Specific ID for login link/button
        const searchInput = document.getElementById('search-input');
        const searchButton = document.getElementById('search-button');
        const paginationControls = document.getElementById('pagination-controls');
        const prevPageButton = document.getElementById('prev-page');
        const nextPageButton = document.getElementById('next-page');
        const pageInfoSpan = document.getElementById('page-info');
        const menuToggle = document.querySelector('.menu-toggle'); // Hamburger menu
        const navMenu = document.querySelector('.nav-menu'); // Mobile nav


        let popupTimeout;
        const API_BASE_URL = '/api'; // Use relative path

        // State for pagination
        let currentPage = 1;
        let totalPages = 1;
        let currentSearchTerm = '';

        // --- Hamburger Menu Toggle ---
        if (menuToggle && navMenu) {
            menuToggle.addEventListener('click', () => {
                navMenu.classList.toggle('active');
                const icon = menuToggle.querySelector('i');
                if (icon) {
                    icon.className = navMenu.classList.contains('active') ? 'fas fa-times' : 'fas fa-bars';
                }
            });
            // Close menu if clicking outside of it (optional)
            document.addEventListener('click', (event) => {
                if (navMenu.classList.contains('active') &&
                    !navMenu.contains(event.target) &&
                    !menuToggle.contains(event.target)) {
                    navMenu.classList.remove('active');
                    const icon = menuToggle.querySelector('i');
                    if (icon) icon.className = 'fas fa-bars';
                }
            });
        }

        // --- Popup Notification Functions ---
        function showPopup(message = 'تمت العملية بنجاح!', type = 'success') {
            if (!cartPopup || !popupMessageSpan || !popupIcon) return;
            clearTimeout(popupTimeout);

            popupMessageSpan.textContent = message;
            cartPopup.className = 'popup show'; // Reset classes and add show
            cartPopup.style.animationName = 'slideIn'; // Ensure correct animation

            if (type === 'success') {
                cartPopup.classList.add('popup-success');
                popupIcon.className = 'fas fa-check-circle';
            } else if (type === 'error') {
                cartPopup.classList.add('popup-error');
                popupIcon.className = 'fas fa-exclamation-triangle'; // More appropriate icon
            } else if (type === 'info') {
                cartPopup.classList.add('popup-info');
                popupIcon.className = 'fas fa-info-circle';
            } else {
                // Default style (maybe dark)
                popupIcon.className = 'fas fa-bell'; // Generic notification icon
            }

            popupTimeout = setTimeout(closePopup, 3500);
        }

        function closePopup() {
            if (!cartPopup || !cartPopup.classList.contains('show')) return;
            clearTimeout(popupTimeout);
            // Use appropriate slide-out animation based on screen size if needed
            const slideOutAnimation = window.innerWidth <= 768 ? 'slideOutBottom' : 'slideOut';
            cartPopup.style.animationName = slideOutAnimation;
            // Remove the 'show' class after animation ends
            cartPopup.addEventListener('animationend', function handler() {
                cartPopup.classList.remove('show');
                // Reset animation name for next time
                cartPopup.style.animationName = 'slideIn';
                cartPopup.removeEventListener('animationend', handler);
            }, { once: true });
        }

        if (popupCloseButton) {
            popupCloseButton.addEventListener('click', closePopup);
        }
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && cartPopup.classList.contains('show')) {
                closePopup();
            }
        });

        // --- Product Loading and Display ---
        async function fetchAndDisplayProducts(searchTerm = '', page = 1) {
            if (!productGrid) return;

            productGrid.innerHTML = `
        <p style="text-align: center; grid-column: 1 / -1; padding: var(--spacing-xl) 0;" class="status-message info">
        <i class="fas fa-spinner fa-spin"></i> جاري تحميل المنتجات...
        </p>`;
            hidePagination(); // Hide pagination while loading

            try {
                // Build API URL with search and pagination
                const params = new URLSearchParams();
                if (searchTerm) params.append('search', searchTerm);
                params.append('page', page);
                params.append('limit', 12); // Or get from a setting

                const url = `${API_BASE_URL}/products?${params.toString()}`;
                const response = await fetch(url);

                if (!response.ok) {
                    const errorData = await response.json().catch(() => ({ message: `HTTP error! status: ${response.status}` }));
                    throw new Error(errorData.message || `HTTP error! status: ${response.status}`);
                }
                const data = await response.json();

                productGrid.innerHTML = ''; // Clear loading message

                if (!data.success || !Array.isArray(data.products) || data.products.length === 0) {
                    const message = searchTerm ?
                        'لا توجد منتجات تطابق بحثك.' :
                        'لا توجد منتجات متاحة حالياً.';
                    productGrid.innerHTML = `<p style="text-align:center; grid-column: 1 / -1;" class="status-message muted">${message}</p>`;
                    hidePagination();
                    return;
                }

                data.products.forEach(product => {
                    const card = createProductCard(product);
                    productGrid.appendChild(card);
                });

                // Update pagination state and controls
                currentPage = data.pagination.currentPage;
                totalPages = data.pagination.totalPages;
                currentSearchTerm = searchTerm; // Store current search term for pagination clicks
                updatePaginationControls();

            } catch (error) {
                console.error('Failed to fetch products:', error);
                productGrid.innerHTML = `<p style="text-align:center; color: var(--danger-text); grid-column: 1 / -1;" class="status-message error">حدث خطأ أثناء تحميل المنتجات: ${error.message}</p>`;
                hidePagination();
            }
        }

        function createProductCard(product) {
            const card = document.createElement('div');
            card.className = 'product-card';
            const formattedPrice = typeof product.price === 'number' ? product.price.toFixed(2) : 'غير متاح';
            const stockInfo = product.stock > 0 ? `<span class="stock-info available">متوفر (${product.stock})</span>` : `<span class="stock-info out-of-stock">نفدت الكمية</span>`;

            card.innerHTML = `
         <img src="${product.image || '/storage/img/placeholder.png'}" alt="${product.name || 'صورة المنتج'}" loading="lazy">
         <div class="product-details">
             <h3>${product.name || 'اسم المنتج غير متوفر'}</h3>
             <p class="price">${formattedPrice} جنية</p>
             <!-- ${stockInfo} --> <!-- Optional: Display stock -->
         </div>
         <button class="add-to-cart button button-secondary" data-product-id="${product.id || product._id}" ${product.stock <= 0 ? 'disabled' : ''}>
            ${product.stock <= 0 ? 'نفدت الكمية' : 'أضف إلى السلة'}
         </button>
     `;
            return card;
        }


        // --- Pagination Logic ---
        function updatePaginationControls() {
            if (!paginationControls || !pageInfoSpan || !prevPageButton || !nextPageButton) return;

            if (totalPages <= 1) {
                hidePagination();
                return;
            }

            paginationControls.style.display = 'flex';
            pageInfoSpan.textContent = `صفحة ${currentPage} من ${totalPages}`;
            prevPageButton.disabled = currentPage <= 1;
            nextPageButton.disabled = currentPage >= totalPages;
        }

        function hidePagination() {
            if (paginationControls) paginationControls.style.display = 'none';
        }

        if (prevPageButton) {
            prevPageButton.addEventListener('click', () => {
                if (currentPage > 1) {
                    fetchAndDisplayProducts(currentSearchTerm, currentPage - 1);
                }
            });
        }
        if (nextPageButton) {
            nextPageButton.addEventListener('click', () => {
                if (currentPage < totalPages) {
                    fetchAndDisplayProducts(currentSearchTerm, currentPage + 1);
                }
            });
        }

        // --- Add to Cart Functionality ---
        async function addToCart(productId, button) {
            const token = localStorage.getItem('authToken');
            if (!token) {
                showPopup('يرجى تسجيل الدخول لإضافة منتجات إلى السلة.', 'error');
                // Redirect to login after a short delay
                setTimeout(() => { window.location.href = `login.html?redirect=${window.location.pathname}`; }, 2000);
                return;
            }

            // Disable button immediately
            button.disabled = true;
            const originalText = button.textContent;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>'; // Show spinner

            try {
                const response = await fetch(`${API_BASE_URL}/cart/add`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}` // Send token
                    },
                    body: JSON.stringify({ productId: productId, quantity: 1 }) // Ensure productId is correct
                });

                const result = await response.json();

                if (response.ok && result.success) {
                    showPopup(result.message || 'تمت الإضافة بنجاح!', 'success');
                    updateCartCount(result.cart); // Update cart count in header
                } else {
                    showPopup(`خطأ: ${result.message || `فشلت إضافة المنتج (الحالة ${response.status})`}`, 'error');
        }
    } catch (error) {
        console.error('Failed to add item to cart:', error);
        showPopup('حدث خطأ في الشبكة. حاول مرة أخرى.', 'error');
    } finally {
         // Restore button state after a short delay
         setTimeout(() => {
             button.disabled = false;
             button.innerHTML = originalText;
         }, 500);
    }
}

// Attach listeners to "Add to Cart" buttons using event delegation
if (productGrid) {
    productGrid.addEventListener('click', (event) => {
        const button = event.target.closest('.add-to-cart'); // Find closest button
        if (button && !button.disabled) {
            const productId = button.getAttribute('data-product-id');
            if (productId) {
                addToCart(productId, button);
            } else {
                 console.error("Add to cart button missing product ID");
            }
        }
    });
}

// --- Cart Count Update ---
async function fetchCartAndUpdateCount() {
    if (!cartCountSpan) return;
    const token = localStorage.getItem('authToken');
    if (!token) {
         updateCartCount(null); // Show 0 if not logged in
         return;
     }

    try {
        const response = await fetch(`${API_BASE_URL}/cart`, {
             headers: { 'Authorization': `Bearer ${token}` }
         });
        if (!response.ok) {
             // If token expired or invalid, clear count and maybe logout?
             if (response.status === 401) {
                 console.warn('Unauthorized fetching cart, likely expired token.');
                 logout(); // Automatically log out if token fails
             }
             updateCartCount(null); // Reset count on error
             return;
         }
        const result = await response.json();
        if (result.success) {
            updateCartCount(result.cart);
        } else {
             updateCartCount(null); // Reset count on error
        }
    } catch (error) {
        console.warn("Could not fetch cart for count update:", error);
        updateCartCount(null); // Reset count on network error
    }
}

function updateCartCount(cartData) {
    if (!cartCountSpan) return;
    let count = 0;
    if (cartData && Array.isArray(cartData.items)) {
        count = cartData.items.reduce((sum, item) => sum + (item.quantity || 0), 0);
    }
     // Update localStorage as well for persistence across loads (optional)
     localStorage.setItem('cartCount', count.toString());

    cartCountSpan.textContent = count;
    cartCountSpan.style.display = count > 0 ? 'flex' : 'none'; // Use flex for centering
}

// --- Authentication Status Handling ---
function checkLoginStatus() {
    const token = localStorage.getItem('authToken');
    const user = localStorage.getItem('loggedInUser'); // Get stored user data

    // Clear potential duplicate elements first
    const existingGreeting = document.getElementById('user-greeting');
    const existingLogoutBtn = document.getElementById('logout-button');
    if (existingGreeting) existingGreeting.remove();
    if (existingLogoutBtn) existingLogoutBtn.remove();

    if (token && user && leftIconsContainer && loginLink) {
        try {
            const userData = JSON.parse(user);
            // Hide login link/button
            loginLink.style.display = 'none';

            // Add greeting
            const greeting = document.createElement('span');
            greeting.id = 'user-greeting';
            greeting.textContent = `أهلاً، ${userData.name || userData.username}!`;
            // Insert greeting before the cart icon
            const cartIconLink = leftIconsContainer.querySelector('.cart-icon');
            if (cartIconLink) {
                leftIconsContainer.insertBefore(greeting, cartIconLink);
            } else {
                leftIconsContainer.appendChild(greeting); // Fallback
            }

            // Add logout button
            const logoutButton = document.createElement('button');
            logoutButton.id = 'logout-button';
            logoutButton.textContent = 'خروج';
            logoutButton.className = 'button button-danger button-sm'; // Smaller logout button
            logoutButton.style.marginLeft = 'var(--spacing-sm)';
            logoutButton.addEventListener('click', logout);
            // Insert logout button before the greeting
            leftIconsContainer.insertBefore(logoutButton, greeting);

        } catch (e) {
             console.error("Error parsing stored user data:", e);
             logout(); // Clear inconsistent state
        }

    } else if (leftIconsContainer && loginLink) {
        // Not logged in or data missing
        loginLink.style.display = 'inline-block'; // Ensure login link is shown
        // Ensure greeting/logout are removed (already handled above)
    }
}

function logout() {
    localStorage.removeItem('authToken');
    localStorage.removeItem('loggedInUser');
    localStorage.removeItem('cartCount'); // Clear stored cart count
    showPopup('تم تسجيل الخروج بنجاح.', 'info');

     // Update UI immediately
     checkLoginStatus();
     updateCartCount(null);

    // Optional: Redirect to homepage or refresh after a short delay
     // Check if we are already on index.html or login to avoid unnecessary reload/redirect loop
     if (!window.location.pathname.endsWith('/') &&
         !window.location.pathname.endsWith('index.html') &&
         !window.location.pathname.endsWith('login.html'))
     {
         setTimeout(() => { window.location.href = 'index.html'; }, 1500);
     } else {
          // If on index or login, maybe just reload slightly later to show popup
          setTimeout(() => { window.location.reload(); }, 1600);
     }
}

// --- Search Functionality ---
function performSearch() {
    const searchTerm = searchInput ? searchInput.value.trim() : '';
    if (productGrid) { // Check if on a page with the product grid
         currentSearchTerm = searchTerm; // Update state
        fetchAndDisplayProducts(searchTerm, 1); // Fetch page 1 of results
    } else {
        // Redirect to index page with search query
        window.location.href = `index.html?search=${encodeURIComponent(searchTerm)}`;
    }
}

if (searchButton && searchInput) {
    searchButton.addEventListener('click', performSearch);
    searchInput.addEventListener('keypress', (event) => {
        if (event.key === 'Enter') {
            performSearch();
        }
    });
}


// --- Initializations ---
if (productGrid) {
    const urlParams = new URLSearchParams(window.location.search);
    const searchParam = urlParams.get('search');
     const pageParam = parseInt(urlParams.get('page'), 10) || 1;
    if (searchParam) {
        if (searchInput) searchInput.value = searchParam;
         currentSearchTerm = searchParam; // Set initial search state
        fetchAndDisplayProducts(searchParam, pageParam);
    } else {
        fetchAndDisplayProducts('', pageParam); // Fetch all products initially
    }
}

// Update cart count and login status on load for all pages with header
 fetchCartAndUpdateCount(); // Fetch cart first
 checkLoginStatus(); // Then update login UI


// Expose functions globally if needed by other scripts
 // Use a namespace to avoid polluting global scope
 window.ecommerceApp = window.ecommerceApp || {};
 window.ecommerceApp.showPopup = showPopup;
 window.ecommerceApp.updateCartCount = updateCartCount;
 window.ecommerceApp.logout = logout; // Expose logout if needed externally


});