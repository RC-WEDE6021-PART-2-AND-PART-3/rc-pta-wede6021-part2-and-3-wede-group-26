<?php
// ============================================================
// admin/login.php  –  Pastimes Administrator Login
// • Login uses EMAIL address (not username) per rubric
// • Password verified against MD5 hash in tblAdmin
// • Username must be admin email address
// ============================================================
session_start();
if (isset($_SESSION['admin'])) { header('Location: index.php'); exit; }

include_once '../includes/DBConn.php';

$error  = '';
$sticky = ['email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';
    $sticky['email'] = $email;

    if (empty($email) || empty($password)) {
        $error = "Email and password are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Fetch admin by EMAIL address
        $stmt = $conn->prepare("SELECT * FROM tblAdmin WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin  = $result->fetch_assoc();
        $stmt->close();

        if (!$admin) {
            // No admin found with that email
            $error = "No administrator account found with that email address.";
        } elseif (md5($password) !== $admin['password']) {
            // Email found but password wrong
            $error = "Incorrect password. Please try again.";
        } else {
            // ── Successful admin login ──────────────────
            $_SESSION['admin'] = [
                'admin_id' => $admin['admin_id'],
                'name'     => $admin['name'],
                'username' => $admin['username'],
                'email'    => $admin['email'],
            ];
            header('Location: index.php');
            exit;
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login – Pastimes</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="logo" href="../index.php">PASTI<span>MES</span></a>
    <div class="nav-links">
        <a href="../index.php" style="color:rgba(255,255,255,.7)">← Back to Site</a>
    </div>
</nav>

<div class="auth-wrap">
    <!-- Brand panel -->
    <div class="auth-brand">
        <div class="logo">PASTI<span>MES</span></div>
        <p>Administrator Portal. Manage users, verify sellers, and oversee the Pastimes platform.</p>
        <div class="auth-feature">✅ Verify new customer registrations</div>
        <div class="auth-feature">👥 Add, update and delete customers</div>
        <div class="auth-feature">🏷️ Manage product listings</div>
        <div class="auth-feature">📦 Monitor orders and disputes</div>
    </div>

    <!-- Login card -->
    <div class="auth-card">
        <h2 style="color:var(--navy);">🔐 Admin Login</h2>
        <p class="sub">Restricted access — administrators only</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <!-- EMAIL field (rubric: username must be admin email address) -->
            <div class="form-group">
                <label>Admin Email Address *</label>
                <input type="email"
                       name="email"
                       value="<?= htmlspecialchars($sticky['email']) ?>"
                       placeholder="admin@pastimes.co.za"
                       required>
            </div>

            <div class="form-group">
                <label>Password *</label>
                <input type="password"
                       name="password"
                       placeholder="••••••••"
                       required>
            </div>

            <button type="submit" class="btn btn-navy btn-block" style="padding:12px;">
                Sign In as Administrator
            </button>
        </form>

        <p style="font-size:12px;color:var(--muted);text-align:center;margin-top:14px;">
            Not an administrator? <a href="../login.php" style="color:var(--teal);">User Login</a>
        </p>

        <!-- Default credentials reminder -->
        <div style="margin-top:20px;padding:12px;background:var(--cream);border-radius:6px;font-size:12px;color:var(--muted);">
            <strong>Default credentials:</strong><br>
            Email: <code>admin@pastimes.co.za</code><br>
            Password: <code>Admin@1234</code>
        </div>
    </div>
</div>

<footer class="site-footer">
    <p>&copy; <?= date('Y') ?> <span>Pastimes</span> Admin Portal</p>
</footer>
</body>
</html>