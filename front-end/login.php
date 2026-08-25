<?php
// 1. بدء الجلسة في أعلى الملف
session_start();
include '../includes/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    try {
        // 2. جلب بيانات المستخدم من قاعدة البيانات بناءً على الإيميل
        $sql = "SELECT UserID, FullName, PasswordHash, Role FROM Users WHERE Email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // 3. التحقق من صحة كلمة المرور (تأكد أنها تطابق ما في قاعدة البيانات)
    if ($user && password_verify($password, trim($user['PasswordHash']))) {
            
            // 4. تخزين بيانات المستخدم في الجلسة (Sessions)
            $_SESSION['user_id'] = $user['UserID'];
            $_SESSION['user_name'] = $user['FullName'];
            $_SESSION['user_role'] = $user['Role'];

            // 5. منطق التوجيه بناءً على الرتبة (Role)
            if ($user['Role'] === 'Admin') {
                // إذا كان مديراً، يذهب لصفحة الأدمن
                echo "<script>
                    alert('Welcome Admin, " . $user['FullName'] . "!'); 
                    window.location='admin.php';
                </script>";
            } else {
                // إذا كان مستخدماً عادياً، يذهب للصفحة الرئيسية
                echo "<script>
                    alert('Welcome back, " . $user['FullName'] . "!'); 
                    window.location='index.php';
                </script>";
            }
        } else {
            // بيانات دخول خاطئة
            echo "<script>alert('Invalid Email or Password!');</script>";
        }
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Ctrl Z Store</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-box">
            <h2>Ctrl Z Store</h2>
            <p>Login to your account</p>
<form method="POST" action="login.php">
    <div class="input-group">
        <label>Email</label>
        <input type="email" name="email" required>
    </div>
    <div class="input-group">
        <label>Password</label>
        <input type="password" name="password" required minlength="8">
    </div>
    <button type="submit" class="auth-btn">LOGIN</button>
</form>
            <div class="auth-footer">New here? <a href="register.php">Create account</a></div>
        </div>
    </div>
</body>
</html>