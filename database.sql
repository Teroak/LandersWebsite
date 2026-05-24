-- 1. Create Database
CREATE DATABASE IF NOT EXISTS landers_online;
USE landers_online;

-- 2. Create Tables in dependency order

CREATE TABLE BRANCH (
    Branch_ID INT AUTO_INCREMENT PRIMARY KEY,
    Branch_Name VARCHAR(100) NOT NULL,
    Branch_Address VARCHAR(255) NOT NULL,
    Branch_City VARCHAR(100) NOT NULL,
    Branch_Region VARCHAR(100) NOT NULL,
    Branch_ContactNo VARCHAR(20) NOT NULL,
    Branch_IsActive ENUM('Yes', 'No') DEFAULT 'Yes'
);

CREATE TABLE EMPLOYEE (
    Emp_ID INT AUTO_INCREMENT PRIMARY KEY,
    Branch_ID INT NOT NULL,
    Emp_FirstName VARCHAR(50) NOT NULL,
    Emp_LastName VARCHAR(50) NOT NULL,
    Emp_Email VARCHAR(100) NOT NULL UNIQUE,
    Emp_Password VARCHAR(255) NOT NULL,
    Emp_PhoneNumber VARCHAR(20) NOT NULL,
    Emp_Role ENUM('Admin', 'Staff', 'Delivery') NOT NULL,
    Emp_Status ENUM('Active', 'Inactive') DEFAULT 'Active',
    Emp_DateHired DATE NOT NULL,
    FOREIGN KEY (Branch_ID) REFERENCES BRANCH(Branch_ID)
);

CREATE TABLE MEMBER (
    Mem_ID INT AUTO_INCREMENT PRIMARY KEY,
    Mem_FirstName VARCHAR(50) NOT NULL,
    Mem_LastName VARCHAR(50) NOT NULL,
    Mem_Email VARCHAR(100) NOT NULL UNIQUE,
    Mem_Password VARCHAR(255) NOT NULL,
    Mem_PhoneNumber VARCHAR(20) NOT NULL,
    Mem_DOB DATE NOT NULL,
    Mem_Address TEXT NOT NULL,
    Mem_Type ENUM('Premium', 'Business') DEFAULT 'Premium',
    Mem_Status ENUM('Active', 'Expired', 'Suspended') DEFAULT 'Active',
    Mem_DateJoined DATE NOT NULL,
    Mem_ExpiryDate DATE NOT NULL
);

CREATE TABLE PRODUCT (
    Prod_ID INT AUTO_INCREMENT PRIMARY KEY,
    Prod_Name VARCHAR(255) NOT NULL,
    Prod_Desc TEXT,
    Prod_Category VARCHAR(100) NOT NULL,
    Prod_Brand VARCHAR(100),
    Prod_Price DECIMAL(10,2) NOT NULL,
    Prod_StockQty INT NOT NULL DEFAULT 0,
    Prod_IsAvailable ENUM('Yes', 'No') DEFAULT 'Yes',
    Prod_ImageURL VARCHAR(255),
    Prod_LastUpdated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (Prod_Category),
    INDEX idx_availability (Prod_IsAvailable)
);

CREATE TABLE VOUCHER (
    Vou_ID INT AUTO_INCREMENT PRIMARY KEY,
    Vou_Code VARCHAR(20) NOT NULL UNIQUE,
    Vou_DisType ENUM('Percentage', 'Fixed') NOT NULL,
    Vou_DisValue DECIMAL(10,2) NOT NULL,
    Vou_MinOrderAmt DECIMAL(10,2) NOT NULL DEFAULT 0,
    Vou_ExpiryDate DATE NOT NULL,
    Vou_IsActive ENUM('Yes', 'No') DEFAULT 'Yes',
    Vou_UsageLimit INT NOT NULL DEFAULT 1
);

CREATE TABLE `ORDER` (
    Order_ID INT AUTO_INCREMENT PRIMARY KEY,
    Mem_ID INT NOT NULL,
    Vou_ID INT NULL,
    Emp_ID INT NULL,
    Order_Date DATETIME DEFAULT CURRENT_TIMESTAMP,
    Order_DeliveryAddr TEXT NOT NULL,
    Order_DeliverySched DATETIME NOT NULL,
    Order_DeliveryMethod ENUM('Standard', 'Same-Day', 'Pickup') NOT NULL,
    Order_Status ENUM('Pending', 'Processing', 'Out for Delivery', 'Delivered', 'Cancelled') DEFAULT 'Pending',
    Order_TotalAmount DECIMAL(10,2) NOT NULL,
    Order_DeliveryFee DECIMAL(10,2) NOT NULL DEFAULT 0,
    Order_PaymentMethod ENUM('Cash', 'Card', 'GCash') NOT NULL,
    Order_GasCoupon VARCHAR(50) NULL,
    FOREIGN KEY (Mem_ID) REFERENCES MEMBER(Mem_ID),
    FOREIGN KEY (Vou_ID) REFERENCES VOUCHER(Vou_ID),
    FOREIGN KEY (Emp_ID) REFERENCES EMPLOYEE(Emp_ID),
    INDEX idx_order_status (Order_Status),
    INDEX idx_order_date (Order_Date)
);

CREATE TABLE ORDER_ITEM (
    OrdItem_ID INT AUTO_INCREMENT PRIMARY KEY,
    Order_ID INT NOT NULL,
    Prod_ID INT NOT NULL,
    OrdItem_Qty INT NOT NULL,
    OrdItem_UnitPrice DECIMAL(10,2) NOT NULL,
    OrdItem_Subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (Order_ID) REFERENCES `ORDER`(Order_ID) ON DELETE CASCADE,
    FOREIGN KEY (Prod_ID) REFERENCES PRODUCT(Prod_ID)
);

CREATE TABLE PAYMENT (
    Pay_ID INT AUTO_INCREMENT PRIMARY KEY,
    Order_ID INT NOT NULL,
    Pay_Date DATETIME DEFAULT CURRENT_TIMESTAMP,
    Pay_Method ENUM('Cash', 'Card', 'GCash') NOT NULL,
    Pay_Amount DECIMAL(10,2) NOT NULL,
    Pay_Status ENUM('Pending', 'Completed', 'Failed', 'Refunded') DEFAULT 'Pending',
    Pay_TransRefNo VARCHAR(100),
    FOREIGN KEY (Order_ID) REFERENCES `ORDER`(Order_ID) ON DELETE CASCADE
);

CREATE TABLE DELIVERY (
    Del_ID INT AUTO_INCREMENT PRIMARY KEY,
    Order_ID INT NOT NULL,
    Branch_ID INT NOT NULL,
    Emp_ID INT NULL,
    Del_Type ENUM('Standard', 'Same-Day') NOT NULL,
    Del_SchedDate DATE NOT NULL,
    Del_SchedTime TIME NOT NULL,
    Del_ActualDate DATETIME NULL,
    Del_Status ENUM('Pending', 'Assigned', 'Out for Delivery', 'Delivered', 'Failed') DEFAULT 'Pending',
    Del_FeeCharged DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (Order_ID) REFERENCES `ORDER`(Order_ID) ON DELETE CASCADE,
    FOREIGN KEY (Branch_ID) REFERENCES BRANCH(Branch_ID),
    FOREIGN KEY (Emp_ID) REFERENCES EMPLOYEE(Emp_ID)
);

CREATE TABLE REFUND (
    Ref_ID INT AUTO_INCREMENT PRIMARY KEY,
    Order_ID INT NOT NULL,
    Pay_ID INT NOT NULL,
    Emp_ID INT NULL,
    Ref_Amount DECIMAL(10,2) NOT NULL,
    Ref_Reason TEXT NOT NULL,
    Ref_Date DATETIME DEFAULT CURRENT_TIMESTAMP,
    Ref_Status ENUM('Requested', 'Approved', 'Processed', 'Rejected') DEFAULT 'Requested',
    FOREIGN KEY (Order_ID) REFERENCES `ORDER`(Order_ID),
    FOREIGN KEY (Pay_ID) REFERENCES PAYMENT(Pay_ID),
    FOREIGN KEY (Emp_ID) REFERENCES EMPLOYEE(Emp_ID)
);

-- 3. Insert Sample Data

INSERT INTO BRANCH (Branch_Name, Branch_Address, Branch_City, Branch_Region, Branch_ContactNo) VALUES 
('Landers Alabang', 'Daang Hari Road', 'Las Pinas', 'Metro Manila', '09171234567'),
('Landers Cebu', 'Cardinal Rosales Ave (Minore Park)', 'Cebu City', 'Cebu', '09181234567'),
('Landers Davao', 'Davao City', 'Torres St, Poblacion District', 'Davao Region', '09191234567');

-- Password for all sample users is 'password123'
INSERT INTO EMPLOYEE (Branch_ID, Emp_FirstName, Emp_LastName, Emp_Email, Emp_Password, Emp_PhoneNumber, Emp_Role, Emp_DateHired) VALUES 
(1, 'Admin', 'User', 'admin@landers.ph', 'password123', '09171112222', 'Admin', '2023-01-15'),
(1, 'John', 'Staff', 'john@landers.ph', 'password123', '09172223333', 'Staff', '2023-02-20'),
(2, 'Jane', 'Manager', 'jane@landers.ph', 'password123', '09173334444', 'Admin', '2023-03-10'),
(2, 'Mark', 'Delivery', 'mark@landers.ph', 'password123', '09174445555', 'Delivery', '2023-04-05'),
(3, 'Paul', 'Staff', 'paul@landers.ph', 'password123', '09175556666', 'Staff', '2023-05-12'),
(3, 'Santi', 'Rider', 'santi@landers.ph', 'password123', '09176667777', 'Delivery', '2023-06-01'),
(1, 'Derrick', 'Alabang', 'derrick@landers.ph', 'password123', '09177778888', 'Delivery', '2024-01-10');

INSERT INTO MEMBER (Mem_FirstName, Mem_LastName, Mem_Email, Mem_Password, Mem_PhoneNumber, Mem_DOB, Mem_Address, Mem_DateJoined, Mem_ExpiryDate) VALUES 
('Alice', 'Smith', 'alice@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '09991112222', '1990-05-15', '123 Rizal Ave, Manila', '2023-06-01', '2024-06-01'),
('Bob', 'Jones', 'bob@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '09992223333', '1985-08-20', '456 Taft Ave, Pasay', '2023-07-15', '2024-07-15'),
('Charlie', 'Brown', 'charlie@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '09993334444', '1992-12-10', '789 EDSA, Quezon City', '2023-08-20', '2024-08-20'),
('Diana', 'Prince', 'diana@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '09994445555', '1988-03-25', '321 Makati Ave, Makati', '2023-09-10', '2024-09-10'),
('Eve', 'Davis', 'eve@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '09995556666', '1995-11-30', '654 Shaw Blvd, Mandaluyong', '2023-10-05', '2024-10-05'),
('Frank', 'Miller', 'frank@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '09996667777', '1980-07-14', '987 Ortigas Ave, Pasig', '2023-11-12', '2024-11-12'),
('Grace', 'Wilson', 'grace@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '09997778888', '1993-02-18', '147 C5 Road, Taguig', '2023-12-01', '2024-12-01'),
('Henry', 'Moore', 'henry@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '09998889999', '1987-09-22', '258 Marcos Hwy, Marikina', '2024-01-15', '2025-01-15'),
('Ivy', 'Taylor', 'ivy@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '09999990000', '1991-04-05', '369 Commonwealth, QC', '2024-02-20', '2025-02-20'),
('Jack', 'Anderson', 'jack@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '09990001111', '1989-10-12', '159 Alabang Zapote, Las Pinas', '2024-03-10', '2025-03-10');

INSERT INTO PRODUCT (Prod_Name, Prod_Desc, Prod_Category, Prod_Brand, Prod_Price, Prod_StockQty, Prod_ImageURL) VALUES 
('Kirkland Signature Paper Towels', '12 Rolls, 160 Sheets per roll', 'Household', 'Kirkland', '1695.00', 100, 'kirklandsignature.png'),
('Members Mark Bath Tissue', '45 Rolls, 2-Ply', 'Household', 'Members Mark', '1350.00', 80, 'membermark.png'),
('Spam Classic', '12 oz Can', 'Pantry', 'Hormel', '215.00', 200, 'spamclassic.png'),
('Nutella Hazelnut Spread', '35.2 oz Jar', 'Pantry', 'Ferrero', '585.00', 50, 'nutella.png'),
('Folgers Classic Roast Coffee', '51 oz Canister', 'Beverages', 'Folgers', '1150.00', 40, 'https://images.unsplash.com/photo-1559525839-b184a4d698c7?w=500'),
('Tide PODS Laundry Detergent', '112 Count', 'Household', 'Tide', '1850.00', 60, 'tidepods.png'),
('Quaker Oats Old Fashioned', '10 lbs Box', 'Pantry', 'Quaker', '890.00', 70, 'quakeroats.png'),
('Skippy Peanut Butter Creamy', '4 lbs Jar', 'Pantry', 'Skippy', '820.00', 85, 'skippy.png'),
('Lays Classic Potato Chips', '15.25 oz Bag', 'Snacks', 'Lays', '325.00', 120, 'laysclassic.png'),
('Oreo Chocolate Sandwich Cookies', '5.25 lbs Box', 'Snacks', 'Nabisco', '950.00', 90, 'https://images.unsplash.com/photo-1558961363-fa8fdf82db35?w=500'),
('Bounty Select-A-Size Paper Towels', '12 Rolls', 'Household', 'Bounty', '1950.00', 50, 'https://images.unsplash.com/photo-1584556812952-905ffd0c611a?w=500'),
('Dawn Ultra Dishwashing Liquid', '90 oz Bottle', 'Household', 'Dawn', '980.00', 110, 'dawndish.png'),
('Ziploc Sandwich Bags', '580 Count', 'Household', 'Ziploc', '950.00', 65, 'ziplocsand.png'),
('Glad Tall Kitchen Drawstring Bags', '140 Count', 'Household', 'Glad', '1250.00', 75, 'gladfroce.png'),
('Charmin Ultra Soft Toilet Paper', '30 Rolls', 'Household', 'Charmin', '2100.00', 45, 'charminultra.png'),
('Heinz Tomato Ketchup', '3 Pack, 44 oz Bottles', 'Pantry', 'Heinz', '680.00', 130, 'heinz.png'),
('Kraft Macaroni & Cheese', '18 Pack', 'Pantry', 'Kraft', '1450.00', 80, 'kraft.png'),
('Cheez-It Baked Snack Crackers', '3 lbs Box', 'Snacks', 'Sunshine', '850.00', 95, 'cheezit.png'),
('Gatorade Thirst Quencher', '28 Pack, 12 oz Bottles', 'Beverages', 'Gatorade', '1350.00', 55, 'gatorade.png'),
('Perrier Carbonated Mineral Water', '24 Pack, 16.9 oz Bottles', 'Beverages', 'Perrier', '1650.00', 40, 'perriercarbonated.png'),
('Gold Medal All Purpose Flour', '25 lbs Bag', 'Pantry', 'Gold Medal', '1100.00', 60, 'goldmedal.png'),
('Duracell AA Alkaline Batteries', '40 Count', 'Household', 'Duracell', '1550.00', 150, 'duracell.png'),
('Campbell’s Tomato Soup', '12 Pack, 10.75 oz Cans', 'Pantry', 'Campbells', '980.00', 85, 'campbell.png'),
('Red Bull Energy Drink', '24 Pack, 8.4 oz Cans', 'Beverages', 'Red Bull', '1920.00', 45, 'redbull.png'),
('Nature Valley Oats ‘n Honey Bars', '49 Count', 'Snacks', 'General Mills', '1150.00', 110, 'naturevalley.png'),
('Durex Pleasure Pack', '42 Count, Assorted Condoms', 'Health & Wellness', 'Durex', '1450.00', 120, 'durex.png'),
('Coca-Cola Classic Soda', '35 Pack, 12 oz Cans', 'Beverages', 'Coca-Cola', '950.00', 65, 'cocacola.png'),
('Nature Spring Purified Water', '40 Pack, 500ml Bottles', 'Beverages', 'Nature Spring', '420.00', 100, 'naturespring.png'),
('Monster Energy Zero Ultra', '24 Pack, 16 oz Cans (White)', 'Beverages', 'Monster', '2350.00', 40, 'monsterwhite.png'),
('Yakee Super Asim Bubble Gum', '25+2 Pieces per Pack', 'Snacks', 'Columbia', '35.00', 150, 'yakee.png'),
('Bobot Candy Coated Peanuts', '24 Packs per Bag', 'Snacks', 'Highland', '55.00', 120, 'bobot.png'),
('M&M''s Peanut Chocolate Candies', '62 oz Pantry Size Jug', 'Snacks', 'Mars', '1200.00', 80, 'https://images.unsplash.com/photo-1582236319803-c62580a8fb97?w=500'),
('Pringles Original Potato Crisps', '12 Pack', 'Snacks', 'Pringles', '850.00', 110, 'https://images.unsplash.com/photo-1613918501193-455b7f7e9151?w=500'),
('Snickers Full Size Chocolate Bars', '48 Count', 'Snacks', 'Snickers', '1850.00', 60, 'https://images.unsplash.com/photo-1623190823000-848099da7d5d?w=500'),
('Doritos Nacho Cheese Tortilla Chips', 'Party Size 14.5 oz', 'Snacks', 'Frito-Lay', '325.00', 140, 'https://images.unsplash.com/photo-1600952841320-db92ec4047ca?w=500'),
('Lindt Excellence 85% Cocoa Dark Chocolate', '12 Pack x 3.5 oz', 'Snacks', 'Lindt', '1650.00', 45, 'https://images.unsplash.com/photo-1549007994-cb92caebd54b?w=500'),
('Tropicana 100% Orange Juice', '2 Pack x 52 oz', 'Beverages', 'Tropicana', '650.00', 90, 'https://images.unsplash.com/photo-1600271886742-f049cd451bba?w=500'),
('Starbucks Frappuccino Vanilla', '15 Pack x 9.5 oz', 'Beverages', 'Starbucks', '1550.00', 60, 'https://images.unsplash.com/photo-1572119915967-31eb37257484?w=500'),
('Corona Extra Mexican Lager Beer', '24 Pack Bottles', 'Beverages', 'Corona', '2250.00', 100, 'https://images.unsplash.com/photo-1614315585038-f1f0a1490919?w=500'),
('Evian Natural Mineral Water', '12 Pack x 1 Liter', 'Beverages', 'Evian', '1200.00', 120, 'https://images.unsplash.com/photo-1523362628745-0c100150b504?w=500'),
('San Pellegrino Sparkling Water', '12 Pack x 750ml', 'Beverages', 'San Pellegrino', '1150.00', 80, 'https://images.unsplash.com/photo-1543363363-239ab88880e6?w=500'),
('Bounty Paper Towels Advanced', '12 Rolls', 'Household', 'Bounty', '1650.00', 70, 'https://images.unsplash.com/photo-1584556812952-905ffd0c611a?w=500'),
('Clorox Disinfecting Wipes', '5 Pack x 75 Wipes', 'Household', 'Clorox', '850.00', 150, 'https://images.unsplash.com/photo-1584813539806-2538b8d918c6?w=500'),
('Lysol Disinfectant Spray Crisp Linen', '4 Pack x 19 oz', 'Household', 'Lysol', '1450.00', 90, 'https://images.unsplash.com/photo-1585233158908-11f1816e812d?w=500'),
('Glad Trash Bags ForceFlex 13 Gallon', '140 Count', 'Household', 'Glad', '1250.00', 80, 'https://images.unsplash.com/photo-1604588523628-98e3575b6e08?w=500'),
('Fairy Original Dishwashing Liquid', '5 Liter Jug', 'Household', 'Fairy', '950.00', 110, 'https://images.unsplash.com/photo-1628148816644-8d48507850e0?w=500'),
('Centrum Silver Adults 50+ Multivitamin', '325 Tablets', 'Health & Wellness', 'Centrum', '1850.00', 55, 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=500'),
('Kirkland Signature Fish Oil 1000mg', '400 Softgels', 'Health & Wellness', 'Kirkland', '950.00', 80, 'https://images.unsplash.com/photo-1550572017-edb3036a4697?w=500'),
('Nature Made Vitamin C 1000mg', '300 Tablets', 'Health & Wellness', 'Nature Made', '1150.00', 95, 'https://images.unsplash.com/photo-1577401239170-897942555fb3?w=500'),
('Aveeno Daily Moisturizing Lotion', '2 Pack x 18 oz', 'Health & Wellness', 'Aveeno', '1350.00', 70, 'https://images.unsplash.com/photo-1556228578-8d89b6acd8f1?w=500'),
('Sensodyne Pronamel Gentle Whitening', '4 Pack x 4 oz', 'Health & Wellness', 'Sensodyne', '1250.00', 105, 'https://images.unsplash.com/photo-1559596328-9f20e3a6c22f?w=500');



INSERT INTO VOUCHER (Vou_Code, Vou_DisType, Vou_DisValue, Vou_MinOrderAmt, Vou_ExpiryDate) VALUES 
('WELCOME10', 'Percentage', 10.00, 1000.00, '2026-12-31'),
('MINUS500', 'Fixed', 500.00, 3000.00, '2026-12-31'),
('FREEGAS', 'Fixed', 200.00, 1500.00, '2026-12-31'),
('SUMMER20', 'Percentage', 20.00, 5000.00, '2026-08-31'),
('YEAREND', 'Fixed', 1000.00, 10000.00, '2026-12-31');

-- Add some sample orders
INSERT INTO `ORDER` (Mem_ID, Order_DeliveryAddr, Order_DeliverySched, Order_DeliveryMethod, Order_Status, Order_TotalAmount, Order_PaymentMethod) VALUES 
-- Order 1: Assigned to Alabang (Branch 1) - Manila Address
(1, '123 Rizal Ave, Manila', '2026-05-10 10:00:00', 'Standard', 'Delivered', 2700.00, 'Card'),
-- Order 2: Assigned to Cebu (Branch 2) - Cebu Address
(2, 'Sanjercasvil Road, Lahug, Cebu City', '2026-05-15 14:00:00', 'Same-Day', 'Pending', 1650.00, 'GCash'),
-- Order 3: Assigned to Davao (Branch 3) - Davao Address
(3, '456 San Pedro St, Davao City', '2026-05-16 09:00:00', 'Standard', 'Pending', 1500.00, 'Cash'),
-- Order 4: Assigned to Cebu (Branch 2) - Cebu Address
(1, 'Banilad, Cebu City', '2026-05-17 11:00:00', 'Standard', 'Pending', 900.00, 'Cash'),
-- Order 5: Assigned to Davao (Branch 3) - Davao Address
(2, 'Torres St, Poblacion District, Davao City', '2026-05-18 15:00:00', 'Same-Day', 'Pending', 2100.00, 'Card');

INSERT INTO ORDER_ITEM (Order_ID, Prod_ID, OrdItem_Qty, OrdItem_UnitPrice, OrdItem_Subtotal) VALUES 
(1, 1, 1, 1500.00, 1500.00),
(1, 2, 1, 1200.00, 1200.00),
(2, 6, 1, 1650.00, 1650.00),
(3, 1, 1, 1500.00, 1500.00),
(4, 5, 1, 850.00, 850.00),
(5, 1, 1, 1500.00, 1500.00),
(5, 4, 1, 450.00, 450.00);

INSERT INTO PAYMENT (Order_ID, Pay_Method, Pay_Amount, Pay_Status) VALUES 
(1, 'Card', 2700.00, 'Completed'),
(2, 'GCash', 1650.00, 'Pending'),
(3, 'Cash', 1500.00, 'Pending'),
(4, 'Cash', 850.00, 'Pending'),
(5, 'Card', 2100.00, 'Pending');

INSERT INTO DELIVERY (Order_ID, Branch_ID, Del_Type, Del_SchedDate, Del_SchedTime, Del_Status, Del_FeeCharged) VALUES 
(1, 1, 'Standard', '2026-05-10', '10:00:00', 'Delivered', 150.00),
(2, 2, 'Same-Day', '2026-05-15', '14:00:00', 'Pending', 250.00),
(3, 3, 'Standard', '2026-05-16', '09:00:00', 'Pending', 100.00),
(4, 2, 'Standard', '2026-05-17', '11:00:00', 'Pending', 150.00),
(5, 3, 'Same-Day', '2026-05-18', '15:00:00', 'Pending', 250.00);
