-- ============================================================
--  CTRL Z STORE - fix_database.sql
--  بيصلّح جداول الدفع والأوردرات. آمن تشغّله أكتر من مرة (idempotent):
--   - لو الجداول موجودة بيكمّل الناقص بدل ما يدّي Error
--   - مش بيمسح أي داتا
--  شغّله على SQL Server (SSMS) قبل ما ترفع ملفات الـ PHP الجديدة.
-- ============================================================
USE [CTRL-Z-STORE_DB];
GO

-- ---------- 1) الجداول (لو مش موجودة) ----------
IF OBJECT_ID('dbo.Banks', 'U') IS NULL
CREATE TABLE Banks (
    BankID      INT PRIMARY KEY IDENTITY(1,1),
    BankName    NVARCHAR(100) NOT NULL,
    SwiftCode   NVARCHAR(20)  NULL,
    GatewayURL  NVARCHAR(255) NULL,
    IsActive    BIT NOT NULL DEFAULT 1
);
GO

IF OBJECT_ID('dbo.Payments', 'U') IS NULL
CREATE TABLE Payments (
    PaymentID      INT PRIMARY KEY IDENTITY(1,1),
    OrderID        INT NOT NULL FOREIGN KEY REFERENCES Orders(OrderID),
    BankID         INT NULL FOREIGN KEY REFERENCES Banks(BankID),
    PaymentMethod  NVARCHAR(20)  NOT NULL,
    Amount         DECIMAL(18,2) NOT NULL,
    PaymentStatus  NVARCHAR(20)  NOT NULL DEFAULT 'Pending',
    ProviderRef    NVARCHAR(100) NULL,
    CheckoutURL    NVARCHAR(500) NULL,
    CreatedAt      DATETIME NOT NULL DEFAULT GETDATE(),
    PaidAt         DATETIME NULL,
    CONSTRAINT UQ_Payments_Order UNIQUE (OrderID)
);
GO

IF OBJECT_ID('dbo.Bank_Transactions', 'U') IS NULL
CREATE TABLE Bank_Transactions (
    TransactionID    INT PRIMARY KEY IDENTITY(1,1),
    PaymentID        INT NOT NULL FOREIGN KEY REFERENCES Payments(PaymentID),
    BankID           INT NULL FOREIGN KEY REFERENCES Banks(BankID),
    BankReference    NVARCHAR(100) NULL,
    ResponseCode     NVARCHAR(10)  NULL,
    ResponseMessage  NVARCHAR(255) NULL,
    CreatedAt        DATETIME NOT NULL DEFAULT GETDATE()
);
GO

-- ---------- 2) أعمدة ناقصة (لو الجدول اتعمل من نسخة قديمة) ----------
IF COL_LENGTH('dbo.Payments', 'ProviderRef') IS NULL ALTER TABLE Payments ADD ProviderRef NVARCHAR(100) NULL;
IF COL_LENGTH('dbo.Payments', 'CheckoutURL') IS NULL ALTER TABLE Payments ADD CheckoutURL NVARCHAR(500) NULL;
IF COL_LENGTH('dbo.Payments', 'PaidAt')      IS NULL ALTER TABLE Payments ADD PaidAt DATETIME NULL;
ALTER TABLE Payments ALTER COLUMN BankID INT NULL;
ALTER TABLE Bank_Transactions ALTER COLUMN BankID INT NULL;

-- اسم المنتج وقت الشراء (عشان لو المنتج اتمسح الشراء يفضل واضح)
IF COL_LENGTH('dbo.OrderItems', 'ProductName') IS NULL ALTER TABLE OrderItems ADD ProductName NVARCHAR(200) NULL;
-- المنتج في الأوردر ممكن يبقى NULL لو اتمسح
ALTER TABLE OrderItems ALTER COLUMN ProductID INT NULL;
GO

-- Orders.payment_type كان NOT NULL من غير قيمة افتراضية
IF NOT EXISTS (SELECT 1 FROM sys.default_constraints dc
               JOIN sys.columns c ON c.object_id = dc.parent_object_id AND c.column_id = dc.parent_column_id
               WHERE dc.parent_object_id = OBJECT_ID('dbo.Orders') AND c.name = 'payment_type')
    ALTER TABLE Orders ADD CONSTRAINT DF_Orders_payment_type DEFAULT 'Cash' FOR payment_type;
GO

-- ---------- 3) الجهات (الأسماء لازم تطابق providerNameFor() في payment.php) ----------
INSERT INTO Banks (BankName)
SELECT v.n FROM (VALUES (N'InstaPay'), (N'Apple Pay'), (N'PayPal'), (N'Visa Bank Gateway')) AS v(n)
WHERE NOT EXISTS (SELECT 1 FROM Banks b WHERE b.BankName = v.n);
GO

-- ---------- 4) داتا قديمة: اسم المنتج في OrderItems ----------
UPDATE oi SET oi.ProductName = p.ProductName
FROM OrderItems oi JOIN Products p ON p.ProductID = oi.ProductID
WHERE oi.ProductName IS NULL;
GO

-- ---------- 5) أوردرات قديمة ملهاش صف في Payments ----------
INSERT INTO Payments (OrderID, PaymentMethod, Amount, PaymentStatus, CreatedAt)
SELECT o.OrderID,
       CASE WHEN o.payment_type IN ('Cash','InstaPay','ApplePay','PayPal','Card') THEN o.payment_type
            WHEN o.payment_type = 'Visa' THEN 'Card'
            ELSE 'Cash' END,
       o.TotalAmount, 'NotRequired', o.OrderDate
FROM Orders o
WHERE NOT EXISTS (SELECT 1 FROM Payments p WHERE p.OrderID = o.OrderID);
GO

-- ---------- 6) قيم غلط قديمة في Payments (لو فيه) ----------
UPDATE Payments SET PaymentMethod = 'Card' WHERE PaymentMethod = 'Visa';
UPDATE Payments SET PaymentStatus = 'Pending' WHERE PaymentStatus NOT IN ('Pending','Paid','Failed','Refunded','NotRequired');
GO

-- ---------- 7) قيود تمنع داتا غلط في المستقبل ----------
IF NOT EXISTS (SELECT 1 FROM sys.check_constraints WHERE name = 'CK_Payments_Method')
    ALTER TABLE Payments ADD CONSTRAINT CK_Payments_Method
        CHECK (PaymentMethod IN ('Cash','InstaPay','ApplePay','PayPal','Card'));
IF NOT EXISTS (SELECT 1 FROM sys.check_constraints WHERE name = 'CK_Payments_Status')
    ALTER TABLE Payments ADD CONSTRAINT CK_Payments_Status
        CHECK (PaymentStatus IN ('Pending','Paid','Failed','Refunded','NotRequired'));
IF NOT EXISTS (SELECT 1 FROM sys.check_constraints WHERE name = 'CK_Payments_Amount')
    ALTER TABLE Payments ADD CONSTRAINT CK_Payments_Amount CHECK (Amount >= 0);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'IX_Payments_Status' AND object_id = OBJECT_ID('dbo.Payments'))
    CREATE INDEX IX_Payments_Status ON Payments (PaymentStatus, CreatedAt);
GO

-- ---------- 8) فحص نهائي (المفروض كله 0) ----------
SELECT 'Orders without Payments'        AS Problem, COUNT(*) AS Total FROM Orders o WHERE NOT EXISTS (SELECT 1 FROM Payments p WHERE p.OrderID = o.OrderID)
UNION ALL
SELECT 'Payments amount <> order total', COUNT(*) FROM Payments p JOIN Orders o ON o.OrderID = p.OrderID WHERE p.Amount <> o.TotalAmount
UNION ALL
SELECT 'Payments without Order',         COUNT(*) FROM Payments p WHERE NOT EXISTS (SELECT 1 FROM Orders o WHERE o.OrderID = p.OrderID);
GO













