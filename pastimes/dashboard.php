<?php
// ============================================================
// dashboard.php  –  Buyer/Seller Personal Dashboard
// Updated: shows item image thumbnails in listings table
// ============================================================
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include_once 'includes/DBConn.php';

$uid  = $_SESSION['user']['user_id'];
$role = $_SESSION['user']['role'];

// Stats
$myListings = $conn->query("SELECT COUNT(*) c FROM tblClothes WHERE seller_id=$uid")->fetch_assoc()['c'];
$myOrders   = $conn->query("SELECT COUNT(*) c FROM tblOrder  WHERE buyer_id=$uid")->fetch_assoc()['c'];
$cartCount  = $conn->query("SELECT COUNT(*) c FROM tblCart   WHERE user_id=$uid")->fetch_assoc()['c'];
$unreadMsgs = $conn->query("SELECT COUNT(*) c FROM tblMessages WHERE receiver_id=$uid AND is_read=0")->fetch_assoc()['c'];

// My listings
$listings = $conn->query(
    "SELECT * FROM tblClothes WHERE seller_id=$uid ORDER BY created_at DESC LIMIT 10"
)->fetch_all(MYSQLI_ASSOC);

// My orders
$orders = $conn->query(
    "SELECT o.*, c.name AS item_name, c.price, c.image AS item_image FROM tblOrder o
     JOIN tblClothes c ON c.clothes_id = o.clothes_id
     WHERE o.buyer_id=$uid ORDER BY o.ordered_at DESC LIMIT 10"
)->fetch_all(MYSQLI_ASSOC);

// Handle delete listing
if (isset($_GET['del'])) {
    $did  = (int)$_GET['del'];
    $stmt = $conn->prepare("DELETE FROM tblClothes WHERE clothes_id=? AND seller_id=?");
    $stmt->bind_param("ii", $did, $uid);
    $stmt->execute();
    $stmt->close();
    header('Location: dashboard.php');
    exit;
}

$conn->close();
$pageTitle = 'Dashboard – Pastimes';
$cssPath   = '';
$condBadge = ['Like New'=>'badge-new','Excellent'=>'badge-exc','Good'=>'badge-good','Fair'=>'badge-fair'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* ── Thumbnail styles ── */
        .item-thumb {
            width: 52px;
            height: 52px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid var(--border, #e5e5e5);
            display: block;
        }
        .item-thumb-placeholder {
            width: 52px;
            height: 52px;
            border-radius: 8px;
            background: var(--sand, #f5f0e8);
            border: 1px solid var(--border, #e5e5e5);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }
        .item-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .item-cell strong {
            display: block;
            font-size: 13px;
            color: var(--navy);
        }
        .item-cell span {
            font-size: 11px;
            color: var(--muted);
        }
    </style>
</head>
<body>
<?php include 'includes/header.php'; ?>
<div class="dash-layout">

    <!-- Sidebar -->
    <div class="dash-sidebar">
        <div class="sb-user">
            <div style="width:42px;height:42px;border-radius:50%;background:var(--teal);color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:700;margin-bottom:8px;">
                <?= strtoupper(substr($_SESSION['user']['name'], 0, 1)) ?>
            </div>
            <div class="sb-name"><?= htmlspecialchars($_SESSION['user']['name']) ?></div>
            <div class="sb-role"><?= ucfirst($role) ?> Account</div>
        </div>
        <a href="dashboard.php"   class="dash-nav-item active">📊 Dashboard</a>
        <?php if ($role !== 'buyer'): ?>
        <a href="sell.php"        class="dash-nav-item">➕ New Listing</a>
        <?php endif; ?>
        <a href="cart.php"        class="dash-nav-item">🛒 Cart (<?= $cartCount ?>)</a>
        <a href="messages.php"    class="dash-nav-item">💬 Messages <?= $unreadMsgs ? "($unreadMsgs)" : '' ?></a>
        <a href="marketplace.php" class="dash-nav-item">🛍️ Browse</a>
        <a href="logout.php"      class="dash-nav-item" style="margin-top:60px;color:rgba(255,255,255,.4);">🚪 Log Out</a>
    </div>

    <!-- Main content -->
    <div class="dash-main">
        <div class="dash-title">Welcome, <?= htmlspecialchars($_SESSION['user']['name']) ?> 👋</div>

        <!-- Stats -->
        <div class="grid-4" style="margin-bottom:28px;">
            <div class="stat-card">          <div class="stat-label">My Listings</div>      <div class="stat-value"><?= $myListings ?></div></div>
            <div class="stat-card info">     <div class="stat-label">My Orders</div>        <div class="stat-value"><?= $myOrders ?></div></div>
            <div class="stat-card warn">     <div class="stat-label">Cart Items</div>       <div class="stat-value"><?= $cartCount ?></div></div>
            <div class="stat-card <?= $unreadMsgs ? 'danger' : '' ?>"><div class="stat-label">Unread Messages</div><div class="stat-value"><?= $unreadMsgs ?></div></div>
        </div>

        <!-- My Listings -->
        <?php if ($role !== 'buyer'): ?>
        <div class="card p-3" style="margin-bottom:24px;">
            <div class="flex justify-between items-center mb-2">
                <h3 style="color:var(--navy);">👗 My Listings</h3>
                <a href="sell.php" class="btn btn-primary btn-sm">+ Add Listing</a>
            </div>

            <?php if (empty($listings)): ?>
                <p style="color:var(--muted);">No listings yet. <a href="sell.php">List your first item!</a></p>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Photo</th>
                            <th>Item</th>
                            <th>Brand</th>
                            <th>Size</th>
                            <th>Condition</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($listings as $l): ?>
                        <tr>
                            <!-- ── Thumbnail ── -->
                            <td>
                                <?php if (!empty($l['image']) && $l['image'] !== 'placeholder.jpg'): ?>
                                    <img src="images/<?= htmlspecialchars($l['image']) ?>"
                                         alt="<?= htmlspecialchars($l['name']) ?>"
                                         class="item-thumb">
                                <?php else: ?>
                                    <div class="item-thumb-placeholder">👗</div>
                                <?php endif; ?>
                            </td>

                            <!-- ── Name ── -->
                            <td><strong><?= htmlspecialchars($l['name']) ?></strong></td>

                            <td><?= htmlspecialchars($l['brand']) ?></td>
                            <td><?= htmlspecialchars($l['size']) ?></td>

                            <td>
                                <span class="badge <?= $condBadge[$l['condition_label']] ?? '' ?>">
                                    <?= $l['condition_label'] ?>
                                </span>
                            </td>

                            <td><strong style="color:var(--teal);">R <?= number_format($l['price'], 2) ?></strong></td>

                            <td>
                                <?= $l['is_sold']
                                    ? '<span class="badge badge-sold">Sold</span>'
                                    : '<span class="badge badge-verified">Active</span>' ?>
                            </td>

                            <td style="white-space:nowrap;">
                                <a href="item.php?id=<?= $l['clothes_id'] ?>"   class="btn btn-outline btn-sm">View</a>
                                <a href="sell.php?edit=<?= $l['clothes_id'] ?>" class="btn btn-navy btn-sm">Edit</a>
                                <a href="dashboard.php?del=<?= $l['clothes_id'] ?>"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Delete this listing?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- My Orders -->
        <div class="card p-3">
            <h3 style="color:var(--navy);margin-bottom:16px;">📦 My Orders</h3>

            <?php if (empty($orders)): ?>
                <p style="color:var(--muted);">No orders yet. <a href="marketplace.php">Browse items</a></p>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Photo</th>
                            <th>Order ID</th>
                            <th>Item</th>
                            <th>Price</th>
                            <th>Delivery To</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <!-- ── Order item thumbnail ── -->
                            <td>
                                <?php if (!empty($o['item_image']) && $o['item_image'] !== 'placeholder.jpg'): ?>
                                    <img src="images/<?= htmlspecialchars($o['item_image']) ?>"
                                         alt="<?= htmlspecialchars($o['item_name']) ?>"
                                         class="item-thumb">
                                <?php else: ?>
                                    <div class="item-thumb-placeholder">📦</div>
                                <?php endif; ?>
                            </td>

                            <td>#<?= $o['order_id'] ?></td>
                            <td><?= htmlspecialchars($o['item_name']) ?></td>
                            <td style="color:var(--teal);font-weight:700;">R <?= number_format($o['total_price'], 2) ?></td>
                            <td><?= htmlspecialchars($o['delivery_city']) ?>, <?= htmlspecialchars($o['postal_code']) ?></td>
                            <td>
                                <span class="badge badge-<?= $o['status'] === 'delivered' ? 'verified' : 'pending' ?>">
                                    <?= ucfirst($o['status']) ?>
                                </span>
                            </td>
                            <td><?= date('d M Y', strtotime($o['ordered_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </div><!-- /.dash-main -->
</div><!-- /.dash-layout -->

<?php include 'includes/footer.php'; ?>