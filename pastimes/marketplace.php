<?php
// ============================================================
// marketplace.php  –  Pastimes Browse / Search Listings
// ============================================================
session_start();
include_once 'includes/DBConn.php';

$q         = trim($_GET['q']         ?? '');
$category  = trim($_GET['category']  ?? '');
$condition = trim($_GET['condition'] ?? '');
$minPrice  = (float)($_GET['min']    ?? 0);
$maxPrice  = (float)($_GET['max']    ?? 99999);
$sort      = $_GET['sort']           ?? 'newest';

// Build query
$where  = ["c.is_sold = 0"];
$params = [];
$types  = "";

if ($q)         { $where[] = "(c.name LIKE ? OR c.brand LIKE ? OR c.description LIKE ?)"; $like = "%$q%"; $params[] = &$like; $params[] = &$like; $params[] = &$like; $types .= "sss"; }
if ($category)  { $where[] = "c.category = ?";         $params[] = &$category;  $types .= "s"; }
if ($condition) { $where[] = "c.condition_label = ?";  $params[] = &$condition; $types .= "s"; }
$where[] = "c.price >= ?"; $params[] = &$minPrice; $types .= "d";
$where[] = "c.price <= ?"; $params[] = &$maxPrice; $types .= "d";

$orderBy = match($sort) {
    'price_asc'  => "c.price ASC",
    'price_desc' => "c.price DESC",
    'oldest'     => "c.created_at ASC",
    default      => "c.created_at DESC",
};

$sql  = "SELECT c.*, u.name AS seller_name FROM tblClothes c
         JOIN tblUser u ON c.seller_id = u.user_id
         WHERE " . implode(" AND ", $where) . " ORDER BY $orderBy";
$stmt = $conn->prepare($sql);
if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

$condBadge = ['Like New'=>'badge-new','Excellent'=>'badge-exc','Good'=>'badge-good','Fair'=>'badge-fair'];
$pageTitle = 'Marketplace – Pastimes';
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

<div style="background:#fff;padding:12px 32px;border-bottom:1px solid var(--border);">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="🔍 Search listings…"
               style="flex:1;min-width:180px;padding:9px 14px;border:1.5px solid var(--border);border-radius:5px;font-size:14px;">
        <select name="category" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:5px;font-size:13px;">
            <option value="">All Categories</option>
            <?php foreach (['Jackets','Dresses','Shirts','Pants','Accessories','Shoes'] as $c): ?>
                <option value="<?= $c ?>" <?= $category===$c?'selected':'' ?>><?= $c ?></option>
            <?php endforeach; ?>
        </select>
        <select name="condition" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:5px;font-size:13px;">
            <option value="">All Conditions</option>
            <?php foreach (['Like New','Excellent','Good','Fair'] as $c): ?>
                <option value="<?= $c ?>" <?= $condition===$c?'selected':'' ?>><?= $c ?></option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="min" value="<?= $minPrice>0?$minPrice:'' ?>" placeholder="Min R" style="width:90px;padding:9px;border:1.5px solid var(--border);border-radius:5px;font-size:13px;">
        <input type="number" name="max" value="<?= $maxPrice<99999?$maxPrice:'' ?>" placeholder="Max R" style="width:90px;padding:9px;border:1.5px solid var(--border);border-radius:5px;font-size:13px;">
        <select name="sort" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:5px;font-size:13px;">
            <option value="newest"     <?= $sort==='newest'    ?'selected':''?>>Newest First</option>
            <option value="price_asc"  <?= $sort==='price_asc' ?'selected':''?>>Price: Low–High</option>
            <option value="price_desc" <?= $sort==='price_desc'?'selected':''?>>Price: High–Low</option>
        </select>
        <button type="submit" class="btn btn-navy">Search</button>
        <?php if ($q||$category||$condition): ?>
            <a href="marketplace.php" class="btn btn-outline btn-sm">Clear</a>
        <?php endif; ?>
    </form>
</div>

<div class="container section">
    <div class="flex justify-between items-center mb-2">
        <h2 style="color:var(--navy);font-size:20px;">
            <?= $q ? "Results for \"".htmlspecialchars($q)."\"" : ($category ?: "All Listings") ?>
            <span style="font-size:14px;color:var(--muted);font-weight:400;">(<?= count($items) ?> items)</span>
        </h2>
    </div>

    <?php if (empty($items)): ?>
        <div class="alert alert-info">No listings found. <a href="marketplace.php">View all items</a></div>
    <?php else: ?>
    <div class="grid-4">
        <?php foreach ($items as $item): ?>
        <div class="card">
            <a href="item.php?id=<?= $item['clothes_id'] ?>" style="text-decoration:none;color:inherit;">
                <div class="card-img">
                    <?php if ($item['image'] && $item['image'] !== 'placeholder.jpg'): ?>
                        <img src="images/<?= htmlspecialchars($item['image']) ?>" alt="">
                    <?php else: ?>
                        👗
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="card-meta">
                        <?= htmlspecialchars($item['brand']) ?> &nbsp;·&nbsp; Size <?= htmlspecialchars($item['size']) ?>
                        &nbsp;<span class="badge <?= $condBadge[$item['condition_label']]??'badge-good' ?>"><?= $item['condition_label'] ?></span>
                    </div>
                    <div class="card-title"><?= htmlspecialchars($item['name']) ?></div>
                    <div class="card-price">R <?= number_format($item['price'],2) ?></div>
                    <div style="font-size:12px;color:var(--muted);margin-top:4px;">by <?= htmlspecialchars($item['seller_name']) ?></div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
