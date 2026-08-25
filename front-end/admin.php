<?php
/**
 * Project: Ctrl Z Store - Premium Admin Panel
 * File: admin.php
 * Version: 2.0 - Full Features (No Compression)
 */

// 1. إعدادات الجلسة والأمان
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 2. الاتصال بقاعدة البيانات
include '../includes/db.php'; 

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

// ب - حذف المنتجات أو المستخدمين
if (isset($_GET['delete_type']) && isset($_GET['delete_id'])) {
    $type = $_GET['delete_type'];
    $id = intval($_GET['delete_id']);

    try {
        if ($type === 'product') {
            // حذف سجلات الطلبات المرتبطة أولاً (Cascading)
            $del_items = $conn->prepare("DELETE FROM OrderItems WHERE ProductID = ?");
            $del_items->execute([$id]);

            $del_prod = $conn->prepare("DELETE FROM Products WHERE ProductID = ?");
            $del_prod->execute([$id]);
        } elseif ($type === 'user') {
            if ($id != $_SESSION['user_id']) {
                $del_user = $conn->prepare("DELETE FROM Users WHERE UserID = ?");
                $del_user->execute([$id]);
            }
        }
        header("Location: admin.php?msg=deleted");
        exit();
    } catch (Exception $e) {
        header("Location: admin.php?msg=error");
        exit();
    }
}

// ---------------------------------------------------------
// --- 5. جلب البيانات من قاعدة البيانات ---
// ---------------------------------------------------------

try {
    // إحصائيات التقارير المالية (Revenue & Orders)
    $statsStmt = $conn->query("SELECT COUNT(*) as total_orders, ISNULL(SUM(TotalAmount), 0) as revenue FROM Orders");
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

    // إحصائيات إضافية للـ Dashboard
    $prodCount = $conn->query("SELECT COUNT(*) FROM Products")->fetchColumn();
    $userCount = $conn->query("SELECT COUNT(*) FROM Users WHERE Role = 'Customer'")->fetchColumn();

    // قائمة المنتجات
    $productsStmt = $conn->query("SELECT p.*, c.CategoryName FROM Products p LEFT JOIN Categories c ON p.CategoryID = c.CategoryID ORDER BY p.ProductID DESC");
    $dbProducts = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

    // قائمة المستخدمين
    $usersStmt = $conn->query("SELECT * FROM Users ORDER BY Role ASC");
    $dbUsers = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

    // سجل الطلبات الأخيرة (أحدث 10 طلبات)
    $ordersStmt = $conn->query("SELECT TOP 10 o.OrderID, o.TotalAmount, o.OrderStatus, o.OrderDate, u.FullName 
                                FROM Orders o 
                                JOIN Users u ON o.UserID = u.UserID 
                                ORDER BY o.OrderDate DESC");
    $dbOrders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("خطأ في قاعدة البيانات: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ctrl Z - Premium Admin Dashboard</title>
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root {
            --primary: #00a8ff;
            --dark-bg: #0f1111;
            --sidebar-hover: #1f2a36;
            --danger: #dc3545;
            --success: #28a745;
            --warning: #f1c40f; /* اللون الأصفر للـ Staff */
            --light-gray: #f4f7f6;
            --card-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        body {
            margin: 0;
            display: flex;
            background-color: var(--light-gray);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
        }

        /* Sidebar Design */
        .sidebar {
            width: 270px;
            background-color: var(--dark-bg);
            color: white;
            position: fixed;
            height: 100vh;
            padding: 25px;
            box-sizing: border-box;
            z-index: 1000;
        }

        .sidebar h2 {
            color: var(--primary);
            text-align: center;
            font-size: 26px;
            margin-bottom: 40px;
            letter-spacing: 1px;
            border-bottom: 1px solid #333;
            padding-bottom: 20px;
        }

        .nav-menu { list-style: none; padding: 0; }
        .nav-item { margin-bottom: 10px; }

        .nav-link {
            display: flex;
            align-items: center;
            color: #bdc3c7;
            text-decoration: none;
            padding: 14px 18px;
            border-radius: 12px;
            transition: all 0.3s ease;
            cursor: pointer;
            font-weight: 500;
        }

        .nav-link:hover {
            background-color: var(--sidebar-hover);
            color: white;
            transform: translateX(5px);
        }

        .nav-link.active {
            background-color: var(--primary);
            color: white;
            box-shadow: 0 4px 15px rgba(0, 168, 255, 0.3);
        }

        /* Main Wrapper */
        .main-wrapper {
            margin-left: 270px;
            width: calc(100% - 270px);
            padding: 40px;
            box-sizing: border-box;
        }

        .section {
            display: none;
            animation: fadeIn 0.4s ease-out;
        }

        .section.active { display: block; }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Dashboard Stats (Enhanced Reports) */
        .report-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin-bottom: 45px;
        }

        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            text-align: center;
            border-top: 5px solid var(--primary);
            transition: transform 0.3s;
        }

        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h3 { color: #888; margin: 0; font-size: 14px; text-transform: uppercase; }
        .stat-card .value { font-size: 32px; font-weight: 800; color: #2c3e50; margin-top: 10px; }
        
        /* Table Styles */
        .data-card {
            background: white;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            border: 1px solid #eee;
        }

        .styled-table { width: 100%; border-collapse: collapse; }
        .styled-table th {
            background-color: #fafafa;
            color: #7f8c8d;
            padding: 18px 25px;
            text-align: left;
            font-size: 13px;
            text-transform: uppercase;
            border-bottom: 2px solid #f0f0f0;
        }

        .styled-table td {
            padding: 18px 25px;
            border-bottom: 1px solid #f9f9f9;
            color: #444;
            font-size: 15px;
        }

        /* Quick Stock Input */
        .stock-input {
            width: 70px;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
            outline: none;
        }

        .stock-input:focus { border-color: var(--primary); }

        /* Role Badges */
        .badge {
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .badge-admin { background: #ffebee; color: var(--danger); }
        .badge-staff { background: #fef9e7; color: #f1c40f; border: 1px solid #f1c40f; } /*Staff الأصفر*/
        .badge-customer { background: #e3f2fd; color: #0d47a1; }

        /* Buttons */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-primary { background: var(--primary); color: white; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-save { background: var(--success); color: white; }
        .btn:hover { opacity: 0.9; transform: scale(1.02); }
    </style>
</head>
<body>

    <aside class="sidebar">
        <h2>Ctrl Z Admin</h2>
        <ul class="nav-menu">
            <li class="nav-item">
                <div class="nav-link active" id="l-inv" onclick="showSection('inv')">📦 Inventory & Stock</div>
            </li>
            <li class="nav-item">
                <div class="nav-link" id="l-usr" onclick="showSection('usr')">👥 Staff & Users</div>
            </li>
            <li class="nav-item">
                <div class="nav-link" id="l-rpt" onclick="showSection('rpt')">📊 Financial Reports</div>
            </li>
        </ul>
        <div style="position: absolute; bottom: 30px; width: 220px; border-top: 1px solid #333; padding-top: 20px;">
            <a href="index.php" class="nav-link">🏠 Shop Home</a>
            <a href="logout.php" class="nav-link" style="color: var(--danger);">🚪 Logout</a>
        </div>
    </aside>

    <main class="main-wrapper">

        <section id="inv" class="section active">
            <div style="display:flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                <h1 style="margin:0;">Inventory Management</h1>
                <button class="btn btn-primary" onclick="toggleModal(true)">+ Add New Product</button>
            </div>

            <div class="data-card">
                <table class="styled-table">
                    <thead>
                        <tr>
                            <th>Product Details</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Quick Stock Update</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($dbProducts as $p): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($p['ProductName']) ?></strong><br><small>ID: #<?= $p['ProductID'] ?></small></td>
                            <td><?= htmlspecialchars($p['CategoryName'] ?? 'General') ?></td>
                            <td><?= number_format($p['Price'], 2) ?> EGP</td>
                            <td>
                                <form action="admin.php" method="POST" style="display:flex; gap:8px;">
                                    <input type="hidden" name="p_id" value="<?= $p['ProductID'] ?>">
                                    <input type="number" name="new_qty" value="<?= $p['StockQuantity'] ?>" class="stock-input">
                                    <button type="submit" name="update_stock" class="btn btn-save" style="padding:6px 12px;">OK</button>
                                </form>
                            </td>
                            <td>
                                <button class="btn btn-danger" style="padding: 6px 12px;" onclick="confirmDel('product', <?= $p['ProductID'] ?>)">Delete</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="usr" class="section">
            <h1 style="margin-bottom: 30px;">System Accounts</h1>
            <div class="data-card">
                <table class="styled-table">
                    <thead>
                        <tr>
                            <th>Full Name</th>
                            <th>Phone Number</th>
                            <th>Role / Permission</th>
                            <th>Account Control</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($dbUsers as $u): ?>
                        <tr>
                            <td><?= htmlspecialchars($u['FullName']) ?></td>
                            <td><?= htmlspecialchars($u['PhoneNumber'] ?? '---') ?></td>
                            <td>
                                <?php 
                                    $roleClass = 'badge-customer';
                                    if($u['Role'] == 'Admin') $roleClass = 'badge-admin';
                                    if($u['Role'] == 'Staff') $roleClass = 'badge-staff'; 
                                ?>
                                <span class="badge <?= $roleClass ?>"><?= $u['Role'] ?></span>
                            </td>
                            <td>
                                <button class="btn btn-danger" style="padding: 6px 12px;" onclick="confirmDel('user', <?= $u['UserID'] ?>)">Remove Account</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="rpt" class="section">
            <h1 style="margin-bottom: 30px;">Financial Dashboard</h1>
            
            <div class="report-grid">
                <div class="stat-card">
                    <h3>Total Revenue</h3>
                    <div class="value" style="color:var(--success);"><?= number_format($stats['revenue'], 2) ?> <small>EGP</small></div>
                </div>
                <div class="stat-card" style="border-top-color: var(--warning);">
                    <h3>Total Orders</h3>
                    <div class="value"><?= $stats['total_orders'] ?></div>
                </div>
                <div class="stat-card" style="border-top-color: #9b59b6;">
                    <h3>Live Products</h3>
                    <div class="value"><?= $prodCount ?></div>
                </div>
                <div class="stat-card" style="border-top-color: #e67e22;">
                    <h3>Total Customers</h3>
                    <div class="value"><?= $userCount ?></div>
                </div>
            </div>

            <h2 style="margin-bottom: 20px;">Recent Transactions</h2>
            <div class="data-card">
                <table class="styled-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer Name</th>
                            <th>Total Amount</th>
                            <th>Transaction Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($dbOrders as $o): ?>
                        <tr>
                            <td>#<?= $o['OrderID'] ?></td>
                            <td><?= htmlspecialchars($o['FullName']) ?></td>
                            <td><strong><?= number_format($o['TotalAmount'], 2) ?> EGP</strong></td>
                            <td><?= date('Y-m-d | H:i A', strtotime($o['OrderDate'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>

    <div id="addModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); z-index:5000; backdrop-filter: blur(8px);">
        <div style="background:white; width:500px; margin:60px auto; padding:40px; border-radius:25px; box-shadow: 0 20px 50px rgba(0,0,0,0.3);">
            <h2 style="margin-top:0;">Register Product</h2>
            <form action="add_product.php" method="POST" enctype="multipart/form-data">
                <label style="display:block; margin-bottom:10px; font-weight:bold;">Product Name</label>
                <input type="text" name="p_name" style="width:100%; padding:12px; margin-bottom:20px; border:1px solid #ddd; border-radius:10px;" required>
                
                <div style="display:flex; gap:20px; margin-bottom:20px;">
                    <div style="flex:1;">
                        <label style="font-weight:bold;">Price (EGP)</label>
                        <input type="number" step="0.01" name="p_price" style="width:100%; padding:12px; border:1px solid #ddd; border-radius:10px;" required>
                    </div>
                    <div style="flex:1;">
                        <label style="font-weight:bold;">Stock</label>
                        <input type="number" name="p_stock" style="width:100%; padding:12px; border:1px solid #ddd; border-radius:10px;" required>
                    </div>
                </div>

                <label style="display:block; margin-bottom:10px; font-weight:bold;">Upload Image</label>
                <input type="file" name="p_image" style="margin-bottom:30px;" required>

                <div style="display:flex; gap:10px;">
                    <button type="submit" class="btn btn-primary" style="flex:2;">Confirm Add</button>
                    <button type="button" class="btn btn-danger" onclick="toggleModal(false)" style="flex:1;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // 1. تفعيل التنبيهات
        const urlParams = new URLSearchParams(window.location.search);
        if(urlParams.get('msg') === 'deleted') Swal.fire('Deleted!', 'Record removed from database.', 'success');
        if(urlParams.get('msg') === 'stock_updated') Swal.fire('Success', 'Stock quantity updated.', 'success');
        if(urlParams.get('msg') === 'error') Swal.fire('Error', 'Operation failed.', 'error');

        // 2. التحكم في الأقسام
        function showSection(id) {
            document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
            document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
            document.getElementById(id).classList.add('active');
            document.getElementById('l-' + id).classList.add('active');
            localStorage.setItem('active_admin_tab', id);
        }

        window.onload = () => showSection(localStorage.getItem('active_admin_tab') || 'inv');

        // 3. تأكيد الحذف
        function confirmDel(type, id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) window.location.href = `admin.php?delete_type=${type}&delete_id=${id}`;
            });
        }

        // 4. المودال
        function toggleModal(show) {
            document.getElementById('addModal').style.display = show ? 'block' : 'none';
        }
    </script>
</body>
</html>