<?php
/**
 * front-end/payment_callback.php  (ملف جديد)
 * ده الـ Webhook: مزوّد الدفع بيبعتله نتيجة الدفع بعد ما العميل يدفع في InstaPay.
 * لازم تسجّل رابطه في لوحة المزوّد: SITE_BASE_URL/payment_callback.php
 *
 * التحقق: التوقيع (HMAC-SHA256) بيتحسب على الـ body الخام بـ PAYMENT_SECRET.
 * ⚠ كل مزوّد له طريقة توقيع مختلفة؛ عدّل سطر التحقق حسب docs المزوّد بتاعك.
 */
require_once '../includes/db.php';
require_once '../includes/payment.php';

$raw  = file_get_contents('php://input');
$sig  = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
$calc = hash_hmac('sha256', $raw, PAYMENT_SECRET);

if (!hash_equals($calc, $sig)) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid signature']);
    exit;
}

$data = json_decode($raw, true);
$paymentId = (int)($data['payment_id'] ?? 0);
$success   = ($data['status'] ?? '') === 'SUCCESS';

try {
    applyPaymentResult($conn, $paymentId, $success, (string)($data['reference'] ?? ''), (string)($data['code'] ?? ''), (string)($data['message'] ?? ''));
    echo json_encode(['status' => 'ok']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error']);
}
