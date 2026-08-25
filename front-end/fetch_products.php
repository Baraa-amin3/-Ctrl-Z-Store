<?php
header('Content-Type: application/json');

$serverName = "localhost"; 
$database = "CTRL-Z-STORE_DB";

try {
    $conn = new PDO("sqlsrv:server=$serverName;Database=$database;Encrypt=false", NULL, NULL);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // التعديل هنا: ضفنا p.StockQuantity وسميناه stock عشان الـ JS يفهمه
    $sql = "SELECT p.ProductID as id, 
                   p.ProductName as name, 
                   p.Price as price, 
                   c.CategoryName as category, 
                   p.ImageURL as img, 
                   p.StockQuantity as stock 
            FROM Products p
            JOIN Categories c ON p.CategoryID = c.CategoryID";

    $stmt = $conn->query($sql);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($products);

} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>