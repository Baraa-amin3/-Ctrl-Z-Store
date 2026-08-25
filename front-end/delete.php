<?php
session_start();
include '../includes/db.php'; // تأكد من صحة مسار ملف الاتصال

// حماية الملف: لا يمكن لأحد تنفيذ الحذف إلا إذا كان Admin مسجل دخوله
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Admin') {
    die("Unauthorized access!");
}

if (isset($_GET['type']) && isset($_GET['id'])) {
    $type = $_GET['type'];
    $id = intval($_GET['id']); // تحويل القيمة لرقم لزيادة الأمان

    try {
        if ($type === 'user') {
            // كود حذف مستخدم من جدول Users
            $sql = "DELETE FROM Users WHERE UserID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$id]);
            $message = "User deleted successfully!";
        } 
        elseif ($type === 'product') {
            // كود حذف منتج من جدول Products
            $sql = "DELETE FROM Products WHERE ProductID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$id]);
            $message = "Product deleted successfully!";
        }

        // التوجيه مرة أخرى لصفحة الأدمن بعد الحذف مع رسالة نجاح
        echo "<script>alert('$message'); window.location='admin.php';</script>";

    } catch (PDOException $e) {
        // في حال وجود علاقات (Foreign Keys) تمنع الحذف
        echo "<script>
            alert('Error: Cannot delete this item because it is linked to other records (like Orders).');
            window.location='admin.php';
        </script>";
    }
} else {
    header("Location: admin.php");
}
?>