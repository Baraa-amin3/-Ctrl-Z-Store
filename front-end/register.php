<?php
include '../includes/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullName = $_POST['fullname'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $phone = trim($_POST['phone'] ?? '');

if (!preg_match('/^[0-9]{11}$/', $phone)) {
    echo "<script>alert('Phone number must be 11 digits'); window.history.back();</script>";
    exit;
}

    // 1. تشفير كلمة المرور (مهم جداً للأمان)
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    try {
        // 2. تحضير جملة SQL (استخدام Prepared Statements للحماية من SQL Injection)
        $sql = "INSERT INTO Users (FullName, Email, PasswordHash, PhoneNumber) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$fullName, $email, $hashedPassword, $phone]);


        echo "<script>alert('تم التسجيل بنجاح!'); window.location='login.php';</script>";
    } catch (PDOException $e) {
        echo "خطأ: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - Ctrl Z Store</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-box">
            <h2>Ctrl Z Store</h2>
            <p>Create new account</p>
           <form method="POST" action="register.php">
    <div class="input-group">
        <label>Full Name</label>
        <input type="text" name="fullname" required>
    </div>
    <div class="input-group">
        <label>Email</label>
        <input type="email" name="email" required>
    </div>
    <div class="input-group">
        <label>Password</label>
        <input type="password" name="password" required minlength="8">
    </div>
    <div class="input-group">
        <label>Phone</label>
        <input type="tel" name="phone" minlength="11" maxlength="11" pattern="[0-9]{11}" required>
    </div>
    <button type="submit" class="auth-btn">REGISTER</button>
</form>
            <div class="auth-footer">Already have an account? <a href="login.php">Login here</a></div>
        </div>
    </div>
</body>
</html>