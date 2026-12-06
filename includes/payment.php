<?php
/**
 * includes/payment.php  (ملف جديد - مفيش ملف قديم اتعدل)
 *
 * الأمان: الموقع ما بيستقبلش ولا بيخزن بيانات كروت أبداً.
 * أي دفع إلكتروني = تحويل العميل لصفحة خارجية مسؤولة عن الفلوس، وبعدها نتيجة الدفع ترجع للسيرفر.
 *
 * الدوال:
 *   processPayment()         الدالة الرئيسية، بتتنادى من process_order.php
 *   createExternalCheckout() بتختار صفحة الدفع الخارجية حسب الوسيلة
 *   createSandboxCheckout()  صفحة خارجية وهمية للتجربة
 *   createPayPalCheckout()   PayPal حقيقي (sandbox/live)
 *   capturePayPalOrder()     تأكيد خصم PayPal بعد رجوع العميل
 *   applyPaymentResult()     تسجيل النتيجة (Paid / Failed) وتحديث الطلب والمخزون
 */
require_once __DIR__ . '/payment_config.php';

/** هل الدفع شغّال؟ (الاختبار test_payment.php بيعمل override مؤقت) */
function paymentsEnabled(): bool
{
    return !empty($GLOBALS['PAYMENTS_FORCE_ENABLED']) || PAYMENTS_ENABLED;
}

/** الوسائل النهائية المسموحة (اللي بتتخزن في Payments.PaymentMethod) */
function allowedPaymentMethods(): array
{
    return ['Cash', 'InstaPay', 'ApplePay', 'PayPal', 'Card'];
}

/** اسم الجهة (من جدول Banks) لكل وسيلة */
function providerNameFor(string $method): string
{
    return [
        'InstaPay' => 'InstaPay',
        'ApplePay' => 'Apple Pay',
        'PayPal'   => 'PayPal',
        'Card'     => 'Visa Bank Gateway',
    ][$method] ?? '';
}

/**
 * الدالة الرئيسية للدفع.
 *
 * @param PDO    $conn     اتصال الداتا بيز
 * @param int    $orderId  رقم الطلب من جدول Orders
 * @param string $method   Cash | InstaPay | ApplePay | PayPal | Card
 * @param float  $amount   إجمالي الطلب
 * @return array ['status'=>'success','payment_id'=>int,'message'=>string,'redirect_url'=>?string]
 * @throws Exception عشان process_order تعمل Rollback
 */
function processPayment(PDO $conn, int $orderId, string $method, float $amount): array
{
    if (!in_array($method, allowedPaymentMethods(), true)) {
        throw new Exception("Please choose a valid payment method.");
    }
    if ($amount <= 0) {
        throw new Exception("Invalid payment amount.");
    }

    // ---------- الدفع معطّل: نفّذ الشراء بدون دفع ----------
    if (!paymentsEnabled()) {
        $conn->prepare("INSERT INTO Payments (OrderID, PaymentMethod, Amount, PaymentStatus) VALUES (?, ?, ?, 'NotRequired')")
             ->execute([$orderId, $method, $amount]);
        $paymentId = (int)$conn->lastInsertId();
        $conn->prepare("UPDATE Orders SET OrderStatus = 'Confirmed' WHERE OrderID = ?")->execute([$orderId]);
        return ['status' => 'success', 'payment_id' => $paymentId, 'message' => 'Order placed (payments are disabled).', 'redirect_url' => null];
    }

    // ---------- كاش عند الاستلام ----------
    if ($method === 'Cash') {
        $conn->prepare("INSERT INTO Payments (OrderID, PaymentMethod, Amount, PaymentStatus) VALUES (?, 'Cash', ?, 'Pending')")
             ->execute([$orderId, $amount]);
        return ['status' => 'success', 'payment_id' => (int)$conn->lastInsertId(), 'message' => 'Pay cash on delivery.', 'redirect_url' => null];
    }

    // ---------- دفع إلكتروني: تحويل لصفحة خارجية ----------
    $stmt = $conn->prepare("SELECT BankID FROM Banks WHERE BankName = ? AND IsActive = 1");
    $stmt->execute([providerNameFor($method)]);
    $bankId = $stmt->fetchColumn();
    if (!$bankId) throw new Exception("$method is not available right now.");

    $conn->prepare("INSERT INTO Payments (OrderID, BankID, PaymentMethod, Amount, PaymentStatus) VALUES (?, ?, ?, ?, 'Pending')")
         ->execute([$orderId, $bankId, $method, $amount]);
    $paymentId = (int)$conn->lastInsertId();

    $checkout = createExternalCheckout($method, $orderId, $paymentId, $amount);

    $conn->prepare("UPDATE Payments SET ProviderRef = ?, CheckoutURL = ? WHERE PaymentID = ?")
         ->execute([$checkout['provider_ref'], $checkout['url'], $paymentId]);

    return ['status' => 'success', 'payment_id' => $paymentId, 'message' => 'Redirecting to payment page...', 'redirect_url' => $checkout['url']];
}

/** اختيار صفحة الدفع الخارجية حسب الوسيلة والوضع */
function createExternalCheckout(string $method, int $orderId, int $paymentId, float $amount): array
{
    if (PAYMENT_MODE !== 'live') {
        return createSandboxCheckout($paymentId);
    }
    switch ($method) {
        case 'PayPal':
            return createPayPalCheckout($orderId, $paymentId, $amount);
        case 'InstaPay':
        case 'ApplePay':
        case 'Card':
            // الوضع الحقيقي لدول بيحتاج مزوّد (Paymob / Kashier / Stripe / بنك...) وحساب Merchant.
            // اكتب هنا طلب إنشاء الدفع عنده وارجع ['provider_ref'=>..., 'url'=>رابط صفحته].
            throw new Exception("$method live provider is not configured yet.");
    }
    throw new Exception("Unsupported method.");
}

/** صفحة خارجية وهمية محلية (payment_sandbox.php) بتحاكي صفحة InstaPay / Apple Pay / PayPal / البنك */
function createSandboxCheckout(int $paymentId): array
{
    $sig = hash_hmac('sha256', (string)$paymentId, PAYMENT_SECRET);
    return [
        'provider_ref' => 'SBX' . $paymentId,
        'url'          => SITE_BASE_URL . '/payment_sandbox.php?payment_id=' . $paymentId . '&sig=' . $sig
    ];
}

/** طلب HTTP بسيط لـ PayPal */
function paypalHttp(string $method, string $path, ?string $body, array $headers, ?string $userpwd = null): array
{
    $ch = curl_init(PAYPAL_BASE . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 20,
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    if ($userpwd !== null) curl_setopt($ch, CURLOPT_USERPWD, $userpwd);
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($res === false) throw new Exception("Could not reach PayPal.");
    return ['code' => $code, 'json' => json_decode($res, true) ?: []];
}

function paypalAccessToken(): string
{
    if (PAYPAL_CLIENT_ID === '' || PAYPAL_SECRET === '') throw new Exception("PayPal credentials are not set.");
    $r = paypalHttp('POST', '/v1/oauth2/token', 'grant_type=client_credentials',
                    ['Content-Type: application/x-www-form-urlencoded'], PAYPAL_CLIENT_ID . ':' . PAYPAL_SECRET);
    if (empty($r['json']['access_token'])) throw new Exception("PayPal login failed.");
    return $r['json']['access_token'];
}

/** PayPal: إنشاء Order وإرجاع رابط موافقة العميل (غير مجرّب هنا - اختبره بحساب sandbox) */
function createPayPalCheckout(int $orderId, int $paymentId, float $amountEgp): array
{
    $usd = number_format($amountEgp / PAYPAL_EGP_PER_USD, 2, '.', '');
    $sig = hash_hmac('sha256', (string)$paymentId, PAYMENT_SECRET);
    $ret = SITE_BASE_URL . '/paypal_return.php?payment_id=' . $paymentId . '&sig=' . $sig;

    $body = json_encode([
        'intent' => 'CAPTURE',
        'purchase_units' => [[
            'reference_id' => 'ORDER-' . $orderId,
            'amount' => ['currency_code' => 'USD', 'value' => $usd],
        ]],
        'payment_source' => ['paypal' => ['experience_context' => [
            'payment_method_preference' => 'IMMEDIATE_PAYMENT_REQUIRED',
            'user_action' => 'PAY_NOW',
            'return_url'  => $ret,
            'cancel_url'  => $ret . '&cancel=1',
        ]]],
    ]);
    $r = paypalHttp('POST', '/v2/checkout/orders', $body, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . paypalAccessToken(),
    ]);
    if (empty($r['json']['id'])) throw new Exception("PayPal could not create the order.");

    $url = '';
    foreach (($r['json']['links'] ?? []) as $l) {
        if (in_array($l['rel'] ?? '', ['payer-action', 'approve'], true)) { $url = $l['href']; break; }
    }
    if ($url === '') throw new Exception("PayPal did not return an approval link.");
    return ['provider_ref' => $r['json']['id'], 'url' => $url];
}

/** PayPal: بعد رجوع العميل، نأكد الخصم. بترجع true لو COMPLETED */
function capturePayPalOrder(string $paypalOrderId): bool
{
    $r = paypalHttp('POST', '/v2/checkout/orders/' . rawurlencode($paypalOrderId) . '/capture', '{}', [
        'Content-Type: application/json',
        'Authorization: Bearer ' . paypalAccessToken(),
    ]);
    return ($r['json']['status'] ?? '') === 'COMPLETED';
}

/**
 * تسجيل نتيجة الدفع (من الـ sandbox أو paypal_return أو الـ Webhook).
 * آمنة لو اتنادت أكتر من مرة. لو فشل: الطلب يتلغي والمخزون يرجع.
 */
function applyPaymentResult(PDO $conn, int $paymentId, bool $success, string $providerRef = '', string $code = '', string $message = ''): void
{
    $conn->beginTransaction();
    try {
        $stmt = $conn->prepare("SELECT PaymentID, OrderID, BankID, PaymentStatus FROM Payments WHERE PaymentID = ?");
        $stmt->execute([$paymentId]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$p) throw new Exception("Payment not found.");
        if ($p['PaymentStatus'] !== 'Pending') { $conn->commit(); return; }

        $conn->prepare("INSERT INTO Bank_Transactions (PaymentID, BankID, BankReference, ResponseCode, ResponseMessage) VALUES (?, ?, ?, ?, ?)")
             ->execute([$paymentId, $p['BankID'], $providerRef, $code, $message]);

        if ($success) {
            $conn->prepare("UPDATE Payments SET PaymentStatus = 'Paid', PaidAt = GETDATE() WHERE PaymentID = ?")->execute([$paymentId]);
            $conn->prepare("UPDATE Orders SET OrderStatus = 'Paid' WHERE OrderID = ?")->execute([$p['OrderID']]);
        } else {
            $conn->prepare("UPDATE Payments SET PaymentStatus = 'Failed' WHERE PaymentID = ?")->execute([$paymentId]);
            $conn->prepare("UPDATE Orders SET OrderStatus = 'Cancelled' WHERE OrderID = ?")->execute([$p['OrderID']]);
            $conn->prepare("UPDATE pr SET pr.StockQuantity = pr.StockQuantity + oi.Quantity
                            FROM Products pr JOIN OrderItems oi ON oi.ProductID = pr.ProductID
                            WHERE oi.OrderID = ?")->execute([$p['OrderID']]);
        }
        $conn->commit();
    } catch (Exception $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        throw $e;
    }
}
?>
