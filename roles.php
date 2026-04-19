<?php
require 'includes/db_connect.php';
include 'includes/header.php';

// Security: ONLY Super Admin can manage roles
if (!has_permission('all_access')) {
    die("<div class='alert alert-danger m-4'><i class='fas fa-lock'></i> Access Denied. Super Admin only.</div>");
}

$success = '';
$error = '';

// Define all possible GRANULAR system permissions
$system_permissions = [
    'view_dashboard' => 'View Dashboard Tab',
    'view_categories' => 'View Categories Menu',
    'add_categories' => 'Add/Edit Categories',
    'view_products' => 'View Product Catalog',
    'add_products' => 'Add New Products',
    'edit_products' => 'Edit Product Basic Info',
    'edit_product_price' => 'View & Edit Prices (Cost/Tax)',
    'delete_product' => 'Delete/Disable Products',
    'manage_customers' => 'Manage Customers & Debt',
    'view_suppliers' => 'View Suppliers Tab',
    'add_suppliers' => 'Add/Edit Suppliers',
    'receive_stock' => 'Receive Stock (Purchases)',
    'pos_access' => 'Access POS Terminal',
    'shift_management' => 'Manage Till/Shifts',
    'view_sales' => 'View Sales History',
    'view_reports' => 'View Financial Reports',
    'manage_users' => 'Add/Edit Staff Users',
    'manage_roles' => 'Manage Roles (RBAC)'
];
// Handle Adding a New Role
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_role'])) {
    $role_name = trim($_POST['role_name']);
    $selected_permissions = isset($_POST['permissions']) ? $_POST['permissions'] : [];
    $permissions_json = json_encode($selected_permissions);

    try {
        $stmt = $pdo->prepare("INSERT INTO roles (role_name, permissions) VALUES (?, ?)");
        $stmt->execute([$role_name, $permissions_json]);
        $success = "Role '$role_name' created successfully!";
    } catch (PDOException $e) {
        $error = "Error: Role name might already exist.";
    }
}

// Handle Updating an Existing Role
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_role'])) {
    $role_id = $_POST['role_id'];
    $role_name = trim($_POST['role_name']);
    $selected_permissions = isset($_POST['permissions']) ? $_POST['permissions'] : [];
    $permissions_json = json_encode($selected_permissions);

    try {
        // Prevent editing the Super Admin (ID 1) just in case
        if ($role_id != 1) {
            $stmt = $pdo->prepare("UPDATE roles SET role_name = ?, permissions = ? WHERE id = ?");
            $stmt->execute([$role_name, $permissions_json, $role_id]);
            $success = "Role '$role_name' updated successfully!";
        } else {
            $error = "The Super Admin role cannot be modified.";
        }
    } catch (PDOException $e) {
        $error = "Error updating role.";
    }
}

// Handle Deleting a Role
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    if ($delete_id != 1) { // Protect Super Admin
        $stmt = $pdo->prepare("DELETE FROM roles WHERE id = ?");
        $stmt->execute([$delete_id]);
        $success = "Role deleted successfully!";
    }
}

// Check if we are in "Edit Mode"
$edit_role = null;
$current_role_perms = [];
if (isset($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM roles WHERE id = ? AND id != 1");
    $stmt->execute([$_GET['edit_id']]);
    $edit_role = $stmt->fetch();
    
    if ($edit_role) {
        $current_role_perms = json_decode($edit_role['permissions'], true) ?? [];
    }
}

// Fetch all roles from the database for the table
$roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();
?>

<div class="d-flex justify-content-between mb-4">
    <h2 class="text-dark"><i class="fas fa-users-cog text-primary"></i> Role-Based Access Control</h2>
</div>

<?php if($success) echo "<div class='alert alert-success shadow-sm'><i class='fas fa-check'></i> $success</div>"; ?>
<?php if($error) echo "<div class='alert alert-danger shadow-sm'><i class='fas fa-times'></i> $error</div>"; ?>

<div class="row">
    <!-- Form to Create/Edit a Role -->
    <div class="col-md-4 mb-4">
        <div class="card shadow <?php echo $edit_role ? 'border-warning' : 'border-primary'; ?> h-100">
            <div class="card-header <?php echo $edit_role ? 'bg-warning text-dark' : 'bg-primary text-white'; ?> fs-5">
                <?php echo $edit_role ? '<i class="fas fa-edit"></i> Edit Role Permissions' : '<i class="fas fa-plus"></i> Create Custom Role'; ?>
            </div>
            <div class="card-body bg-light">
                <form method="POST" action="roles.php">
                    <?php if($edit_role): ?>
                        <input type="hidden" name="role_id" value="<?php echo $edit_role['id']; ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="fw-bold">Role Name (e.g., Senior Cashier)</label>
                        <input type="text" name="role_name" class="form-control <?php echo $edit_role ? 'border-warning' : 'border-primary'; ?>" 
                               value="<?php echo $edit_role ? htmlspecialchars($edit_role['role_name']) : ''; ?>" required>
                    </div>
                    
                    <label class="fw-bold text-dark mb-2 border-bottom pb-1 w-100">Assign Permissions:</label>
                    <div class="bg-white p-3 border rounded shadow-sm" style="max-height: 350px; overflow-y: auto;">
                        <?php foreach($system_permissions as $key => $label): ?>
                            <?php 
                                // If in edit mode, check the box if they have the permission
                                $is_checked = in_array($key, $current_role_perms) ? 'checked' : ''; 
                            ?>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input fs-5 cursor-pointer" type="checkbox" name="permissions[]" value="<?php echo $key; ?>" id="perm_<?php echo $key; ?>" <?php echo $is_checked; ?>>
                                <label class="form-check-label ms-2 pt-1 text-secondary fw-bold" for="perm_<?php echo $key; ?>">
                                    <?php echo $label; ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if($edit_role): ?>
                        <button type="submit" name="update_role" class="btn btn-warning w-100 mt-4 fs-5 shadow fw-bold"><i class="fas fa-save"></i> Update Role</button>
                        <a href="roles.php" class="btn btn-outline-secondary w-100 mt-2">Cancel Edit</a>
                    <?php else: ?>
                        <button type="submit" name="add_role" class="btn btn-primary w-100 mt-4 fs-5 shadow"><i class="fas fa-plus-circle"></i> Save New Role</button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- Table showing existing Roles -->
    <div class="col-md-8 mb-4">
        <div class="card shadow border-dark h-100">
            <div class="card-header bg-dark text-white fs-5">System Roles</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Role Name</th>
                                <th>Active Permissions</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($roles as $role): ?>
                            <tr>
                                <td><span class="badge bg-dark fs-6"><?php echo htmlspecialchars($role['role_name']); ?></span></td>
                                <td>
                                    <?php 
                                        $perms = json_decode($role['permissions'], true);
                                        if (in_array('all_access', $perms)) {
                                            echo "<span class='badge bg-danger'>Full System Access</span> ";
                                        } else {
                                            foreach($perms as $p) {
                                                $label = $system_permissions[$p] ?? $p;
                                                echo "<span class='badge bg-info text-dark border me-1 mb-1'>$label</span>";
                                            }
                                        }
                                        if (empty($perms)) echo "<span class='text-muted'>No permissions</span>";
                                    ?>
                                </td>
                                <td>
                                    <?php if($role['id'] != 1): // If it is NOT Super Admin ?>
                                        <a href="roles.php?edit_id=<?php echo $role['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i> Edit</a>
                                        <a href="roles.php?delete_id=<?php echo $role['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this role? Users with this role might lose access.');"><i class="fas fa-trash"></i></a>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Protected</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>