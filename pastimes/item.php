<?php
// ============================================================
// item.php  –  Product Detail Page
// ============================================================
session_start();
include_once 'includes/DBConn.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: marketplace.php'); exit; }

$stmt = $conn->prepare(
    "SELECT c.*, u.name AS seller_name, u.username AS seller_username, u.user_id AS uid
     FROM tblClothes c
     JOIN tblUser u ON c.seller_id = u.user_id
     WHERE c.clothes_id = ? LIMIT 1"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$item) { header('Location: marketplace.php'); exit; }

// Handle add to cart
$cartMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cart'])) {
    if (!isset($_SESSION['user'])) {
        header('Location: login.php'); exit;
    }
    $uid = $_SESSION['user']['user_id'];
    // Check not already in cart
    $chk = $conn->prepare("SELECT cart_id FROM tblCart WHERE user_id=? AND clothes_id=?");
    $chk->bind_param("ii", $uid, $id);
    $chk->execute();
    $chk->store_result();
    if ($chk->num_rows > 0) {
        $cartMsg = 'already';
    } else {
        $ins = $conn->prepare("INSERT INTO tblCart (user_id, clothes_id) VALUES (?,?)");
        $ins->bind_param("ii", $uid, $id);
        $ins->execute();
        $ins->close();
        $cartMsg = 'added';
    }
    $chk->close();
}

$conn->close();
$condBadge = ['Like New'=>'badge-new','Excellent'=>'badge-exc','Good'=>'badge-good','Fair'=>'badge-fair'];
$pageTitle = htmlspecialchars($item['name']).' – Pastimes';
$cssPath   = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'includes/header.php'; ?>

<div class="container section">
    <!-- Breadcrumb -->
    <p style="font-size:13px;color:var(--muted);margin-bottom:20px;">
        <a href="index.php" style="color:var(--muted);text-decoration:none;">Home</a> ›
        <a href="marketplace.php" style="color:var(--muted);text-decoration:none;">Marketplace</a> ›
        <?= htmlspecialchars($item['name']) ?>
    </p>

    <?php if ($cartMsg === 'added'): ?>
        <div class="alert alert-success mb-2">✅ Item added to your cart! <a href="cart.php">View Cart →</a></div>
    <?php elseif ($cartMsg === 'already'): ?>
        <div class="alert alert-info mb-2">This item is already in your cart. <a href="cart.php">View Cart →</a></div>
    <?php endif; ?>

    <div style="display:flex;gap:36px;flex-wrap:wrap;">
        <!-- Image -->
        <div style="flex:0 0 380px;">
            <div style="width:100%;height:360px;border-radius:10px;background:var(--sand);display:flex;align-items:center;justify-content:center;font-size:120px;overflow:hidden;">
                <?php if ($item['image'] && $item['image'] !== 'placeholder.jpg'): ?>
                    <img src="images/<?= htmlspecialchars($item['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                    👗
                <?php endif; ?>
            </div>
        </div>

        <!-- Details -->
        <div style="flex:1;min-width:280px;">
            <div style="margin-bottom:10px;">
                <span class="badge <?= $condBadge[$item['condition_label']]??'badge-good' ?>"><?= $item['condition_label'] ?></span>
                &nbsp;<span style="font-size:12px;color:var(--muted);">🛡️ Buyer Protected</span>
            </div>
            <h1 style="font-size:26px;color:var(--navy);margin-bottom:6px;"><?= htmlspecialchars($item['name']) ?></h1>
            <p style="font-size:14px;color:var(--muted);margin-bottom:16px;">
                Brand: <strong><?= htmlspecialchars($item['brand']) ?></strong> &nbsp;·&nbsp;
                Category: <?= htmlspecialchars($item['category']) ?>
            </p>
            <div style="font-size:32px;font-weight:700;color:var(--teal);margin-bottom:6px;">R <?= number_format($item['price'],2) ?></div>
            <p style="font-size:12px;color:var(--muted);margin-bottom:18px;">Buyer pays shipping · Returns accepted</p>

            <!-- Specs grid -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:20px;">
                <?php foreach (['Size'=>$item['size'],'Condition'=>$item['condition_label'],'Category'=>$item['category'],'Brand'=>$item['brand']] as $k=>$v): ?>
                <div style="background:var(--cream);border-radius:5px;padding:8px 12px;">
                    <div style="font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;"><?= $k ?></div>
                    <div style="font-size:13px;font-weight:600;"><?= htmlspecialchars($v) ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Seller card -->
            <div style="background:var(--cream);border-radius:8px;padding:12px;display:flex;gap:12px;align-items:center;margin-bottom:16px;">
                <div style="width:40px;height:40px;border-radius:50%;background:var(--navy);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:16px;flex-shrink:0;">
                    <?= strtoupper(substr($item['seller_name'],0,1)) ?>
                </div>
                <div style="flex:1;">
                    <div style="font-weight:700;font-size:14px;"><?= htmlspecialchars($item['seller_name']) ?></div>
                    <div style="font-size:12px;color:var(--muted);">@<?= htmlspecialchars($item['seller_username']) ?></div>
                </div>
                <?php if (isset($_SESSION['user']) && $_SESSION['user']['user_id'] !== $item['uid']): ?>
                    <a href="messages.php?to=<?= $item['uid'] ?>&item=<?= $item['clothes_id'] ?>" class="btn btn-outline btn-sm">💬 Message</a>
                <?php endif; ?>
            </div>

            <!-- Actions -->
            <?php if ($item['is_sold']): ?>
                <div class="alert alert-warning">This item has been sold.</div>
            <?php elseif (isset($_SESSION['user']) && $_SESSION['user']['user_id'] === $item['uid']): ?>
                <div class="alert alert-info">This is your listing. <a href="sell.php?edit=<?= $item['clothes_id'] ?>">Edit it</a></div>
            <?php else: ?>
                <form method="POST">
                    <div style="display:flex;flex-direction:column;gap:10px;">
                        <button type="submit" name="add_cart" class="btn btn-primary" style="padding:12px;font-size:15px;">🛒 Add to Cart</button>
                        <?php if (!isset($_SESSION['user'])): ?>
                            <a href="login.php" class="btn btn-outline" style="padding:10px;text-align:center;">🔐 Login to Purchase</a>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>

            <!-- Description -->
            <div style="background:#fff;border:1px solid var(--border);border-radius:8px;padding:14px;margin-top:16px;">
                <h4 style="font-size:13px;font-weight:700;color:var(--navy);margin-bottom:8px;text-transform:uppercase;letter-spacing:.8px;">Description</h4>
                <p style="font-size:14px;color:var(--muted);line-height:1.7;"><?= nl2br(htmlspecialchars($item['description'])) ?></p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
