<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require 'includes/db_connect.php';

if (!function_exists('has_permission')) {
    function has_permission($permission_name) {
        if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Super Admin') return true;
        if (isset($_SESSION['permissions']) && is_array($_SESSION['permissions'])) {
            return in_array($permission_name, $_SESSION['permissions']) || in_array('all_access', $_SESSION['permissions']);
        }
        return false;
    }
}

if (!has_permission('add_products') && !(isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Super Admin')) {
    die("<div class='alert alert-danger m-4'><i class='fas fa-lock'></i> Access Denied.</div>");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    $barcode = trim($_POST['barcode']);
    $name = trim($_POST['name']);
    $category_id = $_POST['category_id'];
    $purchase_price = $_POST['purchase_price'];
    $sales_price = $_POST['sales_price'];
    $tax_rate = $_POST['tax_rate'];
    $uom = $_POST['uom'];
    
    $image_name = null; 

    // Handle Image Upload
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        $file_name = $_FILES['product_image']['name'];
        $file_tmp = $_FILES['product_image']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed_ext)) {
            $new_file_name = uniqid('prod_', true) . '.' . $file_ext;
            $upload_path = 'assets/img/products/' . $new_file_name;
            if (move_uploaded_file($file_tmp, $upload_path)) {
                $image_name = $new_file_name;
            }
        } else {
            $_SESSION['error_msg'] = "Invalid image format. Only JPG, PNG, and WEBP are allowed.";
            header("Location: add_product.php");
            exit();
        }
    }

    try {
        $sql = "INSERT INTO products (barcode, name, category_id, purchase_price, sales_price, tax_rate, unit_of_measure, image, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$barcode, $name, $category_id, $purchase_price, $sales_price, $tax_rate, $uom, $image_name]);

        $_SESSION['success_msg'] = "Product '$name' added successfully!";
        header("Location: products.php"); // Redirect to catalog on success
        exit();
    } catch (PDOException $e) {
        if ($e->getCode() == '23000') { // Duplicate entry
            $_SESSION['error_msg'] = "Error: A product with this Barcode already exists!";
        } else {
            $_SESSION['error_msg'] = "Database Error: " . $e->getMessage();
        }
        header("Location: add_product.php");
        exit();
    }
}

include 'includes/header.php';

$error = '';
if (isset($_SESSION['error_msg'])) { $error = $_SESSION['error_msg']; unset($_SESSION['error_msg']); }

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>

<!-- ENTERPRISE UI/UX STYLES -->
<style>
    :root { --saas-primary: #4361ee; --saas-dark: #1e293b; --saas-bg: #f8fafc; --saas-border: #e2e8f0; }
    body { background-color: var(--saas-bg); }
    .saas-card { background: #ffffff; border-radius: 12px; border: 1px solid var(--saas-border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02); }
    .saas-title { font-size: 1.75rem; font-weight: 800; color: var(--saas-dark); letter-spacing: -0.02em; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="saas-title mb-0">Add New Product</h1>
        <p class="text-muted mb-0" style="font-size: 0.95rem;">Register a new item into your inventory catalog.</p>
    </div>
    <a href="products.php" class="btn btn-outline-dark shadow-sm fs-6 fw-bold px-4 rounded-pill">
        <i class="fas fa-arrow-left me-2"></i> Back to Catalog
    </a>
</div>

<?php if($error) echo "<div class='alert alert-danger shadow-sm border-danger fs-6 rounded-3 py-2'><i class='fas fa-exclamation-triangle me-2'></i> $error</div>"; ?>

<div class="saas-card">
    <div class="p-3 border-bottom border-light bg-light rounded-top" style="border-radius: 12px 12px 0 0;">
        <h6 class="fw-bold text-dark mb-0"><i class="fas fa-box-open text-primary me-2"></i> Product Information</h6>
    </div>
    <div class="card-body p-4">
        <form method="POST" action="add_product.php" enctype="multipart/form-data" class="row g-4">
            
            <div class="col-md-6">
                <label class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">Product Name <span class="text-danger">*</span></label>
                <div class="input-group shadow-sm">
                    <span class="input-group-text bg-white border-secondary"><i class="fas fa-tag text-muted"></i></span>
                    <input type="text" name="name" class="form-control border-secondary" placeholder="e.g. Coca-Cola 500ml" required>
                </div>
            </div>

            <!-- THE NEW BARCODE GENERATOR INPUT -->
            <div class="col-md-6">
                <label class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">Barcode / SKU <span class="text-danger">*</span></label>
                <div class="input-group shadow-sm">
                    <span class="input-group-text bg-white border-secondary"><i class="fas fa-barcode text-muted"></i></span>
                    <input type="text" name="barcode" id="barcodeInput" class="form-control border-secondary" placeholder="Scan, type, or generate" required>
                    <button type="button" class="btn btn-primary fw-bold" onclick="generateBarcode()"><i class="fas fa-magic me-1"></i> Generate</button>
                </div>
            </div>

            <div class="col-md-4">
                <label class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">Category <span class="text-danger">*</span></label>
                <select name="category_id" class="form-select border-secondary shadow-sm" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">Unit of Measure</label>
                <select name="uom" class="form-select border-secondary shadow-sm">
                    <option value="Pieces">Pieces (Pcs)</option>
                    <option value="Box">Box</option>
                    <option value="Kg">Kilograms (Kg)</option>
                    <option value="Meters">Meters</option>
                    <option value="Liters">Liters (L)</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">Tax Rate (%)</label>
                <div class="input-group shadow-sm">
                    <span class="input-group-text bg-white border-secondary"><i class="fas fa-percentage text-muted"></i></span>
                    <input type="number" step="0.01" name="tax_rate" class="form-control border-secondary" value="<?php echo htmlspecialchars($global_settings['tax_rate']); ?>">
                </div>
            </div>

            <div class="col-md-12 mt-4 pt-3 border-top">
                <h6 class="fw-bold text-muted mb-3"><i class="fas fa-dollar-sign me-2"></i> Financial Details</h6>
            </div>

            <div class="col-md-6">
                <label class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">Purchase Price (Cost) <span class="text-danger">*</span></label>
                <div class="input-group shadow-sm">
                    <span class="input-group-text bg-danger text-white border-danger"><?php echo htmlspecialchars($global_settings['currency_symbol']); ?></span>
                    <input type="number" step="0.01" name="purchase_price" class="form-control border-danger fw-bold text-danger" placeholder="0.00" required>
                </div>
            </div>

            <div class="col-md-6">
                <label class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">Sales Price <span class="text-danger">*</span></label>
                <div class="input-group shadow-sm">
                    <span class="input-group-text bg-success text-white border-success"><?php echo htmlspecialchars($global_settings['currency_symbol']); ?></span>
                    <input type="number" step="0.01" name="sales_price" class="form-control border-success fw-bold text-success" placeholder="0.00" required>
                </div>
            </div>

            <div class="col-md-12 mt-4 pt-3 border-top">
                <label class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">Product Image (Optional)</label>
                <input type="file" name="product_image" class="form-control border-secondary shadow-sm" accept="image/png, image/jpeg, image/webp">
                <small class="text-muted"><i class="fas fa-info-circle mt-2"></i> Max size: 2MB. Formats: JPG, PNG, WEBP. If empty, a placeholder will be used.</small>
            </div>

            <div class="col-12 mt-5 text-end">
                <button type="submit" name="add_product" class="btn btn-primary btn-lg px-5 shadow-sm fw-bold rounded-pill"><i class="fas fa-save me-2"></i> Save Product to Catalog</button>
            </div>
        </form>
    </div>
</div>

<!-- BARCODE GENERATOR SCRIPT -->
<script>
    function generateBarcode() {
        // Generates a random 10 digit number starting with 8 (e.g. 8493028193)
        const randomCode = Math.floor(8000000000 + Math.random() * 1000000000);
        document.getElementById('barcodeInput').value = randomCode;
        
        // Add a tiny animation to show it worked
        const btn = event.currentTarget;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> Done!';
        btn.classList.replace('btn-primary', 'btn-success');
        
        setTimeout(() => {
            btn.innerHTML = originalHtml;
            btn.classList.replace('btn-success', 'btn-primary');
        }, 1000);
    }
</script>

<?php include 'includes/footer.php'; ?>