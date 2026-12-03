<?php
session_start();
if (!isset($_SESSION['admin'])) { header('Location: login.php'); exit; }
include_once '../includes/DBConn.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $cid    = (int)$_POST['clothes_id'];
    if ($action === 'remove') {
        $conn->query("DELETE FROM tblClothes WHERE clothes_id=$cid");
        $msg = "Listing removed.";
    } elseif ($action === 'mark_sold') {
        $conn->query("UPDATE tblClothes SET is_sold=1 WHERE clothes_id=$cid");
        $msg = "Listing marked as sold.";
    } elseif ($action === 'reactivate') {
        $conn->query("UPDATE tblClothes SET is_sold=0 WHERE clothes_id=$cid");
        $msg = "Listing reactivated.";
    }
}

$listings = $conn->query(
    "SELECT c.*, u.name AS seller_name FROM tblClothes c
     JOIN tblUser u ON c.seller_id = u.user_id
     ORDER BY c.created_at DESC"
)->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><title>Listings – Admin</title>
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
        <a href="listings.php"  class="dash-nav-item active">👗 Listings</a>
        <a href="orders.php"    class="dash-nav-item">📦 Orders</a>
        <a href="../index.php"  class="dash-nav-item">🌐 View Site</a>
        <a href="logout.php"    class="dash-nav-item" style="margin-top:60px;color:rgba(255,255,255,.4);">🚪 Log Out</a>
    </div>
    <div class="dash-main">
        <div class="dash-title">👗 Manage Listings</div>
        <?php if ($msg): ?><div class="alert alert-success mb-2"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>ID</th><th>Name</th><th>Brand</th><th>Category</th><th>Size</th><th>Condition</th><th>Price</th><th>Seller</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($listings as $l): ?>
                    <tr>
                        <td><?= $l['clothes_id'] ?></td>
                        <td><strong><?= htmlspecialchars($l['name']) ?></strong></td>
                        <td><?= htmlspecialchars($l['brand']) ?></td>
                        <td><?= htmlspecialchars($l['category']) ?></td>
                        <td><?= htmlspecialchars($l['size']) ?></td>
                        <td><?= $l['condition_label'] ?></td>
                        <td style="color:var(--teal);font-weight:700;">R <?= number_format($l['price'],2) ?></td>
                        <td><?= htmlspecialchars($l['seller_name']) ?></td>
                        <td><?= $l['is_sold'] ? '<span class="badge badge-sold">Sold</span>' : '<span class="badge badge-verified">Active</span>' ?></td>
                        <td style="white-space:nowrap;">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="clothes_id" value="<?= $l['clothes_id'] ?>">
                                <input type="hidden" name="action" value="<?= $l['is_sold'] ? 'reactivate' : 'mark_sold' ?>">
                                <button type="submit" class="btn btn-sm <?= $l['is_sold'] ? 'btn-success' : 'btn-outline' ?>">
                                    <?= $l['is_sold'] ? '♻️ Reactivate' : '✓ Mark Sold' ?>
                                </button>
                            </form>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Remove this listing?');">
                                <input type="hidden" name="clothes_id" value="<?= $l['clothes_id'] ?>">
                                <input type="hidden" name="action" value="remove">
                                <button type="submit" class="btn btn-danger btn-sm">🗑 Remove</button>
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
