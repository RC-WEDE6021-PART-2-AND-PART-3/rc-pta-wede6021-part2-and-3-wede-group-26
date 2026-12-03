<?php
session_start();
if (isset($_SESSION['admin'])) { header('Location: index.php'); exit; }
include_once '../includes/DBConn.php';
$error = ''; $sticky = ['username'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    $sticky['username'] = $u;
    if (!$u || !$p) {
        $error = "Username and password are required.";
    } else {
        $st = $conn->prepare("SELECT * FROM tblAdmin WHERE username=? LIMIT 1");
        $st->bind_param("s",$u); $st->execute();
        $admin = $st->get_result()->fetch_assoc(); $st->close();
        if (!$admin || md5($p) !== $admin['password']) {
            $error = "Invalid administrator credentials.";
        } else {
            $_SESSION['admin'] = ['admin_id'=>$admin['admin_id'],'name'=>$admin['name'],'username'=>$admin['username'],'email'=>$admin['email']];
            header('Location: index.php'); exit;
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Login – Pastimes</title><link rel="stylesheet" href="../css/style.css"></head><body>
<nav class="navbar"><a class="logo" href="../index.php">PASTI<span>MES</span></a>
<div class="nav-links"><a href="../login.php" style="color:rgba(255,255,255,.7);font-size:13px;">← User Login</a></div></nav>
<div class="auth-wrap">
  <div class="auth-brand">
    <div class="logo">PASTI<span>MES</span></div>
    <p>Administrator Portal. Manage users, verify sellers, and oversee the Pastimes platform.</p>
    <div class="auth-feature">✅ Verify new customer registrations</div>
    <div class="auth-feature">👥 Add, update and delete customers</div>
    <div class="auth-feature">👗 Add, update and delete clothing listings</div>
    <div class="auth-feature">💬 Communicate with buyers and sellers</div>
    <div class="auth-feature">📦 Monitor and update orders</div>
  </div>
  <div class="auth-card">
    <h2 style="color:var(--navy);">🔐 Admin Login</h2>
    <p class="sub">Restricted access — administrators only</p>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST" action="login.php">
      <div class="form-group">
        <label>Admin Username *</label>
        <input type="text" name="username" value="<?= htmlspecialchars($sticky['username']) ?>" placeholder="Admin username" required>
      </div>
      <div class="form-group">
        <label>Password *</label>
        <input type="password" name="password" placeholder="••••••••" required>
      </div>
      <button type="submit" class="btn btn-navy btn-block" style="padding:12px;">Sign In as Administrator</button>
    </form>
    <div style="margin-top:18px;padding:12px;background:var(--cream);border-radius:6px;font-size:12px;color:var(--muted);">
      <strong>Default credentials:</strong> username: <code>admin</code> &nbsp;|&nbsp; password: <code>Admin@1234</code><br>
      <em>Run <a href="../loadClothingStore.php" style="color:var(--teal);">loadClothingStore.php</a> first to initialise the database.</em>
    </div>
  </div>
</div>
<footer class="site-footer"><p>&copy; <?= date('Y') ?> <span>Pastimes</span> Admin Portal</p></footer>
</body></html>
