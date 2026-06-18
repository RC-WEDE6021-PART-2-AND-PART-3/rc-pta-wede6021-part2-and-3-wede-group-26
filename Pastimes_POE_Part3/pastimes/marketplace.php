<?php
session_start();
include_once 'includes/DBConn.php';
$q=$_GET['q']??''; $cat=$_GET['category']??''; $cond=$_GET['condition']??'';
$min=(float)($_GET['min']??0); $max=(float)($_GET['max']??99999); $sort=$_GET['sort']??'newest';
$where=["c.is_sold=0"]; $params=[]; $types='';
if($q){$where[]="(c.name LIKE ? OR c.brand LIKE ? OR c.description LIKE ?)";$lk="%$q%";$params[]=&$lk;$params[]=&$lk;$params[]=&$lk;$types.='sss';}
if($cat){$where[]="c.category=?";$params[]=&$cat;$types.='s';}
if($cond){$where[]="c.condition_label=?";$params[]=&$cond;$types.='s';}
$where[]="c.price>=?";$params[]=&$min;$types.='d';
$where[]="c.price<=?";$params[]=&$max;$types.='d';
$ob=match($sort){'price_asc'=>"c.price ASC",'price_desc'=>"c.price DESC",default=>"c.created_at DESC"};
$sql="SELECT c.*,u.name AS seller_name FROM tblClothes c JOIN tblUser u ON c.seller_id=u.user_id WHERE ".implode(' AND ',$where)." ORDER BY $ob";
$stmt=$conn->prepare($sql);
if($types) $stmt->bind_param($types,...$params);
$stmt->execute();
$items=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close(); $conn->close();
$badge=['Like New'=>'badge-new','Excellent'=>'badge-exc','Good'=>'badge-good','Fair'=>'badge-fair'];
$pageTitle='Marketplace – Pastimes'; $cssPath='';
?>
<?php include 'includes/header.php';?>
<div class="filter-bar">
  <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;width:100%;">
    <input type="text" name="q" value="<?=htmlspecialchars($q)?>" placeholder="🔍 Search…" style="flex:1;min-width:160px;">
    <select name="category"><option value="">All Categories</option><?php foreach(['Jackets','Dresses','Shirts','Pants','Accessories','Shoes','Other'] as $c): ?><option value="<?=$c?>"<?=$cat===$c?' selected':''?>><?=$c?></option><?php endforeach;?></select>
    <select name="condition"><option value="">All Conditions</option><?php foreach(['Like New','Excellent','Good','Fair'] as $c): ?><option value="<?=$c?>"<?=$cond===$c?' selected':''?>><?=$c?></option><?php endforeach;?></select>
    <input type="number" name="min" value="<?=$min>0?$min:''?>" placeholder="Min R" style="width:80px;">
    <input type="number" name="max" value="<?=$max<99999?$max:''?>" placeholder="Max R" style="width:80px;">
    <select name="sort"><option value="newest"<?=$sort==='newest'?' selected':''?>>Newest</option><option value="price_asc"<?=$sort==='price_asc'?' selected':''?>>Price ↑</option><option value="price_desc"<?=$sort==='price_desc'?' selected':''?>>Price ↓</option></select>
    <button type="submit" class="btn btn-navy">Search</button>
    <?php if($q||$cat||$cond):?><a href="marketplace.php" class="btn btn-outline btn-sm">Clear</a><?php endif;?>
  </form>
</div>
<div class="container section">
  <div class="flex justify-between items-center mb-2">
    <h2 style="color:var(--navy);font-size:20px;"><?=$q?"Results for \"".htmlspecialchars($q)."\"":($cat?:"All Listings")?> <span style="font-size:14px;color:var(--muted);font-weight:400;">(<?=count($items)?> items)</span></h2>
  </div>
  <?php if(empty($items)):?><div class="alert alert-info">No items found. <a href="marketplace.php">View all</a></div>
  <?php else:?><div class="grid-4">
    <?php foreach($items as $it):?>
    <a href="item.php?id=<?=$it['clothes_id']?>" style="text-decoration:none;color:inherit;">
    <div class="card">
      <div class="card-img">
        <?php $img='';
        if(!empty($it['image'])&&$it['image']!=='placeholder.jpg'){
          if(file_exists(__DIR__.'/Images/'.$it['image'])) $img='Images/'.$it['image'];
          elseif(file_exists(__DIR__.'/images/'.$it['image'])) $img='images/'.$it['image'];
        }
        if($img):?><img src="<?=htmlspecialchars($img)?>" alt="<?=htmlspecialchars($it['name'])?>">
        <?php else:?>👗<?php endif;?>
      </div>
      <div class="card-body">
        <div class="card-meta"><?=htmlspecialchars($it['brand'])?> · Size <?=htmlspecialchars($it['size'])?> <span class="badge <?=$badge[$it['condition_label']]??'badge-good'?>"><?=$it['condition_label']?></span></div>
        <div class="card-title"><?=htmlspecialchars($it['name'])?></div>
        <div class="card-price">R <?=number_format($it['price'],2)?></div>
        <div style="font-size:12px;color:var(--muted);margin-top:4px;">by <?=htmlspecialchars($it['seller_name'])?></div>
      </div>
    </div></a>
    <?php endforeach;?>
  </div><?php endif;?>
</div>
<?php include 'includes/footer.php';?>
