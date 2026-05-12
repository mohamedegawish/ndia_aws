<!-- Mini Cart Popup -->
<div class="mini-cart-popup" id="miniCartPopup" role="dialog" aria-modal="true" aria-labelledby="mini-cart-title">
    <div class="mini-cart-header">
       <h4 id="mini-cart-title"><i class="fas fa-shopping-cart"></i> سلة التسوق</h4>
       <button class="mini-cart-close" aria-label="إغلاق السلة المصغرة"><i class="fas fa-times"></i></button>
    </div>
    <div class="mini-cart-items" id="miniCartItems">
        <p class="mini-cart-empty"><i class="fas fa-shopping-basket"></i>سلتك فارغة حالياً.</p>
    </div>
    <div class="mini-cart-footer">
        <div class="mini-cart-subtotal">
            <span>المجموع الفرعي:</span>
            <strong id="miniCartSubtotal">0.00 ج.م</strong>
        </div>
        <div class="mini-cart-actions">
           <a href="cart.php" class="button button-outline">عرض السلة</a>
           <a href="checkout.php" class="button button-primary" id="miniCartCheckoutBtn" disabled>الدفع الآن</a>
        </div>
    </div>
</div>
