<?php
// --- PHP Backend Logic for Customer ---

// Define the path to the tracking data directory
define('TRACKING_DATA_DIR_CUST', __DIR__ . '/tracking_data/');

// Function to sanitize order ID
function sanitizeOrderIdCust($orderId) {
    return preg_replace('/[^a-zA-Z0-9_-]/', '', $orderId); // Allow letters, numbers, underscore, hyphen
}

// --- Handle AJAX Requests for Polling ---
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest' && isset($_GET['action']) && $_GET['action'] === 'poll' && isset($_GET['orderId'])) {

    header('Content-Type: application/json');
    $orderId = sanitizeOrderIdCust($_GET['orderId']);
    $filePath = TRACKING_DATA_DIR_CUST . $orderId . '.json';
    $response = ['success' => false, 'message' => 'Order not found or tracking not started.', 'orderId' => $orderId, 'data' => null];

    if (file_exists($filePath)) {
        $jsonData = file_get_contents($filePath);
        $data = json_decode($jsonData, true);

        if ($data && isset($data['timestamp'])) {
            $response = [
                'success' => true,
                'message' => 'Tracking data retrieved.',
                'orderId' => $orderId,
                'data' => $data // Send all saved data (lat, lng, status, message, ts)
            ];
        } else {
             $response['message'] = 'Error reading tracking data file.';
        }
    }
    // else: Order file doesn't exist, return default "not found" message

    echo json_encode($response);
    exit; // IMPORTANT: Stop script execution for AJAX requests
}

// --- Get Order ID for initial page load ---
$initialOrderId = null;
$errorMessage = null;
if (isset($_GET['orderId'])) {
    $initialOrderId = sanitizeOrderIdCust($_GET['orderId']);
    // Optional: Perform an initial check if the order exists in your main database here
    // if (!checkOrderExistsInDatabase($initialOrderId)) {
    //     $errorMessage = "الطلب رقم " . htmlspecialchars($initialOrderId) . " غير موجود.";
    //     $initialOrderId = null; // Prevent tracking if order invalid
    // }
} else {
    $errorMessage = "لم يتم تحديد رقم الطلب في الرابط.";
}

// --- END PHP Backend Logic ---

// --- START HTML and Frontend JS ---
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تتبع طلبك - نظام مباشر</title>
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <!-- Simple Inline Styles (Replace with CSS files if needed) -->
     <style>
        :root { --primary-color: #007bff; --secondary-color: #28a745; --accent-color: #dc3545; --warning-color: #ffc107; --info-color: #17a2b8; --light-color: #f8f9fa; --dark-color: #343a40; --text-color: #212529; --text-muted-color: #6c757d; --border-color: #dee2e6; --spacing-sm: 8px; --spacing-md: 16px; --spacing-lg: 24px; --spacing-xl: 32px; --border-radius-sm: 0.2rem; --border-radius-md: 0.25rem; --border-radius-lg: 0.5rem; --font-family-base: 'Noto Kufi Arabic', sans-serif; --font-size-sm: 0.875rem; --font-size-xs: 0.75rem; font-family: var(--font-family-base); }
        body { font-family: var(--font-family-base); margin: 0; background-color: #f8f9fa; color: var(--text-color); line-height: 1.6; }
        .container { max-width: 960px; margin: 20px auto; padding: 0 var(--spacing-md); }
        header { background-color: white; padding: var(--spacing-sm) 0; border-bottom: 1px solid var(--border-color); box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        header .container { display: flex; justify-content: space-between; align-items: center; }
        header .logo { font-size: 1.5rem; font-weight: 700; color: var(--primary-color); text-decoration: none; }
         /* Basic Nav styling */
        nav ul { list-style: none; padding: 0; margin: 0; display: flex; gap: var(--spacing-lg); }
        nav a { text-decoration: none; color: var(--text-muted-color); font-weight: 500; }
        nav a:hover, nav a.active { color: var(--primary-color); }
        .tracking-container h2 { text-align: center; margin-bottom: var(--spacing-lg); color: var(--primary-color); font-weight: 700; font-size: 1.8rem; }
        .tracking-container h2 i { margin-left: var(--spacing-sm); }
        #display-order-id { font-weight: bold; color: var(--accent-color); background-color: rgba(220, 53, 69, 0.1); padding: 2px 6px; border-radius: var(--border-radius-sm); display: inline-block; }
        .status-box { padding: var(--spacing-md); margin-bottom: var(--spacing-lg); border: 1px solid var(--border-color); border-radius: var(--border-radius-md); display: flex; align-items: center; gap: var(--spacing-sm); font-weight: 500; }
        .status-box i { font-size: 1.2em; }
        .status-box.info { background-color: #e2f3fb; border-left: 4px solid var(--info-color); color: #0c5460; }
        .status-box.success { background-color: #d4edda; border-left: 4px solid var(--secondary-color); color: #155724; }
        .status-box.warning { background-color: #fff3cd; border-left: 4px solid var(--warning-color); color: #856404; }
        .status-box.error { background-color: #f8d7da; border-left: 4px solid var(--danger-color); color: #721c24; }
        #map-container { margin-top: var(--spacing-lg); margin-bottom: var(--spacing-lg); position: relative; min-height: 400px; }
        #map { height: 500px; width: 100%; border: 1px solid var(--border-color); border-radius: var(--border-radius-lg); box-shadow: 0 4px 15px rgba(0,0,0,0.1); background-color: #e9ecef; overflow: hidden; }
        .order-summary-box { background-color: white; padding: var(--spacing-md) var(--spacing-lg); border-radius: var(--border-radius-md); border: 1px solid var(--border-color); margin-top: var(--spacing-lg); font-size: var(--font-size-sm); box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .order-summary-box h4 { margin-top: 0; margin-bottom: var(--spacing-md); font-weight: 600; color: var(--dark-color); border-bottom: 1px solid var(--border-color); padding-bottom: var(--spacing-sm); }
        .order-summary-box p { margin-bottom: var(--spacing-sm); color: var(--text-muted-color); line-height: 1.5; }
        .order-summary-box p strong { color: var(--text-color); font-weight: 500; margin-left: 5px; }
        .order-summary-box #order-status-text { font-weight: bold; text-transform: capitalize; }
        .back-link { text-align: center; margin-top: var(--spacing-lg); }
        .button { display: inline-block; font-weight: 500; color: white; text-align: center; vertical-align: middle; cursor: pointer; background-color: var(--primary-color); border: 1px solid var(--primary-color); padding: 0.5rem 1rem; font-size: 1rem; border-radius: var(--border-radius-md); transition: all .15s ease-in-out; text-decoration: none; }
        .button:hover { opacity: 0.9; }
        .button i { margin-right: var(--spacing-sm); }
        .button-secondary { background-color: #6c757d; border-color: #6c757d;}
        footer { text-align: center; margin-top: var(--spacing-xl); padding: var(--spacing-lg) 0; border-top: 1px solid var(--border-color); color: var(--text-muted-color); font-size: 0.9rem; background-color: white;}
        /* Add Font Awesome */
        @import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css');
        /* Google Fonts */
        @import url('https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;700&display=swap');
        /* Leaflet Popup */
        .leaflet-popup-content-wrapper { border-radius: var(--border-radius-sm); box-shadow: 0 1px 5px rgba(0,0,0,0.2); }
        .leaflet-popup-content { font-family: var(--font-family-base); font-size: var(--font-size-xs); text-align: right; margin: 8px 12px; line-height: 1.4; }
    </style>
</head>
<body>
    <header>
         <div class="container">
             <a href="#" class="logo">متجري</a>
             <nav>
                 <ul>
                     <li><a href="#">الرئيسية</a></li>
                     <li><a href="#" class="active">تتبع الطلب</a></li>
                     <li><a href="#">حسابي</a></li>
                 </ul>
             </nav>
         </div>
    </header>

    <main class="container tracking-container">
        <h2>
            <i class="fas fa-map-marked-alt"></i> تتبع طلبك رقم:
            <span id="display-order-id"><?php echo htmlspecialchars($initialOrderId ?? '؟؟؟'); ?></span>
        </h2>

        <!-- Status Area -->
        <div id="status-message" class="status-box <?php echo $errorMessage ? 'error' : 'info'; ?>">
            <?php if ($errorMessage): ?>
                <i class="fas fa-times-circle"></i> <?php echo htmlspecialchars($errorMessage); ?>
            <?php else: ?>
                <i class="fas fa-spinner fa-spin"></i> جاري تحميل بيانات التتبع...
            <?php endif; ?>
        </div>

        <!-- Map Container (only shown if order ID is valid) -->
        <?php if ($initialOrderId && !$errorMessage): ?>
            <div id="map-container">
                <div id="map"></div>
            </div>

            <!-- Order Summary Box -->
            <div id="order-summary" class="order-summary-box" style="display: none;">
                <h4>ملخص الطلب</h4>
                <p><strong>الحالة:</strong> <span id="order-status-text">غير معروف</span></p>
                <!-- <p><strong>السائق:</strong> <span id="driver-name-text">غير معين</span></p> -->
                <p><strong>آخر تحديث:</strong> <span id="last-update-time">--:--</span></p>
                <!-- Add address if available from initial order data -->
                <!-- <p><strong>العنوان:</strong> <span id="shipping-address-text">غير متوفر</span></p> -->
            </div>
        <?php endif; ?>

        <div class="back-link">
            <a href="#" class="button button-secondary"> <!-- Link to actual orders page -->
                <i class="fas fa-arrow-right"></i> العودة إلى طلباتي
            </a>
        </div>
    </main>

    <footer>
        <p>© <?php echo date("Y"); ?> متجري - نظام تتبع العميل</p>
    </footer>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <script>
    // --- Frontend JavaScript for Customer ---
    document.addEventListener('DOMContentLoaded', () => {
        const orderId = "<?php echo $initialOrderId; // Get initial Order ID from PHP ?>";
        const hasError = <?php echo $errorMessage ? 'true' : 'false'; ?>;

        // --- UI Elements ---
        const mapElement = document.getElementById('map');
        const statusDiv = document.getElementById('status-message');
        const displayOrderIdSpan = document.getElementById('display-order-id');
        const orderSummaryDiv = document.getElementById('order-summary');
        const orderStatusText = document.getElementById('order-status-text');
        // const driverNameText = document.getElementById('driver-name-text'); // Optional
        const lastUpdateTime = document.getElementById('last-update-time');

        // --- State ---
        let map = null;
        let driverMarker = null;
        let pollingInterval = null;
        const POLLING_INTERVAL_MS = 10000; // Poll every 10 seconds
        let lastTimestamp = 0; // To check if data is new

        // --- Leaflet Icon ---
        const driverIcon = L.icon({
            iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
            iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34],
            shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png', shadowSize: [41, 41]
        });
         // Add destination Icon if you have the coords
         /* const destinationIcon = L.icon({ ... }); */
         /* let destinationMarker = null; */


        // --- Helpers ---
        function updateStatus(message, type = 'info') {
            if (!statusDiv) return;
            const iconClass = type === 'success' ? 'fas fa-check-circle'
                            : type === 'error' ? 'fas fa-times-circle'
                            : type === 'warning' ? 'fas fa-exclamation-triangle'
                            : type === 'info' ? 'fas fa-info-circle'
                            : 'fas fa-spinner fa-spin'; // Default to spinner if type is 'loading' etc
            statusDiv.innerHTML = `<i class="${iconClass}"></i> ${message}`;
            statusDiv.className = `status-box ${type}`;
            statusDiv.style.display = 'flex';
        }

        function formatTime(timestamp) {
            if (!timestamp) return '--:--';
            // Convert ms timestamp to Date object
            return new Date(timestamp).toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }

        // --- Map Functions ---
        function initializeMap(initialCoords = [24.7136, 46.6753]) { // Default Riyadh
            if (map || !mapElement) return; // Already initialized or no map element
            try {
                map = L.map(mapElement).setView(initialCoords, 10);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors', maxZoom: 18,
                }).addTo(map);
                console.log("Map initialized");
            } catch (e) {
                console.error("Map initialization failed:", e);
                updateStatus('فشل عرض الخريطة', 'error');
            }
        }

        function updateMapMarker(lat, lng, timestamp) {
            if (!map) initializeMap([lat, lng]); // Initialize centered on first location
            if (!map) return; // Check again if init failed

            const driverLatLng = [lat, lng];
            const popupContent = `موقع السائق - ${formatTime(timestamp)}`;

            if (!driverMarker) {
                driverMarker = L.marker(driverLatLng, { icon: driverIcon }).addTo(map)
                    .bindPopup(popupContent)
                    .openPopup();
                console.log("Driver marker created");
                 map.setView(driverLatLng, 15); // Zoom in on first update
            } else {
                driverMarker.setLatLng(driverLatLng);
                driverMarker.setPopupContent(popupContent); // Update time in popup
                 // Optional: smoothly pan the map
                 // map.panTo(driverLatLng);
                 // Or fit bounds if destination marker exists
                 /* if(destinationMarker) {
                      map.fitBounds(L.latLngBounds([driverLatLng, destinationMarker.getLatLng()]), { padding: [50, 50], maxZoom: 15 });
                  } else {
                       map.setView(driverLatLng, map.getZoom()); // Keep zoom level?
                  } */
            }
        }

        // --- Polling Logic ---
        async function pollForUpdates() {
             if (!orderId) return;
             console.log("Polling for updates...");

             try {
                 // Make AJAX call back to the current PHP file
                 const response = await fetch(`customer_tracking.php?action=poll&orderId=${orderId}`, {
                     method: 'GET',
                     headers: {
                         'X-Requested-With': 'XMLHttpRequest' // Identify as AJAX
                     }
                 });

                 if (!response.ok) {
                     throw new Error(`HTTP error! status: ${response.status}`);
                 }

                 const result = await response.json();

                 if (result.success && result.data) {
                     const trackingData = result.data;

                      // Only update if the timestamp is newer
                      if (trackingData.timestamp > lastTimestamp) {
                         console.log("New data received:", trackingData);
                         lastTimestamp = trackingData.timestamp;

                         // Update Status Box
                         const statusMap = { // Example status mapping
                              pending: 'قيد الانتظار', processing: 'قيد التجهيز', out_for_delivery: 'قيد التوصيل',
                              delivered: 'تم التوصيل', cancelled: 'ملغي', failed: 'فشل', driver_offline: 'السائق غير متصل',
                              sharing_paused: 'المشاركة متوقفة مؤقتاً'
                         };
                         const displayStatus = statusMap[trackingData.status] || trackingData.status;
                         const statusType = (trackingData.status === 'delivered') ? 'success'
                                            : (trackingData.status === 'failed' || trackingData.status === 'cancelled') ? 'error'
                                            : (trackingData.status === 'driver_offline' || trackingData.status === 'sharing_paused') ? 'warning'
                                            : 'info'; // Default for pending, ood etc.

                         updateStatus(trackingData.message || displayStatus, statusType);

                         // Update Order Summary
                         if (orderSummaryDiv) {
                              orderSummaryDiv.style.display = 'block';
                              if(orderStatusText) orderStatusText.textContent = displayStatus;
                              if(lastUpdateTime) lastUpdateTime.textContent = formatTime(trackingData.timestamp);
                              // Update driver name if available in trackingData.driverId
                              // if(driverNameText && trackingData.driverId) driverNameText.textContent = trackingData.driverId;
                         }

                         // Update Map Marker if coordinates are valid
                         if (trackingData.lat != null && trackingData.lng != null) {
                             updateMapMarker(trackingData.lat, trackingData.lng, trackingData.timestamp);
                         } else if (driverMarker) {
                             // If no coords but marker exists, maybe fade it or remove it?
                             // driverMarker.setOpacity(0.5); // Example: fade out
                         }

                          // Stop polling if order reached a final state
                         if (['delivered', 'failed', 'cancelled'].includes(trackingData.status)) {
                             stopPolling();
                             updateStatus(`الطلب ${displayStatus}. التتبع متوقف.`, statusType);
                         }

                     } else {
                          console.log("No new data (same timestamp).");
                     }

                 } else if (!result.success && result.message.includes("not found")) {
                     // Order file not found, stop polling maybe?
                     updateStatus(result.message, 'warning');
                     stopPolling();
                 } else {
                      // Other error from backend
                     updateStatus(result.message || 'خطأ غير معروف من الخادم.', 'error');
                 }

             } catch (error) {
                 console.error("Polling failed:", error);
                 updateStatus(`خطأ في الاتصال بالخادم: ${error.message}`, 'error');
                  // Maybe stop polling after too many errors?
             }
        }

        function startPolling() {
            if (pollingInterval) clearInterval(pollingInterval); // Clear existing
            if (!orderId || hasError) {
                 console.log("Not starting polling due to missing Order ID or initial error.");
                 return;
            }
            console.log(`Starting polling every ${POLLING_INTERVAL_MS / 1000}s`);
             pollForUpdates(); // Poll immediately first time
            pollingInterval = setInterval(pollForUpdates, POLLING_INTERVAL_MS);
        }

        function stopPolling() {
            if (pollingInterval) {
                console.log("Stopping polling.");
                clearInterval(pollingInterval);
                pollingInterval = null;
            }
        }

        // --- Initialization ---
        function initialize() {
             if (hasError || !orderId) {
                 // Error message already shown by PHP
                 console.log("Initialization skipped due to error or missing order ID.");
                 return;
             }

             if (displayOrderIdSpan) displayOrderIdSpan.textContent = orderId;

             // Initialize map (if element exists)
             initializeMap();

             // Start polling for updates
             startPolling();
        }

        initialize();

         // Optional: Stop polling when the page is hidden/closed
         document.addEventListener('visibilitychange', () => {
             if (document.visibilityState === 'hidden') {
                 // stopPolling(); // Decide if you want to stop when tab is inactive
             } else {
                  // if (!pollingInterval) startPolling(); // Resume polling if stopped
             }
         });
         window.addEventListener('beforeunload', stopPolling);


    }); // End DOMContentLoaded
    </script>

</body>
</html>