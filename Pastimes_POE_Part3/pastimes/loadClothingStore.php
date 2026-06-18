<?php
include_once 'includes/DBConn.php';
$results = [];

function run($conn, $label, $sql, &$r) {
    $conn->query($sql) ? $r[] = ["ok","✅ $label"] : $r[] = ["err","❌ $label: ".$conn->error];
}

$conn->query("SET FOREIGN_KEY_CHECKS=0");
$results[] = ["ok","✅ FK checks disabled."];

run($conn,"tblUser created","CREATE TABLE IF NOT EXISTS `tblUser` (`user_id` INT NOT NULL AUTO_INCREMENT,`name` VARCHAR(100) NOT NULL,`email` VARCHAR(150) NOT NULL,`username` VARCHAR(50) NOT NULL,`password` VARCHAR(255) NOT NULL,`role` ENUM('buyer','seller','admin') NOT NULL DEFAULT 'buyer',`is_verified` TINYINT(1) NOT NULL DEFAULT 0,`created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(`user_id`),UNIQUE KEY `email`(`email`),UNIQUE KEY `username`(`username`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",$results);

run($conn,"tblAdmin created","CREATE TABLE IF NOT EXISTS `tblAdmin` (`admin_id` INT NOT NULL AUTO_INCREMENT,`name` VARCHAR(100) NOT NULL,`email` VARCHAR(150) NOT NULL,`username` VARCHAR(50) NOT NULL,`password` VARCHAR(255) NOT NULL,`created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(`admin_id`),UNIQUE KEY `email`(`email`),UNIQUE KEY `username`(`username`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",$results);

run($conn,"tblClothes created","CREATE TABLE IF NOT EXISTS `tblClothes` (`clothes_id` INT NOT NULL AUTO_INCREMENT,`seller_id` INT NOT NULL,`name` VARCHAR(150) NOT NULL,`brand` VARCHAR(80) NOT NULL,`category` VARCHAR(60) NOT NULL,`size` VARCHAR(20) NOT NULL,`condition_label` ENUM('Like New','Excellent','Good','Fair') NOT NULL DEFAULT 'Good',`price` DECIMAL(10,2) NOT NULL,`description` TEXT NOT NULL,`image` VARCHAR(255) DEFAULT 'placeholder.jpg',`is_sold` TINYINT(1) NOT NULL DEFAULT 0,`created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(`clothes_id`),FOREIGN KEY(`seller_id`) REFERENCES `tblUser`(`user_id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",$results);

run($conn,"tblOrder created","CREATE TABLE IF NOT EXISTS `tblOrder` (`order_id` INT NOT NULL AUTO_INCREMENT,`buyer_id` INT NOT NULL,`clothes_id` INT NOT NULL,`total_price` DECIMAL(10,2) NOT NULL,`delivery_name` VARCHAR(100) NOT NULL,`delivery_addr` VARCHAR(255) NOT NULL,`delivery_city` VARCHAR(80) NOT NULL,`postal_code` VARCHAR(10) NOT NULL,`status` ENUM('pending','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',`ordered_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(`order_id`),FOREIGN KEY(`buyer_id`) REFERENCES `tblUser`(`user_id`) ON DELETE CASCADE,FOREIGN KEY(`clothes_id`) REFERENCES `tblClothes`(`clothes_id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",$results);

run($conn,"tblCart created","CREATE TABLE IF NOT EXISTS `tblCart` (`cart_id` INT NOT NULL AUTO_INCREMENT,`user_id` INT NOT NULL,`clothes_id` INT NOT NULL,`quantity` INT NOT NULL DEFAULT 1,`added_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(`cart_id`),UNIQUE KEY `uq_cart_user_item` (`user_id`,`clothes_id`),FOREIGN KEY(`user_id`) REFERENCES `tblUser`(`user_id`) ON DELETE CASCADE,FOREIGN KEY(`clothes_id`) REFERENCES `tblClothes`(`clothes_id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",$results);

run($conn,"tblMessages created","CREATE TABLE IF NOT EXISTS `tblMessages` (`message_id` INT NOT NULL AUTO_INCREMENT,`sender_id` INT NOT NULL,`receiver_id` INT NOT NULL,`clothes_id` INT DEFAULT NULL,`message` TEXT NOT NULL,`is_read` TINYINT(1) NOT NULL DEFAULT 0,`sent_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(`message_id`),FOREIGN KEY(`sender_id`) REFERENCES `tblUser`(`user_id`) ON DELETE CASCADE,FOREIGN KEY(`receiver_id`) REFERENCES `tblUser`(`user_id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",$results);

$conn->query("SET FOREIGN_KEY_CHECKS=1");

// Seed default admin
$ap = md5('Admin@1234');
$conn->query("INSERT IGNORE INTO tblAdmin (name,email,username,password) VALUES ('Administrator','admin@pastimes.co.za','admin','$ap')");
$results[] = ["ok","✅ Default admin seeded (username: admin / password: Admin@1234)"];

$conn->close();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Load ClothingStore – Pastimes</title><link rel="stylesheet" href="css/style.css">
<style>.wrap{max-width:750px;margin:60px auto;background:#fff;border-radius:10px;padding:36px;box-shadow:0 2px 16px rgba(0,0,0,.09);}li.ok{padding:8px 12px;margin-bottom:6px;border-radius:5px;background:#E8F5E9;color:#1B5E20;list-style:none;}li.err{padding:8px 12px;margin-bottom:6px;border-radius:5px;background:#FFEBEE;color:#B71C1C;list-style:none;}.btn{display:inline-block;margin-top:8px;padding:11px 22px;border-radius:5px;text-decoration:none;font-weight:600;color:#fff;}</style>
</head><body><div class="wrap">
<h2 style="color:#1B2D4F;margin-bottom:20px;">Pastimes – loadClothingStore.php</h2>
<ul><?php foreach($results as[$t,$m]):?><li class="<?=$t?>"><?=htmlspecialchars($m)?></li><?php endforeach;?></ul>
<div style="display:flex;gap:12px;margin-top:24px;">
<a href="index.php"       class="btn" style="background:#1A7F6F;">← Go to Site</a>
<a href="createTable.php" class="btn" style="background:#1B2D4F;">Run createTable.php</a>
<a href="admin/login.php" class="btn" style="background:#C0392B;">Admin Login</a>
</div></div></body></html>
