<?php
// ============================================================
// login.php  –  Pastimes User Login
// - HTML5 validation on submit button
// - Password compared to MD5 hash stored in tblUser
// - Uses associative array (fetch_assoc) to retrieve user data
// - Sticky form: on wrong password, fields refill (not password)
// - Displays "User [name] is logged in" on success
// - Unverified accounts shown message to wait for admin
// ============================================================
session_start();
if (isset($_SESSION['user'])) { header('Location: index.php'); exit; }

include_once 'includes/DBConn.php';

$error    = '';
$info     = '';
$loggedIn = false;
$userData = [];
$sticky   = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';

    // Sticky: repopulate non-password fields
    $sticky['username'] = $username;
    $sticky['email']    = $email;

    // ── Basic required-field check ─────────────────────────
    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } else {
        // ── Fetch user by username using associative array ─
        $stmt = $conn->prepare(
            "SELECT * FROM tblUser WHERE username = ? AND email = ? LIMIT 1"
        );
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user   = $result->fetch_assoc(); // associative array
        $stmt->close();

        if (!$user) {
            // User does not exist
            $error = "No account found with that username and email. You can <a href='register.php'>register here</a>.";
        } else {
            // Compare hashed password
            $hashedInput = md5($password);
            if ($hashedInput !== $user['password']) {
                // Wrong password — sticky form redisplays
                $error = "Incorrect password. Please try again.";
            } elseif ((int)$user['is_verified'] === 0) {
                // Account not yet verified by admin
                $info = "Your account is pending administrator verification. Please wait until an admin approves your registration.";
            } else {
                // ── Successful login ───────────────────────
                $loggedIn = true;
                $userData = $user; // full associative array

                // Store session (column names as associative keys)
                $_SESSION['user'] = [
                    'user_id'  => $user['user_id'],
                    'name'     => $user['name'],
                    'email'    => $user['email'],
                    'username' => $user['username'],
                    'role'     => $user['role'],
                ];
            }
        }
    }
    $conn->close();
}

$pageTitle = 'Login – Pastimes';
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

<div class="auth-wrap">
    <!-- Brand panel -->
    <div class="auth-brand">
        <div class="logo">PASTI<span>MES</span></div>
        <p>Welcome back to Pastimes. Log in to continue buying and selling second-hand branded clothing.</p>
        <br>
        <p style="font-size:13px;color:rgba(255,255,255,.55);">Credentials are securely verified against the MySQL database using MD5 hashing.</p>
    </div>

    <!-- Login card -->
    <div class="auth-card">

        <?php if ($loggedIn): ?>
            <!-- ── Logged-in success display ──────────────── -->
            <div class="alert alert-success" style="font-size:15px;font-weight:600;">
                User <?= htmlspecialchars($userData['name']) ?> is logged in.
            </div>

            <!-- Display user data using associative array columns -->
            <h3 style="color:var(--navy);margin-bottom:12px;">Your Account Details</h3>
            <table style="width:100%;font-size:13px;border-collapse:collapse;">
                <?php
                // Display using associative array keys (column names)
                $displayFields = [
                    'user_id'     => 'User ID',
                    'name'        => 'Full Name',
                    'email'       => 'Email Address',
                    'username'    => 'Username',
                    'role'        => 'Account Role',
                    'is_verified' => 'Verified',
                    'created_at'  => 'Registered On',
                ];
                foreach ($displayFields as $col => $label):
                    $val = $userData[$col] ?? '—';
                    if ($col === 'is_verified') $val = $val ? 'Yes' : 'No';
                    if ($col === 'password')    $val = '••••••••';
                ?>
                <tr>
                    <td style="padding:7px 10px;font-weight:600;color:var(--navy);border-bottom:1px solid var(--border);width:40%;"><?= htmlspecialchars($label) ?></td>
                    <td style="padding:7px 10px;border-bottom:1px solid var(--border);"><?= htmlspecialchars($val) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>

            <div style="display:flex;gap:10px;margin-top:20px;">
                <a href="index.php"      class="btn btn-primary">🏠 Home</a>
                <a href="dashboard.php"  class="btn btn-navy">📊 Dashboard</a>
                <a href="marketplace.php" class="btn btn-outline">🛍️ Browse</a>
            </div>

        <?php else: ?>

            <h2>Welcome Back</h2>
            <p class="sub">Sign in to your Pastimes account</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= $error ?></div>
            <?php endif; ?>
            <?php if ($info): ?>
                <div class="alert alert-warning"><?= htmlspecialchars($info) ?></div>
            <?php endif; ?>

            <!-- HTML5 validation form -->
            <form method="POST" action="login.php">
                <div class="form-group">
                    <label>Username *</label>
                    <!-- Sticky: value repopulated on failed attempt -->
                    <input type="text" name="username"
                           placeholder="Enter your username"
                           value="<?= htmlspecialchars($sticky['username']) ?>"
                           required
                           minlength="3"
                           title="Username is required">
                </div>
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email"
                           placeholder="Enter your email address"
                           value="<?= htmlspecialchars($sticky['email']) ?>"
                           required
                           title="A valid email address is required">
                </div>
                <div class="form-group">
                    <label>Password *</label>
                    <!-- Password field is NOT repopulated (sticky for other fields only) -->
                    <input type="password" name="password"
                           placeholder="Enter your password"
                           required
                           minlength="8"
                           title="Password must be at least 8 characters">
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;font-size:13px;">
                    <label style="display:flex;gap:6px;align-items:center;text-transform:none;letter-spacing:0;font-weight:400;color:var(--muted);">
                        <input type="checkbox" name="remember"> Remember me for 30 days
                    </label>
                    <a href="forgot.php" style="color:var(--teal);text-decoration:none;">Forgot password?</a>
                </div>
                <!-- HTML5: clicking this button triggers browser validation first -->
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
