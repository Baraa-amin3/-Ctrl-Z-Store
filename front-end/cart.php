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
        <div class="payment-methods">
            <label class="method-card">
                <input type="radio" name="payment" value="Cash" onclick="activateBtn()">
                <div class="method-details">
                    <span class="icon">💵</span>
                    <span>Cash on Delivery</span>
                </div>
            </label>

            <label class="method-card">
                <input type="radio" name="payment" value="Visa" onclick="activateBtn()">
                <div class="method-details">
                    <span class="icon">💳</span>
                    <span>Visa / Mastercard</span>
                </div>
            </label>
        </div>

        <button id="pay-btn" class="pay-button" disabled onclick="handlePayment()">
            Proceed to Payment
        </button>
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

function activateBtn() {
    const payBtn = document.getElementById("pay-btn");
    payBtn.disabled = false;
    payBtn.classList.add("active");
}

// 2. معالجة الدفع (إرسال الطلب)
async function handlePayment() {
    const selectedMethod = document.querySelector('input[name="payment"]:checked')?.value;
    const total = <?php echo $totalAmount; ?>;

    if (!selectedMethod) return;

    const result = await Swal.fire({
        title: 'Confirm Order',
        text: `Total: ${total} EGP. Proceed?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, Place Order'
    });

    if (result.isConfirmed) {
        const response = await fetch('process_order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                payment_type: selectedMethod,
                total: total
            })
        });

        const data = await response.json();
        if (data.status === 'success') {
            Swal.fire('Success!', `Order #${data.order_id} placed.`, 'success')
            .then(() => window.location.replace("index.php"));
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    }
}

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
.pay-button { width: 100%; padding: 15px; border: none; border-radius: 10px; font-size: 18px; font-weight: bold; background: #ccc; color: #fff; cursor: not-allowed; transition: 0.3s; }
.pay-button.active { background: #00a8ff; cursor: pointer; }
header { display: flex; justify-content: space-between; align-items: center; padding: 20px 40px; background: #1f2a36; color: white; }
header a { color: white; text-decoration: none; background: #00a8ff; padding: 8px 15px; border-radius: 5px; }
</style>

</body>
</html>