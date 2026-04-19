<?php
require 'includes/db_connect.php';
include 'includes/header.php';

// 1. Security Check: Can they manage products?
if (!has_permission('manage_products')) {
    die("<div class='alert alert-danger m-4'><i class='fas fa-lock'></i> Access Denied.</div>");
}

// 2. Fetch the product details
if (!isset($_GET['id'])) {
    header("Location: products.php");
    exit();
}
$product_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    die("<div class='alert alert-danger m-4'>Product not found or deleted.</div>");
}

// Check if user has permission to edit financial numbers
$can_edit_price = has_permission('edit_product_price');

// 3. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $barcode = trim($_POST['barcode']);
    $name = trim($_POST['name']);
    $category_id = $_POST['category_id'];
    $uom = $_POST['uom'];
    
    // Only capture prices if they have permission, otherwise keep old prices
    $purchase_price = $can_edit_price ? $_POST['purchase_price'] : $product['purchase_price'];
    $sales_price = $can_edit_price ? $_POST['sales_price'] : $product['sales_price'];
    $tax_rate = $can_edit_price ? $_POST['tax_rate'] : $product['tax_rate'];
    
    $image_name = $product['image']; // Default to keeping the old image

    // Handle Image Upload Securely
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        $file_name = $_FILES['product_image']['name'];
        $file_tmp = $_FILES['product_image']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed_ext)) {
            $new_file_name = uniqid('prod_', true) . '.' . $file_ext;
            $upload_path = 'assets/img/products/' . $new_file_name;
            
            if (move_uploaded_file($file_tmp, $upload_path)) {
                // Delete the old image from the server to save disk space
                if (!empty($product['image']) && file_exists('assets/img/products/' . $product['image'])) {
                    unlink('assets/img/products/' . $product['image']);
                }
                $image_name = $new_file_name;
            }
        } else {
            die("<div class='alert alert-danger m-4'>Invalid image format.</div>");
        }
    }

    // Update Database
    $sql = "UPDATE products SET barcode=?, name=?, category_id=?, purchase_price=?, sales_price=?, tax_rate=?, unit_of_measure=?, image=? WHERE id=?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$barcode, $name, $category_id, $purchase_price, $sales_price, $tax_rate, $uom, $image_name, $product_id]);

    header("Location: products.php?success=Product Updated Successfully");
    exit();
}

// Fetch categories for the dropdown menu
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>

<div class="d-flex justify-content-between mb-3">
    <h2 class="text-dark"><i class="fas fa-edit text-primary"></i> Edit Product</h2>
    <a href="products.php" class="btn btn-secondary shadow-sm"><i class="fas fa-arrow-left"></i> Back to Catalog</a>
</div>

<div class="card shadow border-primary">
    <div class="card-header bg-primary text-white fs-5">
        Updating: <strong><?php echo htmlspecialchars($product['name']); ?></strong>
    </div>
    <div class="card-body bg-light">
        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <!-- Basic Info (Anyone with 'manage_products' can edit) -->
                <div class="col-md-6 mb-3">
                    <label class="fw-bold">Product Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control border-primary" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="fw-bold">Barcode / SKU</label>
                    <input type="text" name="barcode" class="form-control" value="<?php echo htmlspecialchars($product['barcode']); ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="fw-bold">Category <span class="text-danger">*</span></label>
                    <select name="category_id" class="form-select" required>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($cat['id'] == $product['category_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Financial Info (SMART RBAC LOCK) -->
                <div class="col-md-12 mt-2 mb-2 border-bottom pb-2">
                    <h5 class="text-muted"><i class="fas fa-dollar-sign"></i> Financial Details</h5>
                    <?php if(!$can_edit_price): ?>
                        <div class="alert alert-warning py-1 px-3 mb-0 d-inline-block"><i class="fas fa-lock"></i> Prices are locked by Administrator.</div>
                    <?php endif; ?>
                </div>

                <div class="col-md-3 mb-3">
                    <label class="fw-bold">Purchase Price (Cost)</label>
                    <div class="input-group">
                        <span class="input-group-text"><?php echo htmlspecialchars($global_settings['currency_symbol']); ?></span>
                        <input type="number" step="0.01" name="purchase_price" class="form-control <?php echo !$can_edit_price ? 'bg-light text-muted' : ''; ?>" 
                               value="<?php echo htmlspecialchars($product['purchase_price']); ?>" 
                               <?php echo !$can_edit_price ? 'readonly' : 'required'; ?>>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="fw-bold">Sales Price</label>
                    <div class="input-group">
                        <span class="input-group-text"><?php echo htmlspecialchars($global_settings['currency_symbol']); ?></span>
                        <input type="number" step="0.01" name="sales_price" class="form-control <?php echo !$can_edit_price ? 'bg-light text-muted' : 'border-success'; ?>" 
                               value="<?php echo htmlspecialchars($product['sales_price']); ?>" 
                               <?php echo !$can_edit_price ? 'readonly' : 'required'; ?>>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="fw-bold">Tax Rate (%)</label>
                    <div class="input-group">
                        <input type="number" step="0.01" name="tax_rate" class="form-control <?php echo !$can_edit_price ? 'bg-light text-muted' : ''; ?>" 
                               value="<?php echo htmlspecialchars($product['tax_rate']); ?>" 
                               <?php echo !$can_edit_price ? 'readonly' : ''; ?>>
                        <span class="input-group-text">%</span>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="fw-bold">Unit of Measure</label>
                    <select name="uom" class="form-select">
                        <option value="Pieces" <?php echo ($product['unit_of_measure'] == 'Pieces') ? 'selected' : ''; ?>>Pieces (Pcs)</option>
                        <option value="Box" <?php echo ($product['unit_of_measure'] == 'Box') ? 'selected' : ''; ?>>Box</option>
                        <option value="Kg" <?php echo ($product['unit_of_measure'] == 'Kg') ? 'selected' : ''; ?>>Kilograms (Kg)</option>
                        <option value="Meters" <?php echo ($product['unit_of_measure'] == 'Meters') ? 'selected' : ''; ?>>Meters</option>
                    </select>
                </div>

                <!-- Image Upload -->
                <div class="col-md-12 mt-3">
                    <label class="fw-bold">Update Product Image (Optional)</label>
                    <div class="d-flex align-items-center mt-2">
                        <?php if($product['image']): ?>
                            <img src="assets/img/products/<?php echo htmlspecialchars($product['image']); ?>" alt="Current Image" class="border rounded me-3 shadow-sm" style="width: 80px; height: 80px; object-fit: cover;">
                        <?php endif; ?>
                        <input type="file" name="product_image" class="form-control" accept="image/png, image/jpeg, image/webp">
                    </div>
                    <small class="text-muted">Leave empty to keep the current image. Uploading a new image will automatically delete the old one to save space.</small>
                </div>
            </div>
            <hr>
            <button type="submit" name="update_product" class="btn btn-primary btn-lg shadow w-100 fw-bold"><i class="fas fa-save"></i> Apply Changes</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>