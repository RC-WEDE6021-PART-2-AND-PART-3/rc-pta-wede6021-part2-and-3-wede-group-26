<?php
// cart.php - Shopping Cart with edit qty, remove, continue shopping, checkout
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include_once 'includes/DBConn.php';

$uid     = $_SESSION['user']['user_id'];
$success = '';
$error   = '';

// ── Remove item ─────────────────────────────────────────
if (isset($_GET['remove'])) {
    $cid  = (int)$_GET['remove'];
    $stmt = $conn->prepare("DELETE FROM tblCart WHERE cart_id=? AND user_id=?");
    $stmt->bind_param("ii", $cid, $uid);
    $stmt->execute(); $stmt->close();
    header('Location: cart.php?msg=removed'); exit;
}

// ── Empty cart entirely ─────────────────────────────────
if (isset($_GET['empty'])) {
    $stmt = $conn->prepare("DELETE FROM tblCart WHERE user_id=?");
    $stmt->bind_param("i", $uid);
    $stmt->execute(); $stmt->close();
    header('Location: cart.php?msg=emptied'); exit;
}

// ── Continue shopping (just redirect) ──────────────────
if (isset($_GET['continue'])) {
    header('Location: marketplace.php'); exit;
}

// ── Update quantity (edit cart) ────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    // For simplicity: each cart entry is 1 unique item.
    // "Update" here means user can remove specific items via checkboxes.
    if (!empty($_POST['remove_items'])) {
        foreach ($_POST['remove_items'] as $cid) {
            $cid = (int)$cid;
            $stmt = $conn->prepare("DELETE FROM tblCart WHERE cart_id=? AND user_id=?");
            $stmt->bind_param("ii", $cid, $uid);
            $stmt->execute(); $stmt->close();
        }
    }
    header('Location: cart.php?msg=updated'); exit;
}

// ── Checkout ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $fname    = trim($_POST['first_name']  ?? '');
    $lname    = trim($_POST['last_name']   ?? '');
    $address  = trim($_POST['address']     ?? '');
    $city     = trim($_POST['city']        ?? '');
    $province = trim($_POST['province']    ?? '');
    $postal   = trim($_POST['postal_code'] ?? '');

    $errs = [];
    if (!$fname)   $errs[] = "First name is required.";
    if (!$lname)   $errs[] = "Last name is required.";
    if (!$address) $errs[] = "Street address is required.";
    if (!$city)    $errs[] = "City is required.";
    if (!$postal)  $errs[] = "Postal code is required.";

    if (empty($errs)) {
        $items = $conn->query(
            "SELECT ct.cart_id, c.clothes_id, c.name, c.price, c.seller_id
             FROM tblCart ct
             JOIN tblClothes c ON ct.clothes_id = c.clothes_id
             WHERE ct.user_id = $uid AND c.is_sold = 0"
        )->fetch_all(MYSQLI_ASSOC);

        if (empty($items)) {
            $error = "Your cart is empty or all items have already been sold.";
        } else {
            $fullName  = "$fname $lname";
            $fullAddr  = "$address, $city, $province $postal";
            $orderIds  = [];
            foreach ($items as $it) {
                $stmt = $conn->prepare("INSERT INTO tblOrder (buyer_id,clothes_id,total_price,delivery_name,delivery_addr,delivery_city,postal_code) VALUES (?,?,?,?,?,?,?)");
                $stmt->bind_param("iidssss", $uid, $it['clothes_id'], $it['price'], $fullName, $address, $city, $postal);
                $stmt->execute();
                $orderIds[] = $conn->insert_id;
                $stmt->close();
                $conn->query("UPDATE tblClothes SET is_sold=1 WHERE clothes_id=".(int)$it['clothes_id']);
            }
            $conn->query("DELETE FROM tblCart WHERE user_id=$uid");

            // Reference number + session id shown to the buyer as proof of purchase.
            $orderNum  = 'ORD-' . str_pad($orderIds[0], 6, '0', STR_PAD_LEFT);
            $sessionId = substr(session_id(), 0, 12);
            $_SESSION['last_order'] = ['orderNum' => $orderNum, 'sessionId' => $sessionId, 'ids' => $orderIds];

            $success = "🎉 Order placed! Your items will be delivered to $fullAddr. Thank you for shopping at Pastimes!";
        }
    } else {
        $error = implode('<br>', $errs);
    }
}

// ── Fetch cart items ────────────────────────────────────
$cartItems = $conn->query(
    "SELECT ct.cart_id, c.clothes_id, c.name, c.brand, c.size, c.condition_label, c.price, c.image, u.name AS seller, u.user_id AS seller_id
     FROM tblCart ct
     JOIN tblClothes c ON ct.clothes_id = c.clothes_id
     JOIN tblUser u ON c.seller_id = u.user_id
     WHERE ct.user_id = $uid AND c.is_sold = 0
     ORDER BY ct.added_at DESC"
)->fetch_all(MYSQLI_ASSOC);

$subtotal   = array_sum(array_column($cartItems, 'price'));
$shipping   = count($cartItems) > 0 ? 65 : 0;
$protection = round($subtotal * 0.06, 2);
$total      = $subtotal + $shipping + $protection;

$conn->close();
$pageTitle = 'Cart – Pastimes';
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

<div style="background:#fff;padding:14px 32px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
    <h2 style="font-size:20px;color:var(--navy);">🛒 Shopping Cart
        <span style="font-size:14px;font-weight:400;color:var(--muted);">(<?= count($cartItems) ?> item<?= count($cartItems)!==1?'s':'' ?>)</span>
    </h2>
    <a href="marketplace.php" class="btn btn-outline btn-sm">← Continue Shopping</a>
</div>

<div class="container section">
    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success mb-2">
            <?= $_GET['msg']==='removed' ? '✅ Item removed from cart.' : ($_GET['msg']==='emptied' ? '✅ Cart emptied.' : '✅ Cart updated.') ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success mb-3" style="font-size:15px;"><?= $success ?></div>
        <?php if (!empty($_SESSION['last_order'])): $lo = $_SESSION['last_order']; ?>
        <div style="background:#fff;border-radius:8px;padding:16px 20px;margin-bottom:16px;box-shadow:0 1px 8px rgba(0,0,0,.08);display:inline-block;">
            <div style="font-size:13px;color:var(--muted);">Order Reference</div>
            <div style="font-size:18px;font-weight:700;color:var(--navy);margin-bottom:8px;"><?= htmlspecialchars($lo['orderNum']) ?></div>
            <div style="font-size:13px;color:var(--muted);">Session ID</div>
            <div style="font-size:14px;font-family:monospace;color:var(--navy);"><?= htmlspecialchars($lo['sessionId']) ?></div>
        </div>
        <?php unset($_SESSION['last_order']); endif; ?>
        <div style="display:flex;gap:12px;">
            <a href="marketplace.php" class="btn btn-primary">🛍️ Continue Shopping</a>
            <a href="dashboard.php"   class="btn btn-navy">📦 View My Orders</a>
        </div>
    <?php else: ?>
    <?php if ($error): ?><div class="alert alert-error mb-2"><?= $error ?></div><?php endif; ?>

    <?php if (empty($cartItems)): ?>
        <div class="alert alert-info" style="text-align:center;padding:40px;">
            <div style="font-size:48px;margin-bottom:16px;">🛒</div>
            <h3 style="margin-bottom:8px;">Your cart is empty</h3>
            <p style="color:var(--muted);margin-bottom:20px;">Browse our marketplace and find something you love!</p>
            <a href="marketplace.php" class="btn btn-primary">Browse Marketplace</a>
        </div>
    <?php else: ?>
    <div style="display:flex;gap:24px;flex-wrap:wrap;align-items:flex-start;">

        <!-- ── Cart Items ──────────────────────────────── -->
        <div style="flex:1;min-width:300px;">
            <form method="POST">
            <?php foreach ($cartItems as $it): ?>
            <div class="cart-item" style="position:relative;">
                <!-- Edit: checkbox to select for removal -->
                <input type="checkbox" name="remove_items[]" value="<?= $it['cart_id'] ?>"
                       style="position:absolute;top:14px;left:14px;width:16px;height:16px;accent-color:var(--accent);"
                       title="Select to remove">
                <div class="cart-img" style="margin-left:20px;">
                    <?php
                    $imgSrc = '';
                    if (!empty($it['image']) && $it['image'] !== 'placeholder.jpg') {
                        if (file_exists(__DIR__.'/Images/'.$it['image'])) $imgSrc = 'Images/'.$it['image'];
                        elseif (file_exists(__DIR__.'/images/'.$it['image'])) $imgSrc = 'images/'.$it['image'];
                    }
                    ?>
                    <?php if ($imgSrc): ?>
                        <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($it['name']) ?>">
                    <?php else: ?>
                        <span style="font-size:30px;">👗</span>
                    <?php endif; ?>
                </div>
                <div style="flex:1;">
                    <div style="font-weight:700;font-size:15px;">
                        <a href="item.php?id=<?= $it['clothes_id'] ?>" style="color:var(--navy);text-decoration:none;">
                            <?= htmlspecialchars($it['name']) ?>
                        </a>
                    </div>
                    <div style="font-size:13px;color:var(--muted);margin-top:3px;">
                        <?= htmlspecialchars($it['brand']) ?> · Size <?= htmlspecialchars($it['size']) ?> · <?= $it['condition_label'] ?> · Qty: 1
                    </div>
                    <div style="font-size:12px;color:var(--muted);margin-top:2px;">
                        Seller: <?= htmlspecialchars($it['seller']) ?>
                        <a href="messages.php?to=<?= $it['seller_id'] ?>&item=<?= $it['clothes_id'] ?>"
                           style="color:var(--teal);margin-left:8px;font-size:11px;">💬 Message seller</a>
                    </div>
                </div>
                <div style="text-align:right;flex-shrink:0;">
                    <div style="font-size:18px;font-weight:700;color:var(--teal);">R <?= number_format($it['price'],2) ?></div>
                    <a href="cart.php?remove=<?= $it['cart_id'] ?>"
                       style="font-size:12px;color:var(--accent);text-decoration:none;display:block;margin-top:4px;"
                       onclick="return confirm('Remove this item from your cart?')">✕ Remove</a>
                </div>
            </div>
            <?php endforeach; ?>

            <div style="display:flex;gap:10px;margin-top:14px;">
                <button type="submit" name="update_cart" class="btn btn-outline btn-sm">🗑 Remove Selected</button>
                <a href="cart.php?empty=1" class="btn btn-outline btn-sm" onclick="return confirm('Empty your entire cart?')">🧹 Empty Cart</a>
                <a href="marketplace.php" class="btn btn-primary btn-sm">← Continue Shopping</a>
            </div>
            </form>
        </div>

        <!-- ── Order Summary + Checkout ───────────────── -->
        <div style="width:320px;flex-shrink:0;">
            <div class="summary-card">
                <h3 style="color:var(--navy);margin-bottom:16px;">Order Summary</h3>
                <div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:8px;">
                    <span>Items (<?= count($cartItems) ?>)</span><span>R <?= number_format($subtotal,2) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:8px;">
                    <span>Shipping (flat rate)</span><span>R <?= number_format($shipping,2) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:12px;">
                    <span>Buyer Protection (6%)</span><span>R <?= number_format($protection,2) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:16px;font-weight:700;
                            color:var(--navy);padding-top:12px;border-top:2px solid var(--border);">
                    <span>Total</span><span>R <?= number_format($total,2) ?></span>
                </div>
                <div style="background:#E8F5E9;border-radius:6px;padding:10px;margin-top:14px;font-size:12px;color:#1B5E20;">
                    🛡️ <strong>Buyer Protection</strong> — Full refund if item doesn't arrive or isn't as described.
                </div>
            </div>

            <!-- Delivery + checkout form -->
            <div style="background:#fff;border-radius:10px;padding:20px;margin-top:16px;box-shadow:0 1px 8px rgba(0,0,0,.08);">
                <h3 style="color:var(--navy);font-size:16px;margin-bottom:16px;">📦 Delivery Details</h3>
                <form method="POST" novalidate>
                    <div class="form-row">
                        <div class="form-group">
                            <label>First Name *</label>
                            <input type="text" name="first_name" required placeholder="Thabo">
                        </div>
                        <div class="form-group">
                            <label>Last Name *</label>
                            <input type="text" name="last_name" required placeholder="Nkosi">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Street Address *</label>
                        <input type="text" name="address" required placeholder="12 Main Street">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>City *</label>
                            <input type="text" name="city" required placeholder="Johannesburg">
                        </div>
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
                        <div class="form-group">
                            <label>Postal Code *</label>
                            <input type="text" name="postal_code" required placeholder="2000">
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone" placeholder="071 000 0000">
                        </div>
                    </div>
                    <button type="submit" name="checkout" class="btn btn-accent btn-block" style="padding:13px;font-size:15px;margin-top:6px;">
                        🔒 Place Order — R <?= number_format($total,2) ?>
                    </button>
                    <p style="font-size:11px;color:var(--muted);text-align:center;margin-top:8px;">
                        Secured · By placing this order you agree to our Terms &amp; Conditions.
                    </p>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
