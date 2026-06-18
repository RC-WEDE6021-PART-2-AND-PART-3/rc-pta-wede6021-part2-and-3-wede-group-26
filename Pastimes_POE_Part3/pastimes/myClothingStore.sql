-- ============================================================
-- myClothingStore.sql  –  Pastimes ClothingStore Database
-- Complete DDL + 30 entries per base table + image assignments
-- Import: phpMyAdmin > Import this file
-- ============================================================
SET SQL_MODE   = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;

DROP DATABASE IF EXISTS `ClothingStore`;
CREATE DATABASE `ClothingStore` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ClothingStore`;

-- ── tblUser ──────────────────────────────────────────────────
CREATE TABLE `tblUser` (
  `user_id`     INT NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(100) NOT NULL,
  `email`       VARCHAR(150) NOT NULL,
  `username`    VARCHAR(50)  NOT NULL,
  `password`    VARCHAR(255) NOT NULL COMMENT 'MD5 hash',
  `role`        ENUM('buyer','seller','admin') NOT NULL DEFAULT 'buyer',
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_email`    (`email`),
  UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- All passwords = "Password1" → MD5: 29ef52e7563626a96cea7f4b4085c124
INSERT INTO `tblUser` (`name`,`email`,`username`,`password`,`role`,`is_verified`) VALUES
('John Doe',        'john.doe@abc.co.za',        'johndoe',    '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Jane Smith',      'jane.smith@gmail.com',       'janesmith',  '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Michael Johnson', 'm.johnson@outlook.com',      'mikejohn',   '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Sarah Williams',  'sarah.w@yahoo.com',          'sarahw',     '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('David Brown',     'david.brown@webmail.co.za',  'davidb',     '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Thabo Nkosi',     'thabo.nkosi@gmail.com',      'thabonkosi', '29ef52e7563626a96cea7f4b4085c124','seller',1),
('Zanele Mokoena',  'zanele.m@abc.co.za',         'zanelem',    '29ef52e7563626a96cea7f4b4085c124','seller',1),
('Sipho Dlamini',   'sipho.d@gmail.com',          'siphod',     '29ef52e7563626a96cea7f4b4085c124','seller',1),
('Lerato Khumalo',  'lerato.k@outlook.com',       'leratokk',   '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Emma van der Berg','emma.vdb@gmail.com',        'emmavdb',    '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Nomsa Zulu',      'nomsa.z@yahoo.com',          'nomsaz',     '29ef52e7563626a96cea7f4b4085c124','seller',1),
('Peter Molefe',    'peter.m@abc.co.za',          'peterm',     '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Aisha Patel',     'aisha.p@gmail.com',          'aishap',     '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Kabelo Sithole',  'kabelo.s@webmail.co.za',     'kabelos',    '29ef52e7563626a96cea7f4b4085c124','seller',1),
('Lisa Ferreira',   'lisa.f@gmail.com',           'lisaf',      '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Chris Ndlovu',    'chris.n@outlook.com',        'chrisn',     '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Mpho Tau',        'mpho.t@gmail.com',           'mphot',      '29ef52e7563626a96cea7f4b4085c124','seller',1),
('Grace Botha',     'grace.b@abc.co.za',          'graceb',     '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('James Tshilidzi', 'james.ts@gmail.com',         'jamests',    '29ef52e7563626a96cea7f4b4085c124','buyer', 0),
('Fatima Adams',    'fatima.a@yahoo.com',         'fatimaa',    '29ef52e7563626a96cea7f4b4085c124','buyer', 0),
('Ruan Pretorius',  'ruan.p@gmail.com',           'ruanp',      '29ef52e7563626a96cea7f4b4085c124','seller',1),
('Nandi Mthembu',   'nandi.m@abc.co.za',          'nandim',     '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Andile Mahlangu', 'andile.mah@gmail.com',       'andilem',    '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Sonia Burger',    'sonia.b@webmail.co.za',      'soniab',     '29ef52e7563626a96cea7f4b4085c124','seller',1),
('Lebo Mokoena',    'lebo.mk@gmail.com',          'lebomk',     '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Tebogo Ntuli',    'tebogo.n@outlook.com',       'tebogon',    '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Dineo Sello',     'dineo.s@gmail.com',          'dineos',     '29ef52e7563626a96cea7f4b4085c124','seller',1),
('Werner Steyn',    'werner.st@abc.co.za',        'wernerst',   '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Palesa Moremi',   'palesa.mor@gmail.com',       'palesam',    '29ef52e7563626a96cea7f4b4085c124','buyer', 1),
('Blessing Okafor', 'blessing.ok@yahoo.com',      'blessingok', '29ef52e7563626a96cea7f4b4085c124','buyer', 1);

-- ── tblAdmin ─────────────────────────────────────────────────
CREATE TABLE `tblAdmin` (
  `admin_id`   INT NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(150) NOT NULL,
  `username`   VARCHAR(50)  NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `uq_admin_email`    (`email`),
  UNIQUE KEY `uq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `tblAdmin` (`name`,`email`,`username`,`password`) VALUES
('Administrator','admin@pastimes.co.za','admin',      md5('Admin@1234')),
('Super Admin',  'super@pastimes.co.za','superadmin', md5('Super@1234'));

-- ── tblClothes ───────────────────────────────────────────────
-- Images are stored in the /Images/ folder
-- Named images: Denim.jpg, Coat woman.jpg, handbag.jpg, Silk dress.jpg,
--               cashmere sweater.jpg, wide leg trousers.jpg,
--               vintage sunglasses.jpg, women blazer.jpg
-- item_* = uploaded via sell.php
CREATE TABLE `tblClothes` (
  `clothes_id`      INT NOT NULL AUTO_INCREMENT,
  `seller_id`       INT NOT NULL,
  `name`            VARCHAR(150)  NOT NULL,
  `brand`           VARCHAR(80)   NOT NULL,
  `category`        VARCHAR(60)   NOT NULL,
  `size`            VARCHAR(20)   NOT NULL,
  `condition_label` ENUM('Like New','Excellent','Good','Fair') NOT NULL DEFAULT 'Good',
  `price`           DECIMAL(10,2) NOT NULL,
  `description`     TEXT          NOT NULL,
  `image`           VARCHAR(255)  DEFAULT 'placeholder.jpg',
  `is_sold`         TINYINT(1)    NOT NULL DEFAULT 0,
  `created_at`      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`clothes_id`),
  KEY `idx_seller` (`seller_id`),
  CONSTRAINT `fk_clothes_seller` FOREIGN KEY (`seller_id`) REFERENCES `tblUser`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `tblClothes` (`seller_id`,`name`,`brand`,`category`,`size`,`condition_label`,`price`,`description`,`image`) VALUES
(6, 'Vintage Denim Jacket',   'Levi\'s',   'Jackets',    'M',       'Excellent','350.00','Classic vintage Levi\'s denim jacket. Authentic 80s piece with beautiful fading. Chest 21", length 24". No stains or tears.',                    'Denim.jpg'),
(6, 'Classic Wool Coat',      'Woolworths','Jackets',    'L',       'Like New', '480.00','Barely worn wool blend coat from Woolworths. Perfect for winter. Warm and elegant. Purchased 6 months ago.',                                      'Coat woman.jpg'),
(7, 'Designer Leather Bag',   'Truworths', 'Accessories','One Size','Good',     '620.00','Genuine leather tote bag. Minor wear on handles. Large and functional with inner pockets.',                                                       'handbag.jpg'),
(7, 'Silk Floral Dress',      'Zara',      'Dresses',    'S',       'Excellent','280.00','Beautiful silk-blend floral dress. Worn twice. No damage or stains. Perfect for summer occasions.',                                              'Silk dress.jpg'),
(8, 'Cashmere Sweater',       'H&M',       'Shirts',     'M',       'Good',     '390.00','Soft cashmere-blend sweater. Slight pilling under arms, otherwise excellent condition. Warm and stylish.',                                       'cashmere sweater.jpg'),
(8, 'Wide Leg Trousers',      'Cotton On', 'Pants',      'L',       'Like New', '240.00','Trendy wide-leg trousers. Bought and never worn. Tags still attached. Comfortable high-waist fit.',                                              'wide leg trousers.jpg'),
(11,'Vintage Sunglasses',     'Ray-Ban',   'Accessories','One Size','Good',     '150.00','Retro Ray-Ban style sunglasses. Small scratch on left lens, barely visible. Great vintage style.',                                               'vintage sunglasses.jpg'),
(11,'Women Blazer',           'Markham',   'Jackets',    'M',       'Like New', '420.00','Smart casual women blazer. Perfect for office or events. Worn twice only. Excellent shape.',                                                     'women blazer.jpg'),
(14,'Midi Skirt',             'Woolworths','Dresses',    'S',       'Excellent','190.00','A-line midi skirt in navy blue. No faults whatsoever. Excellent condition throughout.',                                                          'item_69f8831e42b149.75080497.jpg'),
(14,'Leather Chelsea Boots',  'Studio 88', 'Shoes',      '7',       'Good',     '350.00','Genuine leather Chelsea boots. Resoled 6 months ago. Good all-round condition.',                                                                'item_69f883bf7030f0.88132793.jpg'),
(17,'Graphic Tee',            'Truworths', 'Shirts',     'L',       'Good',      '95.00','Bold graphic print T-shirt. Faded slightly from washing but no holes or tears.',                                                                'item_69f884c8e0ccf9.64877300.jpg'),
(17,'Cargo Pants',            'H&M',       'Pants',      'M',       'Like New', '310.00','Trendy olive cargo pants. Never worn. All pockets and zips work perfectly.',                                                                     'item_69f8861ac56f89.85172702.jpg'),
(21,'Evening Gown',           'Queenspark','Dresses',    'M',       'Excellent','750.00','Stunning floor-length evening gown. Worn once for a function. No damage whatsoever.',                                                            'item_69f886721a98d6.46992655.jpg'),
(21,'Adidas Sneakers',        'Adidas',    'Shoes',      '9',       'Good',     '280.00','Adidas Superstar sneakers. Some sole wear but clean uppers. Good overall condition.',                                                            'item_69f886ffa51cd3.83962100.jpg'),
(24,'Printed Kaftan',         'Edgars',    'Dresses',    'XL',      'Like New', '180.00','Colourful printed kaftan. Perfect for summer. Never worn, still has tags.',                                                                      'item_69f8874661ab05.49910962.jpg'),
(24,'Denim Shorts',           'Levi\'s',   'Pants',      'S',       'Good',     '140.00','Classic denim cut-off shorts. Intentional distressing. Good condition overall.',                                                                'item_69f887be094456.81424521.jpg'),
(27,'Chiffon Blouse',         'Zara',      'Shirts',     'XS',      'Excellent','160.00','Lightweight chiffon blouse in white. No stains. Excellent condition.',                                                                           'item_69f8881e52aad4.01581447.jpg'),
(27,'Trench Coat',            'Woolworths','Jackets',    'L',       'Good',     '520.00','Timeless beige trench coat. Small mark on left cuff, barely visible.',                                                                           'item_69f88862ebd3f7.20777765.jpg'),
(6, 'Sequin Party Top',       'Queenspark','Shirts',     'M',       'Like New', '200.00','Glittery sequin top, perfect for parties. Worn once for a birthday celebration.',                                                               'item_69f888cb6e3766.36954935.jpg'),
(7, 'Sports Bra',             'Nike',      'Shirts',     'S',       'Good',     '110.00','Nike sports bra in black. Minor elastic stretch. Still provides good support.',                                                                  'Denim.jpg'),
(8, 'Formal Trousers',        'Markham',   'Pants',      'M',       'Excellent','260.00','Smart charcoal formal trousers. Dry-cleaned and ready to wear.',                                                                                 'wide leg trousers.jpg'),
(11,'Crossbody Bag',          'Cotton On', 'Accessories','One Size','Like New', '220.00','Faux-leather crossbody bag in tan. Never used. Perfect gift idea.',                                                                              'handbag.jpg'),
(14,'Puffer Jacket',          'Edgars',    'Jackets',    'XL',      'Good',     '340.00','Warm puffer jacket. One zip pull missing but zip still works fine.',                                                                             'Coat woman.jpg'),
(17,'Summer Sundress',        'H&M',       'Dresses',    'S',       'Excellent','175.00','Floral sundress in excellent condition. Light and breezy fabric, perfect for summer.',                                                           'Silk dress.jpg'),
(21,'High Heel Pumps',        'Studio 88', 'Shoes',      '6',       'Good',     '290.00','Black court heels. Heel tips replaced recently. Good condition overall.',                                                                        'vintage sunglasses.jpg'),
(24,'Knit Cardigan',          'Woolworths','Shirts',     'L',       'Like New', '295.00','Chunky knit cardigan in cream. Never worn. Cosy and stylish.',                                                                                   'cashmere sweater.jpg'),
(27,'Pleated Skirt',          'Zara',      'Dresses',    'XS',      'Excellent','210.00','Pleated mini skirt in dusty pink. No damage. Excellent condition throughout.',                                                                   'Silk dress.jpg'),
(6, 'Bomber Jacket',          'H&M',       'Jackets',    'L',       'Good',     '300.00','Classic satin bomber jacket. Small mark on inner lining only. Good overall condition.',                                                          'women blazer.jpg'),
(7, 'Wide-Brim Sun Hat',      'Truworths', 'Accessories','One Size','Excellent','130.00','Straw wide-brim sun hat. Perfect for outdoor events and summer.',                                                                                 'vintage sunglasses.jpg'),
(8, 'Running Shoes',          'Puma',      'Shoes',      '8',       'Good',     '220.00','Puma running shoes. Some sole wear but uppers are clean and intact. Good condition.',                                                             'Denim.jpg');

-- ── tblOrder ─────────────────────────────────────────────────
CREATE TABLE `tblOrder` (
  `order_id`      INT NOT NULL AUTO_INCREMENT,
  `buyer_id`      INT NOT NULL,
  `clothes_id`    INT NOT NULL,
  `total_price`   DECIMAL(10,2) NOT NULL,
  `delivery_name` VARCHAR(100)  NOT NULL,
  `delivery_addr` VARCHAR(255)  NOT NULL,
  `delivery_city` VARCHAR(80)   NOT NULL,
  `postal_code`   VARCHAR(10)   NOT NULL,
  `status`        ENUM('pending','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `ordered_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`),
  KEY `idx_order_buyer`   (`buyer_id`),
  KEY `idx_order_clothes` (`clothes_id`),
  CONSTRAINT `fk_order_buyer`   FOREIGN KEY (`buyer_id`)   REFERENCES `tblUser`(`user_id`)    ON DELETE CASCADE,
  CONSTRAINT `fk_order_clothes` FOREIGN KEY (`clothes_id`) REFERENCES `tblClothes`(`clothes_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `tblOrder` (`buyer_id`,`clothes_id`,`total_price`,`delivery_name`,`delivery_addr`,`delivery_city`,`postal_code`,`status`) VALUES
(1, 3, 620.00,'John Doe',        '12 Main St',          'Johannesburg','2001','delivered'),
(2, 4, 280.00,'Jane Smith',      '34 Oak Ave',          'Cape Town',   '8001','shipped'),
(3, 5, 390.00,'Michael Johnson', '56 Pine Rd',          'Pretoria',    '0001','pending'),
(4, 6, 240.00,'Sarah Williams',  '78 Elm St',           'Durban',      '4001','delivered'),
(5, 7, 150.00,'David Brown',     '90 Cedar Lane',       'Gqeberha',    '6001','delivered'),
(9, 8, 420.00,'Lerato Khumalo',  '22 Baobab St',        'Polokwane',   '0700','pending'),
(10,9, 190.00,'Emma van der Berg','14 Jacaranda Ave',   'Pretoria',    '0002','shipped'),
(12,10,350.00,'Peter Molefe',    '5 Fern Rd',           'Bloemfontein','9300','delivered'),
(13,11, 95.00,'Aisha Patel',     '88 Acacia St',        'Sandton',     '2196','delivered'),
(15,12,310.00,'Lisa Ferreira',   '3 Mimosa Lane',       'Centurion',   '0046','pending'),
(16,13,750.00,'Chris Ndlovu',    '11 Willowbrook Rd',   'Soweto',      '1800','pending'),
(18,14,280.00,'Grace Botha',     '67 Sunbird Ave',      'George',      '6530','shipped'),
(22,15,180.00,'Nandi Mthembu',   '29 Hibiscus Rd',      'Nelspruit',   '1200','delivered'),
(23,16,140.00,'Andile Mahlangu', '50 Protea St',        'Kimberley',   '8301','delivered'),
(25,17,160.00,'Lebo Mokoena',    '77 Ficus Rd',         'Rustenburg',  '0300','pending'),
(26,18,520.00,'Tebogo Ntuli',    '9 Magnolia Ave',      'Mahikeng',    '2745','cancelled'),
(28,19,200.00,'Werner Steyn',    '15 Palm St',          'Stellenbosch','7600','delivered'),
(29,20,110.00,'Palesa Moremi',   '33 Aloe Rd',          'eMalahleni',  '1035','shipped'),
(30,21,260.00,'Blessing Okafor', '44 Mopane Lane',      'Benoni',      '1500','pending'),
(1, 22,220.00,'John Doe',        '12 Main St',          'Johannesburg','2001','delivered'),
(2, 23,340.00,'Jane Smith',      '34 Oak Ave',          'Cape Town',   '8001','pending'),
(3, 24,175.00,'Michael Johnson', '56 Pine Rd',          'Pretoria',    '0001','delivered'),
(4, 25,290.00,'Sarah Williams',  '78 Elm St',           'Durban',      '4001','shipped'),
(5, 26,295.00,'David Brown',     '90 Cedar Lane',       'Gqeberha',    '6001','delivered'),
(9, 27,210.00,'Lerato Khumalo',  '22 Baobab St',        'Polokwane',   '0700','delivered'),
(10,28,300.00,'Emma van der Berg','14 Jacaranda Ave',   'Pretoria',    '0002','pending'),
(12,29,130.00,'Peter Molefe',    '5 Fern Rd',           'Bloemfontein','9300','shipped'),
(13,30,220.00,'Aisha Patel',     '88 Acacia St',        'Sandton',     '2196','delivered'),
(15,1, 350.00,'Lisa Ferreira',   '3 Mimosa Lane',       'Centurion',   '0046','delivered'),
(16,2, 480.00,'Chris Ndlovu',    '11 Willowbrook Rd',   'Soweto',      '1800','shipped');

-- ── tblCart ──────────────────────────────────────────────────
CREATE TABLE `tblCart` (
  `cart_id`    INT NOT NULL AUTO_INCREMENT,
  `user_id`    INT NOT NULL,
  `clothes_id` INT NOT NULL,
  `quantity`   INT NOT NULL DEFAULT 1,
  `added_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cart_id`),
  UNIQUE KEY `uq_cart_user_item` (`user_id`,`clothes_id`),
  KEY `idx_cart_user`    (`user_id`),
  KEY `idx_cart_clothes` (`clothes_id`),
  CONSTRAINT `fk_cart_user`    FOREIGN KEY (`user_id`)    REFERENCES `tblUser`(`user_id`)       ON DELETE CASCADE,
  CONSTRAINT `fk_cart_clothes` FOREIGN KEY (`clothes_id`) REFERENCES `tblClothes`(`clothes_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── tblMessages ──────────────────────────────────────────────
CREATE TABLE `tblMessages` (
  `message_id`  INT NOT NULL AUTO_INCREMENT,
  `sender_id`   INT NOT NULL,
  `receiver_id` INT NOT NULL,
  `clothes_id`  INT DEFAULT NULL,
  `message`     TEXT NOT NULL,
  `is_read`     TINYINT(1) NOT NULL DEFAULT 0,
  `sent_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`message_id`),
  KEY `idx_msg_sender`   (`sender_id`),
  KEY `idx_msg_receiver` (`receiver_id`),
  CONSTRAINT `fk_msg_sender`   FOREIGN KEY (`sender_id`)   REFERENCES `tblUser`(`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `tblUser`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
