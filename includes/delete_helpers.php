<?php
/**
 * includes/delete_helpers.php
 * حذف المنتج أو المستخدم مع الحفاظ على سجل الشراء. بيستخدمهم admin.php و delete.php.
 */

/**
 * حذف منتج: الشراء بيفضل متسجل (OrderItems بيحتفظ باسم المنتج وسعره)، والمنتج بيتمسح عادي.
 * لو المنتج في سلة حد، بيتشال منها.
 */
function deleteProductKeepOrders(PDO $conn, int $productId): void
{
    $conn->beginTransaction();
    try {
        // احتفظ باسم المنتج في الأوردرات القديمة (لو عمود ProductName موجود)
        $hasName = $conn->query("SELECT COL_LENGTH('dbo.OrderItems', 'ProductName')")->fetchColumn();
        if ($hasName) {
            $conn->prepare("UPDATE oi SET oi.ProductName = p.ProductName
                            FROM OrderItems oi JOIN Products p ON p.ProductID = oi.ProductID
                            WHERE oi.ProductID = ? AND oi.ProductName IS NULL")->execute([$productId]);
        }
        // افصل الأصناف عن المنتج (الشراء يفضل محفوظ)
        $conn->prepare("UPDATE OrderItems SET ProductID = NULL WHERE ProductID = ?")->execute([$productId]);
        // شيل المنتج من أي سلة
        $conn->prepare("DELETE FROM Cart WHERE ProductID = ?")->execute([$productId]);
        // امسح المنتج
        $conn->prepare("DELETE FROM Products WHERE ProductID = ?")->execute([$productId]);
        $conn->commit();
    } catch (Throwable $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        throw $e;
    }
}

/**
 * حذف مستخدم: السلة بتتمسح، والأوردرات بتفضل محفوظة (UserID = NULL) عشان الحسابات تفضل دقيقة.
 */
function deleteUserKeepOrders(PDO $conn, int $userId): void
{
    $conn->beginTransaction();
    try {
        $conn->prepare("DELETE FROM Cart WHERE UserID = ?")->execute([$userId]);
        $conn->prepare("UPDATE Orders SET UserID = NULL WHERE UserID = ?")->execute([$userId]);
        $conn->prepare("DELETE FROM Users WHERE UserID = ?")->execute([$userId]);
        $conn->commit();
    } catch (Throwable $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        throw $e;
    }
}
