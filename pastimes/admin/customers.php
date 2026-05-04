<?php
// ============================================================
// admin/customers.php  –  Full Customer CRUD Management
// ============================================================
session_start();
if (!isset($_SESSION['admin'])) { header('Location: login.php'); exit; }
include_once '../includes/DBConn.php';

$msg     = '';
$msgType = 'success';

// ── Handle POST actions ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name  = trim($_POST['name']     ?? '');
        $email = trim($_POST['email']    ?? '');
        $uname = trim($_POST['username'] ?? '');
        $pass  = !empty($_POST['password']) ? md5($_POST['password']) : md5('Password1');
        $role  = in_array($_POST['role'] ?? '', ['buyer','seller']) ? $_POST['role'] : 'buyer';
        $ver   = isset($_POST['is_verified']) ? 1 : 0;

        if (!$name || !$email || !$uname) {
            $msg = "Name, email and username are required."; $msgType = 'error';
        } else {
            $stmt = $conn->prepare("INSERT INTO tblUser (name,email,username,password,role,is_verified) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param("sssssi", $name,$email,$uname,$pass,$role,$ver);
            $stmt->execute() ? $msg = "Customer '$name' added successfully." : ($msg = "Error: ".$conn->error);
            $stmt->close();
        }

    } elseif ($action === 'update') {
        $uid   = (int)$_POST['user_id'];
        $name  = trim($_POST['name']  ?? '');
        $email = trim($_POST['email'] ?? '');
        $role  = $_POST['role'] ?? 'buyer';
        $ver   = (int)($_POST['is_verified'] ?? 0);
        // Optional password reset
        if (!empty($_POST['new_password'])) {
            $newPass = md5($_POST['new_password']);
            $stmt = $conn->prepare("UPDATE tblUser SET name=?,email=?,role=?,is_verified=?,password=? WHERE user_id=?");
            $stmt->bind_param("sssisi", $name,$email,$role,$ver,$newPass,$uid);
        } else {
            $stmt = $conn->prepare("UPDATE tblUser SET name=?,email=?,role=?,is_verified=? WHERE user_id=?");
            $stmt->bind_param("sssii", $name,$email,$role,$ver,$uid);
        }
        $stmt->execute() ? $msg = "Customer updated." : ($msg = "Update error: ".$conn->error);
        $stmt->close();

    } elseif ($action === 'delete') {
        $uid  = (int)$_POST['user_id'];
        $stmt = $conn->prepare("DELETE FROM tblUser WHERE user_id=?");
        $stmt->bind_param("i", $uid);
        $stmt->execute() ? $msg = "Customer deleted." : ($msg = "Delete error: ".$conn->error);
        $stmt->close();
        $msgType = 'info';

    } elseif ($action === 'verify') {
        $uid  = (int)$_POST['user_id'];
        $stmt = $conn->prepare("UPDATE tblUser SET is_verified=1 WHERE user_id=?");
        $stmt->bind_param("i", $uid);
        $stmt->execute() ? $msg = "Customer verified — they can now log in." : ($msg = "Error: ".$conn->error);
        $stmt->close();

    } elseif ($action === 'unverify') {
        $uid  = (int)$_POST['user_id'];
        $stmt = $conn->prepare("UPDATE tblUser SET is_verified=0 WHERE user_id=?");
        $stmt->bind_param("i", $uid);
        $stmt->execute() ? $msg = "Customer unverified." : ($msg = "Error: ".$conn->error);
        $stmt->close();
    }
}

// ── Filters ───────────────────────────────────────────────────
$search  = trim($_GET['search'] ?? '');
$filter  = $_GET['filter'] ?? 'all';

$sql = "SELECT * FROM tblUser WHERE 1=1";
if ($search) $sql .= " AND (name LIKE '%".  $conn->real_escape_string($search) . "%' OR email LIKE '%" . $conn->real_escape_string($search) . "%' OR username LIKE '%" . $conn->real_escape_string($search) . "%')";
if ($filter === 'pending')  $sql .= " AND is_verified = 0";
if ($filter === 'verified') $sql .= " AND is_verified = 1";
if ($filter === 'sellers')  $sql .= " AND role = 'seller'";
if ($filter === 'buyers')   $sql .= " AND role = 'buyer'";
$sql .= " ORDER BY created_at DESC";

$users = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Customer Management – Pastimes Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .modal-bg { display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center; }
        .modal-bg.open { display:flex; }
        .modal { background:#fff;border-radius:10px;padding:28px;width:440px;max-height:90vh;overflow-y:auto; }
        .modal h3 { color:var(--navy);margin-bottom:18px; }
    </style>
</head>
<body>
<nav class="navbar">
    <a class="logo" href="../index.php">PASTI<span>MES</span></a>
    <div class="nav-links">
        <span style="color:rgba(255,255,255,.7);font-size:13px;">👤 <?= htmlspecialchars($_SESSION['admin']['name']) ?></span>
        <a href="logout.php" class="btn btn-outline-white btn-sm">Log Out</a>
    </div>
</nav>

<div class="dash-layout">
    <div class="dash-sidebar">
        <div class="sb-user">
            <div class="sb-name"><?= htmlspecialchars($_SESSION['admin']['name']) ?></div>
            <div class="sb-role">Administrator</div>
        </div>
        <a href="index.php"     class="dash-nav-item">📊 Dashboard</a>
        <a href="customers.php" class="dash-nav-item active">👥 Customers</a>
        <a href="listings.php"  class="dash-nav-item">👗 Listings</a>
        <a href="orders.php"    class="dash-nav-item">📦 Orders</a>
        <a href="../index.php"  class="dash-nav-item">🌐 View Site</a>
        <a href="logout.php"    class="dash-nav-item" style="margin-top:60px;color:rgba(255,255,255,.4);">🚪 Log Out</a>
    </div>

    <div class="dash-main">
        <div class="dash-title">👥 Customer Management</div>

        <?php if ($msg): ?>
            <div class="alert alert-<?= $msgType === 'error' ? 'error' : ($msgType === 'info' ? 'info' : 'success') ?> mb-3">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <!-- Filter/Search bar -->
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:18px;">
            <form method="GET" style="display:flex;gap:8px;flex:1;flex-wrap:wrap;">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                       placeholder="Search name, email or username…"
                       style="flex:1;min-width:200px;padding:9px 14px;border:1.5px solid var(--border);border-radius:5px;font-size:13px;">
                <select name="filter" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:5px;font-size:13px;">
                    <option value="all"      <?= $filter==='all'     ?'selected':''?>>All Users</option>
                    <option value="pending"  <?= $filter==='pending' ?'selected':''?>>Pending Verification</option>
                    <option value="verified" <?= $filter==='verified'?'selected':''?>>Verified Only</option>
                    <option value="sellers"  <?= $filter==='sellers' ?'selected':''?>>Sellers Only</option>
                    <option value="buyers"   <?= $filter==='buyers'  ?'selected':''?>>Buyers Only</option>
                </select>
                <button type="submit" class="btn btn-navy">Search</button>
                <a href="customers.php" class="btn btn-outline btn-sm" style="align-self:center;">Clear</a>
            </form>
            <button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('open')">
                ➕ Add Customer
            </button>
        </div>

        <!-- Customer count -->
        <p style="font-size:13px;color:var(--muted);margin-bottom:12px;">
            Showing <strong><?= count($users) ?></strong> customer(s)
        </p>

        <!-- Customer Table -->
        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($users)): ?>
                        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:30px;">No customers found.</td></tr>
                    <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= $u['user_id'] ?></td>
                            <td><strong><?= htmlspecialchars($u['name']) ?></strong></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td>@<?= htmlspecialchars($u['username']) ?></td>
                            <td><span class="badge <?= $u['role']==='seller'?'badge-exc':'badge-good' ?>"><?= ucfirst($u['role']) ?></span></td>
                            <td>
                                <?php if ($u['is_verified']): ?>
                                    <span class="badge badge-verified">✅ Verified</span>
                                <?php else: ?>
                                    <span class="badge badge-pending">⏳ Pending</span>
                                <?php endif; ?>
                            </td>
                            <td style="white-space:nowrap;"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                            <td style="white-space:nowrap;">
                                <!-- Edit -->
                                <button class="btn btn-navy btn-sm"
                                    onclick="openEdit(<?= htmlspecialchars(json_encode($u)) ?>)">✏️</button>
                                <!-- Verify / Unverify -->
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action"  value="<?= $u['is_verified'] ? 'unverify' : 'verify' ?>">
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                    <button type="submit" class="btn btn-sm <?= $u['is_verified'] ? 'btn-outline' : 'btn-success' ?>"
                                            title="<?= $u['is_verified'] ? 'Unverify user' : 'Verify user' ?>">
                                        <?= $u['is_verified'] ? '🔒' : '✅' ?>
                                    </button>
                                </form>
                                <!-- Delete -->
                                <form method="POST" style="display:inline;"
                                      onsubmit="return confirm('Permanently delete <?= htmlspecialchars(addslashes($u['name'])) ?>?');">
                                    <input type="hidden" name="action"  value="delete">
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">🗑</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ── ADD CUSTOMER MODAL ──────────────────────────────────── -->
<div class="modal-bg" id="addModal">
    <div class="modal">
        <h3>➕ Add New Customer</h3>
        <form method="POST" action="customers.php">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="name" required>
            </div>
            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Username *</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>Password (default: Password1)</label>
                <input type="password" name="password" placeholder="Leave blank to use default">
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role">
                    <option value="buyer">Buyer</option>
                    <option value="seller">Seller</option>
                </select>
            </div>
            <div class="form-group" style="display:flex;gap:8px;align-items:center;">
                <input type="checkbox" name="is_verified" id="chk_add" value="1" style="width:auto;">
                <label for="chk_add" style="text-transform:none;letter-spacing:0;font-weight:400;color:var(--text);">
                    Verify this account immediately
                </label>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">Add Customer</button>
                <button type="button" class="btn btn-outline"
                        onclick="document.getElementById('addModal').classList.remove('open')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- ── EDIT CUSTOMER MODAL ─────────────────────────────────── -->
<div class="modal-bg" id="editModal">
    <div class="modal">
        <h3>✏️ Edit Customer</h3>
        <form method="POST" action="customers.php">
            <input type="hidden" name="action"  value="update">
            <input type="hidden" name="user_id" id="edit_uid">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="name" id="edit_name" required>
            </div>
            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" id="edit_email" required>
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role" id="edit_role">
                    <option value="buyer">Buyer</option>
                    <option value="seller">Seller</option>
                </select>
            </div>
            <div class="form-group">
                <label>Account Status</label>
                <select name="is_verified" id="edit_ver">
                    <option value="1">✅ Verified — Can log in</option>
                    <option value="0">⏳ Pending — Cannot log in</option>
                </select>
            </div>
            <div class="form-group">
                <label>Reset Password (leave blank to keep current)</label>
                <input type="password" name="new_password" placeholder="Enter new password to reset">
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-navy">Save Changes</button>
                <button type="button" class="btn btn-outline"
                        onclick="document.getElementById('editModal').classList.remove('open')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEdit(user) {
    document.getElementById('edit_uid').value   = user.user_id;
    document.getElementById('edit_name').value  = user.name;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_role').value  = user.role;
    document.getElementById('edit_ver').value   = user.is_verified;
    document.getElementById('editModal').classList.add('open');
}
document.querySelectorAll('.modal-bg').forEach(bg => {
    bg.addEventListener('click', e => { if (e.target === bg) bg.classList.remove('open'); });
});
</script>
<footer class="site-footer"><p>&copy; <?= date('Y') ?> <span>Pastimes</span> Admin Portal</p></footer>
</body>
</html>
