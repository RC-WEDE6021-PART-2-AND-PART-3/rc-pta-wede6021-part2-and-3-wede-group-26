<?php
// ============================================================
// cart.php  –  Shopping Cart & Checkout
// ============================================================
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include_once 'includes/DBConn.php';

$uid     = $_SESSION['user']['user_id'];
$success = '';
$error   = '';

// Remove item
if (isset($_GET['remove'])) {
    $cid  = (int)$_GET['remove'];
    $stmt = $conn->prepare("DELETE FROM tblCart WHERE cart_id=? AND user_id=?");
    $stmt->bind_param("ii", $cid, $uid);
    $stmt->execute();
    $stmt->close();
    header('Location: cart.php');
    exit;
}

// Checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $fname    = trim($_POST['first_name']  ?? '');
    $lname    = trim($_POST['last_name']   ?? '');
    $address  = trim($_POST['address']     ?? '');
    $city     = trim($_POST['city']        ?? '');
    $province = trim($_POST['province']    ?? '');
    $postal   = trim($_POST['postal_code'] ?? '');
    $phone    = trim($_POST['phone']       ?? '');

    $errs = [];
    if (!$fname)   $errs[] = "First name required.";
    if (!$lname)   $errs[] = "Last name required.";
    if (!$address) $errs[] = "Address required.";
    if (!$city)    $errs[] = "City required.";
    if (!$postal)  $errs[] = "Postal code required.";

    if (empty($errs)) {
        // Fetch cart items
        $items = $conn->query(
            "SELECT ct.cart_id, c.clothes_id, c.name, c.price, c.seller_id
             FROM tblCart ct
             JOIN tblClothes c ON ct.clothes_id = c.clothes_id
             WHERE ct.user_id = $uid AND c.is_sold = 0"
        )->fetch_all(MYSQLI_ASSOC);

        if (empty($items)) {
            $error = "Your cart is empty.";
        } else {
            $fullName = "$fname $lname";
            $fullAddr = "$address, $city, $province $postal";
            foreach ($items as $it) {
                $oid  = $conn->prepare("INSERT INTO tblOrder (buyer_id,clothes_id,total_price,delivery_name,delivery_addr,delivery_city,postal_code) VALUES (?,?,?,?,?,?,?)");
                $oid->bind_param("iidssss", $uid, $it['clothes_id'], $it['price'], $fullName, $address, $city, $postal);
                $oid->execute();
                $oid->close();
                // Mark as sold
                $conn->query("UPDATE tblClothes SET is_sold=1 WHERE clothes_id=".(int)$it['clothes_id']);
            }
            // Clear cart
            $conn->query("DELETE FROM tblCart WHERE user_id=$uid");
            $success = "Order placed successfully! Your items will be delivered to $fullAddr.";
        }
    } else {
        $error = implode(' ', $errs);
    }
}

// Fetch cart
$cartItems = $conn->query(
    "SELECT ct.cart_id, c.clothes_id, c.name, c.brand, c.size, c.condition_label, c.price, c.image, u.name AS seller
     FROM tblCart ct
     JOIN tblClothes c ON ct.clothes_id = c.clothes_id
     JOIN tblUser u ON c.seller_id = u.user_id
     WHERE ct.user_id = $uid AND c.is_sold = 0"
)->fetch_all(MYSQLI_ASSOC);

$subtotal  = array_sum(array_column($cartItems, 'price'));
$shipping  = count($cartItems) * 65;
$protection= round($subtotal * 0.06, 2);
$total     = $subtotal + $shipping + $protection;

$conn->close();
$pageTitle = 'Cart – Pastimes';
$cssPath   = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'includes/header.php'; ?>
<div style="background:#fff;padding:14px 32px;border-bottom:1px solid var(--border);">
    <h2 style="font-size:20px;color:var(--navy);">🛒 Shopping Cart <span style="font-size:14px;font-weight:400;color:var(--muted);">(<?= count($cartItems) ?> items)</span></h2>
</div>
<div class="container section">
    <?php if ($success): ?>
        <div class="alert alert-success mb-3"><?= htmlspecialchars($success) ?></div>
        <a href="marketplace.php" class="btn btn-primary">Continue Shopping</a>
        <a href="dashboard.php"   class="btn btn-navy mt-1">View My Orders</a>
    <?php else: ?>
    <?php if ($error): ?><div class="alert alert-error mb-2"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div style="display:flex;gap:24px;flex-wrap:wrap;align-items:flex-start;">
        <!-- Cart items -->
        <div style="flex:1;min-width:300px;">
            <?php if (empty($cartItems)): ?>
                <div class="alert alert-info">Your cart is empty. <a href="marketplace.php">Browse items</a></div>
            <?php else: ?>
                <?php foreach ($cartItems as $it): ?>
                <div class="cart-item">
                    <div class="cart-img">
                        <?php if ($it['image'] && $it['image']!=='placeholder.jpg'): ?>
                            <img src="images/<?= htmlspecialchars($it['image']) ?>" alt="">
                        <?php else: ?>
                            👗
                        <?php endif; ?>
                    </div>
                    <div style="flex:1;">
                        <div style="font-weight:700;font-size:14px;"><?= htmlspecialchars($it['name']) ?></div>
                        <div style="font-size:12px;color:var(--muted);"><?= htmlspecialchars($it['brand']) ?> · Size <?= htmlspecialchars($it['size']) ?> · <?= $it['condition_label'] ?></div>
                        <div style="font-size:12px;color:var(--muted);">Seller: <?= htmlspecialchars($it['seller']) ?></div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:17px;font-weight:700;color:var(--teal);">R <?= number_format($it['price'],2) ?></div>
                        <a href="cart.php?remove=<?= $it['cart_id'] ?>" style="font-size:12px;color:var(--accent);" onclick="return confirm('Remove this item?')">✕ Remove</a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Summary + checkout form -->
        <?php if (!empty($cartItems)): ?>
        <div style="width:300px;flex-shrink:0;">
            <div class="summary-card">
                <h3 style="color:var(--navy);margin-bottom:16px;">Order Summary</h3>
                <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;"><span>Items (<?= count($cartItems) ?>)</span><span>R <?= number_format($subtotal,2) ?></span></div>
                <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;"><span>Shipping</span><span>R <?= number_format($shipping,2) ?></span></div>
                <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:12px;"><span>Buyer Protection</span><span>R <?= number_format($protection,2) ?></span></div>
                <div style="display:flex;justify-content:space-between;font-size:16px;font-weight:700;color:var(--navy);padding-top:12px;border-top:1px solid var(--border);">
                    <span>Total</span><span>R <?= number_format($total,2) ?></span>
                </div>
                <div style="background:#E8F5E9;border-radius:6px;padding:10px;margin-top:12px;font-size:12px;color:#1B5E20;">🛡️ <strong>Buyer Protection</strong> covers your purchase if the item doesn't arrive or isn't as described.</div>
            </div>

            <!-- Checkout form -->
            <div style="background:#fff;border-radius:10px;padding:20px;margin-top:16px;box-shadow:0 1px 6px rgba(0,0,0,.07);">
                <h3 style="color:var(--navy);font-size:16px;margin-bottom:16px;">📦 Delivery Details</h3>
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group"><label>First Name *</label><input type="text" name="first_name" required></div>
                        <div class="form-group"><label>Last Name *</label><input type="text" name="last_name" required></div>
                    </div>
                    <div class="form-group"><label>Street Address *</label><input type="text" name="address" required></div>
                    <div class="form-row">
                        <div class="form-group"><label>City *</label><input type="text" name="city" required></div>
                        <div class="form-group">
                            <label>Province</label>
                            <select name="province">
                                <?php foreach (['Gauteng','Western Cape','KwaZulu-Natal','Eastern Cape','Limpopo','Mpumalanga','North West','Free State','Northern Cape'] as $p): ?>
                                    <option><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>Postal Code *</label><input type="text" name="postal_code" required></div>
                        <div class="form-group"><label>Phone</label><input type="tel" name="phone"></div>
                    </div>
                    <button type="submit" name="checkout" class="btn btn-accent btn-block" style="padding:12px;font-size:15px;">🔒 Place Order — R <?= number_format($total,2) ?></button>
                    <p style="font-size:11px;color:var(--muted);text-align:center;margin-top:8px;">🔒 Secured with 256-bit SSL encryption</p>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
