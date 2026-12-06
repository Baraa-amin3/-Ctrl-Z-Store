<?php
session_start();
require_once '../includes/db.php';

// 1. حماية الصفحة: لو مش مسجل دخول يروح للـ login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

// 2. جلب المنتجات من الداتا بيز (جدول Cart)
try {
    $sql = "SELECT c.CartID, p.ProductID, p.ProductName, p.Price, c.Quantity, (p.Price * c.Quantity) as SubTotal 
            FROM Cart c 
            JOIN Products p ON c.ProductID = p.ProductID 
            WHERE c.UserID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$userId]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // حساب المجموع الإجمالي
    $totalAmount = 0;
    foreach ($cartItems as $item) {
        $totalAmount += $item['SubTotal'];
    }
} catch (PDOException $e) {
    die("Error fetching cart: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart - Ctrl Z Store</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
  <div class="logo">Ctrl Z Store</div>
  <a href="index.php">⬅ Back to Store</a>
</header>

<section class="cart-page">
    <h1>Your Cart</h1>
    
    <div id="cart-items">
        <?php if (empty($cartItems)): ?>
            <p style='text-align:center; color:#888;'>Your cart is empty</p>
        <?php else: ?>
            <?php foreach ($cartItems as $item): ?>
                <div class="cart-item" id="cart-row-<?php echo $item['CartID']; ?>">
                    <div class="item-info">
                        <p><strong><?php echo htmlspecialchars($item['ProductName']); ?></strong></p>
                        <p><?php echo number_format($item['Price'], 2); ?> EGP x <?php echo $item['Quantity']; ?></p>
                    </div>

<button onclick="removeItemFromDB(<?php echo $item['CartID']; ?>, 'minus')" 
            style="background: #f39c12; color: white; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer;">
        - 1
    </button>
    
    <button onclick="removeItemFromDB(<?php echo $item['CartID']; ?>, 'full_remove')" 
            style="background: #e74c3c; color: white; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer;">
        Remove All
    </button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <h2>Total: <span id="total"><?php echo number_format($totalAmount, 2); ?></span> EGP</h2>

    <div class="checkout-container" <?php echo empty($cartItems) ? 'style="display:none;"' : ''; ?>>
        <h3>Select Payment Method</h3>
        <!-- المستوى الأول: Cash أو Visa / Online -->
        <div class="payment-methods">
            <label class="method-card">
                <input type="radio" name="payment" value="Cash" onclick="selectMainMethod('Cash')">
                <div class="method-details">
                    <span class="icon">💵</span>
                    <span>Cash on Delivery</span>
                    <small>Pay when the order arrives</small>
                </div>
            </label>

            <label class="method-card">
                <input type="radio" name="payment" value="Visa" onclick="selectMainMethod('Visa')">
                <div class="method-details">
                    <span class="icon">💳</span>
                    <span>Visa / Online</span>
                    <small>Choose how to pay online</small>
                </div>
            </label>
        </div>

        <!-- المستوى الثاني: بيظهر لما تختار Visa / Online -->
        <div id="visa-options" style="display:none">
            <h4 class="sub-title">Choose how to pay</h4>
            <div class="payment-methods sub-methods">
                <label class="method-card">
                    <input type="radio" name="visa_sub" value="InstaPay" onclick="selectSubMethod('InstaPay')">
                    <div class="method-details"><span>InstaPay</span><small>Invoice with QR or payment request</small></div>
                </label>
                <label class="method-card">
                    <input type="radio" name="visa_sub" value="ApplePay" onclick="selectSubMethod('ApplePay')">
                    <div class="method-details"><span>Apple Pay</span><small>Apple devices only</small></div>
                </label>
                <label class="method-card">
                    <input type="radio" name="visa_sub" value="PayPal" onclick="selectSubMethod('PayPal')">
                    <div class="method-details"><span>PayPal</span><small>Redirect to PayPal</small></div>
                </label>
                <label class="method-card">
                    <input type="radio" name="visa_sub" value="Card" onclick="selectSubMethod('Card')">
                    <div class="method-details"><span>Add Visa bank card</span><small>Enter the card on the bank page</small></div>
                </label>
            </div>
        </div>

        <!-- شرح اللي هيحصل بعد الاختيار -->
        <div id="pay-info" class="pay-info" style="display:none">
            <strong>What happens next</strong>
            <span id="pay-info-text"></span>
        </div>
        <p class="pay-note">Ctrl Z Store never sees or stores your card or account details.</p>

        <button id="pay-btn" class="pay-button" disabled onclick="handlePayment()">
            <span id="pay-btn-label">Choose a payment method</span>
        </button>

        <!-- TEST-PAYMENT-START (لحذف زرار الاختبار: امسح من هنا لـ TEST-PAYMENT-END، ومعاه البلوك التاني في الـ script، وملف test_payment.php) -->
        <!-- <button type="button" id="test-pay-btn" onclick="runPaymentTest()"
                style="width:100%; margin-top:10px; padding:12px; border:2px dashed #999; border-radius:10px; background:transparent; color:#555; font-size:15px; cursor:pointer;">
            🧪 Run Payment Test (no order is saved)
        </button> -->
        <!-- TEST-PAYMENT-END -->
    </div>
</section>

<script>
// تحديث عداد الكارت في الهيدر (لو موجود)
function updateHeaderCart() {
    fetch('get_cart_count.php')
    .then(res => res.json())
    .then(data => {
        const cartSpan = document.getElementById('cart-count');
        if (cartSpan) cartSpan.innerText = data.count;
    });
}

// 1. حذف منتج من الداتا بيز
async function removeItemFromDB(cartId, actionType = 'minus') {
    const response = await fetch('remove_item.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            cart_id: cartId,
            action: actionType 
        })
    });
    
    const data = await response.json();
    if (data.status === 'success') {
        location.reload(); 
    } else {
        Swal.fire('Error', 'Operation failed', 'error');
    }
}

let chosenMethod = null;   // Cash | InstaPay | ApplePay | PayPal | Card

const METHOD_TEXT = {
    Cash:     { label: 'Place order',         help: 'Your order is placed now and you pay in cash when it is delivered.' },
    InstaPay: { label: 'Continue to InstaPay', help: 'You see your invoice ready to pay, with a QR code and the store InstaPay address. Pay from your bank app and the order is confirmed.' },
    ApplePay: { label: 'Continue to Apple Pay', help: 'Confirm with Face ID or Touch ID on a supported Apple device. Apple Pay shows up only in Safari or on Apple devices.' },
    PayPal:   { label: 'Continue to PayPal',  help: 'You are sent to PayPal, log in and approve the payment, then come back to the store.' },
    Card:     { label: 'Continue to bank page', help: 'You are redirected to the bank secure page to enter the card. The bank handles the money transfer, not the store.' }
};

function setPayButton(enabled) {
    const payBtn = document.getElementById("pay-btn");
    payBtn.disabled = !enabled;
    payBtn.classList.toggle("active", enabled);
    document.getElementById("pay-btn-label").innerText =
        chosenMethod ? METHOD_TEXT[chosenMethod].label : 'Choose a payment method';
}

function showInfo() {
    const box = document.getElementById('pay-info');
    if (chosenMethod) {
        document.getElementById('pay-info-text').innerText = METHOD_TEXT[chosenMethod].help;
        box.style.display = 'block';
    } else {
        box.style.display = 'none';
    }
}

// المستوى الأول (Cash / Visa)
function selectMainMethod(value) {
    const visaBox = document.getElementById('visa-options');
    if (value === 'Cash') {
        visaBox.style.display = 'none';
        document.querySelectorAll('input[name="visa_sub"]').forEach(r => r.checked = false);
        chosenMethod = 'Cash';
        setPayButton(true);
    } else {                      // Visa / Online: لازم يختار وسيلة فرعية الأول
        visaBox.style.display = 'block';
        chosenMethod = null;
        setPayButton(false);
    }
    showInfo();
}

// المستوى الثاني (InstaPay / ApplePay / PayPal / Card)
function selectSubMethod(value) {
    chosenMethod = value;
    setPayButton(true);
    showInfo();
}

// 2. معالجة الدفع (إرسال الطلب)
async function handlePayment() {
    if (!chosenMethod) return;
    const total = <?php echo $totalAmount; ?>;

    const result = await Swal.fire({
        title: 'Confirm Order',
        text: `Total: ${total} EGP. Proceed?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, Place Order'
    });
    if (!result.isConfirmed) return;

    try {
        // السيرفر بيحسب الإجمالي بنفسه من الداتا بيز، فبنبعت الوسيلة بس
        const response = await fetch('process_order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ payment_type: chosenMethod })
        });
        const raw = await response.text();
        let data;
        try { data = JSON.parse(raw); }
        catch (e) { console.error(raw); Swal.fire('Error', 'Unexpected server response. Check the PHP error log.', 'error'); return; }

        if (data.status === 'success') {
            // دفع إلكتروني: تحويل لصفحة الدفع الخارجية
            if (data.redirect_url) { window.location.href = data.redirect_url; return; }
            Swal.fire('Success!', `Order #${data.order_id} placed. ${data.message || ''}`, 'success')
            .then(() => window.location.replace("index.php"));
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    } catch (err) {
        Swal.fire('Error', 'Could not reach the server.', 'error');
    }
}

// ===== TEST-PAYMENT-START (جزء الـ JS بتاع زرار الاختبار - احذفه مع البلوك اللي فوق) =====
function escHtml(t) { return String(t ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c])); }

async function runPaymentTest() {
    if (!chosenMethod) {
        Swal.fire('Test', 'Choose a payment method first.', 'info');
        return;
    }
    try {
        const response = await fetch('test_payment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ payment_type: chosenMethod })
        });
        const raw = await response.text();
        let data;
        try { data = JSON.parse(raw); }
        catch (e) { console.error(raw); Swal.fire('Test error', 'Unexpected server response. Check the PHP error log.', 'error'); return; }

        if (!data.steps) { Swal.fire('Test', escHtml(data.message), 'error'); return; }
        const rows = data.steps.map(s =>
            `<tr><td style="padding:4px 8px;">${s.ok ? '✅' : '❌'}</td>
                 <td style="padding:4px 8px; text-align:left;"><strong>${escHtml(s.name)}</strong><br><small style="color:#666; word-break:break-all;">${escHtml(s.detail)}</small></td></tr>`
        ).join('');
        Swal.fire({
            title: data.status === 'success' ? 'Payment test passed' : 'Payment test: ' + escHtml(data.message),
            icon: data.status === 'success' ? 'success' : 'error',
            html: `<table style="width:100%; font-size:14px;">${rows}</table>`,
            width: 700
        });
    } catch (err) {
        Swal.fire('Test error', 'Could not reach the server.', 'error');
    }
}
// ===== TEST-PAYMENT-END =====

// منع الـ Back Loop
window.addEventListener("pageshow", function (event) {
    if (event.persisted || (window.performance && window.performance.navigation.type === 2)) {
        location.reload();
    }
});
</script>

<style>
/* نفس الستايل بتاعك مع لمسة بسيطة للهوية */
.cart-page { padding: 40px; max-width: 900px; margin: auto; font-family: sans-serif; }
.cart-item { display: flex; justify-content: space-between; align-items: center; background: white; padding: 18px 20px; margin-bottom: 15px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
.cart-item button { background: #ff3b30; border: none; padding: 8px 16px; color: white; border-radius: 6px; cursor: pointer; }
.cart-page h2 { margin-top: 30px; background: #1f2a36; color: white; padding: 20px; border-radius: 10px; display: flex; justify-content: space-between; }
.checkout-container { margin-top: 40px; background: #fdfdfd; padding: 25px; border-radius: 15px; border: 1px solid #eee; }
.payment-methods { display: flex; gap: 15px; margin: 20px 0; }
.method-card { flex: 1; cursor: pointer; }
.method-card input { display: none; }
.method-details { border: 2px solid #eee; padding: 20px; border-radius: 10px; text-align: center; transition: 0.3s; }
.method-card input:checked + .method-details { border-color: #00a8ff; background: #f0faff; transform: scale(1.02); }
.method-details small { display: block; margin-top: 4px; font-size: 12px; color: #666; font-weight: normal; }
.sub-title { margin: 5px 0 0; }
.sub-methods { flex-wrap: wrap; margin-top: 10px; }
.sub-methods .method-card { flex: 1 1 180px; }
.pay-info { background: #f4f8fb; border-radius: 10px; padding: 14px 16px; margin: 0 0 12px; font-size: 14px; line-height: 1.6; color: #374151; }
.pay-info strong { display: block; margin-bottom: 4px; }
.pay-note { font-size: 13px; color: #666; margin: 0 0 18px; }
.pay-button { width: 100%; padding: 15px; border: none; border-radius: 10px; font-size: 18px; font-weight: bold; background: #ccc; color: #fff; cursor: not-allowed; transition: 0.3s; }
.pay-button.active { background: #00a8ff; cursor: pointer; }
header { display: flex; justify-content: space-between; align-items: center; padding: 20px 40px; background: #1f2a36; color: white; }
header a { color: white; text-decoration: none; background: #00a8ff; padding: 8px 15px; border-radius: 5px; }
</style>

</body>
</html>