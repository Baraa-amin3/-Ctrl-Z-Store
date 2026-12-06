<?php
/**
 * front-end/payment_sandbox.php  (ملف جديد - للتجربة والدراسة فقط)
 * صفحة "خارجية وهمية" بتحاكي صفحة InstaPay / Apple Pay / PayPal / بنك الفيزا.
 * فيها الفاتورة جاهزة للدفع + Approve / Decline.
 * لا تدخل أي بيانات كارت حقيقية هنا. امسحها لما تشتغل PAYMENT_MODE=live.
 */
session_start();
require_once '../includes/db.php';
require_once '../includes/payment.php';

if (PAYMENT_MODE !== 'sandbox') { http_response_code(404); exit; }

$paymentId = (int)($_GET['payment_id'] ?? 0);
$sig       = $_GET['sig'] ?? '';
if (!hash_equals(hash_hmac('sha256', (string)$paymentId, PAYMENT_SECRET), $sig)) {
    http_response_code(403); exit('Invalid link');
}

$stmt = $conn->prepare("SELECT PaymentID, OrderID, Amount, PaymentMethod, PaymentStatus FROM Payments WHERE PaymentID = ?");
$stmt->execute([$paymentId]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$p) exit('Payment not found');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ok = ($_POST['action'] ?? '') === 'approve';
    applyPaymentResult($conn, $paymentId, $ok, 'SBX' . $paymentId, $ok ? '00' : '05', $ok ? 'Approved' : 'Declined');
    header('Location: index.php?payment=' . ($ok ? 'paid' : 'failed'));
    exit;
}

// فاتورة الطلب
$stmt = $conn->prepare("SELECT pr.ProductName, oi.Quantity, oi.UnitPrice
                        FROM OrderItems oi JOIN Products pr ON pr.ProductID = oi.ProductID WHERE oi.OrderID = ?");
$stmt->execute([$p['OrderID']]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// شكل الصفحة حسب الوسيلة (زي ما المتاجر الكبيرة بتعمل)
$titles = [
    'InstaPay' => ['InstaPay', 'Scan the QR code in your bank app, or send the amount to the store address below using the order reference. The order is confirmed automatically once the bank confirms.'],
    'ApplePay' => ['Apple Pay', 'Confirm with Face ID / Touch ID on your Apple device. (Apple Pay only appears in Safari / on Apple devices.)'],
    'PayPal'   => ['PayPal', 'You would log in to your PayPal account here and approve the payment.'],
    'Card'     => ['Visa Bank Gateway', 'This is the bank\'s own secure page where the card details are entered. Ctrl Z Store never sees them. (Simulated: no card data is requested here.)'],
];
[$title, $help] = $titles[$p['PaymentMethod']] ?? ['Payment', ''];
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo htmlspecialchars($title); ?> (Sandbox)</title>
<style>
 body{font-family:Arial,sans-serif;background:#f2f3f5;margin:0;padding:30px}
 .box{max-width:460px;margin:auto;background:#fff;border-radius:14px;padding:28px;box-shadow:0 6px 20px rgba(0,0,0,.08)}
 h2{margin-top:0} .tag{display:inline-block;background:#fff3cd;color:#664d03;font-size:12px;padding:3px 8px;border-radius:6px}
 table{width:100%;border-collapse:collapse;margin:14px 0} td{padding:6px 0;border-bottom:1px solid #eee;font-size:14px}
 .total{font-size:26px;font-weight:bold;text-align:right}
 .qr{width:140px;height:140px;border:2px dashed #999;display:flex;align-items:center;justify-content:center;margin:12px auto;color:#666;font-size:12px;text-align:center}
 button{padding:12px 22px;border:none;border-radius:8px;font-weight:bold;cursor:pointer;font-size:15px}
</style></head>
<body><div class="box">
  <span class="tag">Sandbox - simulated external page</span>
  <h2><?php echo htmlspecialchars($title); ?></h2>
  <p style="color:#444;font-size:14px"><?php echo htmlspecialchars($help); ?></p>

  <?php if ($p['PaymentMethod'] === 'InstaPay'): ?>
    <div class="qr">QR code<br>(placeholder)</div>
    <p style="text-align:center;font-size:14px">Pay to: <strong><?php echo htmlspecialchars(STORE_INSTAPAY_ADDRESS); ?></strong><br>
    Reference: <strong>ORDER-<?php echo (int)$p['OrderID']; ?></strong></p>
  <?php endif; ?>

  <table>
    <?php foreach ($items as $it): ?>
      <tr><td><?php echo htmlspecialchars($it['ProductName']); ?> x <?php echo (int)$it['Quantity']; ?></td>
          <td style="text-align:right"><?php echo number_format($it['UnitPrice'] * $it['Quantity'], 2); ?></td></tr>
    <?php endforeach; ?>
  </table>
  <div class="total"><?php echo number_format($p['Amount'], 2); ?> EGP</div>
  <p style="color:#666;font-size:13px">Order #<?php echo (int)$p['OrderID']; ?></p>

  <?php if ($p['PaymentStatus'] === 'Pending'): ?>
    <form method="POST" style="display:flex;gap:10px;margin-top:10px">
      <button name="action" value="approve" style="background:#00a8ff;flex:1">Approve payment</button>
      <button name="action" value="decline" style="background:#e74c3c;color:#fff;flex:1">Decline</button>
    </form>
  <?php else: ?><p>This payment is already <strong><?php echo htmlspecialchars($p['PaymentStatus']); ?></strong>.</p><?php endif; ?>
</div></body></html>
