<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include_once 'includes/DBConn.php';

$uid    = $_SESSION['user']['user_id'];
$errors = []; $success = '';
$edit   = (int)($_GET['edit'] ?? 0);
$item   = [];

if ($edit) {
    $st = $conn->prepare("SELECT * FROM tblClothes WHERE clothes_id=? AND seller_id=?");
    $st->bind_param("ii", $edit, $uid); $st->execute();
    $item = $st->get_result()->fetch_assoc() ?? []; $st->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name']        ?? '');
    $brand = trim($_POST['brand']       ?? '');
    $cat   = trim($_POST['category']    ?? '');
    $size  = trim($_POST['size']        ?? '');
    $cond  = trim($_POST['condition']   ?? '');
    $price = (float)($_POST['price']    ?? 0);
    $desc  = trim($_POST['description'] ?? '');
    $iid   = (int)($_POST['item_id']    ?? 0);

    if (!$name)  $errors[] = "Item name is required.";
    if (!$brand) $errors[] = "Brand is required.";
    if (!$cat)   $errors[] = "Category is required.";
    if (!$size)  $errors[] = "Size is required.";
    if (!$cond)  $errors[] = "Condition is required.";
    if ($price <= 0) $errors[] = "Price must be greater than zero.";
    if (!$desc)  $errors[] = "Description is required.";

    // Handle image upload
    $imgName = $item['image'] ?? 'placeholder.jpg';
    if (!empty($_FILES['item_image']['name']) && $_FILES['item_image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
        $mime    = mime_content_type($_FILES['item_image']['tmp_name']);
        if (!in_array($mime, $allowed)) {
            $errors[] = "Only JPG, PNG, WEBP or GIF images allowed.";
        } elseif ($_FILES['item_image']['size'] > 5*1024*1024) {
            $errors[] = "Image must be under 5MB.";
        } else {
            $ext     = pathinfo($_FILES['item_image']['name'], PATHINFO_EXTENSION);
            $imgName = 'item_'.uniqid().'.'.strtolower($ext);
            $dir     = __DIR__.'/Images/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            if (!move_uploaded_file($_FILES['item_image']['tmp_name'], $dir.$imgName)) {
                $errors[] = "Image upload failed.";
                $imgName  = $item['image'] ?? 'placeholder.jpg';
            }
        }
    }

    if (empty($errors)) {
        if ($iid) {
            $st = $conn->prepare("UPDATE tblClothes SET name=?,brand=?,category=?,size=?,condition_label=?,price=?,description=?,image=? WHERE clothes_id=? AND seller_id=?");
            $st->bind_param("sssssdssii", $name,$brand,$cat,$size,$cond,$price,$desc,$imgName,$iid,$uid);
            $st->execute() ? $success = "✅ Listing updated!" : ($errors[] = "Update failed: ".$conn->error);
            $st->close();
        } else {
            $st = $conn->prepare("INSERT INTO tblClothes (seller_id,name,brand,category,size,condition_label,price,description,image) VALUES (?,?,?,?,?,?,?,?,?)");
            $st->bind_param("isssssdss", $uid,$name,$brand,$cat,$size,$cond,$price,$desc,$imgName);
            $st->execute() ? $success = "✅ Item listed successfully!" : ($errors[] = "Insert failed: ".$conn->error);
            $st->close();
        }
    }
}
$conn->close();
$pageTitle = ($edit ? 'Edit Listing' : 'Sell an Item').' – Pastimes'; $cssPath = '';
?>
<?php include 'includes/header.php'; ?>
<div class="container section" style="max-width:720px;">
  <h2 style="color:var(--navy);margin-bottom:4px;"><?= $edit ? '✏️ Edit Listing' : '🏷️ List Your Item for Sale' ?></h2>
  <p style="color:var(--muted);margin-bottom:24px;">Share your pre-loved branded clothing with the Pastimes community.</p>

  <?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <div style="display:flex;gap:12px;margin-top:16px;">
      <a href="marketplace.php" class="btn btn-primary">View Marketplace</a>
      <a href="sell.php"        class="btn btn-outline">List Another Item</a>
      <a href="dashboard.php"   class="btn btn-navy">My Dashboard</a>
    </div>
  <?php else: ?>
  <?php if ($errors): ?>
    <div class="alert alert-error"><ul style="padding-left:18px;margin:0;"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data"
        style="background:#fff;border-radius:10px;padding:30px;box-shadow:0 2px 12px rgba(0,0,0,.08);">
    <input type="hidden" name="item_id" value="<?= $edit ?>">

    <div class="form-group">
      <label>Item Photo (JPG/PNG/WEBP, max 5MB)</label>
      <div class="upload-area" onclick="document.getElementById('fInput').click();"
           ondragover="this.classList.add('drag-over');event.preventDefault();"
           ondragleave="this.classList.remove('drag-over');"
           ondrop="this.classList.remove('drag-over');handleDrop(event);">
        <input type="file" id="fInput" name="item_image" accept="image/*" style="display:none;" onchange="previewImg(this)">
        <?php
        $existImg = '';
        if (!empty($item['image']) && $item['image'] !== 'placeholder.jpg') {
            if (file_exists(__DIR__.'/Images/'.$item['image']))  $existImg = 'Images/'.$item['image'];
            elseif (file_exists(__DIR__.'/images/'.$item['image'])) $existImg = 'images/'.$item['image'];
        }
        ?>
        <?php if ($existImg): ?>
          <img id="imgPreview" src="<?= htmlspecialchars($existImg) ?>" style="max-width:100%;max-height:200px;border-radius:6px;object-fit:cover;">
          <p style="color:var(--muted);font-size:13px;margin-top:8px;">Click to change photo</p>
        <?php else: ?>
          <div style="font-size:40px;margin-bottom:10px;">📸</div>
          <p style="color:var(--muted);font-size:14px;">Click or drag &amp; drop your photo here</p>
          <p style="color:var(--muted);font-size:12px;">JPG, PNG, WEBP · Max 5MB</p>
          <img id="imgPreview" src="" style="display:none;max-width:100%;max-height:200px;border-radius:6px;margin-top:10px;object-fit:cover;">
        <?php endif; ?>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Item Name *</label>
        <input type="text" name="name" placeholder="e.g. Vintage Denim Jacket" value="<?= htmlspecialchars($item['name'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Brand *</label>
        <input type="text" name="brand" placeholder="e.g. Levi's, Zara, Nike" value="<?= htmlspecialchars($item['brand'] ?? '') ?>" required>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>Category *</label>
        <select name="category" required>
          <option value="">Select category</option>
          <?php foreach (['Jackets','Dresses','Shirts','Pants','Accessories','Shoes','Other'] as $c): ?>
            <option value="<?= $c ?>" <?= ($item['category'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Size *</label>
        <select name="size" required>
          <option value="">Select size</option>
          <?php foreach (['XS','S','M','L','XL','XXL','One Size','6','7','8','9','10','11','12'] as $s): ?>
            <option value="<?= $s ?>" <?= ($item['size'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>Condition *</label>
        <select name="condition" required>
          <option value="">Select condition</option>
          <?php foreach (['Like New','Excellent','Good','Fair'] as $c): ?>
            <option value="<?= $c ?>" <?= ($item['condition_label'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Price (R) *</label>
        <input type="number" name="price" min="1" step="0.01" placeholder="e.g. 350" value="<?= htmlspecialchars($item['price'] ?? '') ?>" required>
      </div>
    </div>
    <div class="form-group">
      <label>Description *</label>
      <textarea name="description" placeholder="Describe your item — condition details, measurements, any flaws, brand notes…" required><?= htmlspecialchars($item['description'] ?? '') ?></textarea>
    </div>
    <div style="display:flex;gap:12px;">
      <button type="submit" class="btn btn-primary" style="padding:12px 28px;font-size:15px;"><?= $edit ? '💾 Update Listing' : '📤 List Item for Sale' ?></button>
      <a href="dashboard.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
  <?php endif; ?>
</div>
<script>
function previewImg(input){if(input.files&&input.files[0]){var r=new FileReader();r.onload=function(e){var i=document.getElementById('imgPreview');i.src=e.target.result;i.style.display='block';};r.readAsDataURL(input.files[0]);}}
function handleDrop(e){e.preventDefault();var fi=document.getElementById('fInput');fi.files=e.dataTransfer.files;previewImg(fi);}
document.querySelector('.upload-area').addEventListener('dragover',e=>{e.preventDefault();e.currentTarget.classList.add('drag-over');});
</script>
<?php include 'includes/footer.php'; ?>
