<?php
/* الجلسة بس: المنتجات بتتحمّل من fetch_products.php عن طريق script.js */
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ctrl Z Store - Computer Hardware</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>

    <header>
        <div class="logo">
            Ctrl Z Store
        </div>

        <div class="search">
            <input type="text" placeholder="Search for computer parts...">
            <button>🔍</button>
        </div>

<div class="header-actions">
    <div aria-label="User Profile" class="user-profile">
        <?php 
        // تحديد الرابط بناءً على الحالة
        $target_url = 'login.php'; // الافتراضي
        if (isset($_SESSION['user_id'])) {
            // هنا التعديل: استخدمنا user_role بدل role
            if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Admin') {
                $target_url = 'admin.php'; 
            } else {
                $target_url = '#'; 
            }
        }
        ?>
        
        <div class="user-profile-inner" onclick="window.location.href='<?php echo $target_url; ?>'" style="cursor: pointer;">
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24">
                <path d="m15.626 11.769a6 6 0 1 0 -7.252 0 9.008 9.008 0 0 0 -5.374 8.231 3 3 0 0 0 3 3h12a3 3 0 0 0 3-3 9.008 9.008 0 0 0 -5.374-8.231z"></path>
            </svg>
            <p>
                <?php 
                if (isset($_SESSION['user_name'])) {
                    echo "Hi, " . htmlspecialchars($_SESSION['user_name']);
                    // عرض كلمة أدمن للتاكيد فقط
                    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Admin') {
                        echo " <span style='color:#ffcc00; font-size:10px;'>(Admin)</span>";
                    }
                } else {
                    echo "Log In";
                }
                ?>
            </p>
        </div>
    </div>

    <div class="cart">
       <a href="cart.php">🛒 Cart (<span id="cart-count">0</span>)</a>
    </div>
    
    <?php if (isset($_SESSION['user_id'])): ?>
        <div class="logout" style="margin-left: 15px;">
            <a href="logout.php" style="color: #ff4d4d; text-decoration: none; font-size: 14px; font-weight: bold;">Logout</a>
        </div>
    <?php endif; ?>
</div>
    </header>

    <nav>
        <a href="#" onclick="filterProducts('all')">All</a>
        <a href="#" onclick="filterProducts('Laptops')">Laptops</a>
        <a href="#" onclick="filterProducts('Keyboards')">Keyboards</a>
        <a href="#" onclick="filterProducts('Mouse')">Mouse</a>
        <a href="#" onclick="filterProducts('Headsets')">Headsets</a>
        <a href="#" onclick="filterProducts('Monitors')">Monitors</a>
        <a href="#" onclick="filterProducts('Storage')">Storage</a>
        <a href="#" onclick="filterProducts('Other')">Other</a>
    </nav>

    <section class="hero">
        <div class="hero-inner">
            <div class="hero-text">
                <span class="hero-eyebrow">Computer accessories and laptops</span>
                <h1>Build it. Upgrade it.<br>Undo the old setup.</h1>
                <p>Keyboards, headsets, storage, monitors and laptops from trusted brands, with pay-on-delivery or secure online checkout.</p>
                <div class="hero-actions">
                    <a href="#products" class="btn-shopnow">Shop now</a>
                    <a href="#products" class="btn-outline" onclick="filterProducts('Laptops')">View laptops</a>
                </div>
            </div>

            <!-- الأكثر مبيعاً: بيتحدد من لوحة الأدمن، وبيتحرك لتحت -->
            <div class="hero-best empty" id="hero-best" aria-label="Best selling products">
                <span class="hero-best-label">Best sellers</span>
                <div class="hero-track" id="hero-track"></div>
                <svg class="hero-empty" width="220" height="160" viewBox="0 0 220 160" fill="none" stroke="#00a8ff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="30" y="14" width="160" height="104" rx="8"/><path d="M12 134h196l-12 14H24z"/><path d="M80 50l-18 18 18 18M140 50l18 18-18 18" stroke="#fff"/>
                </svg>
            </div>
        </div>
    </section>

    <section class="products" id="products"></section>

    <footer>
        <p>&copy; 2026 Ctrl Z Store. All rights reserved.</p>
     <button class="btn-connect" onclick="window.location.href='AboutUS.html'">Connect us</button>

    </footer>

  <script src="script.js?v=<?= filemtime(__DIR__ . '/script.js') ?>"></script>
</body>
</html>