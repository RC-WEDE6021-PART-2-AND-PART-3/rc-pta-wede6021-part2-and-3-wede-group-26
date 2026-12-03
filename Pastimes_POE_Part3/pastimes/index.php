<?php
session_start();
include_once 'includes/DBConn.php';
$featured = $conn->query("SELECT c.*,u.name AS seller_name FROM tblClothes c JOIN tblUser u ON c.seller_id=u.user_id WHERE c.is_sold=0 ORDER BY c.created_at DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);
$conn->close();
$pageTitle='Pastimes – Second-Hand Branded Clothing'; $cssPath='';
$badge=['Like New'=>'badge-new','Excellent'=>'badge-exc','Good'=>'badge-good','Fair'=>'badge-fair'];
?>
<?php include 'includes/header.php'; ?>
<div class="hero">
  <div>
    <h1>Quality Second-Hand<br><span>Branded Clothing.</span></h1>
    <p>Discover pre-loved fashion at unbeatable prices. Buy trusted branded clothing or list your own wardrobe — completely free.</p>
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
<div class="filter-bar" style="border-top:none;padding:18px 32px;">
  <form action="marketplace.php" method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;width:100%;">
    <input type="text" name="q" placeholder="🔍 Search brands, items…" style="flex:1;min-width:200px;padding:10px 16px;border:1.5px solid var(--border);border-radius:5px;font-size:14px;">
    <select name="category"><option value="">All Categories</option><?php foreach(['Jackets','Dresses','Shirts','Pants','Accessories','Shoes'] as $c): ?><option><?=$c?></option><?php endforeach;?></select>
    <select name="condition"><option value="">All Conditions</option><?php foreach(['Like New','Excellent','Good','Fair'] as $c): ?><option><?=$c?></option><?php endforeach;?></select>
    <button type="submit" class="btn btn-navy">Search</button>
  </form>
</div>
<div style="background:#fff;padding:12px 32px;display:flex;gap:8px;flex-wrap:wrap;border-bottom:1px solid var(--border);">
  <?php foreach(['All','Jackets','Dresses','Shirts','Pants','Accessories','Shoes'] as $cat): ?>
    <a href="marketplace.php?category=<?=urlencode($cat==='All'?'':$cat)?>"
       style="padding:6px 16px;border-radius:30px;background:var(--sand);border:1.5px solid var(--border);font-size:13px;text-decoration:none;color:var(--text);"><?=$cat?></a>
  <?php endforeach;?>
</div>
<div class="container section">
  <div class="flex justify-between items-center mb-2">
    <h2 style="font-size:22px;color:var(--navy);">Featured Listings</h2>
    <a href="marketplace.php" style="color:var(--teal);font-weight:600;text-decoration:none;">View All →</a>
  </div>
  <?php if(empty($featured)): ?>
    <div class="alert alert-info">No listings yet. <a href="<?=isset($_SESSION['user'])?'sell.php':'register.php'?>">Be the first to list!</a></div>
  <?php else: ?>
  <div class="grid-4">
    <?php foreach($featured as $item): ?>
    <a href="item.php?id=<?=$item['clothes_id']?>" style="text-decoration:none;color:inherit;">
    <div class="card">
      <div class="card-img">
        <?php
        $img=''; 
        if(!empty($item['image'])&&$item['image']!=='placeholder.jpg'){
          if(file_exists(__DIR__.'/Images/'.$item['image'])) $img='Images/'.$item['image'];
          elseif(file_exists(__DIR__.'/images/'.$item['image'])) $img='images/'.$item['image'];
        }
        if($img): ?><img src="<?=htmlspecialchars($img)?>" alt="<?=htmlspecialchars($item['name'])?>">
        <?php else: ?>👗<?php endif;?>
      </div>
      <div class="card-body">
        <div class="card-meta"><?=htmlspecialchars($item['brand'])?> <span class="badge <?=$badge[$item['condition_label']]??'badge-good'?>"><?=$item['condition_label']?></span></div>
        <div class="card-title"><?=htmlspecialchars($item['name'])?></div>
        <div class="card-price">R <?=number_format($item['price'],2)?></div>
        <div style="font-size:12px;color:var(--muted);margin-top:4px;">by <?=htmlspecialchars($item['seller_name'])?></div>
      </div>
    </div></a>
    <?php endforeach;?>
  </div>
  <?php endif;?>
</div>
<div style="background:var(--navy);color:#fff;padding:40px 32px;text-align:center;">
  <h2 style="font-size:22px;margin-bottom:24px;">Why <span style="color:#D4A853;">Pastimes</span>?</h2>
  <div class="grid-3" style="max-width:900px;margin:0 auto;gap:20px;">
    <div style="background:rgba(255,255,255,.07);border-radius:10px;padding:22px;"><div style="font-size:34px;margin-bottom:10px;">♻️</div><h3 style="margin-bottom:8px;">Sustainable</h3><p style="color:rgba(255,255,255,.7);font-size:14px;">Give clothes a second life and help reduce fashion waste.</p></div>
    <div style="background:rgba(255,255,255,.07);border-radius:10px;padding:22px;"><div style="font-size:34px;margin-bottom:10px;">💸</div><h3 style="margin-bottom:8px;">Affordable</h3><p style="color:rgba(255,255,255,.7);font-size:14px;">Premium branded fashion at a fraction of retail prices.</p></div>
    <div style="background:rgba(255,255,255,.07);border-radius:10px;padding:22px;"><div style="font-size:34px;margin-bottom:10px;">🛡️</div><h3 style="margin-bottom:8px;">Safe & Trusted</h3><p style="color:rgba(255,255,255,.7);font-size:14px;">Verified sellers and buyer protection on every purchase.</p></div>
  </div>
</div>
<?php include 'includes/footer.php';?>
