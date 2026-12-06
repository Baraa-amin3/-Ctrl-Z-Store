-- أولاً: إدخال الفئات (Categories)
-- استخدمنا IDENTITY_INSERT أو مجرد الإدخال العادي لأن CategoryID هو IDENTITY
use [CTRL-Z-STORE_DB];

INSERT INTO Categories (CategoryName) 
VALUES 
(N'Keyboards'),
(N'Headsets'),
(N'Storage'),
(N'Monitors'),
(N'Mouse'),
(N'Laptops');

-- ثانياً: إدخال المنتجات (Products)
-- قمت بربط كل منتج بالفئة الخاصة به بناءً على القائمة في script.js
-- ملاحظة: تم تعديل CategoryID ليتناسب مع الترتيب أعلاه

INSERT INTO Products (ProductName, Price, CategoryID, ImageURL, StockQuantity)
VALUES
-- Keyboards
(N'BrBr Keyboard', 520, 1, N'image of website/Keybord.png', 50),

-- Headsets
(N'BrBr Gaming Headset', 800, 2, N'image of website/Gaming Headset.png', 30),
(N'BrBr USB Condenser Microphone', 1400, 2, N'image of website/USB Condenser Microphone.png', 20),
(N'H Dragon Desktop Speakers', 999, 2, N'image of website/Desktop Speakers, H dragon.png', 25),

-- Storage & Components (لاحظت أنك وضعت الكيس والرامات تحت Storage في الكود)
(N'BrBr SSD 1TB NVME', 1100, 3, N'image of website/SSD.png', 100),
(N'BrBr External SSD 512GB', 700, 3, N'image of website/External SSD 512GB.png', 40),
(N'H Dragon Laptop Cooling Pad', 750, 3, N'image of website/Laptop Cooling Pad.png', 15),
(N'Pc Case', 1140, 3, N'image of website/Pc Case.png', 10),
(N'BrBr Power Supply', 640, 3, N'image of website/Power Supply.png', 12),
(N'H dragon Motherboard', 1680, 3, N'image of website/Motherboard.png', 8),
(N'BrBr 16 RAM DDR5', 520, 3, N'image of website/RAM 16.png', 60),
(N'BrBr 32 RAM DDR6', 1200, 3, N'image of website/RAM 32.png', 30),
(N'BrBr 8 RAM DDR5', 340, 3, N'image of website/RAM 8.png', 45),
(N'lolo RTX 5090', 35000, 3, N'image of website/RTX5090.png', 5),
(N'lolo RTX 5060', 30000, 3, N'image of website/RTX5060.png', 10),
(N'lolo RTX 4090', 28000, 3, N'image of website/RTX4090.png', 7),
(N'lolo RTX 4060', 24800, 3, N'image of website/RTX4060.png', 15),
(N'lolo RTX 3090', 23700, 3, N'image of website/RTX3090.png', 10),
(N'lolo RTX 3060', 19999, 3, N'image of website/RTX3060.png', 20),
(N'lolo RTX 7090', 49999, 3, N'image of website/RTX7090.png', 2),

-- Monitors
(N'H Dragon Gaming Monitor 144hz', 2820, 4, N'image of website/Gaming Monitor 144hz.png', 15),

-- Mouse
(N'H Dragon RGB Mousepad', 400, 5, N'image of website/RGB Mousepad.png', 100),
(N'H Dragon Gaming Mouse RGB', 450, 5, N'image of website/RGB mouse.png', 50),
(N'BrBr Wireless Gaming Mouse', 600, 5, N'image of website/RGB Wireless mouse.png', 35),

-- Laptops
(N'Lenovo LOQ 15IAX9E i5-12450HX', 34500, 6, N'image of website/Lenovo LOQ 15IAX9E i5-12450HX.webp', 10),
(N'Lenovo LOQ 15IRX9 i5-13450HX RTX 3050', 43500, 6, N'image of website/Lenovo LOQ 15IRX9 i5-13450HX RTX 3050.webp', 5),
(N'Lenovo LOQ 15AHP10 Ryzen 7 RTX 5060', 57500, 6, N'image of website/Lenovo LOQ 15AHP10 Ryzen 7 RTX 5060.webp', 4),
(N'Dell Vostro 3530 i5-1334U', 28000, 6, N'image of website/Dell Vostro 3530 i5-1334U.webp', 8),
(N'Dell G15 5530 Gaming i7-13650HX', 45750, 6, N'image of website/Dell G15 5530 Gaming i7-13650HX.webp', 6),
(N'Dell Alienware 16 Aurora RTX 5060', 75350, 6, N'image of website/Dell Alienware 16 Aurora RTX 5060.webp', 3),
(N'HP Victus 15 i5-13420H RTX 3050', 38200, 6, N'image of website/hp-victus-15.webp', 12),
(N'HP Victus 16 i7-13700H RTX 4050', 52500, 6, N'image of website/HP Victus 16 i7-13700H RTX 4050.webp', 5),
(N'HP OmniBook 5 Flip Touch Screen', 40400, 6, N'image of website/HP OmniBook 5 Flip Touch Screen.webp', 7),
(N'Apple MacBook Air 13-inch M3 Chip', 52000, 6, N'image of website/Apple MacBook Air 13-inch M3 Chip.webp', 10),
(N'Apple MacBook Pro 14-inch M3 Chip', 78750, 6, N'image of website/Apple MacBook Pro 14-inch M3 Chip.webp', 4),
(N'Apple MacBook Pro 14-inch M5 Chip', 149999, 6, N'image of website/Apple MacBook Pro 14-inch M5 Chip.webp', 2),
(N'Asus TUF Gaming A14 RTX 4050', 52800, 6, N'image of website/Asus TUF Gaming A14 RTX 4050.webp', 9),
(N'Asus Vivobook S16 OLED Ryzen AI', 52900, 6, N'image of website/Asus Vivobook S16 OLED Ryzen AI.jpg', 11),
(N'Asus Zenbook DUO 2024 Dual Screen', 104000, 6, N'image of website/Asus Zenbook DUO 2024 Dual Screen.jpg', 3);


INSERT INTO Users (FullName, Email, PasswordHash, Role, PhoneNumber)
VALUES 
('Loay Abdo', 'loay@ctrlz.com', 'hashed_pwd_2026', 'Admin', '01006164937'),
('Baraa Amin', 'baraa@ctrlz.com', 'hashed_pwd_2026', 'Admin', '01064823502'),
('Body Zaki', 'body@ctrlz.com', 'hashed_pwd_2026', 'Admin', '01227656234'),
('Ahmed Hisham', 'ahmed@ctrlz.com', 'hashed_pwd_2026', 'Admin', '01093590963'),
('7mo Alaa', 'hamo@ctrlz.com', 'hashed_pwd_2026', 'Customer', '01206641002'),
('Adham Saleh', 'adham@ctrlz.com', 'hashed_pwd_2026', 'Customer', '01008124104'),
('Mostafa Mohamed', 'mostafa@ctrlz.com', 'hashed_pwd_2026', 'Customer', '01286965750');



	
select * from Categories
select * from orders
