<?php
/**
 * api/fetch_products.php
 * بيرجّع كل المنتجات JSON لـ script.js (الكروت + الأكثر مبيعاً في الهيرو).
 */
header('Content-Type: application/json');
ini_set('display_errors', '0');

require_once '../includes/db.php';

try {
    $sql = "SELECT p.ProductID    AS id,
                   p.ProductName  AS name,
                   p.Price        AS price,
                   c.CategoryName AS category,
                   p.ImageURL     AS img,
                   p.StockQuantity AS stock,
                   p.IsBestSeller AS bestSeller
            FROM Products p
            LEFT JOIN Categories c ON p.CategoryID = c.CategoryID
            ORDER BY p.ProductID";

    echo json_encode($conn->query($sql)->fetchAll(PDO::FETCH_ASSOC));

} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
