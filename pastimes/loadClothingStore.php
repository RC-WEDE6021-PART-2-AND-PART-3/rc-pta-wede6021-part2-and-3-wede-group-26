<?php
// ============================================================
// loadClothingStore.php  –  Pastimes
// Creates all ClothingStore tables if they do not exist.
// Uses MySQLi improved connection via DBConn.php include.
// ============================================================

include_once 'includes/DBConn.php';

$results = [];

// Helper: run a query and record result
function runSQL($conn, $label, $sql, &$results) {
    if ($conn->query($sql)) {
        $results[] = ["ok", "✅ $label"];
    } else {
        $results[] = ["err", "❌ $label: " . $conn->error];
    }
}

// ── tblUser ──────────────────────────────────────────────────
runSQL($conn, "tblUser checked/created", "
CREATE TABLE IF NOT EXISTS `tblUser` (
    `user_id`     INT(11)      NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100) NOT NULL,
    `email`       VARCHAR(150) NOT NULL UNIQUE,
    `username`    VARCHAR(50)  NOT NULL UNIQUE,
    `password`    VARCHAR(255) NOT NULL,
    `role`        ENUM('buyer','seller','admin') NOT NULL DEFAULT 'buyer',
    `is_verified` TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
", $results);

// ── tblAdmin ─────────────────────────────────────────────────
runSQL($conn, "tblAdmin checked/created", "
CREATE TABLE IF NOT EXISTS `tblAdmin` (
    `admin_id`   INT(11)      NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100) NOT NULL,
    `email`      VARCHAR(150) NOT NULL UNIQUE,
    `username`   VARCHAR(50)  NOT NULL UNIQUE,
    `password`   VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
", $results);

// ── tblClothes ───────────────────────────────────────────────
runSQL($conn, "tblClothes checked/created", "
CREATE TABLE IF NOT EXISTS `tblClothes` (
    `clothes_id`   INT(11)       NOT NULL AUTO_INCREMENT,
    `seller_id`    INT(11)       NOT NULL,
    `name`         VARCHAR(150)  NOT NULL,
    `brand`        VARCHAR(80)   NOT NULL,
    `category`     VARCHAR(60)   NOT NULL,
    `size`         VARCHAR(20)   NOT NULL,
    `condition_label` ENUM('Like New','Excellent','Good','Fair') NOT NULL DEFAULT 'Good',
    `price`        DECIMAL(10,2) NOT NULL,
    `description`  TEXT          NOT NULL,
    `image`        VARCHAR(255)  DEFAULT 'placeholder.jpg',
    `is_sold`      TINYINT(1)    NOT NULL DEFAULT 0,
    `created_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`clothes_id`),
    FOREIGN KEY (`seller_id`) REFERENCES `tblUser`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
", $results);

// ── tblOrder ─────────────────────────────────────────────────
runSQL($conn, "tblOrder checked/created", "
CREATE TABLE IF NOT EXISTS `tblOrder` (
    `order_id`       INT(11)       NOT NULL AUTO_INCREMENT,
    `buyer_id`       INT(11)       NOT NULL,
    `clothes_id`     INT(11)       NOT NULL,
    `total_price`    DECIMAL(10,2) NOT NULL,
    `delivery_name`  VARCHAR(100)  NOT NULL,
    `delivery_addr`  VARCHAR(255)  NOT NULL,
    `delivery_city`  VARCHAR(80)   NOT NULL,
    `postal_code`    VARCHAR(10)   NOT NULL,
    `status`         ENUM('pending','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
    `ordered_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`order_id`),
    FOREIGN KEY (`buyer_id`) REFERENCES `tblUser`(`user_id`) ON DELETE CASCADE,
    FOREIGN KEY (`clothes_id`) REFERENCES `tblClothes`(`clothes_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
", $results);

// ── tblCart ──────────────────────────────────────────────────
runSQL($conn, "tblCart checked/created", "
CREATE TABLE IF NOT EXISTS `tblCart` (
    `cart_id`    INT(11)   NOT NULL AUTO_INCREMENT,
    `user_id`    INT(11)   NOT NULL,
    `clothes_id` INT(11)   NOT NULL,
    `added_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`cart_id`),
    FOREIGN KEY (`user_id`)    REFERENCES `tblUser`(`user_id`)    ON DELETE CASCADE,
    FOREIGN KEY (`clothes_id`) REFERENCES `tblClothes`(`clothes_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
", $results);

// ── tblMessages ──────────────────────────────────────────────
runSQL($conn, "tblMessages checked/created", "
CREATE TABLE IF NOT EXISTS `tblMessages` (
    `message_id`  INT(11)   NOT NULL AUTO_INCREMENT,
    `sender_id`   INT(11)   NOT NULL,
    `receiver_id` INT(11)   NOT NULL,
    `clothes_id`  INT(11)   DEFAULT NULL,
    `message`     TEXT      NOT NULL,
    `is_read`     TINYINT(1) NOT NULL DEFAULT 0,
    `sent_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`message_id`),
    FOREIGN KEY (`sender_id`)   REFERENCES `tblUser`(`user_id`) ON DELETE CASCADE,
    FOREIGN KEY (`receiver_id`) REFERENCES `tblUser`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
", $results);

// ── Seed default admin ────────────────────────────────────────
$adminPwd = md5('Admin@1234');
$conn->query("INSERT IGNORE INTO `tblAdmin` (`name`,`email`,`username`,`password`)
              VALUES ('Administrator','admin@pastimes.co.za','admin','$adminPwd')");
$results[] = ["ok", "✅ Default admin account seeded (username: admin, password: Admin@1234)"];

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Load ClothingStore – Pastimes</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #F9F7F4; }
        .wrap { max-width: 750px; margin: 60px auto; background: #fff; border-radius: 10px; padding: 36px; box-shadow: 0 2px 16px rgba(0,0,0,.09); }
        h2 { color: #1B2D4F; margin-bottom: 24px; }
        ul { list-style: none; padding: 0; }
        li { padding: 8px 12px; margin-bottom: 6px; border-radius: 5px; font-size: 14px; }
        li.ok  { background: #E8F5E9; color: #1B5E20; }
        li.err { background: #FFEBEE; color: #B71C1C; }
        .btn { display:inline-block;margin-top:24px;background:#1A7F6F;color:#fff;padding:11px 28px;border-radius:5px;text-decoration:none;font-weight:600; }
    </style>
</head>
<body>
<div class="wrap">
    <h2>Pastimes – loadClothingStore.php</h2>
    <p style="color:#555;margin-bottom:20px;">All ClothingStore tables have been initialised:</p>
    <ul>
        <?php foreach ($results as [$type, $msg]): ?>
            <li class="<?= $type ?>"><?= htmlspecialchars($msg) ?></li>
        <?php endforeach; ?>
    </ul>
    <a class="btn" href="index.php">← Go to Pastimes</a>
    &nbsp;
    <a class="btn" style="background:#1B2D4F;" href="createTable.php">Run createTable.php</a>
</div>
</body>
</html>
