<?php
// 1. START SESSION FIRST FOR PRG PATTERN
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require 'includes/db_connect.php';

// If not logged in, redirect
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ==========================================
// HANDLE FORM SUBMISSIONS (POST)
// ==========================================

// Handle Profile Info Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?");
    if ($stmt->execute([$name, $phone, $address, $user_id])) {
        $_SESSION['user_name'] = $name; // Update session name so top bar changes instantly
        $_SESSION['success_msg'] = "Profile information updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Failed to update profile.";
    }
    header("Location: profile.php");
    exit();
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!password_verify($current_password, $user['password_hash'])) {
        $_SESSION['error_msg'] = "Current password is incorrect.";
    } elseif ($new_password !== $confirm_password) {
        $_SESSION['error_msg'] = "New passwords do not match.";
    } elseif (strlen($new_password) < 6) {
        $_SESSION['error_msg'] = "New password must be at least 6 characters long.";
    } else {
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$new_hash, $user_id]);
        $_SESSION['success_msg'] = "Password changed securely. Use your new password next time you log in!";
    }
    header("Location: profile.php");
    exit();
}

// ==========================================
// RENDER HTML PAGE (GET)
// ==========================================
include 'includes/header.php';

// Fetch flash messages
$success = ''; $error = '';
if (isset($_SESSION['success_msg'])) { $success = $_SESSION['success_msg']; unset($_SESSION['success_msg']); }
if (isset($_SESSION['error_msg'])) { $error = $_SESSION['error_msg']; unset($_SESSION['error_msg']); }

// Fetch user data to populate the form
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$me = $stmt->fetch();
?>

<div class="d-flex justify-content-between mb-4">
    <h2 class="text-dark fw-bolder"><i class="fas fa-user-cog text-primary"></i> My Profile Settings</h2>
</div>

<?php if($success): ?>
    <div class="alert alert-success shadow-sm fs-5 border-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if($error): ?>
    <div class="alert alert-danger shadow-sm fs-5 border-danger"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<div class="row">
    <!-- UPDATE INFO CARD -->
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-header bg-white border-bottom border-light p-4">
                <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-id-card text-muted me-2"></i> Personal Information</h5>
            </div>
            <div class="card-body p-4 bg-light">
                <form method="POST" action="profile.php">
                    <div class="mb-3">
                        <label class="fw-bold text-muted mb-1">Full Name</label>
                        <input type="text" name="name" class="form-control border-secondary" value="<?php echo htmlspecialchars($me['name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold text-muted mb-1">Login Email <span class="badge bg-secondary ms-2">Locked</span></label>
                        <input type="email" class="form-control text-muted border-secondary" value="<?php echo htmlspecialchars($me['email']); ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold text-muted mb-1">Phone Number</label>
                        <input type="text" name="phone" class="form-control border-secondary" value="<?php echo htmlspecialchars($me['phone'] ?? ''); ?>">
                    </div>
                    <div class="mb-4">
                        <label class="fw-bold text-muted mb-1">Home Address</label>
                        <textarea name="address" class="form-control border-secondary" rows="2"><?php echo htmlspecialchars($me['address'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary w-100 fw-bold shadow-sm py-2">Update Profile</button>
                </form>
            </div>
        </div>
    </div>

    <!-- CHANGE PASSWORD CARD (WITH EYE ICONS) -->
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-header bg-white border-bottom border-light p-4">
                <h5 class="fw-bold mb-0 text-danger"><i class="fas fa-lock text-muted me-2"></i> Security & Password</h5>
            </div>
            <div class="card-body p-4 bg-light">
                <form method="POST" action="profile.php">
                    
                    <div class="mb-3">
                        <label class="fw-bold text-muted mb-1">Current Password</label>
                        <div class="input-group shadow-sm">
                            <input type="password" name="current_password" id="curPwd" class="form-control border-danger border-end-0" required>
                            <button class="btn border border-danger border-start-0 bg-white text-muted toggle-pwd" type="button" data-target="curPwd">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <hr class="text-muted my-4">
                    
                    <div class="mb-3">
                        <label class="fw-bold text-muted mb-1">New Password</label>
                        <div class="input-group shadow-sm">
                            <input type="password" name="new_password" id="newPwd" class="form-control border-success border-end-0" required>
                            <button class="btn border border-success border-start-0 bg-white text-muted toggle-pwd" type="button" data-target="newPwd">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="fw-bold text-muted mb-1">Confirm New Password</label>
                        <div class="input-group shadow-sm">
                            <input type="password" name="confirm_password" id="confPwd" class="form-control border-success border-end-0" required>
                            <button class="btn border border-success border-start-0 bg-white text-muted toggle-pwd" type="button" data-target="confPwd">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn btn-danger w-100 fw-bold shadow-sm py-2"><i class="fas fa-key me-2"></i> Change Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- JS TO HANDLE MULTIPLE EYE ICONS -->
<script>
    document.querySelectorAll('.toggle-pwd').forEach(function(button) {
        button.addEventListener('click', function() {
            // Get the ID of the input field this button controls
            const targetId = this.getAttribute('data-target');
            const inputField = document.getElementById(targetId);
            const icon = this.querySelector('i');
            
            if (inputField.type === 'password') {
                inputField.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                inputField.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    });
</script>

<?php include 'includes/footer.php'; ?>