<?php
// ============================================================
// register.php  –  Pastimes User Registration
// All fields required. Password min 8 chars. Stored in MySQL.
// Account set is_verified=0 until admin approves.
// ============================================================
session_start();
if (isset($_SESSION['user'])) { header('Location: index.php'); exit; }

include_once 'includes/DBConn.php';

$errors  = [];
$success = '';
$sticky  = []; // sticky form values

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sticky = [
        'name'     => trim($_POST['name']     ?? ''),
        'email'    => trim($_POST['email']    ?? ''),
        'username' => trim($_POST['username'] ?? ''),
        'address'  => trim($_POST['address']  ?? ''),
        'role'     => $_POST['role'] ?? 'buyer',
    ];
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';

    // ── Validation ────────────────────────────────────────
    if (empty($sticky['name']))     $errors[] = "Full name is required.";
    if (empty($sticky['email']))    $errors[] = "Email address is required.";
    elseif (!filter_var($sticky['email'], FILTER_VALIDATE_EMAIL))
                                    $errors[] = "Please enter a valid email address.";
    if (empty($sticky['username'])) $errors[] = "Username is required.";
    elseif (strlen($sticky['username']) < 3)
                                    $errors[] = "Username must be at least 3 characters.";
    if (empty($sticky['address']))  $errors[] = "Delivery address is required.";
    if (empty($password))           $errors[] = "Password is required.";
    elseif (strlen($password) < 8)  $errors[] = "Password must be at least 8 characters.";
    elseif ($password !== $password2) $errors[] = "Passwords do not match.";

    if (empty($errors)) {
        // Check for duplicate email/username
        $stmt = $conn->prepare("SELECT user_id FROM tblUser WHERE email=? OR username=?");
        $stmt->bind_param("ss", $sticky['email'], $sticky['username']);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = "Email or username is already registered.";
        }
        $stmt->close();
    }

    if (empty($errors)) {
        // Hash password using MD5 (as required by POE spec)
        $hashed = md5($password);
        $role   = in_array($sticky['role'], ['buyer','seller']) ? $sticky['role'] : 'buyer';

        $stmt = $conn->prepare(
            "INSERT INTO tblUser (name, email, username, password, role, is_verified)
             VALUES (?, ?, ?, ?, ?, 0)"
        );
        $stmt->bind_param("sssss", $sticky['name'], $sticky['email'], $sticky['username'], $hashed, $role);

        if ($stmt->execute()) {
            $success = "Registration successful! Your account is pending administrator verification. You will be able to log in once approved.";
            $sticky  = []; // clear form
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
        $stmt->close();
    }

    $conn->close();
}

$pageTitle = 'Register – Pastimes';
$cssPath   = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'includes/header.php'; ?>

<div class="auth-wrap" style="align-items:flex-start;padding-top:50px;">
    <!-- Brand panel -->
    <div class="auth-brand">
        <div class="logo">PASTI<span>MES</span></div>
        <p>Join South Africa's growing second-hand branded clothing community. Buy unique pieces or turn your wardrobe into cash.</p>
        <div class="auth-feature">✅ Free to register — no hidden fees</div>
        <div class="auth-feature">🛡️ Buyer protection on every purchase</div>
        <div class="auth-feature">👗 Thousands of branded items listed daily</div>
        <div class="auth-feature">⭐ Verified seller ratings &amp; reviews</div>
    </div>

    <!-- Registration form -->
    <div class="auth-card" style="width:400px;">
        <h2>Create Your Account</h2>
        <p class="sub">Fill in all fields below to get started</p>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <a href="login.php" class="btn btn-primary btn-block">Go to Login →</a>
        <?php else: ?>

            <?php if ($errors): ?>
                <div class="alert alert-error">
                    <ul style="padding-left:16px;margin:0;">
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" novalidate>
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" placeholder="e.g. Thabo Nkosi"
                           value="<?= htmlspecialchars($sticky['name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" placeholder="you@email.com"
                           value="<?= htmlspecialchars($sticky['email'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" placeholder="Choose a username"
                           value="<?= htmlspecialchars($sticky['username'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Password * (min. 8 characters)</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password *</label>
                    <input type="password" name="password2" placeholder="••••••••" required>
                </div>
                <div class="form-group">
                    <label>Delivery Address *</label>
                    <input type="text" name="address" placeholder="Street, City, Province, Postal Code"
                           value="<?= htmlspecialchars($sticky['address'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>I want to</label>
                    <select name="role">
                        <option value="buyer"  <?= ($sticky['role'] ?? '') === 'buyer'  ? 'selected' : '' ?>>🛍️ Buy only</option>
                        <option value="seller" <?= ($sticky['role'] ?? '') === 'seller' ? 'selected' : '' ?>>🏷️ Buy &amp; Sell</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="padding:12px;">Create Account</button>
                <p style="font-size:12px;color:var(--muted);text-align:center;margin-top:12px;">
                    By registering you agree to our Terms &amp; Privacy Policy.<br>
                    Already have an account? <a href="login.php" style="color:var(--teal);">Sign in</a>
                </p>
            </form>

        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
