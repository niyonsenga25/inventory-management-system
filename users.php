<?php
// START SESSION FIRST
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require 'includes/db_connect.php';

// Helper function check (since we haven't loaded header yet)
if (!function_exists('has_permission')) {
    function has_permission($permission_name) {
        if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Super Admin') return true;
        if (isset($_SESSION['permissions']) && is_array($_SESSION['permissions'])) {
            return in_array($permission_name, $_SESSION['permissions']) || in_array('all_access', $_SESSION['permissions']);
        }
        return false;
    }
}

// Security Check
if (!has_permission('manage_users') && !(isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Super Admin')) {
    die("Access Denied.");
}

// 1. HANDLE ADDING A USER (POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $password = trim($_POST['password']);
    $role_id = $_POST['role_id'];

    $stmt_check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt_check->execute([$email]);
    
    if ($stmt_check->fetch()) {
        $_SESSION['error_msg'] = "Error: A staff member with this email already exists.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, address, password_hash, role_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $address, $hashed_password, $role_id]);
        
        // SAVE SUCCESS MESSAGE IN SESSION
        $_SESSION['success_msg'] = "Staff profile for '$name' created successfully!";
    }
    
    // REDIRECT TO PREVENT DUPLICATE SUBMISSION ON REFRESH (PRG Pattern)
    header("Location: users.php");
    exit();
}

// 2. HANDLE ENABLING/DISABLING USER (GET)
if (isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $target_id = $_GET['id'];
    if ($target_id == 1) {
        $_SESSION['error_msg'] = "You cannot disable the Super Admin.";
    } else {
        $new_status = $_GET['toggle_status'] == '1' ? 1 : 0;
        $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
        $stmt->execute([$new_status, $target_id]);
        $_SESSION['success_msg'] = "Staff account status updated successfully!";
    }
    
    // REDIRECT TO CLEAN THE URL
    header("Location: users.php");
    exit();
}

// NOW LOAD THE HTML HEADER
include 'includes/header.php';

// Retrieve and clear flash messages from session
$success = '';
$error = '';
if (isset($_SESSION['success_msg'])) {
    $success = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']); // Delete it so it only shows once
}
if (isset($_SESSION['error_msg'])) {
    $error = $_SESSION['error_msg'];
    unset($_SESSION['error_msg']);
}

$roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();
$sql = "SELECT u.*, r.role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id ORDER BY u.id ASC";
$users = $pdo->query($sql)->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="text-dark mb-0"><i class="fas fa-id-card-alt text-primary"></i> HR & Staff Management</h2>
    <button class="btn btn-primary shadow-sm fs-5 fw-bold px-4" type="button" data-bs-toggle="collapse" data-bs-target="#addUserForm" aria-expanded="false" aria-controls="addUserForm">
        <i class="fas fa-user-plus me-1"></i> Add New Staff
    </button>
</div>

<?php if($success) echo "<div class='alert alert-success shadow-sm fs-5'><i class='fas fa-check-circle'></i> $success</div>"; ?>
<?php if($error) echo "<div class='alert alert-danger shadow-sm fs-5'><i class='fas fa-exclamation-triangle'></i> $error</div>"; ?>

<!-- THE COLLAPSIBLE HR FORM -->
<div class="collapse mb-4 <?php echo $error ? 'show' : ''; ?>" id="addUserForm">
    <div class="card shadow border-primary">
        <div class="card-header bg-primary text-white fs-5 fw-bold"><i class="fas fa-address-card"></i> Complete Staff Profile Form</div>
        <div class="card-body bg-light p-4">
            <form method="POST" action="users.php" class="row g-4">
                
                <div class="col-md-4">
                    <label class="fw-bold text-dark">Full Name <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-secondary"><i class="fas fa-user text-muted"></i></span>
                        <input type="text" name="name" class="form-control border-secondary" placeholder="e.g. Jane Doe" required>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="fw-bold text-dark">Email (Login ID) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-secondary"><i class="fas fa-envelope text-muted"></i></span>
                        <input type="email" name="email" class="form-control border-secondary" placeholder="jane@company.com" required>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="fw-bold text-dark">Phone Number</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-secondary"><i class="fas fa-phone text-muted"></i></span>
                        <input type="text" name="phone" class="form-control border-secondary" placeholder="e.g. +250 788...">
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="fw-bold text-dark">Assign System Role <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-secondary"><i class="fas fa-briefcase text-muted"></i></span>
                        <select name="role_id" class="form-select border-secondary" required>
                            <option value="">-- Select a Job Role --</option>
                            <?php foreach($roles as $role): ?>
                                <option value="<?php echo $role['id']; ?>"><?php echo htmlspecialchars($role['role_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                                <div class="col-md-4">
                    <label class="fw-bold text-dark">Temporary Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-secondary"><i class="fas fa-key text-muted"></i></span>
                        <input type="password" name="password" id="tempPassword" class="form-control border-secondary border-end-0" placeholder="They can change this later" required>
                        <!-- THE EYE ICON BUTTON -->
                        <button class="btn border border-secondary border-start-0 bg-white text-muted" type="button" id="togglePassword">
                            <i class="fas fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="fw-bold text-dark">Home Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-secondary"><i class="fas fa-map-marker-alt text-muted"></i></span>
                        <input type="text" name="address" class="form-control border-secondary" placeholder="City, Street, etc.">
                    </div>
                </div>

                <div class="col-12 mt-4 text-end border-top pt-3">
                    <button type="button" class="btn btn-outline-danger me-2 px-4 fw-bold" data-bs-toggle="collapse" data-bs-target="#addUserForm"><i class="fas fa-times"></i> Cancel</button>
                    <button type="submit" name="add_user" class="btn btn-success px-5 shadow-sm fw-bold fs-5"><i class="fas fa-user-check"></i> Save Staff Profile</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- FULL WIDTH USERS TABLE -->
<div class="card shadow border-dark">
    <div class="card-header bg-dark text-white fs-5 fw-bold d-flex justify-content-between align-items-center">
        <span><i class="fas fa-users"></i> Employee Database</span>
        <span class="badge bg-light text-dark fs-6"><?php echo count($users); ?> Total Staff</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Employee Name</th>
                        <th>Contact Info</th>
                        <th>Job Role</th>
                        <th>Account Status</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $user): ?>
                    <tr>
                        <td class="ps-4">
                            <strong class="fs-6"><?php echo htmlspecialchars($user['name']); ?></strong><br>
                            <?php if($user['address']): ?>
                                <small class="text-muted"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($user['address']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="text-dark"><i class="fas fa-envelope text-muted me-1"></i> <?php echo htmlspecialchars($user['email']); ?></div>
                            <?php if($user['phone']): ?>
                                <div class="text-dark mt-1"><i class="fas fa-phone text-muted me-1"></i> <?php echo htmlspecialchars($user['phone']); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($user['role_id'] == 1): ?>
                                <span class="badge bg-danger fs-6 shadow-sm px-3"><i class="fas fa-crown text-warning"></i> <?php echo htmlspecialchars($user['role_name']); ?></span>
                            <?php else: ?>
                                <span class="badge bg-primary bg-opacity-75 fs-6 text-white border border-primary px-3"><i class="fas fa-briefcase"></i> <?php echo htmlspecialchars($user['role_name'] ?? 'No Role'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($user['is_active']): ?>
                                <span class="badge bg-success fs-6"><i class="fas fa-check-circle"></i> Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary fs-6"><i class="fas fa-ban"></i> Disabled</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end pe-4">
                            <?php if($user['id'] != 1): // Cannot modify Super Admin ?>
                                <?php if($user['is_active']): ?>
                                    <a href="users.php?toggle_status=0&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-danger shadow-sm fw-bold" onclick="return confirm('Disable <?php echo addslashes($user['name']); ?>? They will not be able to log in.');"><i class="fas fa-user-slash"></i> Disable</a>
                                <?php else: ?>
                                    <a href="users.php?toggle_status=1&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-success shadow-sm text-white fw-bold"><i class="fas fa-user-check"></i> Enable</a>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge bg-dark text-white fw-bold"><i class="fas fa-shield-alt text-warning"></i> Protected</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
    // Eye Icon Password Toggle Logic
    document.getElementById('togglePassword').addEventListener('click', function (e) {
        const passwordInput = document.getElementById('tempPassword');
        const eyeIcon = document.getElementById('eyeIcon');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeIcon.classList.remove('fa-eye');
            eyeIcon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            eyeIcon.classList.remove('fa-eye-slash');
            eyeIcon.classList.add('fa-eye');
        }
    });
</script>
<?php include 'includes/footer.php'; ?>