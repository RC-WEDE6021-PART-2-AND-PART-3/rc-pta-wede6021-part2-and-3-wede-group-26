<?php
// ============================================================
// createTable.php  –  Pastimes
// Checks if tblUser exists. If it does, drops and recreates it,
// then loads data from userdata.txt.
// Embeds DBConn.php as include.
// ============================================================

include_once 'includes/DBConn.php';

$messages = [];

// ── 1. Drop tblUser if it exists, then recreate ──────────────
$drop = "DROP TABLE IF EXISTS `tblUser`";
if ($conn->query($drop)) {
    $messages[] = "✅ Existing tblUser dropped (if it existed).";
} else {
    $messages[] = "⚠️ Could not drop tblUser: " . $conn->error;
}

$create = "CREATE TABLE `tblUser` (
    `user_id`    INT(11)      NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100) NOT NULL,
    `email`      VARCHAR(150) NOT NULL UNIQUE,
    `username`   VARCHAR(50)  NOT NULL UNIQUE,
    `password`   VARCHAR(255) NOT NULL,
    `role`       ENUM('buyer','seller','admin') NOT NULL DEFAULT 'buyer',
    `is_verified` TINYINT(1)  NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if ($conn->query($create)) {
    $messages[] = "✅ tblUser created successfully.";
} else {
    $messages[] = "❌ Failed to create tblUser: " . $conn->error;
}

// ── 2. Load userdata.txt and insert rows ─────────────────────
$file = __DIR__ . '/userdata.txt';

if (!file_exists($file)) {
    $messages[] = "❌ userdata.txt not found at: $file";
} else {
    $lines   = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $inserted = 0;
    $skipped  = 0;

    foreach ($lines as $line) {
        $parts = explode(',', $line);
        if (count($parts) < 5) { $skipped++; continue; }

        list($name, $email, $username, $password, $role) = array_map('trim', $parts);

        // password is already an MD5 hash in the txt file
        $stmt = $conn->prepare(
            "INSERT IGNORE INTO `tblUser` (`name`,`email`,`username`,`password`,`role`,`is_verified`)
             VALUES (?, ?, ?, ?, ?, 1)"
        );
        $stmt->bind_param("sssss", $name, $email, $username, $password, $role);

        if ($stmt->execute()) {
            $inserted++;
        } else {
            $skipped++;
        }
        $stmt->close();
    }

    $messages[] = "✅ Loaded userdata.txt: $inserted rows inserted, $skipped skipped.";
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Table – Pastimes</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container" style="max-width:700px;margin:60px auto;padding:30px;">
    <h2 style="color:#1B2D4F;">Pastimes – createTable.php</h2>
    <ul style="list-style:none;padding:0;font-size:15px;line-height:2;">
        <?php foreach ($messages as $m): ?>
            <li><?= htmlspecialchars($m) ?></li>
        <?php endforeach; ?>
    </ul>
    <a href="index.php" style="display:inline-block;margin-top:20px;background:#1A7F6F;color:#fff;padding:10px 24px;border-radius:5px;text-decoration:none;">← Back to Site</a>
</div>
</body>
</html>
