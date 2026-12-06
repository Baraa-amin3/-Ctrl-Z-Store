<?php
session_start();
include '../includes/db.php'; // تأكد من صحة مسار ملف الاتصال
require_once '../includes/delete_helpers.php';   // [NEW] حذف آمن مع الحفاظ على الأوردرات

// حماية الملف: لا يمكن لأحد تنفيذ الحذف إلا إذا كان Admin مسجل دخوله
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Admin') {
    die("Unauthorized access!");
}

if (isset($_GET['type']) && isset($_GET['id'])) {
    $type = $_GET['type'];
    $id = intval($_GET['id']); // تحويل القيمة لرقم لزيادة الأمان
    $message = "Nothing to delete.";

    try {
        if ($type === 'user') {
            // [CHANGED] ما نحذفش الأدمن نفسه، والأوردرات بتفضل محفوظة
            if ($id == $_SESSION['user_id']) {
                $message = "You cannot delete your own account.";
            } else {
                deleteUserKeepOrders($conn, $id);
                $message = "User deleted successfully!";
            }
        } 
        elseif ($type === 'product') {
            // [CHANGED] المنتج بيتمسح والشراء بيفضل متسجل
            deleteProductKeepOrders($conn, $id);
            $message = "Product deleted successfully!";
        }

        // التوجيه مرة أخرى لصفحة الأدمن بعد الحذف مع رسالة نجاح
        echo "<script>alert('$message'); window.location='admin.php';</script>";

    } catch (Throwable $e) {
        echo "<script>
            alert('Error: could not delete this item.');
            window.location='admin.php';
        </script>";
    }
} else {
    header("Location: admin.php");
}
?>
