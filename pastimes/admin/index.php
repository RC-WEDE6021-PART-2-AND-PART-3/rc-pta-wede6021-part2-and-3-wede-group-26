<?php
// ============================================================
// admin/index.php  –  Pastimes Admin Dashboard
// • Verify new customer registrations
// • Add, update and delete customers
// ============================================================
session_start();
if (!isset($_SESSION['admin'])) { header('Location: login.php'); exit; }

include_once '../includes/DBConn.php';

$msg    = '';
$msgType = 'success';

// ── Handle POST actions ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // VERIFY user (set is_verified = 1)
    if ($action === 'verify') {
        $uid  = (int)$_POST['user_id'];
        $stmt = $conn->prepare("UPDATE tblUser SET is_verified=1 WHERE user_id=?");
        $stmt->bind_param("i", $uid);
        $stmt->execute() ? $msg = "User verified successfully." : ($msg = "Verify failed: " . $conn->error);
        $stmt->close();

    // UNVERIFY user
    } elseif ($action === 'unverify') {
        $uid  = (int)$_POST['user_id'];
        $stmt = $conn->prepare("UPDATE tblUser SET is_verified=0 WHERE user_id=?");
        $stmt->bind_param("i", $uid);
        $stmt->execute() ? $msg = "User unverified." : ($msg = "Failed: " . $conn->error);
        $stmt->close();

    // DELETE user
    } elseif ($action === 'delete') {
        $uid  = (int)$_POST['user_id'];
        $stmt = $conn->prepare("DELETE FROM tblUser WHERE user_id=?");
        $stmt->bind_param("i", $uid);
        $stmt->execute() ? $msg = "User deleted." : ($msg = "Delete failed: " . $conn->error);
        $stmt->close();
        $msgType = 'error';

    // ADD customer
    } elseif ($action === 'add') {
        $name   = trim($_POST['name']     ?? '');
        $email  = trim($_POST['email']    ?? '');
        $uname  = trim($_POST['username'] ?? '');
        $pass   = md5($_POST['password']  ?? 'Password1');
        $role   = $_POST['role'] ?? 'buyer';
        $ver    = isset($_POST['is_verified']) ? 1 : 0;

        $stmt = $conn->prepare(
            "INSERT INTO tblUser (name,email,username,password,role,is_verified) VALUES (?,?,?,?,?,?)"
        );
        $stmt->bind_param("sssssi", $name, $email, $uname, $pass, $role, $ver);
        $stmt->execute() ? $msg = "Customer '$name' added." : ($msg = "Add failed: " . $conn->error);
        $stmt->close();

    // UPDATE customer
    } elseif ($action === 'update') {
        $uid   = (int)$_POST['user_id'];
        $name  = trim($_POST['name']  ?? '');
        $email = trim($_POST['email'] ?? '');
        $role  = $_POST['role'] ?? 'buyer';
        $ver   = (int)($_POST['is_verified'] ?? 0);

        $stmt = $conn->prepare(
            "UPDATE tblUser SET name=?, email=?, role=?, is_verified=? WHERE user_id=?"
        );
        $stmt->bind_param("sssii", $name, $email, $role, $ver, $uid);
        $stmt->execute() ? $msg = "Customer updated." : ($msg = "Update failed: " . $conn->error);
        $stmt->close();
    }
}

// ── Fetch all users ───────────────────────────────────────────
$users   = $conn->query("SELECT * FROM tblUser ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$pending = array_filter($users, fn($u) => $u['is_verified'] == 0);

// ── Stats ─────────────────────────────────────────────────────
$totalUsers   = count($users);
$pendingCount = count($pending);
$totalClothes = $conn->query("SELECT COUNT(*) c FROM tblClothes")->fetch_assoc()['c'] ?? 0;
$totalOrders  = $conn->query("SELECT COUNT(*) c FROM tblOrder")->fetch_assoc()['c']  ?? 0;

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard – Pastimes</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .modal-bg { display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:200; align-items:center; justify-content:center; }
        .modal-bg.open { display:flex; }
        .modal { background:#fff; border-radius:10px; padding:28px; width:420px; max-height:90vh; overflow-y:auto; }
        .modal h3 { color:var(--navy); margin-bottom:18px; }
    </style>
</head>
<body>

<!-- Admin navbar -->
<nav class="navbar">
    <a class="logo" href="../index.php">PASTI<span>MES</span></a>
    <div class="nav-links">
        <span style="color:rgba(255,255,255,.7);font-size:13px;">👤 <?= htmlspecialchars($_SESSION['admin']['name']) ?></span>
        <a href="logout.php" class="btn btn-outline-white btn-sm">Log Out</a>
    </div>
</nav>

<div class="dash-layout">
    <!-- Sidebar -->
    <div class="dash-sidebar">
        <div class="sb-user">
            <div class="sb-name"><?= htmlspecialchars($_SESSION['admin']['name']) ?></div>
            <div class="sb-role">Administrator</div>
        </div>
        <a href="index.php"    class="dash-nav-item active">📊 Dashboard</a>
        <a href="customers.php" class="dash-nav-item">👥 Customers</a>
        <a href="listings.php"  class="dash-nav-item">👗 Listings</a>
        <a href="orders.php"    class="dash-nav-item">📦 Orders</a>
        <a href="../index.php"  class="dash-nav-item">🌐 View Site</a>
        <a href="logout.php"    class="dash-nav-item" style="margin-top:60px;color:rgba(255,255,255,.4);">🚪 Log Out</a>
    </div>

    <!-- Main content -->
    <div class="dash-main">
        <div class="dash-title">Admin Dashboard</div>

        <?php if ($msg): ?>
            <div class="alert alert-<?= $msgType === 'error' ? 'error' : 'success' ?> mb-3"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <!-- Stats row -->
        <div class="grid-4" style="margin-bottom:28px;">
            <div class="stat-card">
                <div class="stat-label">Total Users</div>
                <div class="stat-value"><?= $totalUsers ?></div>
            </div>
            <div class="stat-card warn">
                <div class="stat-label">Pending Verification</div>
                <div class="stat-value"><?= $pendingCount ?></div>
            </div>
            <div class="stat-card info">
                <div class="stat-label">Active Listings</div>
                <div class="stat-value"><?= $totalClothes ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Orders</div>
                <div class="stat-value"><?= $totalOrders ?></div>
            </div>
        </div>

        <!-- ── Pending Verification ────────────────────── -->
        <?php if ($pendingCount > 0): ?>
        <div class="card p-3 mb-3">
            <div class="flex justify-between items-center mb-2">
                <h3 style="color:var(--navy);">⚠️ Pending Verification (<?= $pendingCount ?>)</h3>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>ID</th><th>Name</th><th>Email</th><th>Username</th><th>Role</th><th>Registered</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pending as $u): ?>
                        <tr>
                            <td><?= $u['user_id'] ?></td>
                            <td><?= htmlspecialchars($u['name']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= htmlspecialchars($u['username']) ?></td>
                            <td><span class="badge badge-pending"><?= $u['role'] ?></span></td>
                            <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action"  value="verify">
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                    <button type="submit" class="btn btn-success btn-sm">✅ Verify</button>
                                </form>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this user?');">
                                    <input type="hidden" name="action"  value="delete">
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">🗑 Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- ── All Customers ──────────────────────────── -->
        <div class="card p-3">
            <div class="flex justify-between items-center mb-2">
                <h3 style="color:var(--navy);">👥 All Customers</h3>
                <button class="btn btn-primary btn-sm" onclick="document.getElementById('addModal').classList.add('open')">+ Add Customer</button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>ID</th><th>Name</th><th>Email</th><th>Username</th><th>Role</th><th>Status</th><th>Registered</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= $u['user_id'] ?></td>
                            <td><?= htmlspecialchars($u['name']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= htmlspecialchars($u['username']) ?></td>
                            <td><?= $u['role'] ?></td>
                            <td>
                                <?php if ($u['is_verified']): ?>
                                    <span class="badge badge-verified">Verified</span>
                                <?php else: ?>
                                    <span class="badge badge-pending">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                            <td style="white-space:nowrap;">
                                <!-- Edit button opens modal -->
                                <button class="btn btn-navy btn-sm" onclick="openEdit(<?= htmlspecialchars(json_encode($u)) ?>)">✏️ Edit</button>
                                <!-- Toggle verify -->
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action"  value="<?= $u['is_verified'] ? 'unverify' : 'verify' ?>">
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                    <button type="submit" class="btn btn-sm <?= $u['is_verified'] ? 'btn-outline' : 'btn-success' ?>">
                                        <?= $u['is_verified'] ? '🔒 Unverify' : '✅ Verify' ?>
                                    </button>
                                </form>
                                <!-- Delete -->
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this user?');">
                                    <input type="hidden" name="action"  value="delete">
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">🗑</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ── ADD Customer Modal ──────────────────────────────── -->
<div class="modal-bg" id="addModal">
    <div class="modal">
        <h3>➕ Add New Customer</h3>
        <form method="POST" action="index.php">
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
                <input type="password" name="password" placeholder="Leave blank for default">
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role">
                    <option value="buyer">Buyer</option>
                    <option value="seller">Seller</option>
                </select>
            </div>
            <div class="form-group" style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" name="is_verified" id="ver_add" value="1" style="width:auto;">
                <label for="ver_add" style="text-transform:none;letter-spacing:0;font-weight:400;">Verify immediately</label>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">Add Customer</button>
                <button type="button" class="btn btn-outline" onclick="document.getElementById('addModal').classList.remove('open')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- ── EDIT Customer Modal ─────────────────────────────── -->
<div class="modal-bg" id="editModal">
    <div class="modal">
        <h3>✏️ Edit Customer</h3>
        <form method="POST" action="index.php">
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
                <label>Verified</label>
                <select name="is_verified" id="edit_ver">
                    <option value="1">Yes — Verified</option>
                    <option value="0">No — Pending</option>
                </select>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-navy">Update Customer</button>
                <button type="button" class="btn btn-outline" onclick="document.getElementById('editModal').classList.remove('open')">Cancel</button>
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
// Close modals on background click
document.querySelectorAll('.modal-bg').forEach(bg => {
    bg.addEventListener('click', e => { if (e.target === bg) bg.classList.remove('open'); });
});
</script>

<footer class="site-footer">
    <p>&copy; <?= date('Y') ?> <span>Pastimes</span> Admin Portal</p>
</footer>
</body>
</html>
