<?php
/**
 * Project: Ctrl Z Store - Admin Panel
 * File: includes/admin_logic.php
 * منطق صفحة الأدمن (الصلاحيات + العمليات + جلب البيانات). صفحة العرض: front-end/admin.php
 */

// 1. إعدادات الجلسة
session_start();

// 2. الاتصال بقاعدة البيانات
require_once __DIR__ . '/db.php'; 
require_once __DIR__ . '/delete_helpers.php';   // [NEW] حذف آمن مع الحفاظ على الأوردرات

// 3. التحقق من صلاحيات الأدمن
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// ---------------------------------------------------------
// --- 4. معالجة العمليات (Actions Logic) ---
// ---------------------------------------------------------

// أ - تعديل كمية الاستوك (Quick Stock Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $product_id = intval($_POST['p_id']);
    $new_stock = intval($_POST['new_qty']);
    
    try {
        $stmt = $conn->prepare("UPDATE Products SET StockQuantity = ? WHERE ProductID = ?");
        $stmt->execute([$new_stock, $product_id]);
        header("Location: admin.php?msg=stock_updated");
        exit();
    } catch (Exception $e) {
        header("Location: admin.php?msg=error");
        exit();
    }
}

// ب - تحديد/إلغاء "الأكثر مبيعاً" (بتظهر في الهيرو)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_best'])) {
    try {
        $stmt = $conn->prepare("UPDATE Products SET IsBestSeller = CASE WHEN IsBestSeller = 1 THEN 0 ELSE 1 END WHERE ProductID = ?");
        $stmt->execute([intval($_POST['p_id'])]);
        header("Location: admin.php?msg=best_updated");
    } catch (Exception $e) {
        header("Location: admin.php?msg=error&detail=" . urlencode($e->getMessage()));
    }
    exit();
}

// ج - حذف المنتجات أو المستخدمين
if (isset($_GET['delete_type']) && isset($_GET['delete_id'])) {
    $type = $_GET['delete_type'];
    $id = intval($_GET['delete_id']);

    try {
        if ($type === 'product') {
            // [CHANGED] المنتج بيتمسح والشراء بيفضل متسجل (الأوردرات والـ Payments ما بتتأثرش)
            deleteProductKeepOrders($conn, $id);
        } elseif ($type === 'user') {
            if ($id != $_SESSION['user_id']) {
                // [CHANGED] الأكونت بيتمسح والأوردرات بتفضل محفوظة
                deleteUserKeepOrders($conn, $id);
            }
        }
        header("Location: admin.php?msg=deleted");
        exit();
    } catch (Exception $e) {
        if ($conn->inTransaction()) { $conn->rollBack(); }
        header("Location: admin.php?msg=error&detail=" . urlencode($e->getMessage()));
        exit();
    }
}

// ---------------------------------------------------------
// --- 5. جلب البيانات من قاعدة البيانات ---
// ---------------------------------------------------------

try {
    // إحصائيات التقارير المالية (Revenue & Orders)
    $validPay = "(p.PaymentStatus IN ('Paid','NotRequired') OR (p.PaymentMethod = 'Cash' AND p.PaymentStatus = 'Pending'))";
    $statsStmt = $conn->query("SELECT COUNT(*) as total_orders, ISNULL(SUM(p.Amount), 0) as revenue FROM Payments p WHERE $validPay");
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

    // إحصائيات إضافية للـ Dashboard
    $prodCount = $conn->query("SELECT COUNT(*) FROM Products")->fetchColumn();
    $userCount = $conn->query("SELECT COUNT(*) FROM Users WHERE Role = 'Customer'")->fetchColumn();

    // الفئات (لقايمة الاختيار في فورم إضافة منتج)
    $dbCategories = $conn->query("SELECT CategoryID, CategoryName FROM Categories ORDER BY CategoryName")->fetchAll(PDO::FETCH_ASSOC);

    // قائمة المنتجات
    $productsStmt = $conn->query("SELECT p.*, c.CategoryName FROM Products p LEFT JOIN Categories c ON p.CategoryID = c.CategoryID ORDER BY p.ProductID DESC");
    $dbProducts = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

    // قائمة المستخدمين
    $usersStmt = $conn->query("SELECT * FROM Users ORDER BY Role ASC");
    $dbUsers = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

    // سجل الطلبات الأخيرة (أحدث 10 طلبات)
    $ordersStmt = $conn->query("SELECT TOP 10 p.OrderID, p.Amount AS TotalAmount, p.PaymentStatus AS OrderStatus, p.PaymentMethod, p.CreatedAt AS OrderDate,
                                   ISNULL(u.FullName, N'Deleted user') AS FullName
                            FROM Payments p
                            JOIN Orders o ON o.OrderID = p.OrderID
                            LEFT JOIN Users u ON u.UserID = o.UserID
                            WHERE $validPay
                            ORDER BY p.CreatedAt DESC");

    $dbOrders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("خطأ في قاعدة البيانات: " . $e->getMessage());
}
