<?php
// includes/header.php  –  shared navbar for all user-facing pages
if (session_status() === PHP_SESSION_NONE) session_start();
$currentUser = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Pastimes' ?></title>
    <link rel="stylesheet" href="<?= $cssPath ?? '' ?>css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="logo" href="<?= $cssPath ?? '' ?>index.php">PASTI<span>MES</span></a>
    <div class="nav-links">
        <a href="<?= $cssPath ?? '' ?>marketplace.php">Browse</a>
        <?php if ($currentUser): ?>
            <a href="<?= $cssPath ?? '' ?>sell.php">Sell</a>
            <a href="<?= $cssPath ?? '' ?>cart.php">🛒 Cart</a>
            <a href="<?= $cssPath ?? '' ?>messages.php">💬 Messages</a>
            <a href="<?= $cssPath ?? '' ?>dashboard.php">👤 <?= htmlspecialchars($currentUser['name']) ?></a>
            <a href="<?= $cssPath ?? '' ?>logout.php" class="btn btn-outline-white btn-sm">Log Out</a>
        <?php else: ?>
            <a href="<?= $cssPath ?? '' ?>login.php" class="btn btn-outline-white btn-sm">Log In</a>
            <a href="<?= $cssPath ?? '' ?>register.php" class="btn btn-accent btn-sm">Register</a>
        <?php endif; ?>
    </div>
</nav>
