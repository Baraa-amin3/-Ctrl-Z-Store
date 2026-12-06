<?php
session_start();
ini_set('display_errors', '0');                       // عشان أي Warning ما يبوّظش رد الـ JSON
header('Content-Type: application/json; charset=utf-8');

require_once '../includes/db.php';
require_once '../includes/payment.php';
require_once '../includes/order_service.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Session expired, please login again.']);
    exit;
}

$data   = json_decode(file_get_contents("php://input"), true) ?: [];
$userId = (int)$_SESSION['user_id'];
$method = $data['payment_type'] ?? '';   // Cash | InstaPay | ApplePay | PayPal | Card

try {
    // Transaction: لو أي خطوة فشلت كل حاجة بترجع زي ما كانت
    $conn->beginTransaction();

    // بتحسب الإجمالي من الداتا بيز، وتسجل الأوردر + الأصناف + المخزون + Payments، وتفضّي السلة
    $result = placeOrderFromCart($conn, $userId, $method);

    $conn->commit();

    echo json_encode([
        'status'         => 'success',
        'order_id'       => $result['order_id'],
        'total'          => $result['total'],
        'message'        => $result['payment']['message'],
        'redirect_url'   => $result['payment']['redirect_url'],   // null لو مفيش تحويل
    ]);

} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
