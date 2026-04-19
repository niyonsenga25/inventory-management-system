<?php
// START SESSION FIRST for PRG pattern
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

if (!has_permission('manage_customers') && !(isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Super Admin')) {
    die("<div class='alert alert-danger m-4'><i class='fas fa-lock'></i> Access Denied.</div>");
}

// Handle Adding a New Customer (POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_customer'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    
    $stmt = $pdo->prepare("INSERT INTO customers (name, phone, email) VALUES (?, ?, ?)");
    $stmt->execute([$name, $phone, $email]);
    
    $_SESSION['success_msg'] = "Client profile for '$name' created successfully!";
    header("Location: customers.php");
    exit();
}

include 'includes/header.php';

// Flash Messages
$success = '';
if (isset($_SESSION['success_msg'])) { $success = $_SESSION['success_msg']; unset($_SESSION['success_msg']); }

// Fetch all customers with Lifetime Value and Receipt Count
$sql = "SELECT c.*, 
        (SELECT SUM(total_amount) FROM sales WHERE customer_id = c.id) as lifetime_value,
        (SELECT COUNT(id) FROM sales WHERE customer_id = c.id) as total_receipts
        FROM customers c 
        ORDER BY c.id DESC";
$customers = $pdo->query($sql)->fetchAll();
?>

<!-- ENTERPRISE UI/UX STYLES -->
<style>
    :root { --saas-primary: #4361ee; --saas-dark: #1e293b; --saas-bg: #f8fafc; --saas-border: #e2e8f0; }
    body { background-color: var(--saas-bg); }
    .saas-card { background: #ffffff; border-radius: 12px; border: 1px solid var(--saas-border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02); }
    .saas-title { font-size: 1.75rem; font-weight: 800; color: var(--saas-dark); letter-spacing: -0.02em; }
    .table-hover tbody tr:hover { background-color: #f8fafc; transition: background-color 0.2s ease; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="saas-title mb-0">Client Directory</h1>
        <p class="text-muted mb-0" style="font-size: 0.95rem;">Manage customer relationships and outstanding debts.</p>
    </div>
    
    <!-- THE TOGGLE BUTTON -->
    <button class="btn btn-primary shadow-sm fs-6 fw-bold px-4 rounded-pill" type="button" data-bs-toggle="collapse" data-bs-target="#addCustomerForm">
        <i class="fas fa-user-plus me-2"></i> Add New Client
    </button>
</div>

<?php if($success) echo "<div class='alert alert-success shadow-sm border-success fs-6 rounded-3 py-2'><i class='fas fa-check-circle me-2'></i> $success</div>"; ?>

<!-- THE COLLAPSIBLE FORM -->
<div class="collapse mb-4" id="addCustomerForm">
    <div class="saas-card">
        <div class="p-3 border-bottom border-light bg-light rounded-top" style="border-radius: 12px 12px 0 0;">
            <h6 class="fw-bold text-dark mb-0"><i class="fas fa-address-card text-primary me-2"></i> New Client Details</h6>
        </div>
        <div class="card-body p-4">
            <form method="POST" action="customers.php" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="fw-bold text-muted" style="font-size: 0.85rem;">Client / Company Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control border-secondary bg-light" required>
                </div>
                <div class="col-md-3">
                    <label class="fw-bold text-muted" style="font-size: 0.85rem;">Phone Number</label>
                    <input type="text" name="phone" class="form-control border-secondary bg-light">
                </div>
                <div class="col-md-3">
                    <label class="fw-bold text-muted" style="font-size: 0.85rem;">Email Address</label>
                    <input type="email" name="email" class="form-control border-secondary bg-light">
                </div>
                <div class="col-md-2">
                    <button type="submit" name="add_customer" class="btn btn-dark w-100 fw-bold shadow-sm">Save Client</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- CLIENT DATABASE TABLE -->
<div class="saas-card overflow-hidden">
    <div class="p-3 border-bottom border-light bg-white d-flex justify-content-between align-items-center">
        <h6 class="fw-bold text-dark mb-0"><i class="fas fa-list-ul text-muted me-2"></i> Registered Clients</h6>
        <span class="badge bg-light text-secondary border px-3 rounded-pill"><?php echo count($customers); ?> Total</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 border-0">
            <thead class="table-light text-muted" style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em;">
                <tr>
                    <th class="ps-4 border-0">Client Name</th>
                    <th class="border-0">Contact Info</th>
                    <th class="border-0">Lifetime Value</th>
                    <th class="border-0">Account Status</th>
                    <th class="text-end pe-4 border-0">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($customers as $c): ?>
                <tr>
                    <td class="ps-4 py-3">
                        <strong class="text-dark fs-6 d-block"><?php echo htmlspecialchars($c['name']); ?></strong>
                        <small class="text-muted"><i class="fas fa-receipt me-1"></i> <?php echo $c['total_receipts']; ?> Receipts</small>
                    </td>
                    <td class="py-3">
                        <?php if($c['phone']): ?>
                            <div class="text-dark" style="font-size: 0.9rem;"><i class="fas fa-phone-alt text-muted me-2" style="font-size: 0.8rem;"></i><?php echo htmlspecialchars($c['phone']); ?></div>
                        <?php endif; ?>
                        <?php if($c['email']): ?>
                            <div class="text-muted mt-1" style="font-size: 0.85rem;"><i class="fas fa-envelope text-muted me-2" style="font-size: 0.8rem;"></i><?php echo htmlspecialchars($c['email']); ?></div>
                        <?php endif; ?>
                        <?php if(!$c['phone'] && !$c['email']) echo "<span class='text-muted small'>No contact info</span>"; ?>
                    </td>
                    <td class="py-3">
                        <span class="fw-bold text-success fs-6"><?php echo format_money($c['lifetime_value'] ?? 0); ?></span>
                    </td>
                    <td class="py-3">
                        <?php if($c['credit_balance'] > 0): ?>
                            <span class="badge bg-warning text-dark border border-warning fs-6 px-3 rounded-pill shadow-sm"><i class="fas fa-exclamation-circle me-1"></i> Owes: <?php echo format_money($c['credit_balance']); ?></span>
                        <?php else: ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success fs-6 px-3 rounded-pill"><i class="fas fa-check me-1"></i> Cleared</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end pe-4 py-3">
                        <a href="customer_profile.php?id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-primary fw-bold rounded-pill px-3 shadow-sm transition">
                            View Profile <i class="fas fa-arrow-right ms-1" style="font-size: 0.8rem;"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(!$customers) echo "<tr><td colspan='5' class='text-center py-5 text-muted'><i class='fas fa-user-slash fa-2x mb-3 opacity-50'></i><br>No clients registered yet.</td></tr>"; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>