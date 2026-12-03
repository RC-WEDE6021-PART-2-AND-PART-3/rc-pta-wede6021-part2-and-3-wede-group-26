<?php
// ============================================================
// sell.php  –  Seller: list or edit a clothing item
// Updated: supports image upload (JPG, PNG, WEBP, max 2MB)
// ============================================================
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include_once 'includes/DBConn.php';

$uid     = $_SESSION['user']['user_id'];
$errors  = [];
$success = '';
$edit    = (int)($_GET['edit'] ?? 0);
$item    = [];

if ($edit) {
    $stmt = $conn->prepare("SELECT * FROM tblClothes WHERE clothes_id=? AND seller_id=?");
    $stmt->bind_param("ii", $edit, $uid);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc() ?? [];
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['name']        ?? '');
    $brand     = trim($_POST['brand']       ?? '');
    $category  = trim($_POST['category']    ?? '');
    $size      = trim($_POST['size']        ?? '');
    $condition = trim($_POST['condition']   ?? '');
    $price     = (float)($_POST['price']    ?? 0);
    $desc      = trim($_POST['description'] ?? '');
    $itemId    = (int)($_POST['item_id']    ?? 0);

    // ── Validation ────────────────────────────────────────
    if (!$name)      $errors[] = "Item name is required.";
    if (!$brand)     $errors[] = "Brand is required.";
    if (!$category)  $errors[] = "Category is required.";
    if (!$size)      $errors[] = "Size is required.";
    if (!$condition) $errors[] = "Condition is required.";
    if ($price <= 0) $errors[] = "Price must be greater than zero.";
    if (!$desc)      $errors[] = "Description is required.";

    // ── Image Upload Handling ─────────────────────────────
    $imageName = $item['image'] ?? 'placeholder.jpg'; // keep existing image on edit

    if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] === UPLOAD_ERR_OK) {
        $allowed  = ['image/jpeg', 'image/png', 'image/webp'];
        $fileType = mime_content_type($_FILES['item_image']['tmp_name']);
        $fileSize = $_FILES['item_image']['size'];
        $maxSize  = 2 * 1024 * 1024; // 2MB

        if (!in_array($fileType, $allowed)) {
            $errors[] = "Only JPG, PNG, and WEBP images are allowed.";
        } elseif ($fileSize > $maxSize) {
            $errors[] = "Image must be under 2MB.";
        } else {
            $ext       = pathinfo($_FILES['item_image']['name'], PATHINFO_EXTENSION);
            $imageName = uniqid('item_', true) . '.' . strtolower($ext);
            $uploadDir = __DIR__ . '/images/';

            // Create images folder if it doesn't exist
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            if (!move_uploaded_file($_FILES['item_image']['tmp_name'], $uploadDir . $imageName)) {
                $errors[] = "Image upload failed. Please try again.";
                $imageName = $item['image'] ?? 'placeholder.jpg';
            }
        }
    } elseif (!$itemId && (empty($_FILES['item_image']) || $_FILES['item_image']['error'] === UPLOAD_ERR_NO_FILE)) {
        // New listing with no image uploaded — use placeholder (no error, just default)
        $imageName = 'placeholder.jpg';
    }

    // ── Save to Database ──────────────────────────────────
    if (empty($errors)) {
        if ($itemId) {
            // UPDATE existing listing
            $stmt = $conn->prepare(
                "UPDATE tblClothes
                 SET name=?, brand=?, category=?, size=?, condition_label=?, price=?, description=?, image=?
                 WHERE clothes_id=? AND seller_id=?"
            );
            $stmt->bind_param("sssssdsii", $name, $brand, $category, $size, $condition, $price, $desc, $imageName, $itemId, $uid);
            $stmt->execute() ? $success = "Listing updated successfully." : ($errors[] = "Update failed: " . $conn->error);
            $stmt->close();
        } else {
            // INSERT new listing
            $stmt = $conn->prepare(
                "INSERT INTO tblClothes (seller_id, name, brand, category, size, condition_label, price, description, image)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("isssssdss", $uid, $name, $brand, $category, $size, $condition, $price, $desc, $imageName);
            // fix bind param string (no space)
            $stmt->close();
            $stmt2 = $conn->prepare(
                "INSERT INTO tblClothes (seller_id, name, brand, category, size, condition_label, price, description, image)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt2->bind_param("isssssdss", $uid, $name, $brand, $category, $size, $condition, $price, $desc, $imageName);
            $stmt2->execute() ? $success = "Item listed successfully!" : ($errors[] = "Insert failed: " . $conn->error);
            $stmt2->close();
        }
    }
}
$conn->close();
$pageTitle = 'Sell an Item – Pastimes';
$cssPath   = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* ── Image upload preview styles ── */
        .image-upload-wrap {
            border: 2px dashed var(--border, #ddd);
            border-radius: 10px;
            padding: 24px;
            text-align: center;
            cursor: pointer;
            transition: border-color .2s, background .2s;
            background: var(--cream, #faf9f7);
            position: relative;
        }
        .image-upload-wrap:hover {
            border-color: var(--teal, #2a9d8f);
            background: #f0faf9;
        }
        .image-upload-wrap input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }
        .image-upload-wrap .upload-icon { font-size: 36px; margin-bottom: 8px; }
        .image-upload-wrap p { margin: 0; font-size: 13px; color: var(--muted, #888); }
        .image-upload-wrap strong { font-size: 14px; color: var(--navy, #1a2e44); }

        #image-preview-wrap {
            display: none;
            margin-top: 12px;
            position: relative;
        }
        #image-preview-wrap img {
            width: 100%;
            max-height: 240px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid var(--border, #ddd);
        }
        #remove-image {
            position: absolute;
            top: 8px;
            right: 8px;
            background: rgba(0,0,0,.55);
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }
        .existing-image {
            margin-top: 10px;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--border, #ddd);
        }
        .existing-image img {
            width: 100%;
            max-height: 200px;
            object-fit: cover;
        }
        .existing-image p {
            font-size: 12px;
            color: var(--muted, #888);
            text-align: center;
            padding: 6px;
            margin: 0;
            background: var(--cream, #faf9f7);
        }
    </style>
</head>
<body>
<?php include 'includes/header.php'; ?>

<div class="container section" style="max-width:700px;">
    <h2 style="color:var(--navy);margin-bottom:6px;">
        <?= $edit ? '✏️ Edit Listing' : '🏷️ List Your Item' ?>
    </h2>
    <p style="color:var(--muted);margin-bottom:24px;">Share your pre-loved pieces with the Pastimes community.</p>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <div style="display:flex;gap:10px;">
            <a href="marketplace.php" class="btn btn-primary">Browse Marketplace</a>
            <a href="sell.php"        class="btn btn-outline">List Another Item</a>
            <a href="dashboard.php"   class="btn btn-navy">My Dashboard</a>
        </div>

    <?php else: ?>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <ul style="margin:0;padding-left:16px;">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- enctype is required for file uploads -->
        <form method="POST" enctype="multipart/form-data"
              style="background:#fff;border-radius:10px;padding:28px;box-shadow:0 1px 8px rgba(0,0,0,.08);">
            <input type="hidden" name="item_id" value="<?= $edit ?>">

            <!-- ── Item Name & Brand ── -->
            <div class="form-row">
                <div class="form-group">
                    <label>Item Name *</label>
                    <input type="text" name="name" placeholder="e.g. Vintage Denim Jacket"
                           value="<?= htmlspecialchars($item['name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Brand *</label>
                    <input type="text" name="brand" placeholder="e.g. Levi's"
                           value="<?= htmlspecialchars($item['brand'] ?? '') ?>" required>
                </div>
            </div>

            <!-- ── Category & Size ── -->
            <div class="form-row">
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category" required>
                        <option value="">Select category</option>
                        <?php foreach (['Jackets','Dresses','Shirts','Pants','Accessories','Shoes'] as $c): ?>
                            <option value="<?= $c ?>" <?= ($item['category'] ?? '') === $c ? 'selected' : '' ?>>
                                <?= $c ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Size *</label>
                    <select name="size" required>
                        <option value="">Select size</option>
                        <?php foreach (['XS','S','M','L','XL','XXL','One Size'] as $s): ?>
                            <option value="<?= $s ?>" <?= ($item['size'] ?? '') === $s ? 'selected' : '' ?>>
                                <?= $s ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- ── Condition & Price ── -->
            <div class="form-row">
                <div class="form-group">
                    <label>Condition *</label>
                    <select name="condition" required>
                        <option value="">Select condition</option>
                        <?php foreach (['Like New','Excellent','Good','Fair'] as $c): ?>
                            <option value="<?= $c ?>" <?= ($item['condition_label'] ?? '') === $c ? 'selected' : '' ?>>
                                <?= $c ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Price (R) *</label>
                    <input type="number" name="price" min="1" step="0.01" placeholder="e.g. 350"
                           value="<?= $item['price'] ?? '' ?>" required>
                </div>
            </div>

            <!-- ── Description ── -->
            <div class="form-group">
                <label>Description *</label>
                <textarea name="description"
                          placeholder="Describe your item in detail — condition, measurements, any flaws…"
                          required><?= htmlspecialchars($item['description'] ?? '') ?></textarea>
            </div>

            <!-- ── Image Upload ── -->
            <div class="form-group">
                <label>Item Photo <?= $edit ? '(leave blank to keep existing)' : '(optional — JPG, PNG, WEBP · max 2MB)' ?></label>

                <!-- Existing image shown when editing -->
                <?php if ($edit && !empty($item['image']) && $item['image'] !== 'placeholder.jpg'): ?>
                    <div class="existing-image">
                        <img src="images/<?= htmlspecialchars($item['image']) ?>" alt="Current photo">
                        <p>Current photo — upload a new one below to replace it</p>
                    </div>
                    <br>
                <?php endif; ?>

                <!-- Drag & drop upload area -->
                <div class="image-upload-wrap" id="upload-area">
                    <input type="file" name="item_image" id="item_image"
                           accept="image/jpeg,image/png,image/webp"
                           onchange="previewImage(event)">
                    <div class="upload-icon">📷</div>
                    <strong>Click to upload or drag & drop</strong>
                    <p>JPG, PNG, WEBP — max 2MB</p>
                </div>

                <!-- Live preview of selected image -->
                <div id="image-preview-wrap">
                    <img id="image-preview" src="" alt="Preview">
                    <button type="button" id="remove-image" onclick="removeImage()" title="Remove">✕</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="padding:12px;">
                <?= $edit ? '💾 Update Listing' : '📤 List Item' ?>
            </button>
        </form>

    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

<script>
    function previewImage(event) {
        const file = event.target.files[0];
        if (!file) return;

        const maxSize = 2 * 1024 * 1024;
        if (file.size > maxSize) {
            alert('Image is too large. Please choose a file under 2MB.');
            event.target.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('image-preview').src = e.target.result;
            document.getElementById('image-preview-wrap').style.display = 'block';
            document.getElementById('upload-area').style.borderColor = 'var(--teal)';
        };
        reader.readAsDataURL(file);
    }

    function removeImage() {
        document.getElementById('item_image').value = '';
        document.getElementById('image-preview-wrap').style.display = 'none';
        document.getElementById('upload-area').style.borderColor = '';
    }
</script>