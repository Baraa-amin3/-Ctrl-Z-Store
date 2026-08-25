<?php
/* 1. Start session to track user login status */
session_start();

/* 2. Include database connection file */
require_once '../includes/db.php';

/* 3. Fetch products from SQL Server */
try {
    $sql = "SELECT p.*, c.CategoryName FROM Products p 
        LEFT JOIN Categories c ON p.CategoryID = c.CategoryID";
    $stmt = $conn->query($sql);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    /* Log error and set products to empty array if query fails */
    error_log($e->getMessage());
    $products = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ctrl Z Store - Computer Hardware</title>
    <link rel="stylesheet" href="style.css">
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
    </nav>

    <section class="hero">
        <h1>Best Computer Accessories Deals</h1>
        <p>Upgrade your setup with the best gaming gear</p>
        <button class="btn-shopnow" onclick="window.location.href='index.php'">Shop Now</button>
    </section>

    <section class="products">
        <?php if (!empty($products)): ?>
            <?php foreach ($products as $product): ?>
<div class="product">
    <img src="<?php echo htmlspecialchars($product['ImageURL']); ?>" alt="Product Image">
    <h3><?php echo htmlspecialchars($product['ProductName']); ?></h3>
    <p><?php echo number_format($product['Price'], 2); ?> EGP</p>

    <?php if ($product['StockQuantity'] > 0): ?>
        <button onclick="addCart(<?php echo $product['ProductID']; ?>, '<?php echo addslashes($product['ProductName']); ?>', <?php echo $product['Price']; ?>)">
            Add To Cart
        </button>
    <?php else: ?>
        <button disabled style="background: #555; cursor: not-allowed;">Out of Stock</button>
    <?php endif; ?>
</div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align: center; width: 100%; color: #8b949e;">No products available at the moment.</p>
        <?php endif; ?>
    </section>

    <footer>
        <p>&copy; 2026 Ctrl Z Store. All rights reserved.</p>
     <button class="btn-connect" onclick="window.location.href='AboutUS.html'">Connect us</button>

    </footer>

  <script src="script.js"></script>
<script>
    // Stop JS from re-fetching products since PHP already handles it
    window.loadProductsFromDB = function() {};
    
    // Feed PHP products into allProducts so filtering still works
    allProducts = <?php echo json_encode(array_map(function($p) {
        return [
            'id'       => $p['ProductID'],
            'name'     => $p['ProductName'],
            'price'    => $p['Price'],
            'category' => $p['CategoryName'] ?? '',
            'img'      => $p['ImageURL'],
            'stock'    => $p['StockQuantity']
        ];
    }, $products)); ?>;

    updateCartCount();
</script>
</body>
</html>