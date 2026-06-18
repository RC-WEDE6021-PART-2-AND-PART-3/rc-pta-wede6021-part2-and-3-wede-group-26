<?php
// ============================================================
// createTable.php  –  Pastimes
// Drops and recreates tblUser, loads data from userdata.txt
// Properly handles foreign key constraints
// ============================================================
include_once 'includes/DBConn.php';
$messages = [];

// Step 1: Disable FK checks entirely - this allows dropping any table
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
$messages[] = "✅ Foreign key checks disabled.";

// Step 2: Drop all dependent tables first, then tblUser
$tablesToDrop = ['tblMessages','tblCart','tblOrder','tblClothes','tblUser'];
foreach ($tablesToDrop as $tbl) {
    $conn->query("DROP TABLE IF EXISTS `$tbl`");
    $messages[] = $conn->error
        ? "❌ Could not drop $tbl: " . $conn->error
        : "✅ $tbl dropped (if existed).";
}

// Step 3: Recreate tblUser
$createSQL = "CREATE TABLE `tblUser` (
    `user_id`     INT(11)      NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100) NOT NULL,
    `email`       VARCHAR(150) NOT NULL,
    `username`    VARCHAR(50)  NOT NULL,
    `password`    VARCHAR(255) NOT NULL COMMENT 'MD5 hash',
    `role`        ENUM('buyer','seller','admin') NOT NULL DEFAULT 'buyer',
    `is_verified` TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    UNIQUE KEY `uq_email`    (`email`),
    UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($createSQL)) {
    $messages[] = "✅ tblUser created successfully.";
} else {
    $messages[] = "❌ Create tblUser failed: " . $conn->error;
}

// Step 3b: Recreate the dependent tables too, so the site isn't left half-broken.
// (Previously this script dropped tblClothes/tblOrder/tblCart/tblMessages and
// never rebuilt them, which broke the rest of the application until someone
// manually re-ran loadClothingStore.php + myClothingStore.sql by hand.)
$dependentTables = [
    'tblClothes created' => "CREATE TABLE `tblClothes` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    'tblOrder created' => "CREATE TABLE `tblOrder` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    'tblCart created' => "CREATE TABLE `tblCart` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    'tblMessages created' => "CREATE TABLE `tblMessages` (
        `message_id`  INT NOT NULL AUTO_INCREMENT,
        `sender_id`   INT NOT NULL,
        `receiver_id` INT NOT NULL,
        `clothes_id`  INT DEFAULT NULL,
        `message`     TEXT NOT NULL,
        `is_read`     TINYINT(1) NOT NULL DEFAULT 0,
        `sent_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`message_id`),
        CONSTRAINT `fk_msg_sender`   FOREIGN KEY (`sender_id`)   REFERENCES `tblUser`(`user_id`) ON DELETE CASCADE,
        CONSTRAINT `fk_msg_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `tblUser`(`user_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];
foreach ($dependentTables as $label => $sql) {
    if ($conn->query($sql)) {
        $messages[] = "✅ $label.";
    } else {
        $messages[] = "❌ $label failed: " . $conn->error;
    }
}

// Step 4: Re-enable FK checks
$conn->query("SET FOREIGN_KEY_CHECKS = 1");
$messages[] = "✅ Foreign key checks restored.";

// Step 5: Load userdata.txt
$file = __DIR__ . '/userdata.txt';
if (!file_exists($file)) {
    $messages[] = "❌ userdata.txt not found at: $file";
} else {
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $ins   = 0;
    $skip  = 0;
    foreach ($lines as $line) {
        $p = array_map('trim', explode(',', $line));
        if (count($p) < 5) { $skip++; continue; }
        list($name, $email, $username, $password, $role) = $p;
        $stmt = $conn->prepare(
            "INSERT IGNORE INTO tblUser (name,email,username,password,role,is_verified)
             VALUES (?,?,?,?,?,1)"
        );
        $stmt->bind_param("sssss", $name, $email, $username, $password, $role);
        $stmt->execute() ? $ins++ : $skip++;
        $stmt->close();
    }
    $messages[] = "✅ userdata.txt loaded: $ins inserted, $skip skipped.";
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>createTable – Pastimes</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .wrap{max-width:720px;margin:60px auto;padding:32px;background:#fff;border-radius:10px;box-shadow:0 2px 16px rgba(0,0,0,.1);}
        h2{color:#1B2D4F;margin-bottom:20px;}
        ul{list-style:none;padding:0;}
        li{padding:9px 14px;margin-bottom:6px;border-radius:5px;font-size:14px;font-family:'Segoe UI',sans-serif;}
        li.ok {background:#E8F5E9;color:#1B5E20;}
        li.err{background:#FFEBEE;color:#B71C1C;}
        .btns{display:flex;gap:12px;margin-top:24px;flex-wrap:wrap;}
        .btn{padding:11px 22px;border-radius:5px;text-decoration:none;font-weight:600;color:#fff;font-size:14px;}
    </style>
</head>
<body>
<div class="wrap">
    <h2>Pastimes – createTable.php</h2>
    <p style="color:#555;margin-bottom:16px;font-size:14px;">
        This script drops and recreates <strong>tblUser</strong> (and all dependent tables)
        then reloads data from <strong>userdata.txt</strong>.
    </p>
    <ul>
        <?php foreach ($messages as $m):
            $cls = str_starts_with($m,'✅') ? 'ok' : 'err';
        ?>
            <li class="<?= $cls ?>"><?= htmlspecialchars($m) ?></li>
        <?php endforeach; ?>
    </ul>
    <div class="btns">
        <a href="loadClothingStore.php" class="btn" style="background:#1B2D4F;">Rebuild All Tables</a>
        <a href="index.php"             class="btn" style="background:#1A7F6F;">← Back to Site</a>
        <a href="admin/login.php"       class="btn" style="background:#C0392B;">Admin Panel</a>
    </div>
    <p style="margin-top:16px;font-size:12px;color:#888;">
        ⚠️ After running this, go to <strong>loadClothingStore.php</strong> to rebuild all tables,
        then <strong>myClothingStore.sql</strong> to restore sample data.
    </p>
</div>
</body>
</html>
