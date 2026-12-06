<?php
/**
 * includes/payment_config.php  (ملف جديد)
 * كل إعدادات الدفع في مكان واحد.
 */

// ========== مفتاح الدفع الرئيسي ==========
// false = الدفع معطّل: الدالة موجودة بس بتنفّذ الشراء مباشرة بدون أي دفع (وضع الدراسة).
// true  = الدفع شغال حسب الطريقة المختارة.
define('PAYMENTS_ENABLED', filter_var(getenv('PAYMENTS_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN));

// sandbox = صفحة دفع خارجية "وهمية" محلية للتجربة | live = مزوّدين حقيقيين
define('PAYMENT_MODE',   getenv('PAYMENT_MODE')   ?: 'sandbox');

// كلمة سر لتوقيع الروابط والـ Webhook (غيّرها)
define('PAYMENT_SECRET', getenv('PAYMENT_SECRET') ?: 'change-this-secret');

// رابط فولدر front-end: لو مش متحدد بيتحسب تلقائي من الرابط الحالي (بيشتغل حتى لو اسم الفولدر فيه مسافات)
function detectBaseUrl(): string
{
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir   = trim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/.');
    $dir   = $dir === '' ? '' : '/' . implode('/', array_map('rawurlencode', explode('/', $dir)));
    return $proto . '://' . $host . $dir;
}
define('SITE_BASE_URL',  getenv('SITE_BASE_URL')  ?: detectBaseUrl());

// زرار/ملف اختبار الدفع (test_payment.php). خليه false أو امسح الملف لما تخلص.
define('TEST_PAYMENT_ENABLED', true);

// عنوان InstaPay بتاع المتجر (بيظهر في صفحة الفاتورة في الـ sandbox)
define('STORE_INSTAPAY_ADDRESS', getenv('STORE_INSTAPAY_ADDRESS') ?: 'ctrlzstore@instapay');

// ========== PayPal (sandbox مجاني من developer.paypal.com) ==========
define('PAYPAL_CLIENT_ID', getenv('PAYPAL_CLIENT_ID') ?: '');
define('PAYPAL_SECRET',    getenv('PAYPAL_SECRET')    ?: '');
define('PAYPAL_BASE',      getenv('PAYPAL_BASE')      ?: 'https://api-m.sandbox.paypal.com');
// PayPal مش بيقبل الجنيه المصري، فبنحوّل لدولار. حدّث السعر (قيمة تقريبية للمثال فقط).
define('PAYPAL_EGP_PER_USD', (float)(getenv('PAYPAL_EGP_PER_USD') ?: 50));
?>
