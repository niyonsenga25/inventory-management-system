<?php
// categories.php
require 'includes/db_connect.php';
include 'includes/header.php';

// ==========================================
// 1. HANDLE ADDING A CATEGORY
// ==========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    
    if (!empty($name)) {
        $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        $stmt->execute([$name, $description]);
        // Redirect to avoid form resubmission on refresh
        echo "<script>window.location.href='categories.php';</script>";
        exit();
    }
}

// ==========================================
// 2. HANDLE DELETING A CATEGORY
// ==========================================
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    
    // Check if category has products before deleting (Safety check)
    $check = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
    $check->execute([$delete_id]);
    $count = $check->fetchColumn();
    
    if ($count == 0) {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$delete_id]);
    } else {
        $error_msg = "Cannot delete category: It contains $count active products!";
    }
    echo "<script>window.location.href='categories.php';</script>";
    exit();
}

// ==========================================
// 3. FETCH CATEGORIES & PRODUCT COUNTS
// ==========================================
$sql = "SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) as product_count 
        FROM categories c ORDER BY c.name ASC";
$categories = $pdo->query($sql)->fetchAll();
?>

<!-- PAGE HEADER & TOGGLE BUTTON -->
<div class="d-flex justify-content-between align-items-center mb-4 pt-2">
    <h2 class="fw-bolder mb-0">Product Categories</h2>
    
    <?php if(has_permission('add_categories') || $_SESSION['user_role'] === 'Super Admin'): ?>
    <!-- Button triggers the Collapse Form -->
    <button class="btn btn-primary shadow-sm rounded-pill fw-bold px-4" type="button" data-bs-toggle="collapse" data-bs-target="#addCategoryForm" aria-expanded="false" aria-controls="addCategoryForm">
        <i class="fas fa-plus-circle me-2"></i> Add New Category
    </button>
    <?php endif; ?>
</div>

<!-- ============================================== -->
<!-- HIDDEN ADD CATEGORY FORM (Drops down on click) -->
<!-- ============================================== -->
<div class="collapse mb-4" id="addCategoryForm">
    <div class="card shadow-sm border-0" style="border-radius: 12px; border-left: 5px solid #0d6efd !important;">
        <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0 px-4">
            <h5 class="fw-bold text-primary"><i class="fas fa-folder-plus me-2"></i> Create a New Category</h5>
        </div>
        <div class="card-body p-4">
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold text-muted">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-lg border-secondary" placeholder="e.g., Laptops" required>
                    </div>
                    <div class="col-md-8 mb-3">
                        <label class="form-label fw-bold text-muted">Description (Optional)</label>
                        <input type="text" name="description" class="form-control form-control-lg border-secondary" placeholder="Brief details about this category...">
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-2">
                    <!-- Cancel Button closes the collapse -->
                    <button type="button" class="btn btn-light border border-secondary text-secondary rounded-pill px-4 fw-bold me-2" data-bs-toggle="collapse" data-bs-target="#addCategoryForm">
                        Cancel
                    </button>
                    <button type="submit" name="add_category" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                        <i class="fas fa-save me-2"></i> Save Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- CATEGORIES TABLE                               -->
<!-- ============================================== -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <!-- Removed bg-dark and text-white for Dark Mode compatibility -->
            <div class="card-header bg-transparent border-bottom pt-3 pb-2 d-flex justify-content-between align-items-center px-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list-ul text-secondary me-2"></i> Current Categories</h5>
                <span class="badge bg-secondary bg-opacity-25 text-body rounded-pill px-3 py-2 border">
                    <?php echo count($categories); ?> Total
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4 py-3">Category Name</th>
                                <th>Description</th>
                                <th class="text-center">Active Products</th>
                                <?php if(has_permission('add_categories') || $_SESSION['user_role'] === 'Super Admin'): ?>
                                <th class="text-end pe-4">Action</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($categories as $cat): ?>
                            <tr>
                                <td class="ps-4 py-3"><strong class="fs-5"><?php echo htmlspecialchars($cat['name']); ?></strong></td>
                                <td class="text-muted"><i class="fas fa-info-circle opacity-50 me-1"></i> <?php echo htmlspecialchars($cat['description']); ?></td>
                                <td class="text-center">
                                    <?php if($cat['product_count'] > 0): ?>
                                        <span class="badge bg-success bg-opacity-25 text-success border border-success rounded-pill px-3 py-2 shadow-sm">
                                            <?php echo $cat['product_count']; ?> Items
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary bg-opacity-25 text-body border border-secondary rounded-pill px-3 py-2">Empty</span>
                                    <?php endif; ?>
                                </td>
                                
                                <?php if(has_permission('add_categories') || $_SESSION['user_role'] === 'Super Admin'): ?>
                                <td class="text-end pe-4">
                                    <a href="categories.php?delete_id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-danger shadow-sm rounded-circle" style="width: 35px; height: 35px; line-height: 22px;" onclick="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($cat['name']); ?>?');" title="Delete Category">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if(!$categories): ?>
                                <tr><td colspan='4' class='text-center py-5 text-muted'><i class="fas fa-folder-open fa-3x mb-3 opacity-25"></i><br><h5 class="fw-bold">No categories found. Add your first one!</h5></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>