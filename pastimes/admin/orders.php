<?php
session_start();
if (!isset($_SESSION['admin'])) { header('Location: login.php'); exit; }
include_once '../includes/DBConn.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oid    = (int)$_POST['order_id'];
    $status = $_POST['status'] ?? 'pending';
    $stmt   = $conn->prepare("UPDATE tblOrder SET status=? WHERE order_id=?");
    $stmt->bind_param("si", $status, $oid);
    $stmt->execute() ? $msg = "Order #$oid updated to '$status'." : ($msg = "Error: ".$conn->error);
    $stmt->close();
}

$orders = $conn->query(
    "SELECT o.*, u.name AS buyer_name, c.name AS item_name
     FROM tblOrder o
     JOIN tblUser u ON u.user_id = o.buyer_id
     JOIN tblClothes c ON c.clothes_id = o.clothes_id
     ORDER BY o.ordered_at DESC"
)->fetch_all(MYSQLI_ASSOC);
$conn->close();

$statuses = ['pending','shipped','delivered','cancelled'];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><title>Orders – Admin</title>
<link rel="stylesheet" href="../css/style.css">
</head><body>
<nav class="navbar">
    <a class="logo" href="../index.php">PASTI<span>MES</span></a>
    <div class="nav-links"><a href="logout.php" class="btn btn-outline-white btn-sm">Log Out</a></div>
</nav>
<div class="dash-layout">
    <div class="dash-sidebar">
        <div class="sb-user"><div class="sb-name"><?= htmlspecialchars($_SESSION['admin']['name']) ?></div><div class="sb-role">Administrator</div></div>
        <a href="index.php"     class="dash-nav-item">📊 Dashboard</a>
        <a href="customers.php" class="dash-nav-item">👥 Customers</a>
        <a href="listings.php"  class="dash-nav-item">👗 Listings</a>
        <a href="orders.php"    class="dash-nav-item active">📦 Orders</a>
        <a href="../index.php"  class="dash-nav-item">🌐 View Site</a>
        <a href="logout.php"    class="dash-nav-item" style="margin-top:60px;color:rgba(255,255,255,.4);">🚪 Log Out</a>
    </div>
    <div class="dash-main">
        <div class="dash-title">📦 Order Management</div>
        <?php if ($msg): ?><div class="alert alert-success mb-2"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>#</th><th>Item</th><th>Buyer</th><th>Total</th><th>Delivery City</th><th>Postal</th><th>Status</th><th>Date</th><th>Update</th></tr></thead>
                    <tbody>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>#<?= $o['order_id'] ?></td>
                        <td><?= htmlspecialchars($o['item_name']) ?></td>
                        <td><?= htmlspecialchars($o['buyer_name']) ?></td>
                        <td style="color:var(--teal);font-weight:700;">R <?= number_format($o['total_price'],2) ?></td>
                        <td><?= htmlspecialchars($o['delivery_city']) ?></td>
                        <td><?= htmlspecialchars($o['postal_code']) ?></td>
                        <td>
                            <span class="badge <?= $o['status']==='delivered'?'badge-verified':($o['status']==='cancelled'?'badge-fair':'badge-pending') ?>">
                                <?= ucfirst($o['status']) ?>
                            </span>
                        </td>
                        <td><?= date('d M Y', strtotime($o['ordered_at'])) ?></td>
                        <td>
                            <form method="POST" style="display:flex;gap:6px;">
                                <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                                <select name="status" style="padding:5px;border:1px solid var(--border);border-radius:4px;font-size:12px;">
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
                </table>
            </div>
        </div>
    </div>
</div>
<footer class="site-footer"><p>&copy; <?= date('Y') ?> <span>Pastimes</span> Admin</p></footer>
</body></html>
