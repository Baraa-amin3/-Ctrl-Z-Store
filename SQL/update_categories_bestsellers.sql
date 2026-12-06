-- ============================================================
--  update_categories_bestsellers.sql
--  (1) عمود "الأكثر مبيعاً" (IsBestSeller) في Products
--  (2) فئات جديدة، ونقل المنتجات اللي كانت في Storage وهي مش تخزين لفئتها الصح
--  آمن تشغّله أكتر من مرة، ومش بيمسح داتا.
--  شغّله بعد fix_database.sql (مرة واحدة تكفي، وآمن لو اتشغّل تاني)
-- ============================================================
USE [CTRL-Z-STORE_DB];
GO

-- ---------- 1) عمود الأكثر مبيعاً ----------
IF COL_LENGTH('dbo.Products', 'IsBestSeller') IS NULL
    ALTER TABLE Products ADD IsBestSeller BIT NOT NULL CONSTRAINT DF_Products_IsBestSeller DEFAULT 0;
GO

-- ---------- 2) فئات جديدة (بتظهر في الموقع تحت "Other") ----------
INSERT INTO Categories (CategoryName)
SELECT v.n FROM (VALUES (N'PC Components'), (N'Graphics Cards'), (N'Accessories')) AS v(n)
WHERE NOT EXISTS (SELECT 1 FROM Categories c WHERE c.CategoryName = v.n);
GO

-- ---------- 3) نقل المنتجات اللي في Storage وهي مش تخزين (حسب الاسم) ----------
--   كروت الشاشة (RTX)                 -> Graphics Cards
--   RAM / Motherboard / PSU / Case    -> PC Components
--   Cooling Pad وأي حاجة تانية        -> Accessories
--   SSD / HDD / NVME / Hard / Flash   -> بتفضل Storage
DECLARE @storage INT = (SELECT CategoryID FROM Categories WHERE CategoryName = N'Storage');
DECLARE @gpu     INT = (SELECT CategoryID FROM Categories WHERE CategoryName = N'Graphics Cards');
DECLARE @comp    INT = (SELECT CategoryID FROM Categories WHERE CategoryName = N'PC Components');
DECLARE @acc     INT = (SELECT CategoryID FROM Categories WHERE CategoryName = N'Accessories');

UPDATE Products
SET CategoryID = CASE
        WHEN ProductName LIKE N'%RTX%' OR ProductName LIKE N'%GTX%' OR ProductName LIKE N'%Graphics%' THEN @gpu
        WHEN ProductName LIKE N'%RAM%' OR ProductName LIKE N'%Motherboard%' OR ProductName LIKE N'%Power Supply%'
          OR ProductName LIKE N'%Case%' OR ProductName LIKE N'%Processor%' OR ProductName LIKE N'%CPU%' THEN @comp
        ELSE @acc
    END
WHERE CategoryID = @storage
  AND ProductName NOT LIKE N'%SSD%' AND ProductName NOT LIKE N'%HDD%' AND ProductName NOT LIKE N'%NVME%'
  AND ProductName NOT LIKE N'%Hard%' AND ProductName NOT LIKE N'%Flash%';
GO

-- ---------- 4) أكثر مبيعاً مبدئياً (لو مفيش ولا منتج متحدد): أغلى 6 لابتوبات ----------
--   تقدر تغيّرهم بعد كده من لوحة الأدمن (عمود Best Seller)
IF NOT EXISTS (SELECT 1 FROM Products WHERE IsBestSeller = 1)
BEGIN
    UPDATE Products SET IsBestSeller = 1
    WHERE ProductID IN (
        SELECT TOP 6 p.ProductID
        FROM Products p JOIN Categories c ON c.CategoryID = p.CategoryID
        WHERE c.CategoryName = N'Laptops'
        ORDER BY p.Price DESC
    );
END
GO

-- ---------- فحص: عدد المنتجات في كل فئة ----------
SELECT ISNULL(c.CategoryName, N'(no category)') AS Category, COUNT(*) AS Products,
       SUM(CASE WHEN p.IsBestSeller = 1 THEN 1 ELSE 0 END) AS BestSellers
FROM Products p LEFT JOIN Categories c ON c.CategoryID = p.CategoryID
GROUP BY c.CategoryName ORDER BY Category;
GO
