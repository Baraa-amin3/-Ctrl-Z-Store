<?php
session_start();
include '../includes/db.php';

// التحقق من صلاحية الأدمن
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Admin') {
    die("Unauthorized access!");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['p_name'];
    $price = $_POST['p_price'];
    $stock = $_POST['p_stock'];
    $catID = $_POST['p_cat'];
    
    // 1. معالجة رفع الصورة
    $uploadDir = "uploads/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true); // إنشاء المجلد لو مش موجود

    $imageName = time() . "_" . basename($_FILES["p_image"]["name"]);
    $targetPath = $uploadDir . $imageName;

    if (move_uploaded_file($_FILES["p_image"]["tmp_name"], $targetPath)) {
        try {
            // 2. إدخال البيانات في SQL Server
            $sql = "INSERT INTO Products (ProductName, Price, StockQuantity, CategoryID, ImageURL) 
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$name, $price, $stock, $catID, $targetPath]);

            echo "<script>alert('Product Added Successfully!'); window.location='admin.php';</script>";
        } catch (PDOException $e) {
            echo "Database Error: " . $e->getMessage();
        }
    } else {
        echo "Failed to upload image.";
    }
}
?>