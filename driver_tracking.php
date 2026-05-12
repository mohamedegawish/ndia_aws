<?php
// --- PHP Backend Logic for Driver ---

// Define the path to the tracking data directory
define('TRACKING_DATA_DIR', __DIR__ . '/tracking_data/');

// Function to sanitize order ID
function sanitizeOrderId($orderId) {
    return preg_replace('/[^a-zA-Z0-9_-]/', '', $orderId); // Allow letters, numbers, underscore, hyphen
}

// --- Handle AJAX Requests ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'Invalid request'];
    $input = json_decode(file_get_contents('php://input'), true);

    if ($input && isset($input['action'])) {
        $orderId = isset($input['orderId']) ? sanitizeOrderId($input['orderId']) : null;

        if (!$orderId) {
            $response['message'] = 'Order ID is missing.';
            echo json_encode($response);
            exit;
        }

        $filePath = TRACKING_DATA_DIR . $orderId . '.json';

        // --- Action: Update Location ---
        if ($input['action'] === 'update_location' && isset($input['lat']) && isset($input['lng'])) {
            $data = [
                'orderId' => $orderId,
                'lat' => filter_var($input['lat'], FILTER_VALIDATE_FLOAT),
                'lng' => filter_var($input['lng'], FILTER_VALIDATE_FLOAT),
                'status' => 'out_for_delivery', // Assume location update means OOD
                'message' => 'Driver location updated.',
                'driverId' => $input['driverId'] ?? 'unknown', // Add driverId if sent
                'timestamp' => time() * 1000 // Milliseconds timestamp
            ];

            if ($data['lat'] !== false && $data['lng'] !== false) {
                // Read existing data to potentially merge status/message if needed
                $existingData = [];
                if (file_exists($filePath)) {
                    $existingJson = file_get_contents($filePath);
                    $existingData = json_decode($existingJson, true);
                }
                 // Overwrite or merge - here we just overwrite with latest location/status
                $jsonData = json_encode($data, JSON_PRETTY_PRINT);
                 if (file_put_contents($filePath, $jsonData, LOCK_EX)) {
                    $response = ['success' => true, 'message' => 'Location saved.'];
                } else {
                    $response['message'] = 'Failed to save location data. Check permissions for ' . TRACKING_DATA_DIR;
                }
            } else {
                $response['message'] = 'Invalid latitude or longitude.';
            }
        }
        // --- Action: Update Status ---
        elseif ($input['action'] === 'update_status' && isset($input['status']) && isset($input['message'])) {
             $status = htmlspecialchars($input['status']);
             $message = htmlspecialchars($input['message']);
             $driverId = $input['driverId'] ?? 'unknown';

             // Read existing data to preserve location if available
             $existingData = [];
             if (file_exists($filePath)) {
                 $existingJson = file_get_contents($filePath);
                 $existingData = json_decode($existingJson, true);
             }

             // Update data, keeping location if it exists
             $data = [
                'orderId' => $orderId,
                'lat' => $existingData['lat'] ?? null, // Keep last known lat
                'lng' => $existingData['lng'] ?? null, // Keep last known lng
                'status' => $status,
                'message' => $message,
                'driverId' => $driverId,
                'timestamp' => time() * 1000
             ];

              $jsonData = json_encode($data, JSON_PRETTY_PRINT);
             if (file_put_contents($filePath, $jsonData, LOCK_EX)) {
                 $response = ['success' => true, 'message' => 'Status updated.'];
                 // Optionally delete the file on final status like 'delivered' or 'failed'
                 // if (in_array($status, ['delivered', 'failed'])) {
                 //     unlink($filePath);
                 // }
             } else {
                 $response['message'] = 'Failed to save status data. Check permissions for ' . TRACKING_DATA_DIR;
             }
        }
        // --- Action: Verify Order (Basic check if file exists) ---
         elseif ($input['action'] === 'verify_order') {
             // In a real app, query the database here!
             // This just checks if a tracking file already exists, very basic.
             if (file_exists($filePath)) {
                  // You might want to check if it's already 'delivered'/'failed' here
                  $response = ['success' => true, 'message' => 'Order exists (tracking file found).'];
             } else {
                  // Basic simulation: Assume order exists if ID looks okay
                  // A real check against an orders database is needed.
                  $response = ['success' => true, 'message' => 'Order assumed valid (no tracking file yet).'];
                  // Create an initial placeholder file maybe?
                  $placeholderData = ['orderId' => $orderId, 'status' => 'pending', 'message' => 'Waiting for driver assignment/start.', 'timestamp' => time()*1000];
                  file_put_contents($filePath, json_encode($placeholderData), LOCK_EX);
             }
         }

    } else {
         $response['message'] = 'Action or valid JSON payload missing.';
    }

    echo json_encode($response);
    exit; // IMPORTANT: Stop script execution for AJAX requests
}

// --- END PHP Backend Logic ---

// --- START HTML and Frontend JS ---
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة السائق - تتبع مباشر</title>
    <!-- Simple Inline Styles (Replace with CSS files from original example if needed) -->
    <style>
        :root { --primary-color: #007bff; --secondary-color: #28a745; --warning-color: #ffc107; --danger-color: #dc3545; --info-color: #17a2b8; --light-color: #f8f9fa; --dark-color: #343a40; --text-color: #212529; --text-muted-color: #6c757d; --border-color: #dee2e6; --spacing-sm: 8px; --spacing-md: 16px; --spacing-lg: 24px; --spacing-xl: 32px; --border-radius-sm: 0.2rem; --border-radius-md: 0.25rem; --border-radius-lg: 0.5rem; font-family: 'Noto Kufi Arabic', sans-serif; }
        body { font-family: 'Noto Kufi Arabic', sans-serif; margin: 0; background-color: #f4f7f6; color: var(--text-color); line-height: 1.6; }
        .container { max-width: 700px; margin: 20px auto; padding: 0 var(--spacing-md); }
        header { background-color: var(--dark-color); color: white; padding: var(--spacing-sm) 0; }
        header .container { display: flex; justify-content: space-between; align-items: center; }
        header .logo { font-size: 1.4rem; font-weight: 600; color: white; text-decoration: none; }
        header .logo i { color: var(--warning-color); margin-right: var(--spacing-sm); }
        .driver-info-display { font-size: 0.9rem; display: flex; align-items: center; gap: var(--spacing-md); }
        .driver-info-display strong { color: var(--warning-color); }
        main h2 { text-align: center; margin-bottom: var(--spacing-lg); color: var(--dark-color); font-weight: 600; }
        main h2 i { margin-left: var(--spacing-sm); color: var(--primary-color); }
        main h3 { margin-top: 0; margin-bottom: var(--spacing-md); font-size: 1.2rem; color: var(--dark-color); border-bottom: 1px solid var(--border-color); padding-bottom: var(--spacing-sm); font-weight: 600; }
        .status-box { padding: var(--spacing-md); margin-bottom: var(--spacing-lg); border: 1px solid var(--border-color); border-radius: var(--border-radius-md); display: flex; align-items: center; gap: var(--spacing-sm); font-weight: 500; }
        .status-box i { font-size: 1.2em; }
        .status-box.info { background-color: #e2f3fb; border-left: 4px solid var(--info-color); color: #0c5460; }
        .status-box.success { background-color: #d4edda; border-left: 4px solid var(--secondary-color); color: #155724; }
        .status-box.warning { background-color: #fff3cd; border-left: 4px solid var(--warning-color); color: #856404; }
        .status-box.error { background-color: #f8d7da; border-left: 4px solid var(--danger-color); color: #721c24; }
        .assignment-box { background-color: white; padding: var(--spacing-lg); border-radius: var(--border-radius-lg); box-shadow: 0 2px 10px rgba(0,0,0,0.07); margin-bottom: var(--spacing-lg); border: 1px solid var(--border-color); }
        .form-group { margin-bottom: var(--spacing-md); }
        .form-control { display: block; width: 100%; padding: 0.5rem 0.75rem; font-size: 1rem; line-height: 1.5; color: var(--text-color); background-color: #fff; background-clip: padding-box; border: 1px solid var(--border-color); border-radius: var(--border-radius-md); transition: border-color .15s ease-in-out,box-shadow .15s ease-in-out; box-sizing: border-box; text-align: center; }
        .form-control:focus { border-color: var(--primary-color); outline: 0; box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25); }
        .button { display: inline-block; font-weight: 500; color: white; text-align: center; vertical-align: middle; cursor: pointer; background-color: var(--primary-color); border: 1px solid var(--primary-color); padding: 0.5rem 1rem; font-size: 1rem; border-radius: var(--border-radius-md); transition: all .15s ease-in-out; text-decoration: none; }
        .button:hover { opacity: 0.9; }
        .button:disabled { background-color: #ccc; border-color: #ccc; cursor: not-allowed; }
        .button i { margin-right: var(--spacing-sm); }
        .button-success { background-color: var(--secondary-color); border-color: var(--secondary-color); }
        .button-warning { background-color: var(--warning-color); border-color: var(--warning-color); color: var(--dark-color); }
        .button-danger { background-color: var(--danger-color); border-color: var(--danger-color); }
        .button-sm { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        #status-buttons { display: flex; flex-wrap: wrap; gap: var(--spacing-md); justify-content: center; margin-top: var(--spacing-md); padding-top: var(--spacing-md); border-top: 1px dashed var(--border-color); }
        #status-buttons .button { min-width: 160px; flex-grow: 1; }
        .location-info, .customer-info { margin-top: var(--spacing-md); font-size: 0.9rem; color: var(--text-muted-color); background-color: var(--light-color); padding: var(--spacing-sm) var(--spacing-md); border-radius: var(--border-radius-sm); border: 1px solid var(--border-color); display: inline-flex; align-items: center; gap: var(--spacing-sm); text-align: center; }
        .location-info i { color: var(--secondary-color); }
        #last-location { font-weight: 500; color: var(--text-color); direction: ltr; font-family: monospace; }
        footer { text-align: center; margin-top: var(--spacing-xl); padding: var(--spacing-lg) 0; border-top: 1px solid var(--border-color); color: var(--text-muted-color); font-size: 0.9rem; }
        /* Add Font Awesome */
        @import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css');
        /* Google Fonts */
        @import url('https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;700&display=swap');
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="logo"><i class="fas fa-shipping-fast"></i> لوحة السائق</div>
            <div class="driver-info-display">
                <span>السائق: <strong id="driver-name-placeholder">...</strong></span>
                <button id="driver-logout-button" class="button button-danger button-sm" style="display: none;"><i class="fas fa-sign-out-alt"></i> خروج</button>
            </div>
        </div>
    </header>

    <main class="container">
        <h2><i class="fas fa-route"></i> حالة التوصيل والموقع</h2>

        <!-- Status / Error Display Area -->
        <div id="status-display" class="status-box info" style="display: none;">
            <!-- Status messages appear here -->
        </div>

        <!-- Login Prompt (if not logged in) -->
        <div id="login-prompt" class="assignment-box" style="display: none;">
            <h3><i class="fas fa-sign-in-alt"></i> تسجيل الدخول</h3>
            <p>يرجى تسجيل الدخول أولاً للوصول لهذه الصفحة.</p>
            <!-- Add link to your actual login page -->
            <a href="#" class="button">الذهاب لصفحة الدخول</a>
            <p style="margin-top:10px; font-size: 0.8em;">(هذا مجرد مثال، قم بربطه بنظام الدخول الفعلي)</p>
            <button onclick="simulateLogin()" class="button button-success">محاكاة تسجيل الدخول (للتجربة)</button>
        </div>

        <!-- Order Assignment Prompt -->
        <div id="assignment-prompt" class="assignment-box" style="display: none;">
            <h3><i class="fas fa-clipboard-list"></i> أدخل رقم الطلب</h3>
            <p>أدخل رقم الطلب الذي تم تعيينه لك لبدء التتبع.</p>
            <div class="form-group" style="max-width: 300px; margin: var(--spacing-md) auto;">
                <label for="order-id-input" style="display:none;">رقم الطلب</label>
                <input type="text" id="order-id-input" class="form-control" placeholder="مثال: ORD12345" required>
            </div>
            <button id="assign-order-btn" class="button button-primary"><i class="fas fa-check"></i> تأكيد رقم الطلب</button>
            <div id="assign-error" class="status-box error" style="display: none; margin-top: var(--spacing-md);"></div>
        </div>

        <!-- Controls Area (Shown when order is assigned) -->
        <div id="controls" class="assignment-box" style="display: none;">
            <h3><i class="fas fa-box"></i> إدارة الطلب: <strong id="current-order-id"></strong></h3>
            <div id="status-buttons">
                <button id="start-delivery-btn" class="button button-success">
                    <i class="fas fa-play-circle"></i> بدء التوصيل ومشاركة الموقع
                </button>
                <button id="stop-sharing-btn" class="button button-warning" style="display: none;">
                    <i class="fas fa-pause-circle"></i> إيقاف مؤقت للمشاركة
                </button>
                <button id="mark-delivered-btn" class="button" style="display: none; background-color: var(--info-color); border-color: var(--info-color);">
                    <i class="fas fa-check-double"></i> تم التوصيل بنجاح
                </button>
                 <button id="mark-failed-btn" class="button button-danger" style="display: none;">
                    <i class="fas fa-times-circle"></i> فشل التوصيل
                </button>
            </div>
            <div id="location-status" class="location-info" style="margin-top: var(--spacing-lg); display: none;">
                <i class="fas fa-map-marker-alt"></i> جارٍ مشاركة الموقع... <span id="last-location">(...)</span>
            </div>
        </div>

    </main>

    <footer>
        <p>© <?php echo date("Y"); ?> نظام تتبع السائق</p>
    </footer>

    <script>
        // --- Frontend JavaScript for Driver ---
        document.addEventListener('DOMContentLoaded', () => {
            // --- UI Elements ---
            const statusDisplay = document.getElementById('status-display');
            const loginPromptDiv = document.getElementById('login-prompt');
            const assignmentPromptDiv = document.getElementById('assignment-prompt');
            const orderIdInput = document.getElementById('order-id-input');
            const assignOrderBtn = document.getElementById('assign-order-btn');
            const assignErrorDiv = document.getElementById('assign-error');
            const controlsDiv = document.getElementById('controls');
            const startDeliveryBtn = document.getElementById('start-delivery-btn');
            const stopSharingBtn = document.getElementById('stop-sharing-btn');
            const markDeliveredBtn = document.getElementById('mark-delivered-btn');
            const markFailedBtn = document.getElementById('mark-failed-btn');
            const locationStatusDiv = document.getElementById('location-status');
            const lastLocationSpan = document.getElementById('last-location');
            const driverNamePlaceholder = document.getElementById('driver-name-placeholder');
            const currentOrderIdSpan = document.getElementById('current-order-id');
            const driverLogoutButton = document.getElementById('driver-logout-button');

            // --- State ---
            let driverInfo = null; // { id, name } simulated or from real login
            let currentOrderId = null;
            let watchId = null; // Geolocation watch ID
            let locationUpdateIntervalId = null; // Interval for sending updates
            let lastSentLocation = null; // { lat, lng }
            let isSharing = false;
            let isOutForDelivery = false; // Has "Start Delivery" been pressed?
            const LOCATION_UPDATE_INTERVAL = 15000; // Send update every 15 seconds

            // --- Helpers ---
            function updateStatus(message, type = 'info', target = statusDisplay) {
                if (!target) return;
                const iconClass = type === 'success' ? 'fas fa-check-circle'
                                : type === 'error' ? 'fas fa-times-circle'
                                : type === 'warning' ? 'fas fa-exclamation-triangle'
                                : 'fas fa-info-circle';
                target.innerHTML = `<i class="${iconClass}"></i> ${message}`;
                target.className = `status-box ${type}`;
                target.style.display = 'flex';
            }

            function hideStatus(target = statusDisplay) {
                if (target) target.style.display = 'none';
            }

            function hideElement(element) { if (element) element.style.display = 'none'; }
            function showElement(element, displayType = 'block') { if (element) element.style.display = displayType; }

            // --- AJAX Communication ---
            async function sendData(action, data = {}) {
                 // Include driver ID and current order ID automatically
                 data.action = action;
                 data.orderId = currentOrderId; // Can be null if verifying
                 if (driverInfo) data.driverId = driverInfo.id;

                 try {
                    const response = await fetch('driver_tracking.php', { // Post back to self
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest' // Crucial for PHP to detect AJAX
                        },
                        body: JSON.stringify(data)
                    });
                    if (!response.ok) {
                         throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return await response.json(); // Expecting { success: boolean, message: string }
                 } catch (error) {
                    console.error(`Error sending ${action}:`, error);
                     updateStatus(`خطأ في الاتصال بالخادم (${action}). ${error.message}`, 'error');
                     return { success: false, message: `Client-side error: ${error.message}` }; // Return error structure
                 }
            }

            // --- Geolocation ---
            function startLocationWatch() {
                if (!isOutForDelivery) {
                    console.warn("Cannot start sharing: Delivery not marked as started.");
                    updateStatus("يجب الضغط على 'بدء التوصيل' أولاً.", 'warning');
                    return;
                }
                if (watchId) {
                    console.log("Location watch already active.");
                    if(!locationUpdateIntervalId) startSendingUpdates(); // Restart interval if stopped
                    return;
                }

                if ('geolocation' in navigator) {
                    console.log("Starting geolocation watch...");
                    showElement(locationStatusDiv, 'inline-flex');
                    lastLocationSpan.textContent = "(بحث...)";
                    isSharing = true;
                    updateUIState(); // Show stop button, etc.

                    const geoOptions = { enableHighAccuracy: true, maximumAge: 5000, timeout: 15000 };

                    watchId = navigator.geolocation.watchPosition(
                        (position) => {
                            const { latitude, longitude } = position.coords;
                            lastSentLocation = { lat: latitude, lng: longitude };
                            lastLocationSpan.textContent = `(${latitude.toFixed(4)}, ${longitude.toFixed(4)})`;
                            if (!locationUpdateIntervalId) {
                                startSendingUpdates(); // Start interval if not already running
                            }
                        },
                        (error) => {
                            console.error("Geolocation Error:", error);
                            let message = `فشل تحديد الموقع: ${error.message}`;
                            if (error.code === 1) message = "فشل تحديد الموقع: يرجى السماح بالوصول لموقعك.";
                            updateStatus(message, 'error');
                            stopLocationWatchAndSend(false); // Stop everything
                        },
                        geoOptions
                    );
                    startSendingUpdates(); // Start interval immediately
                } else {
                    updateStatus("خدمة تحديد المواقع غير مدعومة.", 'error');
                    isSharing = false;
                    updateUIState();
                }
            }

             function startSendingUpdates() {
                 if (locationUpdateIntervalId) clearInterval(locationUpdateIntervalId); // Clear existing if any
                 console.log(`Starting location send interval (${LOCATION_UPDATE_INTERVAL / 1000}s)`);
                 locationUpdateIntervalId = setInterval(async () => {
                     if (lastSentLocation && isSharing && currentOrderId && isOutForDelivery) {
                          console.log("Sending location update:", lastSentLocation);
                         const result = await sendData('update_location', lastSentLocation);
                         if (!result.success) {
                             updateStatus(`فشل إرسال الموقع: ${result.message}`, 'warning');
                              // Maybe stop trying after a few failures?
                         } else {
                              // Optional: brief success message? Generally not needed for interval updates.
                              // hideStatus(); // Hide warnings if successful
                         }
                     } else {
                         console.log("Skipping location send (not sharing, no location, no order, or not started)");
                         stopSendingUpdates(); // Stop interval if conditions aren't met
                     }
                 }, LOCATION_UPDATE_INTERVAL);
                 // Send initial location immediately
                  if (lastSentLocation && isSharing && currentOrderId && isOutForDelivery) {
                      sendData('update_location', lastSentLocation);
                  }
             }

            function stopSendingUpdates() {
                if (locationUpdateIntervalId) {
                    console.log("Stopping location send interval.");
                    clearInterval(locationUpdateIntervalId);
                    locationUpdateIntervalId = null;
                }
            }

            function stopGeolocationWatch() {
                 if (watchId !== null) {
                    console.log("Stopping geolocation watch.");
                    navigator.geolocation.clearWatch(watchId);
                    watchId = null;
                }
            }

             // Stops watch, interval, and updates state
            function stopLocationWatchAndSend(notifyServer = true) {
                stopGeolocationWatch();
                stopSendingUpdates();
                isSharing = false;
                 // Keep lastSentLocation? Or clear it? Let's keep it for potential resume.
                updateUIState();
                hideElement(locationStatusDiv);

                if (notifyServer && currentOrderId && isOutForDelivery) {
                    // Optional: Send a status update to backend indicating sharing paused
                    // sendData('update_status', { status: 'sharing_paused', message: 'Driver paused location sharing.' });
                    console.log("Sharing stopped by driver."); // Just log for now
                }
            }


            // --- UI State ---
            function updateUIState() {
                 // Login state
                 showElement(loginPromptDiv, !driverInfo ? 'block' : 'none');
                 showElement(assignmentPromptDiv, (driverInfo && !currentOrderId) ? 'block' : 'none');
                 showElement(controlsDiv, (driverInfo && currentOrderId) ? 'block' : 'none');
                 showElement(driverLogoutButton, driverInfo ? 'inline-block' : 'none');

                 if (driverInfo && driverNamePlaceholder) {
                     driverNamePlaceholder.textContent = driverInfo.name;
                 }

                 if (!driverInfo || !currentOrderId) {
                     hideElement(controlsDiv);
                     return; // Don't update controls if no order/driver
                 }

                 // Controls state based on isOutForDelivery and isSharing
                 if (isOutForDelivery) {
                     hideElement(startDeliveryBtn);
                     showElement(stopSharingBtn);
                     showElement(markDeliveredBtn);
                     showElement(markFailedBtn);

                     stopSharingBtn.disabled = !isSharing; // Enable stop only if currently sharing
                     markDeliveredBtn.disabled = false; // Always enabled once started
                     markFailedBtn.disabled = false; // Always enabled once started

                     showElement(locationStatusDiv, isSharing ? 'inline-flex' : 'none');
                 } else {
                     showElement(startDeliveryBtn);
                     hideElement(stopSharingBtn);
                     hideElement(markDeliveredBtn);
                     hideElement(markFailedBtn);
                     hideElement(locationStatusDiv);

                     startDeliveryBtn.disabled = false;
                 }
            }

            // --- Event Listeners ---
            assignOrderBtn.addEventListener('click', handleAssignOrder);
            orderIdInput.addEventListener('keypress', (e) => { if (e.key === 'Enter') handleAssignOrder(); });
            startDeliveryBtn.addEventListener('click', handleStartDelivery);
            stopSharingBtn.addEventListener('click', () => stopLocationWatchAndSend(true)); // User initiated stop
            markDeliveredBtn.addEventListener('click', handleMarkDelivered);
            markFailedBtn.addEventListener('click', handleMarkFailed);
            driverLogoutButton.addEventListener('click', handleLogout);


            async function handleAssignOrder() {
                const inputOrderId = orderIdInput.value.trim().toUpperCase();
                if (!inputOrderId) {
                    updateStatus("يرجى إدخال رقم الطلب.", 'error', assignErrorDiv);
                    return;
                }
                hideStatus(assignErrorDiv);
                assignOrderBtn.disabled = true;
                assignOrderBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جار التحقق...';

                 // Send verification request to backend
                 const result = await sendData('verify_order', { orderId: inputOrderId });

                if (result.success) {
                    currentOrderId = inputOrderId;
                    currentOrderIdSpan.textContent = currentOrderId;
                    hideElement(assignmentPromptDiv);
                    isOutForDelivery = false; // Reset delivery state for new order
                    isSharing = false; // Reset sharing state
                    updateUIState();
                     updateStatus(`تم تعيين الطلب ${currentOrderId}. يمكنك الآن بدء التوصيل.`, 'success');
                } else {
                    updateStatus(result.message || 'فشل التحقق من الطلب.', 'error', assignErrorDiv);
                }
                assignOrderBtn.disabled = false;
                assignOrderBtn.innerHTML = '<i class="fas fa-check"></i> تأكيد رقم الطلب';
            }

            async function handleStartDelivery() {
                 if (!currentOrderId) return;
                 hideStatus();
                 isOutForDelivery = true; // Mark as started
                 // Send status update FIRST
                 const result = await sendData('update_status', {
                     status: 'out_for_delivery',
                     message: 'السائق بدأ التوصيل وفي طريقه!'
                 });

                 if (result.success) {
                     updateStatus('تم بدء التوصيل. جاري تفعيل مشاركة الموقع...', 'success');
                     startLocationWatch(); // Now start geolocation and interval sending
                     updateUIState(); // Update buttons immediately
                 } else {
                      isOutForDelivery = false; // Revert state if failed
                      updateStatus(`فشل تحديث حالة البدء: ${result.message}`, 'error');
                 }
            }

             async function handleMarkDelivered() {
                 if (!currentOrderId) return;
                 if (confirm("هل تؤكد تسليم الطلب؟ سيتم إيقاف التتبع وإنهاء المهمة.")) {
                     hideStatus();
                     stopLocationWatchAndSend(false); // Stop tracking locally first
                     isOutForDelivery = false; // Mark as finished

                     // Send final status update
                     const result = await sendData('update_status', {
                         status: 'delivered',
                         message: 'تم توصيل الطلب بنجاح!'
                     });

                     if (result.success) {
                         updateStatus('تم تسجيل التسليم بنجاح!', 'success');
                         resetToAssignmentState(); // Go back to order entry
                     } else {
                          // What to do if final status update fails? Allow retry?
                          isOutForDelivery = true; // Revert state, maybe?
                          updateStatus(`فشل تسجيل التسليم: ${result.message}. حاول مرة أخرى.`, 'error');
                          updateUIState(); // Reflect reverted state
                     }
                 }
            }

            async function handleMarkFailed() {
                if (!currentOrderId) return;
                const reason = prompt("سبب فشل التوصيل (اختياري):", "");
                if (reason === null) return; // User cancelled prompt

                if (confirm("هل تؤكد فشل تسليم الطلب؟ سيتم إيقاف التتبع.")) {
                    hideStatus();
                    stopLocationWatchAndSend(false); // Stop tracking locally
                    isOutForDelivery = false;

                    const result = await sendData('update_status', {
                        status: 'failed',
                        message: `فشل توصيل الطلب.${reason ? ` السبب: ${reason}` : ''}`
                    });

                    if (result.success) {
                        updateStatus('تم تسجيل فشل التوصيل.', 'warning');
                         resetToAssignmentState();
                    } else {
                         isOutForDelivery = true; // Revert state
                         updateStatus(`فشل تسجيل الفشل: ${result.message}. حاول مرة أخرى.`, 'error');
                         updateUIState();
                    }
                }
            }

            function resetToAssignmentState() {
                 currentOrderId = null;
                 isOutForDelivery = false;
                 isSharing = false;
                 lastSentLocation = null;
                 orderIdInput.value = '';
                 if (currentOrderIdSpan) currentOrderIdSpan.textContent = '...';
                 stopLocationWatchAndSend(false); // Ensure everything is stopped
                 updateUIState(); // Should show assignment prompt
            }

            // --- Login Simulation / Initialization ---
             function simulateLogin() {
                 // Replace with actual login check result
                 driverInfo = { id: 'DRV007', name: 'علي السائق' };
                 localStorage.setItem('driverInfo', JSON.stringify(driverInfo)); // Simulate session/token
                 initialize();
             }

             function handleLogout() {
                  if (isSharing) {
                     stopLocationWatchAndSend(true); // Stop sharing if active
                  }
                 localStorage.removeItem('driverInfo');
                 driverInfo = null;
                 currentOrderId = null;
                 isOutForDelivery = false;
                 isSharing = false;
                 updateStatus("تم تسجيل الخروج.", 'info');
                 updateUIState();
             }


            function initialize() {
                 const storedDriverInfo = localStorage.getItem('driverInfo');
                 if (storedDriverInfo) {
                     try {
                         driverInfo = JSON.parse(storedDriverInfo);
                         console.log("Driver logged in:", driverInfo);
                     } catch (e) {
                         console.error("Failed to parse driver info", e);
                         localStorage.removeItem('driverInfo'); // Clear invalid data
                     }
                 } else {
                     driverInfo = null;
                 }
                 updateUIState(); // Show login or assignment prompt
                  if(driverInfo){
                     hideStatus(); // Hide initial status messages if logged in
                  } else {
                      updateStatus("يرجى تسجيل الدخول.", "info")
                  }
            }

            initialize();

        }); // End DOMContentLoaded
    </script>

</body>
</html>