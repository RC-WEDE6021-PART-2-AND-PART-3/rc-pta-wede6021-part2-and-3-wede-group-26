<?php
// ============================================================
// index.php  –  Pastimes Home Page
// ============================================================
session_start();
include_once 'includes/DBConn.php';

// Fetch latest 8 listings
$featured = $conn->query(
    "SELECT c.*, u.name AS seller_name
     FROM tblClothes c
     JOIN tblUser u ON c.seller_id = u.user_id
     WHERE c.is_sold = 0
     ORDER BY c.created_at DESC
     LIMIT 8"
)->fetch_all(MYSQLI_ASSOC);

$conn->close();

$pageTitle = 'Pastimes – Second-Hand Branded Clothing';
$cssPath   = '';

$condBadge = ['Like New'=>'badge-new','Excellent'=>'badge-exc','Good'=>'badge-good','Fair'=>'badge-fair'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'includes/header.php'; ?>

<!-- Hero -->
<div class="hero">
    <div>
        <h1>Quality Second-Hand<br><span>Branded Clothing.</span></h1>
        <p>Discover pre-loved fashion at unbeatable prices. Buy trusted branded clothing or list your own wardrobe and earn — completely free.</p>
        <div class="hero-actions">
            <a href="marketplace.php" class="btn btn-accent">🛍️ Shop Now</a>
            <?php if (!isset($_SESSION['user'])): ?>
                <a href="register.php" class="btn btn-outline-white">Start Selling</a>
            <?php else: ?>
                <a href="sell.php" class="btn btn-outline-white">+ List an Item</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="hero-icon">👗</div>
</div>

<!-- Search bar -->
<div class="filter-bar" style="border-top:none;padding:18px 40px;">
    <form action="marketplace.php" method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;width:100%;">
        <input type="text" name="q" placeholder="🔍  Search brands, items, sizes..." style="flex:1;min-width:220px;padding:10px 16px;">
        <select name="category">
            <option value="">All Categories</option>
            <option>Jackets</option><option>Dresses</option><option>Shirts</option>
            <option>Pants</option><option>Accessories</option><option>Shoes</option>
        </select>
        <select name="condition">
            <option value="">All Conditions</option>
            <option>Like New</option><option>Excellent</option><option>Good</option><option>Fair</option>
        </select>
        <button type="submit" class="btn btn-navy">Search</button>
    </form>
</div>

<!-- Category pills -->
<div style="background:#fff;padding:12px 40px;display:flex;gap:10px;flex-wrap:wrap;border-bottom:1px solid var(--border);">
    <?php foreach (['All','Jackets','Dresses','Shirts','Pants','Accessories','Shoes'] as $cat): ?>
        <a href="marketplace.php?category=<?= urlencode($cat === 'All' ? '' : $cat) ?>"
           style="padding:6px 18px;border-radius:30px;background:var(--sand);border:1.5px solid var(--border);font-size:13px;text-decoration:none;color:var(--text);">
            <?= $cat ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Featured Listings -->
<div class="container section">
    <div class="flex justify-between items-center mb-2">
        <h2 style="font-size:22px;color:var(--navy);">Featured Listings</h2>
        <a href="marketplace.php" style="color:var(--teal);font-weight:600;text-decoration:none;">View All →</a>
    </div>

    <?php if (empty($featured)): ?>
        <div class="alert alert-info">No listings yet. <a href="<?= isset($_SESSION['user']) ? 'sell.php' : 'register.php' ?>">Be the first to list an item!</a></div>
    <?php else: ?>
    <div class="grid-4">
        <?php foreach ($featured as $item): ?>
        <div class="card">
            <a href="item.php?id=<?= $item['clothes_id'] ?>" style="text-decoration:none;color:inherit;">
                <div class="card-img">
                    <?php if ($item['image'] && $item['image'] !== 'placeholder.jpg'): ?>
                        <img src="images/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                    <?php else: ?>
                        👗
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="card-meta">
                        <?= htmlspecialchars($item['brand']) ?> &nbsp;·&nbsp;
                        <span class="badge <?= $condBadge[$item['condition_label']] ?? 'badge-good' ?>"><?= $item['condition_label'] ?></span>
                    </div>
                    <div class="card-title"><?= htmlspecialchars($item['name']) ?></div>
                    <div class="card-price">R <?= number_format($item['price'], 2) ?></div>
                    <div style="font-size:12px;color:var(--muted);margin-top:4px;">by <?= htmlspecialchars($item['seller_name']) ?></div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Why Pastimes -->
<div style="background:var(--navy);color:#fff;padding:40px;text-align:center;">
    <h2 style="font-size:24px;margin-bottom:28px;">Why <span style="color:#D4A853;">Pastimes</span>?</h2>
    <div class="grid-3" style="max-width:900px;margin:0 auto;gap:24px;">
        <div style="background:rgba(255,255,255,.07);border-radius:10px;padding:24px;">
            <div style="font-size:36px;margin-bottom:12px;">♻️</div>
            <h3 style="margin-bottom:8px;">Sustainable</h3>
            <p style="color:rgba(255,255,255,.7);font-size:14px;">Reduce fashion waste and give clothes a second life. Every purchase makes a difference.</p>
        </div>
        <div style="background:rgba(255,255,255,.07);border-radius:10px;padding:24px;">
            <div style="font-size:36px;margin-bottom:12px;">💸</div>
            <h3 style="margin-bottom:8px;">Affordable</h3>
            <p style="color:rgba(255,255,255,.7);font-size:14px;">Premium branded fashion at a fraction of retail prices. Style doesn't have to break the bank.</p>
        </div>
        <div style="background:rgba(255,255,255,.07);border-radius:10px;padding:24px;">
            <div style="font-size:36px;margin-bottom:12px;">🛡️</div>
            <h3 style="margin-bottom:8px;">Curated &amp; Safe</h3>
            <p style="color:rgba(255,255,255,.7);font-size:14px;">Quality-checked items from verified sellers. Shop with confidence on every transaction.</p>
        </div>
    </div>
</div>

<!-- Stats bar -->
<div style="background:var(--sand);padding:20px 40px;display:flex;justify-content:center;gap:60px;flex-wrap:wrap;">
    <div style="text-align:center;"><div style="font-size:28px;font-weight:700;color:var(--navy);">0%</div><div style="font-size:13px;color:var(--muted);">Seller Commission</div></div>
    <div style="text-align:center;"><div style="font-size:28px;font-weight:700;color:var(--navy);">🛡️</div><div style="font-size:13px;color:var(--muted);">Buyer Protected</div></div>
    <div style="text-align:center;"><div style="font-size:28px;font-weight:700;color:var(--navy);">SA</div><div style="font-size:13px;color:var(--muted);">Based Platform</div></div>
</div>

<?php include 'includes/footer.php'; ?>
