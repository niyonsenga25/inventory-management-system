<?php
// 1. START SESSION FIRST FOR PRG PATTERN
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require 'includes/db_connect.php';

// Helper function check
if (!function_exists('has_permission')) {
    function has_permission($permission_name) {
        if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Super Admin') return true;
        if (isset($_SESSION['permissions']) && is_array($_SESSION['permissions'])) {
            return in_array($permission_name, $_SESSION['permissions']) || in_array('all_access', $_SESSION['permissions']);
        }
        return false;
    }
}

// Security Check: Does this user have permission to view the catalog?
if (!has_permission('view_products') && !(isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Super Admin')) {
    die("<div class='alert alert-danger m-4'><i class='fas fa-lock'></i> Access Denied.</div>");
}

// 2. HANDLE SOFT DELETE (GET)
if (isset($_GET['delete_id'])) {
    if (has_permission('delete_product') || (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Super Admin')) {
        $delete_id = $_GET['delete_id'];
        // Soft delete: keep history intact but hide from catalog
        $stmt = $pdo->prepare("UPDATE products SET is_active = 0 WHERE id = ?");
        $stmt->execute([$delete_id]);
        $_SESSION['success_msg'] = "Product successfully removed from catalog.";
    } else {
        $_SESSION['error_msg'] = "Error: You do not have permission to delete products.";
    }
    
    // Redirect to prevent duplicate actions on refresh
    header("Location: products.php");
    exit();
}

// 3. RENDER PAGE (GET)
include 'includes/header.php';

// Fetch flash messages
$success = ''; $error = '';
if (isset($_SESSION['success_msg'])) { $success = $_SESSION['success_msg']; unset($_SESSION['success_msg']); }
if (isset($_SESSION['error_msg'])) { $error = $_SESSION['error_msg']; unset($_SESSION['error_msg']); }

// Fetch active products with their categories
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.is_active = 1
        ORDER BY p.id DESC";
$products = $pdo->query($sql)->fetchAll();
$can_edit_price = has_permission('edit_product_price');
$can_delete = has_permission('delete_product');
?>

<!-- ENTERPRISE UI/UX STYLES -->
<style>
    :root { --saas-primary: #4361ee; --saas-dark: #1e293b; --saas-bg: #f8fafc; --saas-border: #e2e8f0; }
    body { background-color: var(--saas-bg); }
    .saas-card { background: #ffffff; border-radius: 12px; border: 1px solid var(--saas-border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02); }
    .saas-title { font-size: 1.75rem; font-weight: 800; color: var(--saas-dark); letter-spacing: -0.02em; }
    .table-hover tbody tr:hover { background-color: #f8fafc; transition: background-color 0.2s ease; }
    .product-img { width: 45px; height: 45px; object-fit: cover; border-radius: 8px; border: 1px solid #e2e8f0; }
    .product-placeholder { width: 45px; height: 45px; border-radius: 8px; background: #f1f5f9; color: #94a3b8; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; border: 1px dashed #cbd5e1; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="saas-title mb-0">Product Catalog</h1>
        <p class="text-muted mb-0" style="font-size: 0.95rem;">Manage your inventory items and pricing.</p>
    </div>
    
    <?php if(has_permission('add_products') || $is_admin): ?>
        <a href="add_product.php" class="btn btn-primary shadow-sm fs-6 fw-bold px-4 rounded-pill">
            <i class="fas fa-plus-circle me-2"></i> Add New Product
        </a>
    <?php endif; ?>
</div>

<?php if($success) echo "<div class='alert alert-success shadow-sm border-success fs-6 rounded-3 py-2'><i class='fas fa-check-circle me-2'></i> $success</div>"; ?>
<?php if($error) echo "<div class='alert alert-danger shadow-sm border-danger fs-6 rounded-3 py-2'><i class='fas fa-exclamation-triangle me-2'></i> $error</div>"; ?>

<!-- PRODUCT DATABASE TABLE -->
<div class="saas-card overflow-hidden">
    <div class="p-3 border-bottom border-light bg-white d-flex justify-content-between align-items-center">
        <h6 class="fw-bold text-dark mb-0"><i class="fas fa-boxes text-muted me-2"></i> Active Inventory</h6>
        <span class="badge bg-light text-secondary border px-3 rounded-pill"><?php echo count($products); ?> Items</span>
    </div>
    <div class="table-responsive" style="max-height: 650px; overflow-y: auto;">
        <table class="table table-hover align-middle mb-0 border-0">
            <thead class="table-light text-muted sticky-top" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; z-index: 1;">
                <tr>
                    <th class="ps-4 border-0" style="width: 60px;">Img</th>
                    <th class="border-0">Product Details</th>
                    <th class="border-0">Category</th>
                    
                    <!-- DYNAMIC RBAC: Hide Prices from unauthorized staff -->
                    <?php if($can_edit_price || $is_admin): ?>
                        <th class="border-0">Cost</th>
                        <th class="border-0">Price</th>
                    <?php endif; ?>
                    
                    <th class="border-0">Stock Level</th>
                    <th class="text-end pe-4 border-0">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($products as $prod): ?>
                <tr>
                    <td class="ps-4 py-3">
                        <?php if($prod['image']): ?>
                            <img src="assets/img/products/<?php echo htmlspecialchars($prod['image']); ?>" class="product-img" alt="Product Image">
                        <?php else: ?>
                            <div class="product-placeholder"><i class="fas fa-box"></i></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-3">
                        <strong class="text-dark fs-6 d-block"><?php echo htmlspecialchars($prod['name']); ?></strong>
                        <small class="text-muted"><i class="fas fa-barcode me-1"></i> <?php echo htmlspecialchars($prod['barcode'] ?: 'No Barcode'); ?></small>
                    </td>
                    <td class="py-3">
                        <span class="badge bg-light text-secondary border border-secondary rounded-pill px-3"><?php echo htmlspecialchars($prod['category_name'] ?? 'Uncategorized'); ?></span>
                    </td>
                    
                    <!-- DYNAMIC RBAC: Hide Prices from unauthorized staff -->
                    <?php if($can_edit_price || $is_admin): ?>
                        <td class="py-3 text-danger fw-bold" style="font-size: 0.95rem;"><?php echo format_money($prod['purchase_price']); ?></td>
                        <td class="py-3 text-success fw-bold" style="font-size: 0.95rem;"><?php echo format_money($prod['sales_price']); ?></td>
                    <?php endif; ?>

                    <td class="py-3">
                        <?php if($prod['stock_quantity'] <= 0): ?>
                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger fs-6 px-3 rounded-pill shadow-sm"><i class="fas fa-times-circle me-1"></i> Out of Stock</span>
                        <?php elseif($prod['stock_quantity'] < 10): ?>
                            <span class="badge bg-warning text-dark border border-warning fs-6 px-3 rounded-pill shadow-sm"><i class="fas fa-exclamation-triangle me-1"></i> <?php echo $prod['stock_quantity']; ?> <?php echo htmlspecialchars($prod['unit_of_measure']); ?></span>
                        <?php else: ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success fs-6 px-3 rounded-pill"><i class="fas fa-check-circle me-1"></i> <?php echo $prod['stock_quantity']; ?> <?php echo htmlspecialchars($prod['unit_of_measure']); ?></span>
                        <?php endif; ?>
                    </td>
                    
                    <td class="text-end pe-4 py-3">
                        <div class="btn-group shadow-sm">
                            <!-- BARCODE BUTTON (New Feature) -->
                            <a href="print_barcode.php?id=<?php echo $prod['id']; ?>" target="_blank" class="btn btn-sm btn-dark" title="Print Barcodes">
                                <i class="fas fa-barcode"></i>
                            </a>

                            <!-- EDIT BUTTON -->
                            <?php if(has_permission('edit_products') || $is_admin): ?>
                                <a href="edit_product.php?id=<?php echo $prod['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit Product">
                                    <i class="fas fa-edit"></i>
                                </a>
                            <?php endif; ?>
                            
                            <!-- DELETE BUTTON (Dynamic RBAC) -->
                            <?php if($can_delete || $is_admin): ?>
                                <a href="products.php?delete_id=<?php echo $prod['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Remove <?php echo addslashes($prod['name']); ?> from catalog? Sales history will remain intact.');" title="Delete Product">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(!$products) echo "<tr><td colspan='7' class='text-center py-5 text-muted'><i class='fas fa-box-open fa-2x mb-3 opacity-50'></i><br>No active products found in the catalog.</td></tr>"; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>