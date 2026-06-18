<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$currentUser = $_SESSION['user'] ?? null;
$base = $cssPath ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Pastimes' ?></title>
    <link rel="stylesheet" href="<?= $base ?>css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="logo" href="<?= $base ?>index.php">PASTI<span>MES</span></a>
    <div class="nav-links">
        <a href="<?= $base ?>marketplace.php">Browse</a>
        <?php if ($currentUser): ?>
            <?php if ($currentUser['role'] !== 'buyer'): ?>
                <a href="<?= $base ?>sell.php">+ Sell</a>
            <?php endif; ?>
            <a href="<?= $base ?>cart.php">🛒 Cart</a>
            <a href="<?= $base ?>messages.php">💬 Messages</a>
            <a href="<?= $base ?>dashboard.php">👤 <?= htmlspecialchars($currentUser['name']) ?></a>
            <a href="<?= $base ?>logout.php" class="btn btn-outline-white btn-sm">Log Out</a>
        <?php else: ?>
            <a href="<?= $base ?>login.php"    class="btn btn-outline-white btn-sm">Log In</a>
            <a href="<?= $base ?>register.php" class="btn btn-accent btn-sm">Register</a>
        <?php endif; ?>
    </div>
</nav>
