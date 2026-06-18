<?php
session_start();
if (isset($_SESSION['user'])) { header('Location: index.php'); exit; }
include_once 'includes/DBConn.php';
$errors = []; $success = ''; $sticky = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sticky = [
        'name'     => trim($_POST['name']     ?? ''),
        'email'    => trim($_POST['email']    ?? ''),
        'username' => trim($_POST['username'] ?? ''),
        'address'  => trim($_POST['address']  ?? ''),
        'role'     => $_POST['role'] ?? 'buyer',
    ];
    $pw  = $_POST['password']  ?? '';
    $pw2 = $_POST['password2'] ?? '';

    if (!$sticky['name'])     $errors[] = "Full name is required.";
    if (!$sticky['email'])    $errors[] = "Email address is required.";
    elseif (!filter_var($sticky['email'], FILTER_VALIDATE_EMAIL)) $errors[] = "Please enter a valid email.";
    if (!$sticky['username']) $errors[] = "Username is required.";
    elseif (strlen($sticky['username']) < 3) $errors[] = "Username must be at least 3 characters.";
    if (!$sticky['address'])  $errors[] = "Delivery address is required.";
    if (!$pw)                 $errors[] = "Password is required.";
    elseif (strlen($pw) < 8) $errors[] = "Password must be at least 8 characters.";
    elseif ($pw !== $pw2)     $errors[] = "Passwords do not match.";

    if (empty($errors)) {
        $st = $conn->prepare("SELECT user_id FROM tblUser WHERE email=? OR username=?");
        $st->bind_param("ss", $sticky['email'], $sticky['username']);
        $st->execute(); $st->store_result();
        if ($st->num_rows > 0) $errors[] = "Email or username is already registered.";
        $st->close();
    }

    if (empty($errors)) {
        $hash = md5($pw);
        $role = in_array($sticky['role'], ['buyer','seller']) ? $sticky['role'] : 'buyer';
        $st   = $conn->prepare("INSERT INTO tblUser (name,email,username,password,role,is_verified) VALUES (?,?,?,?,?,0)");
        $st->bind_param("sssss", $sticky['name'], $sticky['email'], $sticky['username'], $hash, $role);
        $st->execute() ? $success = "Registration successful! Your account is pending administrator verification." : ($errors[] = "Registration failed. Please try again.");
        $st->close();
        if ($success) $sticky = [];
    }
    $conn->close();
}
$pageTitle = 'Register – Pastimes'; $cssPath = '';
?>
<?php include 'includes/header.php'; ?>
<div class="auth-wrap" style="align-items:flex-start;padding-top:50px;">
  <div class="auth-brand">
    <div class="logo">PASTI<span>MES</span></div>
    <p>Join South Africa's growing second-hand branded clothing community. Buy unique pieces or earn from your wardrobe — free.</p>
    <div class="auth-feature">✅ Free to register — no hidden fees</div>
    <div class="auth-feature">🛡️ Buyer protection on every purchase</div>
    <div class="auth-feature">👗 Thousands of branded items listed daily</div>
    <div class="auth-feature">⭐ Verified sellers &amp; ratings</div>
    <div class="auth-feature">🚚 Integrated delivery tracking</div>
  </div>
  <div class="auth-card" style="width:400px;">
    <?php if ($success): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
      <a href="login.php" class="btn btn-primary btn-block" style="padding:12px;margin-top:8px;">Go to Login →</a>
    <?php else: ?>
      <h2>Create Your Account</h2>
      <p class="sub">All fields are required</p>
      <?php if ($errors): ?>
        <div class="alert alert-error"><ul style="padding-left:16px;margin:0;"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>
      <form method="POST" action="register.php" novalidate>
        <div class="form-group">
          <label>Full Name *</label>
          <input type="text" name="name" value="<?= htmlspecialchars($sticky['name'] ?? '') ?>" placeholder="e.g. Thabo Nkosi" required>
        </div>
        <div class="form-group">
          <label>Email Address *</label>
          <input type="email" name="email" value="<?= htmlspecialchars($sticky['email'] ?? '') ?>" placeholder="you@email.com" required>
        </div>
        <div class="form-group">
          <label>Username *</label>
          <input type="text" name="username" value="<?= htmlspecialchars($sticky['username'] ?? '') ?>" placeholder="Choose a username" required>
        </div>
        <div class="form-group">
          <label>Password * (min. 8 characters)</label>
          <input type="password" name="password" placeholder="••••••••" required minlength="8">
        </div>
        <div class="form-group">
          <label>Confirm Password *</label>
          <input type="password" name="password2" placeholder="••••••••" required>
        </div>
        <div class="form-group">
          <label>Delivery Address *</label>
          <input type="text" name="address" value="<?= htmlspecialchars($sticky['address'] ?? '') ?>" placeholder="Street, City, Province, Postal Code" required>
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
