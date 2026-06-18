<?php
session_start();
if (!isset($_SESSION['admin'])) { header('Location: login.php'); exit; }
include_once '../includes/DBConn.php';

$msg = ''; $msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'verify') {
        $uid = (int)$_POST['user_id'];
        $st  = $conn->prepare("UPDATE tblUser SET is_verified=1 WHERE user_id=?");
        $st->bind_param("i",$uid); $st->execute() ? $msg="User verified — they can now log in." : ($msg="Error: ".$conn->error); $st->close();

    } elseif ($action === 'unverify') {
        $uid = (int)$_POST['user_id'];
        $st  = $conn->prepare("UPDATE tblUser SET is_verified=0 WHERE user_id=?");
        $st->bind_param("i",$uid); $st->execute() ? $msg="User unverified." : ($msg="Error: ".$conn->error); $st->close();

    } elseif ($action === 'delete_user') {
        $uid = (int)$_POST['user_id'];
        $conn->query("SET FOREIGN_KEY_CHECKS=0");
        $st  = $conn->prepare("DELETE FROM tblUser WHERE user_id=?");
        $st->bind_param("i",$uid); $st->execute() ? $msg="User deleted." : ($msg="Error: ".$conn->error); $st->close();
        $conn->query("SET FOREIGN_KEY_CHECKS=1"); $msgType='info';

    } elseif ($action === 'add_user') {
        $name  = trim($_POST['name']     ?? '');
        $email = trim($_POST['email']    ?? '');
        $uname = trim($_POST['username'] ?? '');
        $pass  = md5(!empty($_POST['password']) ? $_POST['password'] : 'Password1');
        $role  = in_array($_POST['role'] ?? '', ['buyer','seller']) ? $_POST['role'] : 'buyer';
        $ver   = isset($_POST['is_verified']) ? 1 : 0;
        if (!$name || !$email || !$uname) {
            $msg = "Name, email and username are required."; $msgType = 'error';
        } else {
            $st = $conn->prepare("INSERT INTO tblUser (name,email,username,password,role,is_verified) VALUES (?,?,?,?,?,?)");
            $st->bind_param("sssssi",$name,$email,$uname,$pass,$role,$ver);
            $st->execute() ? $msg="Customer '$name' added." : ($msg="Error: ".$conn->error); $st->close();
        }

    } elseif ($action === 'update_user') {
        $uid  = (int)$_POST['user_id'];
        $name = trim($_POST['name']  ?? '');
        $email= trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'buyer';
        $ver  = (int)($_POST['is_verified'] ?? 0);
        if (!empty($_POST['new_password'])) {
            $np = md5($_POST['new_password']);
            $st = $conn->prepare("UPDATE tblUser SET name=?,email=?,role=?,is_verified=?,password=? WHERE user_id=?");
            $st->bind_param("sssisi",$name,$email,$role,$ver,$np,$uid);
        } else {
            $st = $conn->prepare("UPDATE tblUser SET name=?,email=?,role=?,is_verified=? WHERE user_id=?");
            $st->bind_param("sssii",$name,$email,$role,$ver,$uid);
        }
        $st->execute() ? $msg="Customer updated." : ($msg="Error: ".$conn->error); $st->close();

    } elseif ($action === 'delete_clothing') {
        $cid = (int)$_POST['clothes_id'];
        $conn->query("SET FOREIGN_KEY_CHECKS=0");
        $st  = $conn->prepare("DELETE FROM tblClothes WHERE clothes_id=?");
        $st->bind_param("i",$cid); $st->execute() ? $msg="Listing removed." : ($msg="Error: ".$conn->error); $st->close();
        $conn->query("SET FOREIGN_KEY_CHECKS=1"); $msgType='info';

    } elseif ($action === 'update_clothing') {
        $cid   = (int)$_POST['clothes_id'];
        $price = (float)($_POST['price'] ?? 0);
        $sold  = (int)($_POST['is_sold'] ?? 0);
        $st    = $conn->prepare("UPDATE tblClothes SET price=?,is_sold=? WHERE clothes_id=?");
        $st->bind_param("dii",$price,$sold,$cid);
        $st->execute() ? $msg="Listing updated." : ($msg="Error: ".$conn->error); $st->close();

    } elseif ($action === 'update_order') {
        $oid    = (int)$_POST['order_id'];
        $status = $_POST['status'] ?? 'pending';
        $st     = $conn->prepare("UPDATE tblOrder SET status=? WHERE order_id=?");
        $st->bind_param("si",$status,$oid);
        $st->execute() ? $msg="Order #$oid updated to '".ucfirst($status)."'." : ($msg="Error: ".$conn->error); $st->close();

    } elseif ($action === 'send_message') {
        $recv = (int)$_POST['receiver_id'];
        $txt  = trim($_POST['message_text'] ?? '');
        if (!$recv || !$txt) {
            $msg = "Please select a user and type a message."; $msgType = 'error';
        } else {
            // Use or create admin's user record so messages work
            $adminEmail = $conn->real_escape_string($_SESSION['admin']['email']);
            $aRow = $conn->query("SELECT user_id FROM tblUser WHERE email='$adminEmail' LIMIT 1")->fetch_assoc();
            if (!$aRow) {
                $conn->query("INSERT IGNORE INTO tblUser (name,email,username,password,role,is_verified) VALUES ('Administrator','$adminEmail','_admin','" . md5('Admin@1234') . "','admin',1)");
                $sid = $conn->insert_id;
            } else {
                $sid = $aRow['user_id'];
            }
            $st = $conn->prepare("INSERT INTO tblMessages (sender_id,receiver_id,message) VALUES (?,?,?)");
            $st->bind_param("iis",$sid,$recv,$txt);
            $st->execute() ? $msg="Message sent successfully." : ($msg="Error: ".$conn->error); $st->close();
        }
    }
}

// Fetch data
$users   = $conn->query("SELECT * FROM tblUser ORDER BY is_verified ASC, created_at DESC")->fetch_all(MYSQLI_ASSOC);
$pending = array_filter($users, fn($u) => $u['is_verified'] == 0);
$clothes = $conn->query("SELECT c.*,u.name AS sname FROM tblClothes c JOIN tblUser u ON c.seller_id=u.user_id ORDER BY c.created_at DESC LIMIT 50")->fetch_all(MYSQLI_ASSOC);
$orders  = $conn->query("SELECT o.*,u.name AS bname,c.name AS iname FROM tblOrder o JOIN tblUser u ON o.buyer_id=u.user_id JOIN tblClothes c ON c.clothes_id=o.clothes_id ORDER BY o.ordered_at DESC LIMIT 30")->fetch_all(MYSQLI_ASSOC);
$uCount  = count($users);
$pCount  = count($pending);
$cCount  = $conn->query("SELECT COUNT(*) c FROM tblClothes WHERE is_sold=0")->fetch_assoc()['c'];
$oCount  = $conn->query("SELECT COUNT(*) c FROM tblOrder")->fetch_assoc()['c'];
$conn->close();
$statuses = ['pending','shipped','delivered','cancelled'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Dashboard – Pastimes</title>
<link rel="stylesheet" href="../css/style.css">
<style>
.modal-bg{display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:200;align-items:center;justify-content:center;}
.modal-bg.open{display:flex;}
.modal{background:#fff;border-radius:10px;padding:28px;width:460px;max-height:90vh;overflow-y:auto;}
.modal h3{color:var(--navy);margin-bottom:18px;}
.tab-btn{padding:10px 20px;border:none;background:var(--cream);cursor:pointer;font-size:13px;font-weight:600;border-bottom:3px solid transparent;transition:.2s;font-family:inherit;}
.tab-btn.active{border-bottom-color:var(--teal);color:var(--teal);background:#fff;}
.tab-pane{display:none;}.tab-pane.active{display:block;}
</style>
</head>
<body>
<nav class="navbar">
  <a class="logo" href="../index.php">PASTI<span>MES</span></a>
  <div class="nav-links">
    <span style="color:rgba(255,255,255,.7);font-size:13px;">🔐 <?= htmlspecialchars($_SESSION['admin']['name']) ?></span>
    <a href="../index.php" class="btn btn-outline-white btn-sm">View Site</a>
    <a href="logout.php"   class="btn btn-outline-white btn-sm">Log Out</a>
  </div>
</nav>

<div class="dash-layout">
  <div class="dash-sidebar">
    <div class="sb-user">
      <div class="sb-name"><?= htmlspecialchars($_SESSION['admin']['name']) ?></div>
      <div class="sb-role">Administrator</div>
    </div>
    <a href="index.php"     class="dash-nav-item active">📊 Dashboard</a>
    <a href="customers.php" class="dash-nav-item">👥 Customers</a>
    <a href="listings.php"  class="dash-nav-item">👗 Listings</a>
    <a href="orders.php"    class="dash-nav-item">📦 Orders</a>
    <a href="../index.php"  class="dash-nav-item">🌐 View Site</a>
    <a href="logout.php"    class="dash-nav-item" style="margin-top:50px;color:rgba(255,255,255,.35);">🚪 Log Out</a>
  </div>

  <div class="dash-main">
    <div class="dash-title">Admin Dashboard</div>

    <?php if ($msg): ?>
      <div class="alert alert-<?= $msgType==='error'?'error':($msgType==='info'?'info':'success') ?> mb-3"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="grid-4" style="margin-bottom:24px;">
      <div class="stat-card"><div class="stat-label">Total Users</div><div class="stat-value"><?= $uCount ?></div></div>
      <div class="stat-card warn"><div class="stat-label">Pending Verification</div><div class="stat-value"><?= $pCount ?></div></div>
      <div class="stat-card info"><div class="stat-label">Active Listings</div><div class="stat-value"><?= $cCount ?></div></div>
      <div class="stat-card"><div class="stat-label">Total Orders</div><div class="stat-value"><?= $oCount ?></div></div>
    </div>

    <?php if ($pCount > 0): ?>
      <div class="alert alert-warning mb-3">⚠️ <?= $pCount ?> user(s) are awaiting administrator verification before they can log in.</div>
    <?php endif; ?>

    <!-- Tabs -->
    <div style="border-bottom:1px solid var(--border);margin-bottom:20px;display:flex;flex-wrap:wrap;">
      <button class="tab-btn active" onclick="showTab('users',this)">👥 Users (<?= $uCount ?>)</button>
      <button class="tab-btn" onclick="showTab('listings',this)">👗 Listings</button>
      <button class="tab-btn" onclick="showTab('orders',this)">📦 Orders</button>
      <button class="tab-btn" onclick="showTab('comms',this)">💬 Message Users</button>
    </div>

    <!-- USERS -->
    <div id="tab-users" class="tab-pane active">
      <div class="flex justify-between items-center mb-2">
        <h3 style="color:var(--navy);">All Customers</h3>
        <button class="btn btn-primary btn-sm" onclick="document.getElementById('addModal').classList.add('open')">+ Add Customer</button>
      </div>
      <div class="card"><div class="table-wrap"><table>
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Username</th><th>Role</th><th>Status</th><th>Registered</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
        <tr style="<?= !$u['is_verified']?'background:#fffbf0;':'' ?>">
          <td><?= $u['user_id'] ?></td>
          <td><strong><?= htmlspecialchars($u['name']) ?></strong></td>
          <td style="font-size:12px;"><?= htmlspecialchars($u['email']) ?></td>
          <td>@<?= htmlspecialchars($u['username']) ?></td>
          <td><span class="badge <?= $u['role']==='seller'?'badge-exc':'badge-good' ?>"><?= ucfirst($u['role']) ?></span></td>
          <td><?= $u['is_verified']?'<span class="badge badge-verified">✅ Verified</span>':'<span class="badge badge-pending">⏳ Pending</span>' ?></td>
          <td style="white-space:nowrap;"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
          <td style="white-space:nowrap;">
            <button class="btn btn-navy btn-sm" onclick="openEditUser(<?= htmlspecialchars(json_encode($u)) ?>)">✏️</button>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="action" value="<?= $u['is_verified']?'unverify':'verify' ?>">
              <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
              <button class="btn btn-sm <?= $u['is_verified']?'btn-outline':'btn-success' ?>" title="<?= $u['is_verified']?'Unverify':'Verify' ?>"><?= $u['is_verified']?'🔒':'✅' ?></button>
            </form>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($u['name'])) ?>?')">
              <input type="hidden" name="action" value="delete_user">
              <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
              <button class="btn btn-danger btn-sm">🗑</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div></div>
    </div>

    <!-- LISTINGS -->
    <div id="tab-listings" class="tab-pane">
      <h3 style="color:var(--navy);margin-bottom:14px;">Clothing Listings</h3>
      <div class="card"><div class="table-wrap"><table>
        <thead><tr><th>ID</th><th>Name</th><th>Brand</th><th>Price</th><th>Seller</th><th>Condition</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($clothes as $c): ?>
        <tr>
          <td><?= $c['clothes_id'] ?></td>
          <td><strong><?= htmlspecialchars($c['name']) ?></strong></td>
          <td><?= htmlspecialchars($c['brand']) ?></td>
          <td style="color:var(--teal);font-weight:700;">R <?= number_format($c['price'],2) ?></td>
          <td><?= htmlspecialchars($c['sname']) ?></td>
          <td><?= $c['condition_label'] ?></td>
          <td><?= $c['is_sold']?'<span class="badge badge-sold">Sold</span>':'<span class="badge badge-verified">Active</span>' ?></td>
          <td style="white-space:nowrap;">
            <form method="POST" style="display:inline-flex;gap:4px;align-items:center;">
              <input type="hidden" name="action" value="update_clothing">
              <input type="hidden" name="clothes_id" value="<?= $c['clothes_id'] ?>">
              <input type="number" name="price" value="<?= $c['price'] ?>" step="0.01" style="width:70px;padding:4px 6px;border:1px solid var(--border);border-radius:4px;font-size:12px;">
              <select name="is_sold" style="padding:4px 6px;border:1px solid var(--border);border-radius:4px;font-size:12px;">
                <option value="0" <?= !$c['is_sold']?'selected':'' ?>>Active</option>
                <option value="1" <?= $c['is_sold']?'selected':'' ?>>Sold</option>
              </select>
              <button type="submit" class="btn btn-navy btn-sm">Save</button>
            </form>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Remove listing?')">
              <input type="hidden" name="action" value="delete_clothing">
              <input type="hidden" name="clothes_id" value="<?= $c['clothes_id'] ?>">
              <button class="btn btn-danger btn-sm">🗑</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div></div>
    </div>

    <!-- ORDERS -->
    <div id="tab-orders" class="tab-pane">
      <h3 style="color:var(--navy);margin-bottom:14px;">Order Management</h3>
      <div class="card"><div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Item</th><th>Buyer</th><th>Total</th><th>City</th><th>Status</th><th>Date</th><th>Update</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
        <tr>
          <td>#<?= $o['order_id'] ?></td>
          <td><?= htmlspecialchars($o['iname']) ?></td>
          <td><?= htmlspecialchars($o['bname']) ?></td>
          <td style="color:var(--teal);font-weight:700;">R <?= number_format($o['total_price'],2) ?></td>
          <td><?= htmlspecialchars($o['delivery_city']) ?></td>
          <td><span class="badge badge-<?= $o['status']==='delivered'?'verified':($o['status']==='cancelled'?'fair':'pending') ?>"><?= ucfirst($o['status']) ?></span></td>
          <td><?= date('d M Y', strtotime($o['ordered_at'])) ?></td>
          <td>
            <form method="POST" style="display:flex;gap:5px;">
              <input type="hidden" name="action" value="update_order">
              <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
              <select name="status" style="padding:5px 8px;border:1px solid var(--border);border-radius:4px;font-size:12px;">
                <?php foreach ($statuses as $s): ?>
                  <option value="<?= $s ?>" <?= $o['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn btn-navy btn-sm">Save</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div></div>
    </div>

    <!-- COMMUNICATIONS -->
    <div id="tab-comms" class="tab-pane">
      <h3 style="color:var(--navy);margin-bottom:6px;">💬 Communicate with Buyers &amp; Sellers</h3>
      <p style="color:var(--muted);font-size:13px;margin-bottom:20px;">Send messages to ensure correct items are delivered and received in good condition.</p>
      <div style="background:#fff;border-radius:10px;padding:24px;box-shadow:0 1px 8px rgba(0,0,0,.07);max-width:600px;">
        <form method="POST">
          <input type="hidden" name="action" value="send_message">
          <div class="form-group">
            <label>Send To *</label>
            <select name="receiver_id" required>
              <option value="">— Select buyer or seller —</option>
              <?php foreach ($users as $u): ?>
                <option value="<?= $u['user_id'] ?>"><?= htmlspecialchars($u['name']) ?> (@<?= htmlspecialchars($u['username']) ?>) — <?= ucfirst($u['role']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Message *</label>
            <textarea name="message_text" required placeholder="e.g. Your order has been dispatched and will arrive within 3-5 business days. Please inspect the item on delivery and confirm it matches the description…" style="min-height:120px;"></textarea>
          </div>
          <button type="submit" class="btn btn-primary">📨 Send Message</button>
        </form>
      </div>
    </div>

  </div>
</div>

<!-- ADD USER MODAL -->
<div class="modal-bg" id="addModal"><div class="modal">
  <h3>➕ Add New Customer</h3>
  <form method="POST"><input type="hidden" name="action" value="add_user">
    <div class="form-group"><label>Full Name *</label><input type="text" name="name" required></div>
    <div class="form-group"><label>Email *</label><input type="email" name="email" required></div>
    <div class="form-group"><label>Username *</label><input type="text" name="username" required></div>
    <div class="form-group"><label>Password (default: Password1)</label><input type="password" name="password" placeholder="Leave blank for default"></div>
    <div class="form-group"><label>Role</label><select name="role"><option value="buyer">Buyer</option><option value="seller">Seller</option></select></div>
    <div class="form-group" style="display:flex;gap:8px;align-items:center;">
      <input type="checkbox" name="is_verified" value="1" id="chk_add" style="width:auto;">
      <label for="chk_add" style="text-transform:none;letter-spacing:0;font-weight:400;">Verify immediately</label>
    </div>
    <div style="display:flex;gap:10px;">
      <button type="submit" class="btn btn-primary">Add Customer</button>
      <button type="button" class="btn btn-outline" onclick="document.getElementById('addModal').classList.remove('open')">Cancel</button>
    </div>
  </form>
</div></div>

<!-- EDIT USER MODAL -->
<div class="modal-bg" id="editModal"><div class="modal">
  <h3>✏️ Edit Customer</h3>
  <form method="POST"><input type="hidden" name="action" value="update_user">
    <input type="hidden" name="user_id" id="eu_id">
    <div class="form-group"><label>Full Name *</label><input type="text" name="name" id="eu_name" required></div>
    <div class="form-group"><label>Email *</label><input type="email" name="email" id="eu_email" required></div>
    <div class="form-group"><label>Role</label><select name="role" id="eu_role"><option value="buyer">Buyer</option><option value="seller">Seller</option></select></div>
    <div class="form-group"><label>Status</label><select name="is_verified" id="eu_ver"><option value="1">✅ Verified — Can log in</option><option value="0">⏳ Pending — Cannot log in</option></select></div>
    <div class="form-group"><label>Reset Password (blank = keep current)</label><input type="password" name="new_password" placeholder="Enter new password to reset"></div>
    <div style="display:flex;gap:10px;">
      <button type="submit" class="btn btn-navy">Save Changes</button>
      <button type="button" class="btn btn-outline" onclick="document.getElementById('editModal').classList.remove('open')">Cancel</button>
    </div>
  </form>
</div></div>

<script>
function showTab(id,btn){
  document.querySelectorAll('.tab-pane').forEach(p=>p.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
  document.getElementById('tab-'+id).classList.add('active');
  btn.classList.add('active');
}
function openEditUser(u){
  document.getElementById('eu_id').value=u.user_id;
  document.getElementById('eu_name').value=u.name;
  document.getElementById('eu_email').value=u.email;
  document.getElementById('eu_role').value=u.role;
  document.getElementById('eu_ver').value=u.is_verified;
  document.getElementById('editModal').classList.add('open');
}
document.querySelectorAll('.modal-bg').forEach(bg=>bg.addEventListener('click',e=>{if(e.target===bg)bg.classList.remove('open');}));
</script>
<footer class="site-footer"><p>&copy; <?= date('Y') ?> <span>Pastimes</span> Admin Portal</p></footer>
</body></html>
