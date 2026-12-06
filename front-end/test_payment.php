<?php
/**
 * front-end/test_payment.php   ← ملف الاختبار (احذفه وقت ما تحب)
 *
 * بيعمل "أوردر حقيقي" من سلة المستخدم وبنفس الكود بتاع الشراء الحقيقي (placeOrderFromCart)
 * بس جوه Transaction بيتعمله Rollback في الآخر، يعني:
 *   - ما بيتسجلش أوردر، ولا بيتخصم مخزون، ولا السلة بتتفضّى.
 *   - بيرجّع تقرير: كل خطوة نجحت ولا فشلت، وايه اللي اتسجل في الداتا بيز.
 * بيشغّل الدفع (payments ON) حتى لو PAYMENTS_ENABLED=false عشان تشوف نتيجة الدفع الحقيقية.
 *
 * للحذف: امسح الملف ده + البلوك اللي بين TEST-PAYMENT-START و TEST-PAYMENT-END في cart.php (مكانين).
 */
session_start();
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

require_once '../includes/db.php';
require_once '../includes/payment.php';
require_once '../includes/order_service.php';

if (!defined('TEST_PAYMENT_ENABLED') || !TEST_PAYMENT_ENABLED) {
    echo json_encode(['status' => 'error', 'message' => 'Payment test is disabled.']);
    exit;
}
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Please login first.']);
    exit;
}

$data   = json_decode(file_get_contents("php://input"), true) ?: [];
$method = $data['payment_type'] ?? '';
$userId = (int)$_SESSION['user_id'];

$steps = [];
$check = function (string $name, bool $ok, string $detail = '') use (&$steps) {
    $steps[] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
};

$GLOBALS['PAYMENTS_FORCE_ENABLED'] = true;   // شغّل الدفع للاختبار بس
$orderId = 0;

try {
    // ---------- قبل ----------
    $stmt = $conn->prepare("SELECT c.ProductID, c.Quantity, p.Price, p.StockQuantity
                            FROM Cart c JOIN Products p ON p.ProductID = c.ProductID WHERE c.UserID = ?");
    $stmt->execute([$userId]);
    $cart = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $expectedTotal = 0.0;
    foreach ($cart as $c) $expectedTotal += (float)$c['Price'] * (int)$c['Quantity'];
    $check('Cart has items', count($cart) > 0, count($cart) . ' line(s), expected total ' . number_format($expectedTotal, 2) . ' EGP');
    $check('Payment method selected', in_array($method, allowedPaymentMethods(), true), $method ?: 'none');
    $check('Config', true, 'Payments ' . (PAYMENTS_ENABLED ? 'ENABLED' : 'DISABLED') . ' in config (test forces ON), mode = ' . PAYMENT_MODE);

    if (!$cart || !in_array($method, allowedPaymentMethods(), true)) {
        throw new Exception('Cannot continue: fix the failed checks above.');
    }

    // ---------- تنفيذ الشراء (جوه Transaction هيتعمله Rollback) ----------
    $conn->beginTransaction();
    $res = placeOrderFromCart($conn, $userId, $method);
    $orderId = $res['order_id'];
    $pay     = $res['payment'];
    $check('Order created', $orderId > 0, "Order #$orderId, total " . number_format($res['total'], 2) . ' EGP (calculated on the server)');
    $check('Total is correct', abs($res['total'] - $expectedTotal) < 0.01, 'order total = cart total');

    // Orders
    $o = $conn->prepare("SELECT TotalAmount, payment_type, OrderStatus FROM Orders WHERE OrderID = ?");
    $o->execute([$orderId]); $o = $o->fetch(PDO::FETCH_ASSOC);
    $check('Orders row saved', (bool)$o, $o ? "status = {$o['OrderStatus']}, payment_type = {$o['payment_type']}" : 'missing');

    // OrderItems
    $oi = $conn->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(UnitPrice * Quantity), 0) AS s FROM OrderItems WHERE OrderID = ?");
    $oi->execute([$orderId]); $oi = $oi->fetch(PDO::FETCH_ASSOC);
    $check('OrderItems saved', (int)$oi['n'] === count($cart) && abs((float)$oi['s'] - $expectedTotal) < 0.01, "{$oi['n']} item(s), sum " . number_format((float)$oi['s'], 2));

    // Stock
    $stockOk = true;
    foreach ($cart as $c) {
        $s = $conn->prepare("SELECT StockQuantity FROM Products WHERE ProductID = ?");
        $s->execute([$c['ProductID']]);
        if ((int)$s->fetchColumn() !== (int)$c['StockQuantity'] - (int)$c['Quantity']) $stockOk = false;
    }
    $check('Stock deducted', $stockOk, 'each product stock = old stock - quantity');

    // Payments
    $p = $conn->prepare("SELECT Amount, PaymentMethod, PaymentStatus, CheckoutURL FROM Payments WHERE OrderID = ?");
    $p->execute([$orderId]); $p = $p->fetch(PDO::FETCH_ASSOC);
    $check('Payments row saved', (bool)$p, $p ? "method = {$p['PaymentMethod']}, status = {$p['PaymentStatus']}" : 'missing');
    $check('Payment amount matches order', $p && abs((float)$p['Amount'] - $res['total']) < 0.01, $p ? number_format((float)$p['Amount'], 2) . ' EGP' : '');
    $check('Payment method saved correctly', $p && $p['PaymentMethod'] === $method, $p['PaymentMethod'] ?? '');

    // التحويل للصفحة الخارجية
    if ($method === 'Cash') {
        $check('Cash: no redirect needed', empty($pay['redirect_url']), 'pay on delivery, status Pending');
    } else {
        $check('Redirect to external payment page', !empty($pay['redirect_url']), $pay['redirect_url'] ?? 'no redirect_url returned');
    }

    // السلة اتفضّت
    $cc = $conn->prepare("SELECT COUNT(*) FROM Cart WHERE UserID = ?");
    $cc->execute([$userId]);
    $check('Cart cleared after purchase', (int)$cc->fetchColumn() === 0);

    // هل هيظهر في تقارير الأدمن؟
    $counts = ($p && ($p['PaymentStatus'] === 'Paid' || $p['PaymentStatus'] === 'NotRequired' || ($p['PaymentMethod'] === 'Cash' && $p['PaymentStatus'] === 'Pending')));
    $check('Counted in admin revenue', true, $counts ? 'yes, appears in admin reports' : 'not yet: online payment stays Pending until the bank confirms (then it appears)');

} catch (Throwable $e) {
    $check('Error', false, $e->getMessage());
}

// ---------- Rollback: مفيش حاجة بتتسجل ----------
if ($conn->inTransaction()) {
    $conn->rollBack();
}
$left = 0;
if ($orderId) {
    $q = $conn->prepare("SELECT COUNT(*) FROM Orders WHERE OrderID = ?");
    $q->execute([$orderId]);
    $left = (int)$q->fetchColumn();
}
$check('Rolled back (nothing saved)', $left === 0, 'test order removed, stock and cart restored');

$failed = count(array_filter($steps, fn($s) => !$s['ok']));
echo json_encode([
    'status'  => $failed === 0 ? 'success' : 'failed',
    'failed'  => $failed,
    'steps'   => $steps,
    'message' => $failed === 0 ? 'All checks passed.' : "$failed check(s) failed.",
]);
