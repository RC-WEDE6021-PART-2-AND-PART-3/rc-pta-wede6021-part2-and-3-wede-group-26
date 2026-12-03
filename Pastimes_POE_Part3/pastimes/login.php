<?php
session_start();
if (isset($_SESSION['user'])) { header('Location: index.php'); exit; }
include_once 'includes/DBConn.php';
$error = ''; $info = ''; $loggedIn = false; $userData = [];
$sticky = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';
    $sticky   = ['username' => $username, 'email' => $email];

    if (!$username || !$email || !$password) {
        $error = "All fields are required.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM tblUser WHERE username=? AND email=? LIMIT 1");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user) {
            $error = "No account found with that username and email. <a href='register.php' style='color:var(--teal)'>Register here</a>.";
        } elseif (md5($password) !== $user['password']) {
            $error = "Incorrect password. Please try again.";
        } elseif ((int)$user['is_verified'] === 0) {
            $info = "Your account is pending administrator verification. Please wait for approval before logging in.";
        } else {
            $loggedIn = true;
            $userData = $user;
            $_SESSION['user'] = [
                'user_id'  => $user['user_id'],
                'name'     => $user['name'],
                'email'    => $user['email'],
                'username' => $user['username'],
                'role'     => $user['role'],
            ];
        }
    }
    $conn->close();
}
$pageTitle = 'Login – Pastimes'; $cssPath = '';
?>
<?php include 'includes/header.php'; ?>
<div class="auth-wrap">
  <div class="auth-brand">
    <div class="logo">PASTI<span>MES</span></div>
    <p>Welcome back! Log in to continue buying and selling second-hand branded clothing.</p>
    <div class="auth-feature">🛍️ Browse thousands of branded items</div>
    <div class="auth-feature">🛡️ Full buyer protection on every order</div>
    <div class="auth-feature">💬 Message sellers directly</div>
    <div class="auth-feature">📦 Track your orders in real time</div>
  </div>
  <div class="auth-card">
    <?php if ($loggedIn): ?>
      <div class="alert alert-success" style="font-size:15px;font-weight:600;">
        ✅ User <?= htmlspecialchars($userData['name']) ?> is logged in.
      </div>
      <h3 style="color:var(--navy);margin:16px 0 12px;">Your Account Details</h3>
      <table style="width:100%;font-size:13px;border-collapse:collapse;">
        <?php
        $display = ['user_id'=>'User ID','name'=>'Full Name','email'=>'Email','username'=>'Username','role'=>'Role','is_verified'=>'Verified','created_at'=>'Registered On'];
        foreach ($display as $col => $label):
            $val = $userData[$col] ?? '—';
            if ($col === 'is_verified') $val = $val ? 'Yes' : 'No';
        ?>
        <tr>
          <td style="padding:7px 10px;font-weight:600;color:var(--navy);border-bottom:1px solid var(--border);width:42%;"><?= $label ?></td>
          <td style="padding:7px 10px;border-bottom:1px solid var(--border);"><?= htmlspecialchars($val) ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
      <div style="display:flex;gap:10px;margin-top:20px;flex-wrap:wrap;">
        <a href="index.php"       class="btn btn-primary">🏠 Home</a>
        <a href="dashboard.php"   class="btn btn-navy">📊 Dashboard</a>
        <a href="marketplace.php" class="btn btn-outline">🛍️ Browse</a>
      </div>
    <?php else: ?>
      <h2>Welcome Back</h2>
      <p class="sub">Sign in to your Pastimes account</p>
      <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
      <?php if ($info):  ?><div class="alert alert-warning"><?= htmlspecialchars($info) ?></div><?php endif; ?>
      <form method="POST" action="login.php">
        <div class="form-group">
          <label>Username *</label>
          <input type="text" name="username" value="<?= htmlspecialchars($sticky['username']) ?>"
                 placeholder="Enter your username" required minlength="3">
        </div>
        <div class="form-group">
          <label>Email Address *</label>
          <input type="email" name="email" value="<?= htmlspecialchars($sticky['email']) ?>"
                 placeholder="Enter your email address" required>
        </div>
        <div class="form-group">
          <label>Password *</label>
          <input type="password" name="password" placeholder="Enter your password" required minlength="8">
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;font-size:13px;">
          <label style="display:flex;gap:6px;align-items:center;color:var(--muted);text-transform:none;letter-spacing:0;font-weight:400;">
            <input type="checkbox" name="remember" style="width:auto;"> Remember me
          </label>
          <a href="#" style="color:var(--teal);text-decoration:none;">Forgot password?</a>
        </div>
        <button type="submit" class="btn btn-primary btn-block" style="padding:12px;">Sign In</button>
      </form>
      <hr class="divider">
      <p style="font-size:13px;color:var(--muted);text-align:center;">
        Don't have an account? <a href="register.php" style="color:var(--teal);font-weight:600;">Register here</a>
      </p>
      <p style="font-size:12px;color:var(--muted);text-align:center;margin-top:8px;">
        Administrator? <a href="admin/login.php" style="color:var(--navy);">Admin Login →</a>
      </p>
    <?php endif; ?>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
