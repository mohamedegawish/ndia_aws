<?php
session_start();

// --- PHP FALLBACK LOGIC ---
if (isset($_GET['ajax']) && $_GET['ajax'] === 'chatbot') {
    header('Content-Type: application/json');
    require_once 'conn.php';

    $input = json_decode(file_get_contents('php://input'), true);
    $message = isset($input['message']) ? mb_strtolower(trim($input['message']), 'UTF-8') : '';

    if (empty($message)) {
        echo json_encode(['type' => 'text', 'reply' => 'يرجى كتابة رسالة.']);
        exit;
    }

    $reply = 'عذراً، لم أفهم طلبك. يمكنك السؤال عن "ارخص" المنتجات أو "الشركات".';
    $type = 'text';
    $products = [];

    try {
        if (preg_match('/(ارخص|أرخص|رخيص)/ui', $message)) {
            $sql = "SELECT p.id, p.name, p.price, p.description, 
                    (SELECT image_name FROM product_images WHERE product_id = p.id LIMIT 1) as image, 
                    c.name as company_name 
                    FROM products p JOIN companies c ON p.company_id = c.id 
                    WHERE p.price > 0 ORDER BY p.price ASC LIMIT 3";
            $res = mysqli_query($conn, $sql);
            while ($row = mysqli_fetch_assoc($res)) {
                $products[] = $row;
            }
            if (count($products) > 0) {
                $type = 'products';
                $reply = 'إليك أرخص المنتجات الموجودة:';
            }
        } elseif (preg_match('/(احدث|جديد)/ui', $message)) {
            $sql = "SELECT p.id, p.name, p.price, p.description, 
                    (SELECT image_name FROM product_images WHERE product_id = p.id LIMIT 1) as image, 
                    c.name as company_name 
                    FROM products p JOIN companies c ON p.company_id = c.id 
                    ORDER BY p.id DESC LIMIT 4";
            $res = mysqli_query($conn, $sql);
            while ($row = mysqli_fetch_assoc($res)) {
                $products[] = $row;
            }
            if (count($products) > 0) {
                $type = 'products';
                $reply = 'هذه أحدث الإضافات لمعرضنا:';
            }
        } else {
            // General text search
            $search = '%' . mysqli_real_escape_string($conn, $message) . '%';
            $sql = "SELECT p.id, p.name, p.price, p.description, 
                    (SELECT image_name FROM product_images WHERE product_id = p.id LIMIT 1) as image, 
                    c.name as company_name 
                    FROM products p JOIN companies c ON p.company_id = c.id 
                    WHERE p.name LIKE '$search' OR p.description LIKE '$search' OR c.name LIKE '$search' LIMIT 4";
            $res = mysqli_query($conn, $sql);
            while ($row = mysqli_fetch_assoc($res)) {
                $products[] = $row;
            }
            if (count($products) > 0) {
                $type = 'products';
                $reply = 'وجدت هذه النتائج لك:';
            }
        }

        echo json_encode(['type' => $type, 'reply' => $reply, 'products' => $products]);
    } catch (Exception $e) {
        $db_error = isset($conn) ? mysqli_error($conn) : 'No DB';
        echo json_encode(['type' => 'text', 'reply' => 'حدث خطأ غير متوقع. جرب مرة أخرى.']);
    }

    if (isset($conn))
        mysqli_close($conn);
    exit;
}
// --- END FALLBACK ---

include __DIR__ . '/views/partials/header.php';
?>

<!-- Chatbot Specific Styles -->
<link rel="stylesheet" href="/NDIA/public/css/pages/chat.css">

<!-- Main Chatbot Experience -->
<main class="page-wrapper auth-page-wrapper"
    style="min-height: calc(100vh - var(--header-height)); margin-top: var(--header-height);">
    <div class="chat-container-glass">

        <div class="chat-header">
            <div class="chat-header-info">
                <h2><i class="fas fa-robot text-primary"></i> المساعد الذكي</h2>
                <p>مدعوم بالذكاء الاصطناعي لمساعدتك</p>
            </div>
            <div class="chat-header-actions">
                <button class="button button-sm button-outline button-circular" title="تفريغ المحادثة"
                    onclick="clearChat()">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
        </div>

        <div class="chat-window" id="chat-window">
            <div class="chat-messages" id="chat-messages">
                <!-- Welcome Message -->
                <div class="message bot-message fade-in-up">
                    <div class="message-content text-only">
                        مرحباً! أهلاً بك في مساعد سوق الذكي 🛍️
                        <br>
                        يمكنك البحث عن أي منتج، المصانع الشريكة، أو حتى سؤالي عن "أرخص المنتجات" و"المنتجات الجديدة".
                        <br>
                        كيف يمكنني مساعدتك اليوم؟
                    </div>
                    <div class="message-time">الآن</div>
                </div>
            </div>

            <div class="chat-input-area">
                <input type="text" id="chat-input" placeholder="اكتب سؤالك هنا... (مثال: اريد احدث منتج)"
                    autocomplete="off">
                <button id="send-button" class="button button-primary">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>

    </div>
</main>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const chatMessages = document.getElementById('chat-messages');
        const chatInput = document.getElementById('chat-input');
        const sendButton = document.getElementById('send-button');
        const API_ENDPOINT = 'http://localhost:3000/api/chat'; // Pointing to our new Express Smart Engine

        // Auto-focus
        chatInput.focus();

        window.clearChat = () => {
            if (confirm('هل أنت متأكد من رغبتك في تفريغ المحادثة؟')) {
                chatMessages.innerHTML = '';
                addMessage('تم تفريغ المحادثة. كيف يمكنني مساعدتك الآن؟', 'bot');
            }
        };

        function getCurrentTime() {
            return new Date().toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' });
        }

        function addMessage(payload, type = 'bot', isLoading = false) {
            if (!chatMessages) return;

            const messageWrapper = document.createElement('div');
            messageWrapper.className = `message ${type}-message fade-in-up`;

            if (isLoading) {
                messageWrapper.id = 'typing-indicator';
                messageWrapper.innerHTML = `
                <div class="typing-dots">
                    <span></span><span></span><span></span>
                </div>
            `;
                chatMessages.appendChild(messageWrapper);
                scrollToBottom();
                return;
            }

            removeTypingIndicator();

            let innerHTML = `<div class="message-content">`;

            // Check dynamic type
            if (typeof payload === 'string' || payload.type === 'text') {
                innerHTML += `${typeof payload === 'string' ? payload : payload.reply}`;
            }
            else if (payload.type === 'products' && payload.products) {
                // Render Rich UI (Text Reply + Horizontal Scrollable Cards)
                innerHTML += `<p style="margin-bottom: 10px;"><b>${payload.reply}</b></p>`;
                innerHTML += `<div class="chat-products-carousel">`;

                payload.products.forEach(p => {
                    const imgPath = p.image ? `/NDIA/company/uploads/products/${p.image}` : `/NDIA/public/images/placeholder.png`;
                    innerHTML += `
                    <div class="chat-product-card">
                        <img src="${imgPath}" alt="${p.name}">
                        <div class="cpc-body">
                            <h4>${p.name}</h4>
                            <span class="cpc-company"><i class="fas fa-factory"></i> ${p.company_name}</span>
                            <div class="cpc-price">${parseFloat(p.price).toFixed(2)} ج.م</div>
                            <a href="/NDIA/product_details.php?id=${p.id}" class="button button-sm button-primary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem; width: 100%; border-radius: 6px;">عرض المنتج</a>
                        </div>
                    </div>
                `;
                });

                innerHTML += `</div>`;
            }

            innerHTML += `</div><div class="message-time">${getCurrentTime()}</div>`;
            messageWrapper.innerHTML = innerHTML;

            chatMessages.appendChild(messageWrapper);
            scrollToBottom();
        }

        function scrollToBottom() {
            if (chatMessages) {
                chatMessages.scrollTo({ top: chatMessages.scrollHeight, behavior: 'smooth' });
            }
        }

        function showTypingIndicator() {
            if (!document.getElementById('typing-indicator')) {
                addMessage('', 'bot', true);
            }
        }

        function removeTypingIndicator() {
            const indicator = document.getElementById('typing-indicator');
            if (indicator) indicator.remove();
        }

        async function sendMessage() {
            if (sendButton.disabled) return;
            const msg = chatInput.value.trim();
            if (!msg) return;

            // UI State: Disable
            addMessage(msg, 'user');
            chatInput.value = '';
            chatInput.disabled = true;
            sendButton.disabled = true;
            sendButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            showTypingIndicator();

            // Local interception for super fast basic responses
            const lowerMsg = msg.toLowerCase();
            const greetings = ['اهلا', 'مرحبا', 'سلام', 'hi', 'hello', 'مرحباً'];
            if (greetings.includes(lowerMsg)) {
                setTimeout(() => {
                    addMessage('أهلاً بك! كيف يمكنني مساعدتك في العثور على أفضل المنتجات؟', 'bot');
                    chatInput.disabled = false;
                    sendButton.disabled = false;
                    sendButton.innerHTML = '<i class="fas fa-paper-plane"></i>';
                    chatInput.focus();
                }, 500);
                return;
            }

            let response;
            let data;

            try {
                try {
                    response = await fetch(API_ENDPOINT, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ message: msg })
                    });
                    if (!response.ok) throw new Error('Express API failed');
                    data = await response.json();
                } catch (expressError) {
                    console.warn('Express API unavailable, switching to PHP fallback...', expressError);
                    // Fallback to PHP Backend
                    const fallbackResponse = await fetch('chatbot.php?ajax=chatbot', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ message: msg })
                    });
                    if (!fallbackResponse.ok) throw new Error('PHP Fallback also failed');
                    data = await fallbackResponse.json();
                }

                // Simulate slight AI parsing delay making it feel real
                setTimeout(() => addMessage(data, 'bot'), 600);

            } catch (error) {
                console.error('API Error:', error);
                setTimeout(() => addMessage('عذراً، الخادم لا يستجيب في الوقت الحالي. تأكد من تشغيل Node Server.', 'bot'), 500);
            } finally {
                setTimeout(() => {
                    chatInput.disabled = false;
                    sendButton.disabled = false;
                    sendButton.innerHTML = '<i class="fas fa-paper-plane"></i>';
                    chatInput.focus();
                }, 700);
            }
        }

        sendButton.addEventListener('click', sendMessage);
        chatInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') sendMessage();
        });

    });
</script>

<?php include __DIR__ . '/views/partials/footer.php'; ?>