<?php
/**
 * front-end/paypal_return.php  (ملف جديد)
 * PayPal بيرجّع العميل هنا بعد ما يوافق (أو يلغي). هنا بنأكد الخصم (capture) ونسجّل النتيجة.
 * بيشتغل بس لما PAYMENTS_ENABLED=true و PAYMENT_MODE=live وبيانات PayPal sandbox متظبطة.
 */
require_once '../includes/db.php';
require_once '../includes/payment.php';

$paymentId = (int)($_GET['payment_id'] ?? 0);
$sig       = $_GET['sig'] ?? '';
if (!hash_equals(hash_hmac('sha256', (string)$paymentId, PAYMENT_SECRET), $sig)) {
    http_response_code(403); exit('Invalid link');
}

$stmt = $conn->prepare("SELECT ProviderRef, PaymentStatus FROM Payments WHERE PaymentID = ? AND PaymentMethod = 'PayPal'");
$stmt->execute([$paymentId]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$p) exit('Payment not found');

try {
    if (isset($_GET['cancel'])) {
        applyPaymentResult($conn, $paymentId, false, $p['ProviderRef'], 'CANCEL', 'Cancelled by buyer');
        $result = 'failed';
    } else {
        $ok = $p['PaymentStatus'] === 'Pending' ? capturePayPalOrder($p['ProviderRef']) : ($p['PaymentStatus'] === 'Paid');
        applyPaymentResult($conn, $paymentId, $ok, $p['ProviderRef'], $ok ? '00' : 'ERR', $ok ? 'Captured' : 'Capture failed');
        $result = $ok ? 'paid' : 'failed';
    }
} catch (Exception $e) {
    $result = 'failed';
}
header('Location: index.php?payment=' . $result);
