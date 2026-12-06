<?php
$serverName = "localhost"; 
$database = "CTRL-Z-STORE_DB"; 
$uid = "";
$pwd = "";

try {
    $conn = new PDO(
        "sqlsrv:server=$serverName;Database=$database;TrustServerCertificate=1",
        $uid,
        $pwd
    );
    
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("error connection with DB: " . $e->getMessage());
}
?>