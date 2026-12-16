-- IronForge Fitness - one database for the store AND the admin panel (MySQL / MariaDB)
-- Import in phpMyAdmin (Import tab). It creates the `ironforge` database, tables and demo data.
-- Demo logins (password for all of them: Admin@123):
--   Admin    : admin@ironforge.pk  (or username  admin , or mobile 03001234567)  -> /admin/
--   Customer : ahmed.raza@example.com                                           -> store login

CREATE DATABASE IF NOT EXISTS ironforge CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ironforge;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS coupons, reviews, order_items, orders, customers, products, categories, admins;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  username VARCHAR(30) NOT NULL UNIQUE,
  email VARCHAR(150) NOT NULL UNIQUE,
  mobile VARCHAR(20) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'admin',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login DATETIME NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  slug VARCHAR(120) NOT NULL UNIQUE,
  description VARCHAR(500) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NULL,
  name VARCHAR(150) NOT NULL,
  sku VARCHAR(40) NOT NULL UNIQUE,
  description TEXT NULL,
  specs TEXT NULL,                       -- one specification per line ("Label: value")
  price DECIMAL(10,2) NOT NULL,
  old_price DECIMAL(10,2) NULL,          -- when set (and higher than price) the store shows a Sale tag
  stock INT NOT NULL DEFAULT 0,
  low_stock_threshold INT NOT NULL DEFAULT 5,
  image VARCHAR(255) NULL,               -- uploaded file name (uploads/products/)
  sizes VARCHAR(150) NULL,              -- comma separated variations
  colors VARCHAR(150) NULL,
  art VARCHAR(40) NULL,                  -- built-in illustration used when there is no uploaded image
  featured TINYINT(1) NOT NULL DEFAULT 0,
  status VARCHAR(10) NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_prod_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NULL,
  gender VARCHAR(10) NULL,
  dob DATE NULL,
  phone VARCHAR(20) NOT NULL,
  city VARCHAR(60) NOT NULL,
  address VARCHAR(255) NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  order_date DATETIME NOT NULL,
  status VARCHAR(15) NOT NULL DEFAULT 'pending',
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  shipping DECIMAL(10,2) NOT NULL DEFAULT 0,
  tax DECIMAL(10,2) NOT NULL DEFAULT 0,
  discount DECIMAL(10,2) NOT NULL DEFAULT 0,
  promo_code VARCHAR(30) NULL,
  total DECIMAL(12,2) NOT NULL,
  billing_address VARCHAR(255) NULL,
  payment_method VARCHAR(40) NOT NULL,
  ship_name VARCHAR(100) NULL,
  ship_phone VARCHAR(20) NULL,
  ship_city VARCHAR(60) NULL,
  shipping_address VARCHAR(255) NULL,
  CONSTRAINT fk_ord_cust FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  INDEX idx_ord_date (order_date),
  INDEX idx_ord_status (status)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NULL,
  product_name VARCHAR(150) NOT NULL,
  variant VARCHAR(100) NULL,
  quantity INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_oi_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE reviews (            -- product reviews AND general feedback (contact form)
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NULL,           -- NULL for guests who used the contact form
  guest_name VARCHAR(100) NULL,
  guest_email VARCHAR(150) NULL,
  product_id INT NULL,
  type VARCHAR(10) NOT NULL DEFAULT 'review',
  rating TINYINT NULL,
  subject VARCHAR(150) NULL,
  message TEXT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  admin_reply TEXT NULL,
  replied_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_rev_cust FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  CONSTRAINT fk_rev_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO admins (name, username, email, mobile, password_hash, role, is_active, created_at) VALUES ('Hadi ul Hassan','admin','admin@ironforge.pk','03001234567','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','admin',1,'2026-05-01 09:00:00');

INSERT INTO categories (name, slug, description, status, created_at) VALUES
('Weights','weights','Dumbbells, barbells, kettlebells and plates for strength training.','active','2026-05-02 10:00:00'),
('Cardio','cardio','Treadmills and small cardio gear for conditioning at home.','active','2026-05-02 10:00:00'),
('Benches & Racks','benches-racks','Benches and racks that make heavy lifting safe.','active','2026-05-02 10:00:00'),
('Accessories','accessories','Gloves, bands, shakers and everyday training extras.','active','2026-05-02 10:00:00'),
('Yoga & Recovery','yoga-recovery','Mats and rollers for mobility, stretching and recovery.','active','2026-05-02 10:00:00'),
('Supplements','supplements','Protein and nutrition to support your training.','active','2026-05-02 10:00:00');

INSERT INTO products (category_id, name, sku, description, specs, price, old_price, stock, low_stock_threshold, image, art, featured, status, created_at) VALUES
(1,'Hex Dumbbell Set 2 x 20 kg','IF-WGT-001','Rubber-coated hex dumbbells that will not roll away and protect your floor. Knurled chrome handles keep your grip secure on every rep.','Material: rubber-coated cast iron
Weight: 2 x 20 kg
Handle: knurled chrome
Warranty: 1 year',18500,22000,24,5,NULL,'dumbbell',1,'active','2026-05-05 11:00:00'),
(1,'Olympic Barbell 7 ft','IF-WGT-002','A 20 kg competition-style bar with smooth bushings and deep knurling, suited to squats, deadlifts and presses.','Length: 220 cm
Weight: 20 kg
Load capacity: 450 kg
Finish: black oxide',32000,NULL,9,3,NULL,'barbell',1,'active','2026-05-05 11:00:00'),
(1,'Cast Iron Kettlebell 16 kg','IF-WGT-003','A single-piece cast kettlebell with a wide handle for swings, goblet squats and Turkish get-ups.','Weight: 16 kg
Material: solid cast iron
Handle: powder-coated
Warranty: 6 months',6800,8200,4,5,NULL,'kettlebell',1,'active','2026-05-05 11:00:00'),
(2,'Foldable Home Treadmill','IF-CAR-001','A quiet 2.5 HP motor with 12 preset programs and a heart-rate sensor. Folds flat to slide under a bed or sofa.','Motor: 2.5 HP
Speed: 1 - 14 km/h
Belt: 110 x 40 cm
Max user weight: 120 kg',89000,99000,3,3,NULL,'treadmill',1,'active','2026-05-05 11:00:00'),
(3,'Adjustable Weight Bench','IF-BNR-001','A 7-position back pad and 3-position seat for flat, incline and decline work. Steel frame with thick foam padding.','Positions: 7 back / 3 seat
Capacity: 300 kg
Frame: 50 mm steel
Warranty: 1 year',24500,NULL,12,4,NULL,'bench',1,'active','2026-05-05 11:00:00'),
(5,'Non-Slip Yoga Mat 8 mm','IF-YGR-001','An 8 mm cushioned mat with a textured surface that grips in hot, sweaty sessions. Includes a carry strap.','Size: 183 x 61 cm
Thickness: 8 mm
Material: TPE
Includes: carry strap',3200,NULL,40,8,NULL,'mat',1,'active','2026-05-05 11:00:00'),
(4,'Leather Lifting Gloves','IF-ACC-001','Padded palms and a wrist strap for heavy sets. Ventilated fingers keep hands cool.','Sizes: S / M / L / XL
Material: leather + mesh
Wrist support: adjustable strap
Care: hand wash',2400,2900,35,8,NULL,'gloves',0,'active','2026-05-05 11:00:00'),
(4,'Resistance Bands (Set of 5)','IF-ACC-002','Five loop bands from light to extra heavy. Use them for warm-ups, mobility and assisted pull-ups.','Levels: 5
Resistance: 5 - 50 kg
Material: natural latex
Includes: pouch',2900,NULL,28,8,NULL,'bands',0,'active','2026-05-05 11:00:00'),
(2,'Speed Jump Rope','IF-CAR-002','A steel-cable rope with ball-bearing handles for fast, tangle-free skipping. Length adjusts to your height.','Cable: coated steel
Length: adjustable up to 300 cm
Handles: non-slip foam
Warranty: 3 months',1200,NULL,60,10,NULL,'rope',0,'active','2026-05-05 11:00:00'),
(4,'Protein Shaker 700 ml','IF-ACC-003','A leak-proof shaker with a stainless mixing ball and a flip cap. BPA-free and dishwasher safe.','Capacity: 700 ml
Material: BPA-free plastic
Mixer: stainless steel ball
Colour: smoke black',950,NULL,80,15,NULL,'shaker',0,'active','2026-05-05 11:00:00'),
(5,'High-Density Foam Roller','IF-YGR-002','A firm 45 cm roller for releasing tight quads, back and calves after a hard session.','Length: 45 cm
Diameter: 14 cm
Material: EVA foam
Max load: 150 kg',2600,3100,18,6,NULL,'roller',0,'active','2026-05-05 11:00:00'),
(1,'Bumper Weight Plate 20 kg','IF-WGT-004','A rubber bumper plate that is safe to drop. Fits any 50 mm Olympic bar, with a steel insert for a snug fit.','Weight: 20 kg each
Bore: 50 mm
Material: rubber + steel insert
Sold as: 1 plate',11500,NULL,0,6,NULL,'plate',0,'active','2026-05-05 11:00:00'),
(3,'Power Rack with Spotter Arms','IF-BNR-002','A four-post power rack with safety spotter arms for squats and presses, so you can train heavy alone.','Frame: 70 x 70 mm steel
Height: 215 cm
Capacity: 450 kg
Includes: J-hooks, spotter arms',89000,NULL,5,2,NULL,'bench',0,'active','2026-05-05 11:00:00'),
(6,'Whey Protein 2 kg (Chocolate)','IF-SUP-001','Chocolate whey protein with 25 g of protein per scoop and low sugar. Mixes easily in a shaker.','Size: 2 kg (66 servings)
Protein: 25 g per scoop
Flavour: chocolate
Storage: cool, dry place',14500,NULL,2,5,NULL,'bottle',0,'active','2026-05-05 11:00:00');

INSERT INTO customers (name, email, password_hash, gender, dob, phone, city, address, created_at) VALUES
('Ahmed Raza','ahmed.raza@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Male','1998-06-19','0308560774','Lahore','House 116, Block C, Lahore','2026-05-10 12:00:00'),
('Fatima Noor','fatima.noor@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Female','1995-01-26','0315491917','Karachi','House 172, Block H, Karachi','2026-05-19 12:00:00'),
('Ali Hassan','ali.hassan@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Male','1991-06-03','0304665779','Islamabad','House 161, Block A, Islamabad','2026-05-28 12:00:00'),
('Ayesha Khan','ayesha.khan@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Female','1991-08-23','0347745564','Lahore','House 156, Block C, Lahore','2026-06-06 12:00:00'),
('Usman Tariq','usman.tariq@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Male','1990-02-13','0328680923','Faisalabad','House 169, Block A, Faisalabad','2026-06-15 12:00:00'),
('Sana Malik','sana.malik@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Female','1991-08-23','0326094176','Rawalpindi','House 149, Block F, Rawalpindi','2026-06-24 12:00:00'),
('Bilal Ahmad','bilal.ahmad@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Male','2001-11-12','0307323553','Multan','House 36, Block I, Multan','2026-07-03 12:00:00'),
('Hira Saeed','hira.saeed@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Female','1990-09-08','0342639940','Lahore','House 87, Block D, Lahore','2026-07-12 12:00:00'),
('Zain Abbas','zain.abbas@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Male','1993-01-13','0307136337','Karachi','House 51, Block D, Karachi','2026-07-21 12:00:00'),
('Maryam Iqbal','maryam.iqbal@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Female','1994-10-05','0314295279','Peshawar','House 30, Block D, Peshawar','2026-07-30 12:00:00'),
('Hamza Sheikh','hamza.sheikh@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Male','1999-10-04','0346597033','Lahore','House 95, Block B, Lahore','2026-08-08 12:00:00'),
('Nimra Aslam','nimra.aslam@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Female','1997-03-18','0337367990','Islamabad','House 189, Block F, Islamabad','2026-08-17 12:00:00'),
('Daniyal Butt','daniyal.butt@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Male','1996-10-27','0338476736','Gujranwala','House 35, Block H, Gujranwala','2026-08-26 12:00:00'),
('Iqra Javed','iqra.javed@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Female','1996-04-23','0309040289','Karachi','House 168, Block D, Karachi','2026-09-04 12:00:00'),
('Talha Mehmood','talha.mehmood@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Male','1991-05-03','0329332401','Sialkot','House 120, Block F, Sialkot','2026-09-13 12:00:00'),
('Rabia Anwar','rabia.anwar@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Female','1993-05-25','0317104408','Lahore','House 218, Block A, Lahore','2026-09-22 12:00:00'),
('Saad Qureshi','saad.qureshi@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Male','1991-07-24','0345411401','Faisalabad','House 135, Block C, Faisalabad','2026-10-01 12:00:00'),
('Khadija Rauf','khadija.rauf@example.com','$2y$10$oqCV7PpppT.bCgGgNzzou.COFV8aY3YbuTxGHfMZaL0WXbCNAi3MG','Female','1995-06-12','0346226277','Multan','House 228, Block B, Multan','2026-10-10 12:00:00');

INSERT INTO orders (customer_id, order_date, status, subtotal, shipping, tax, total, payment_method, ship_name, ship_phone, ship_city, shipping_address) VALUES
(11,'2026-06-30 22:37:00','delivered',96200,0,4810,101010,'Cash on Delivery','Hamza Sheikh','0346597033','Lahore','House 95, Block B, Lahore'),
(14,'2026-07-04 07:23:00','delivered',2600,500,130,3230,'Cash on Delivery','Iqra Javed','0309040289','Karachi','House 168, Block D, Karachi'),
(5,'2026-07-04 23:56:00','delivered',39400,0,1970,41370,'Cash on Delivery','Usman Tariq','0328680923','Faisalabad','House 169, Block A, Faisalabad'),
(3,'2026-07-12 04:40:00','delivered',40200,0,2010,42210,'Cash on Delivery','Ali Hassan','0304665779','Islamabad','House 161, Block A, Islamabad'),
(11,'2026-07-13 08:03:00','cancelled',2600,500,130,3230,'Card','Hamza Sheikh','0346597033','Lahore','House 95, Block B, Lahore'),
(9,'2026-07-16 22:32:00','delivered',29000,0,1450,30450,'JazzCash / Easypaisa','Zain Abbas','0307136337','Karachi','House 51, Block D, Karachi'),
(16,'2026-07-22 06:13:00','delivered',145700,0,7285,152985,'JazzCash / Easypaisa','Rabia Anwar','0317104408','Lahore','House 218, Block A, Lahore'),
(3,'2026-07-30 04:00:00','delivered',91900,0,4595,96495,'Cash on Delivery','Ali Hassan','0304665779','Islamabad','House 161, Block A, Islamabad'),
(12,'2026-07-31 23:04:00','delivered',14500,500,725,15725,'Cash on Delivery','Nimra Aslam','0337367990','Islamabad','House 189, Block F, Islamabad'),
(2,'2026-08-01 02:01:00','delivered',25600,0,1280,26880,'Cash on Delivery','Fatima Noor','0315491917','Karachi','House 172, Block H, Karachi'),
(15,'2026-08-05 07:16:00','cancelled',2400,500,120,3020,'Card','Talha Mehmood','0329332401','Sialkot','House 120, Block F, Sialkot'),
(1,'2026-08-06 02:12:00','delivered',27100,0,1355,28455,'Cash on Delivery','Ahmed Raza','0308560774','Lahore','House 116, Block C, Lahore'),
(4,'2026-08-06 05:16:00','delivered',13600,500,680,14780,'Card','Ayesha Khan','0347745564','Lahore','House 156, Block C, Lahore'),
(4,'2026-08-18 01:43:00','delivered',3800,500,190,4490,'Cash on Delivery','Ayesha Khan','0347745564','Lahore','House 156, Block C, Lahore'),
(8,'2026-08-18 03:35:00','delivered',6400,500,320,7220,'JazzCash / Easypaisa','Hira Saeed','0342639940','Lahore','House 87, Block D, Lahore'),
(5,'2026-08-18 23:48:00','delivered',93800,0,4690,98490,'Cash on Delivery','Usman Tariq','0328680923','Faisalabad','House 169, Block A, Faisalabad'),
(13,'2026-08-23 02:21:00','delivered',1200,500,60,1760,'Cash on Delivery','Daniyal Butt','0338476736','Gujranwala','House 35, Block H, Gujranwala'),
(4,'2026-08-25 06:51:00','delivered',103100,0,5155,108255,'JazzCash / Easypaisa','Ayesha Khan','0347745564','Lahore','House 156, Block C, Lahore'),
(17,'2026-08-26 01:24:00','delivered',7200,500,360,8060,'Cash on Delivery','Saad Qureshi','0345411401','Faisalabad','House 135, Block C, Faisalabad'),
(17,'2026-08-27 22:53:00','delivered',2600,500,130,3230,'Card','Saad Qureshi','0345411401','Faisalabad','House 135, Block C, Faisalabad'),
(8,'2026-08-30 06:27:00','delivered',3200,500,160,3860,'Cash on Delivery','Hira Saeed','0342639940','Lahore','House 87, Block D, Lahore'),
(7,'2026-08-31 08:04:00','delivered',89000,0,4450,93450,'Card','Bilal Ahmad','0307323553','Multan','House 36, Block I, Multan'),
(14,'2026-09-01 23:52:00','delivered',45200,0,2260,47460,'JazzCash / Easypaisa','Iqra Javed','0309040289','Karachi','House 168, Block D, Karachi'),
(5,'2026-09-02 05:34:00','delivered',76700,0,3835,80535,'JazzCash / Easypaisa','Usman Tariq','0328680923','Faisalabad','House 169, Block A, Faisalabad'),
(6,'2026-09-05 23:18:00','delivered',38800,0,1940,40740,'Card','Sana Malik','0326094176','Rawalpindi','House 149, Block F, Rawalpindi'),
(1,'2026-09-08 05:36:00','delivered',24500,500,1225,26225,'Card','Ahmed Raza','0308560774','Lahore','House 116, Block C, Lahore'),
(10,'2026-09-10 22:52:00','delivered',90900,0,4545,95445,'Cash on Delivery','Maryam Iqbal','0314295279','Peshawar','House 30, Block D, Peshawar'),
(15,'2026-09-14 01:29:00','delivered',91900,0,4595,96495,'Cash on Delivery','Talha Mehmood','0329332401','Sialkot','House 120, Block F, Sialkot'),
(12,'2026-09-14 06:42:00','delivered',6800,500,340,7640,'Cash on Delivery','Nimra Aslam','0337367990','Islamabad','House 189, Block F, Islamabad'),
(12,'2026-09-19 23:42:00','delivered',950,500,48,1498,'JazzCash / Easypaisa','Nimra Aslam','0337367990','Islamabad','House 189, Block F, Islamabad'),
(3,'2026-09-20 22:35:00','delivered',37000,0,1850,38850,'Card','Ali Hassan','0304665779','Islamabad','House 161, Block A, Islamabad'),
(16,'2026-09-22 22:22:00','delivered',58400,0,2920,61320,'Card','Rabia Anwar','0317104408','Lahore','House 218, Block A, Lahore'),
(7,'2026-09-24 06:38:00','delivered',950,500,48,1498,'Cash on Delivery','Bilal Ahmad','0307323553','Multan','House 36, Block I, Multan'),
(17,'2026-09-27 04:18:00','delivered',3600,500,180,4280,'Cash on Delivery','Saad Qureshi','0345411401','Faisalabad','House 135, Block C, Faisalabad'),
(1,'2026-10-02 01:11:00','delivered',18500,500,925,19925,'Card','Ahmed Raza','0308560774','Lahore','House 116, Block C, Lahore'),
(6,'2026-10-12 22:44:00','delivered',24500,500,1225,26225,'JazzCash / Easypaisa','Sana Malik','0326094176','Rawalpindi','House 149, Block F, Rawalpindi'),
(16,'2026-10-17 01:21:00','delivered',11500,500,575,12575,'Cash on Delivery','Rabia Anwar','0317104408','Lahore','House 218, Block A, Lahore'),
(13,'2026-10-19 23:48:00','delivered',97700,0,4885,102585,'Card','Daniyal Butt','0338476736','Gujranwala','House 35, Block H, Gujranwala'),
(16,'2026-10-27 03:35:00','delivered',2850,500,142,3492,'Cash on Delivery','Rabia Anwar','0317104408','Lahore','House 218, Block A, Lahore'),
(15,'2026-11-06 05:44:00','delivered',14200,500,710,15410,'Cash on Delivery','Talha Mehmood','0329332401','Sialkot','House 120, Block F, Sialkot'),
(16,'2026-11-09 23:53:00','delivered',950,500,48,1498,'Cash on Delivery','Rabia Anwar','0317104408','Lahore','House 218, Block A, Lahore'),
(1,'2026-11-17 04:00:00','processing',96200,0,4810,101010,'Cash on Delivery','Ahmed Raza','0308560774','Lahore','House 116, Block C, Lahore'),
(13,'2026-11-17 07:22:00','processing',1900,500,95,2495,'Card','Daniyal Butt','0338476736','Gujranwala','House 35, Block H, Gujranwala'),
(14,'2026-11-17 08:54:00','shipped',10200,500,510,11210,'Cash on Delivery','Iqra Javed','0309040289','Karachi','House 168, Block D, Karachi'),
(12,'2026-11-18 05:25:00','shipped',13600,500,680,14780,'Cash on Delivery','Nimra Aslam','0337367990','Islamabad','House 189, Block F, Islamabad'),
(6,'2026-11-20 01:46:00','pending',89000,0,4450,93450,'JazzCash / Easypaisa','Sana Malik','0326094176','Rawalpindi','House 149, Block F, Rawalpindi'),
(4,'2026-11-22 03:41:00','pending',24300,500,1215,26015,'Cash on Delivery','Ayesha Khan','0347745564','Lahore','House 156, Block C, Lahore'),
(4,'2026-11-22 07:34:00','pending',34400,0,1720,36120,'Cash on Delivery','Ayesha Khan','0347745564','Lahore','House 156, Block C, Lahore');

INSERT INTO order_items (order_id, product_id, product_name, quantity, price) VALUES
(1,7,'Leather Lifting Gloves',3,2400),
(1,13,'Power Rack with Spotter Arms',1,89000),
(2,11,'High-Density Foam Roller',1,2600),
(3,7,'Leather Lifting Gloves',1,2400),
(3,1,'Hex Dumbbell Set 2 x 20 kg',2,18500),
(4,6,'Non-Slip Yoga Mat 8 mm',1,3200),
(4,1,'Hex Dumbbell Set 2 x 20 kg',2,18500),
(5,11,'High-Density Foam Roller',1,2600),
(6,14,'Whey Protein 2 kg (Chocolate)',2,14500),
(7,1,'Hex Dumbbell Set 2 x 20 kg',3,18500),
(7,9,'Speed Jump Rope',1,1200),
(7,13,'Power Rack with Spotter Arms',1,89000),
(8,8,'Resistance Bands (Set of 5)',1,2900),
(8,4,'Foldable Home Treadmill',1,89000),
(9,14,'Whey Protein 2 kg (Chocolate)',1,14500),
(10,12,'Bumper Weight Plate 20 kg',2,11500),
(10,11,'High-Density Foam Roller',1,2600),
(11,7,'Leather Lifting Gloves',1,2400),
(12,5,'Adjustable Weight Bench',1,24500),
(12,11,'High-Density Foam Roller',1,2600),
(13,3,'Cast Iron Kettlebell 16 kg',2,6800),
(14,9,'Speed Jump Rope',1,1200),
(14,11,'High-Density Foam Roller',1,2600),
(15,6,'Non-Slip Yoga Mat 8 mm',2,3200),
(16,7,'Leather Lifting Gloves',2,2400),
(16,4,'Foldable Home Treadmill',1,89000),
(17,9,'Speed Jump Rope',1,1200),
(18,12,'Bumper Weight Plate 20 kg',1,11500),
(18,4,'Foldable Home Treadmill',1,89000),
(18,11,'High-Density Foam Roller',1,2600),
(19,7,'Leather Lifting Gloves',3,2400),
(20,11,'High-Density Foam Roller',1,2600),
(21,6,'Non-Slip Yoga Mat 8 mm',1,3200),
(22,13,'Power Rack with Spotter Arms',1,89000),
(23,11,'High-Density Foam Roller',3,2600),
(23,8,'Resistance Bands (Set of 5)',1,2900),
(23,12,'Bumper Weight Plate 20 kg',3,11500),
(24,5,'Adjustable Weight Bench',1,24500),
(24,14,'Whey Protein 2 kg (Chocolate)',3,14500),
(24,8,'Resistance Bands (Set of 5)',3,2900),
(25,3,'Cast Iron Kettlebell 16 kg',1,6800),
(25,2,'Olympic Barbell 7 ft',1,32000),
(26,5,'Adjustable Weight Bench',1,24500),
(27,10,'Protein Shaker 700 ml',2,950),
(27,13,'Power Rack with Spotter Arms',1,89000),
(28,8,'Resistance Bands (Set of 5)',1,2900),
(28,13,'Power Rack with Spotter Arms',1,89000),
(29,3,'Cast Iron Kettlebell 16 kg',1,6800),
(30,10,'Protein Shaker 700 ml',1,950),
(31,1,'Hex Dumbbell Set 2 x 20 kg',2,18500),
(32,11,'High-Density Foam Roller',3,2600),
(32,3,'Cast Iron Kettlebell 16 kg',2,6800),
(32,1,'Hex Dumbbell Set 2 x 20 kg',2,18500),
(33,10,'Protein Shaker 700 ml',1,950),
(34,9,'Speed Jump Rope',3,1200),
(35,1,'Hex Dumbbell Set 2 x 20 kg',1,18500),
(36,5,'Adjustable Weight Bench',1,24500),
(37,12,'Bumper Weight Plate 20 kg',1,11500),
(38,8,'Resistance Bands (Set of 5)',3,2900),
(38,4,'Foldable Home Treadmill',1,89000),
(39,10,'Protein Shaker 700 ml',3,950),
(40,6,'Non-Slip Yoga Mat 8 mm',2,3200),
(40,11,'High-Density Foam Roller',3,2600),
(41,10,'Protein Shaker 700 ml',1,950),
(42,13,'Power Rack with Spotter Arms',1,89000),
(42,7,'Leather Lifting Gloves',3,2400),
(43,10,'Protein Shaker 700 ml',2,950),
(44,9,'Speed Jump Rope',2,1200),
(44,11,'High-Density Foam Roller',3,2600),
(45,3,'Cast Iron Kettlebell 16 kg',2,6800),
(46,4,'Foldable Home Treadmill',1,89000),
(47,1,'Hex Dumbbell Set 2 x 20 kg',1,18500),
(47,8,'Resistance Bands (Set of 5)',2,2900),
(48,7,'Leather Lifting Gloves',1,2400),
(48,2,'Olympic Barbell 7 ft',1,32000);

INSERT INTO reviews (customer_id, guest_name, guest_email, product_id, type, rating, subject, message, status, admin_reply, replied_at, created_at) VALUES
(1,NULL,NULL,1,'review',5,'Solid grip','Rubber coating is thick and the knurling is exactly what I wanted. No rolling on the floor.','approved','Thanks Ahmed! Glad they work well in your home gym.','2026-11-21 09:00:00','2026-11-21 09:00:00'),
(2,NULL,NULL,2,'review',5,'Proper competition feel','Smooth spin and deep knurling. Holds 200 kg without any whip problems.','approved',NULL,NULL,'2026-11-18 08:00:00'),
(3,NULL,NULL,4,'review',4,'Quiet and folds flat','Motor is quiet. Assembly took an hour but it fits under my bed now.','approved',NULL,NULL,'2026-11-15 07:00:00'),
(5,NULL,NULL,5,'review',4,'Sturdy bench','No wobble at all with heavy dumbbells. Pad is firm, which I like.','approved',NULL,NULL,'2026-11-12 06:00:00'),
(6,NULL,NULL,6,'review',5,'Great grip','Does not slip even in summer. The carry strap is a nice extra.','approved',NULL,NULL,'2026-11-09 05:00:00'),
(7,NULL,NULL,7,'review',3,'Good but runs small','Padding is good, but order one size up.','approved','Thanks for the tip - we have added a size note to the product page.','2026-11-06 04:00:00','2026-11-06 04:00:00'),
(8,NULL,NULL,8,'review',5,'Great value','All five bands arrived with a pouch. Very good for warm-ups.','approved',NULL,NULL,'2026-11-03 03:00:00'),
(9,NULL,NULL,3,'review',4,'Heavy and well finished','Handle is comfortable for swings. Paint chipped slightly after a week.','approved',NULL,NULL,'2026-10-31 02:00:00'),
(10,NULL,NULL,11,'review',5,'Firm roller','Exactly what I needed for my quads after leg day.','approved',NULL,NULL,'2026-10-28 01:00:00'),
(11,NULL,NULL,10,'review',4,'Does not leak','Mixing ball works well. Cap is a little tight at first.','approved',NULL,NULL,'2026-10-25 00:00:00'),
(12,NULL,NULL,9,'review',4,'Fast rope','Fast and smooth. Wish the handles were slightly longer.','pending',NULL,NULL,'2026-10-21 23:00:00'),
(13,NULL,NULL,14,'review',2,'Too sweet','Taste is too sweet for me, but mixing is good.','pending',NULL,NULL,'2026-10-18 22:00:00'),
(14,NULL,NULL,13,'review',5,'Safe and solid','Spotter arms saved me once already. Very stable frame.','approved',NULL,NULL,'2026-10-15 21:00:00'),
(15,NULL,NULL,12,'review',4,'Good plates','Bounce is minimal and they are quiet when dropped.','pending',NULL,NULL,'2026-10-12 20:00:00'),
(16,NULL,NULL,1,'review',5,'Fast delivery','Arrived in two days to Lahore, well packed.','approved',NULL,NULL,'2026-10-09 19:00:00'),
(17,NULL,NULL,2,'review',4,'Good bar','A little stiff when new, but fine after a week of use.','pending',NULL,NULL,'2026-10-06 18:00:00'),
(NULL,'Sara Waheed','sara.waheed@example.com',NULL,'feedback',NULL,'Home gym advice','Can you help me plan a home gym for a 10x12 ft room with a Rs. 150,000 budget?','pending',NULL,NULL,'2026-11-21 09:00:00'),
(NULL,'Imran Shah','imran.shah@example.com',NULL,'feedback',NULL,'Great service','Ordered a kettlebell and the support team called to confirm. Very professional.','approved',NULL,NULL,'2026-11-19 09:00:00'),
(NULL,'Adeel Farooq','adeel.f@example.com',NULL,'feedback',NULL,'Delivery to Quetta?','Do you deliver to Quetta, and how long does it usually take?','pending',NULL,NULL,'2026-11-17 09:00:00');

CREATE TABLE coupons (
  code VARCHAR(30) PRIMARY KEY,
  percent INT NOT NULL,
  min_subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;
INSERT INTO coupons (code, percent, min_subtotal) VALUES ('IRON10', 10, 0), ('FORGE15', 15, 20000);

UPDATE products SET sizes='S,M,L,XL', colors='Black,Red' WHERE art='gloves';
UPDATE products SET colors='Black,Blue,Purple' WHERE art='mat';
UPDATE products SET sizes='Light,Medium,Heavy' WHERE art='bands';
UPDATE products SET colors='Smoke black,Clear' WHERE art='shaker';
UPDATE products SET colors='Black,Blue' WHERE art='roller';
