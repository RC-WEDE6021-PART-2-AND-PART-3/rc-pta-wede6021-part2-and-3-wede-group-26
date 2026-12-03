<?php
session_start();
if (!isset($_SESSION['admin'])) { header('Location: login.php'); exit; }
include_once '../includes/DBConn.php';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a   = $_POST['action']     ?? '';
    $cid = (int)($_POST['clothes_id'] ?? 0);
    if ($a === 'remove') {
        $conn->query("SET FOREIGN_KEY_CHECKS=0");
        $st = $conn->prepare("DELETE FROM tblClothes WHERE clothes_id=?");
        $st->bind_param("i", $cid); $st->execute(); $st->close();
        $conn->query("SET FOREIGN_KEY_CHECKS=1");
        $msg = "Listing removed.";
    } elseif ($a === 'update') {
        $name  = trim($_POST['name'] ?? '');
        $brand = trim($_POST['brand'] ?? '');
        $cat   = $_POST['category'] ?? 'Other';
        $size  = $_POST['size'] ?? 'M';
        $cond  = $_POST['condition'] ?? 'Good';
        $price = (float)($_POST['price'] ?? 0);
        $desc  = trim($_POST['description'] ?? '');
        $sold  = (int)($_POST['is_sold'] ?? 0);
        $st    = $conn->prepare("UPDATE tblClothes SET name=?,brand=?,category=?,size=?,condition_label=?,price=?,description=?,is_sold=? WHERE clothes_id=?");
        $st->bind_param("sssssdsii", $name,$brand,$cat,$size,$cond,$price,$desc,$sold,$cid);
        $st->execute() ? $msg = "Listing updated." : ($msg = "Error: ".$conn->error);
        $st->close();
    } elseif ($a === 'add') {
        $sid  = (int)($_POST['seller_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $brand= trim($_POST['brand'] ?? '');
        $cat  = $_POST['category'] ?? 'Other';
        $size = $_POST['size'] ?? 'M';
        $cond = $_POST['condition'] ?? 'Good';
        $price= (float)($_POST['price'] ?? 0);
        $desc = trim($_POST['description'] ?? '');
        if ($sid && $name && $brand && $price > 0) {
            $st = $conn->prepare("INSERT INTO tblClothes (seller_id,name,brand,category,size,condition_label,price,description) VALUES (?,?,?,?,?,?,?,?)");
            $st->bind_param("isssssds", $sid,$name,$brand,$cat,$size,$cond,$price,$desc);
            $st->execute() ? $msg = "Listing '$name' added." : ($msg = "Error: ".$conn->error);
            $st->close();
        } else { $msg = "All required fields must be filled."; }
    }
}

$listings = $conn->query("SELECT c.*,u.name AS sname,u.user_id AS uid FROM tblClothes c JOIN tblUser u ON c.seller_id=u.user_id ORDER BY c.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$sellers  = $conn->query("SELECT user_id,name FROM tblUser WHERE role='seller' AND is_verified=1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Listings Management – Pastimes Admin</title><link rel="stylesheet" href="../css/style.css">
<style>.modal-bg{display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:200;align-items:center;justify-content:center;}.modal-bg.open{display:flex;}.modal{background:#fff;border-radius:10px;padding:28px;width:460px;max-height:90vh;overflow-y:auto;}.modal h3{color:var(--navy);margin-bottom:18px;}</style>
</head><body>
<nav class="navbar"><a class="logo" href="../index.php">PASTI<span>MES</span></a>
<div class="nav-links"><a href="logout.php" class="btn btn-outline-white btn-sm">Log Out</a></div></nav>
<div class="dash-layout">
  <div class="dash-sidebar">
    <div class="sb-user"><div class="sb-name"><?= htmlspecialchars($_SESSION['admin']['name']) ?></div><div class="sb-role">Administrator</div></div>
    <a href="index.php"     class="dash-nav-item">📊 Dashboard</a>
    <a href="customers.php" class="dash-nav-item">👥 Customers</a>
    <a href="listings.php"  class="dash-nav-item active">👗 Listings</a>
    <a href="orders.php"    class="dash-nav-item">📦 Orders</a>
    <a href="../index.php"  class="dash-nav-item">🌐 View Site</a>
    <a href="logout.php"    class="dash-nav-item" style="margin-top:50px;color:rgba(255,255,255,.35);">🚪 Log Out</a>
  </div>
  <div class="dash-main">
    <div class="dash-title">👗 Clothing Listings Management</div>
    <?php if ($msg): ?><div class="alert alert-success mb-3"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <div class="flex justify-between items-center mb-2">
      <p style="color:var(--muted);font-size:13px;"><?= count($listings) ?> listing(s) total</p>
      <button class="btn btn-primary btn-sm" onclick="document.getElementById('addModal').classList.add('open')">+ Add Listing</button>
    </div>
    <div class="card"><div class="table-wrap"><table>
      <thead><tr><th>ID</th><th>Item</th><th>Brand</th><th>Category</th><th>Size</th><th>Condition</th><th>Price</th><th>Seller</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($listings as $l): ?>
      <tr>
        <td><?= $l['clothes_id'] ?></td>
        <td><strong><?= htmlspecialchars($l['name']) ?></strong></td>
        <td><?= htmlspecialchars($l['brand']) ?></td>
        <td><?= htmlspecialchars($l['category']) ?></td>
        <td><?= htmlspecialchars($l['size']) ?></td>
        <td><?= $l['condition_label'] ?></td>
        <td style="color:var(--teal);font-weight:700;">R <?= number_format($l['price'], 2) ?></td>
        <td><?= htmlspecialchars($l['sname']) ?></td>
        <td><?= $l['is_sold'] ? '<span class="badge badge-sold">Sold</span>' : '<span class="badge badge-verified">Active</span>' ?></td>
        <td style="white-space:nowrap;">
          <button type="button" class="btn btn-navy btn-sm"
            onclick='openEdit(<?= (int)$l["clothes_id"] ?>,<?= json_encode($l["name"]) ?>,<?= json_encode($l["brand"]) ?>,<?= json_encode($l["category"]) ?>,<?= json_encode($l["size"]) ?>,<?= json_encode($l["condition_label"]) ?>,<?= (float)$l["price"] ?>,<?= json_encode($l["description"]) ?>,<?= (int)$l["is_sold"] ?>)'>
            ✏️ Edit
          </button>
          <form method="POST" style="display:inline;" onsubmit="return confirm('Remove this listing permanently?')">
            <input type="hidden" name="action" value="remove">
            <input type="hidden" name="clothes_id" value="<?= $l['clothes_id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm">🗑</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div></div>
  </div>
</div>

<div class="modal-bg" id="addModal"><div class="modal">
  <h3>➕ Add New Listing</h3>
  <form method="POST"><input type="hidden" name="action" value="add">
    <div class="form-group"><label>Seller *</label>
      <select name="seller_id" required>
        <option value="">— Select verified seller —</option>
        <?php foreach ($sellers as $s): ?><option value="<?= $s['user_id'] ?>"><?= htmlspecialchars($s['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>Item Name *</label><input type="text" name="name" required placeholder="e.g. Vintage Denim Jacket"></div>
    <div class="form-group"><label>Brand *</label><input type="text" name="brand" required placeholder="e.g. Levi's"></div>
    <div class="form-row">
      <div class="form-group"><label>Category</label>
        <select name="category"><?php foreach(['Jackets','Dresses','Shirts','Pants','Accessories','Shoes','Other'] as $c): ?><option><?= $c ?></option><?php endforeach; ?></select>
      </div>
      <div class="form-group"><label>Size</label>
        <select name="size"><?php foreach(['XS','S','M','L','XL','XXL','One Size'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Condition</label>
        <select name="condition"><?php foreach(['Like New','Excellent','Good','Fair'] as $c): ?><option><?= $c ?></option><?php endforeach; ?></select>
      </div>
      <div class="form-group"><label>Price (R) *</label><input type="number" name="price" step="0.01" min="1" required></div>
    </div>
    <div class="form-group"><label>Description</label><textarea name="description" placeholder="Item description…"></textarea></div>
    <div style="display:flex;gap:10px;">
      <button type="submit" class="btn btn-primary">Add Listing</button>
      <button type="button" class="btn btn-outline" onclick="document.getElementById('addModal').classList.remove('open')">Cancel</button>
    </div>
  </form>
</div></div>

<div class="modal-bg" id="editModal"><div class="modal">
  <h3>✏️ Edit Listing</h3>
  <form method="POST" id="editForm"><input type="hidden" name="action" value="update">
    <input type="hidden" name="clothes_id" id="e_id">
    <div class="form-group"><label>Item Name *</label><input type="text" name="name" id="e_name" required></div>
    <div class="form-group"><label>Brand *</label><input type="text" name="brand" id="e_brand" required></div>
    <div class="form-row">
      <div class="form-group"><label>Category</label>
        <select name="category" id="e_category"><?php foreach(['Jackets','Dresses','Shirts','Pants','Accessories','Shoes','Other'] as $c): ?><option><?= $c ?></option><?php endforeach; ?></select>
      </div>
      <div class="form-group"><label>Size</label>
        <select name="size" id="e_size"><?php foreach(['XS','S','M','L','XL','XXL','One Size'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Condition</label>
        <select name="condition" id="e_condition"><?php foreach(['Like New','Excellent','Good','Fair'] as $c): ?><option><?= $c ?></option><?php endforeach; ?></select>
      </div>
      <div class="form-group"><label>Price (R) *</label><input type="number" name="price" id="e_price" step="0.01" min="1" required></div>
    </div>
    <div class="form-group"><label>Description</label><textarea name="description" id="e_description"></textarea></div>
    <div class="form-group"><label>Status</label>
      <select name="is_sold" id="e_is_sold"><option value="0">Active</option><option value="1">Sold</option></select>
    </div>
    <div style="display:flex;gap:10px;">
      <button type="submit" class="btn btn-primary">Save Changes</button>
      <button type="button" class="btn btn-outline" onclick="document.getElementById('editModal').classList.remove('open')">Cancel</button>
    </div>
  </form>
</div></div>

<script>
function openEdit(id,name,brand,category,size,condition,price,description,isSold){
  document.getElementById('e_id').value=id;
  document.getElementById('e_name').value=name;
  document.getElementById('e_brand').value=brand;
  document.getElementById('e_category').value=category;
  document.getElementById('e_size').value=size;
  document.getElementById('e_condition').value=condition;
  document.getElementById('e_price').value=price;
  document.getElementById('e_description').value=description;
  document.getElementById('e_is_sold').value=isSold;
  document.getElementById('editModal').classList.add('open');
}
document.querySelectorAll('.modal-bg').forEach(bg=>bg.addEventListener('click',e=>{if(e.target===bg)bg.classList.remove('open');}));
</script>
<footer class="site-footer"><p>&copy; <?= date('Y') ?> <span>Pastimes</span> Admin Portal</p></footer>
</body></html>
