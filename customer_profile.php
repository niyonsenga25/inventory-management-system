<?php
require 'includes/db_connect.php';
include 'includes/header.php';

if (!has_permission('manage_customers') && !$is_admin) {
    die("<div class='alert alert-danger m-4'>Access Denied.</div>");
}

if (!isset($_GET['id'])) {
    header("Location: customers.php");
    exit();
}

$customer_id = $_GET['id'];
$success = '';

// Handle Debt Repayment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['pay_debt'])) {
    $pay_amount = floatval($_POST['amount']);
    $pay_method = $_POST['payment_method'];
    $user_id = $_SESSION['user_id'];

    if ($pay_amount > 0) {
        try {
            $pdo->beginTransaction();
            
            // 1. Insert Payment Record
            $stmt = $pdo->prepare("INSERT INTO customer_payments (customer_id, amount, payment_method, created_by) VALUES (?, ?, ?, ?)");
            $stmt->execute([$customer_id, $pay_amount, $pay_method, $user_id]);

            // 2. Reduce Customer Debt Balance
            $stmt_update = $pdo->prepare("UPDATE customers SET credit_balance = credit_balance - ? WHERE id = ?");
            $stmt_update->execute([$pay_amount, $customer_id]);

            $pdo->commit();
            $success = "Payment of " . format_money($pay_amount) . " received successfully!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Payment failed: " . $e->getMessage();
        }
    }
}

// Fetch Customer Data
$stmt_c = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt_c->execute([$customer_id]);
$customer = $stmt_c->fetch();

if (!$customer) die("Customer not found.");

// Fetch Receipt History
$stmt_sales = $pdo->prepare("SELECT s.*, u.name as cashier_name FROM sales s JOIN users u ON s.created_by = u.id WHERE s.customer_id = ? ORDER BY s.id DESC");
$stmt_sales->execute([$customer_id]);
$sales = $stmt_sales->fetchAll();

// Fetch Payment History
$stmt_payments = $pdo->prepare("SELECT p.*, u.name as cashier_name FROM customer_payments p JOIN users u ON p.created_by = u.id WHERE p.customer_id = ? ORDER BY p.id DESC");
$stmt_payments->execute([$customer_id]);
$payments = $stmt_payments->fetchAll();
?>

<div class="d-flex justify-content-between mb-4">
    <h2 class="text-dark"><i class="fas fa-user-circle text-primary"></i> Client Profile</h2>
    <a href="customers.php" class="btn btn-secondary shadow-sm"><i class="fas fa-arrow-left"></i> Back to Directory</a>
</div>

<?php if($success) echo "<div class='alert alert-success shadow fs-5'><i class='fas fa-check'></i> $success</div>"; ?>

<div class="row">
    <!-- Profile & Debt Collection Panel -->
    <div class="col-md-4 mb-4">
        <div class="card shadow border-dark mb-4">
            <div class="card-body text-center py-4">
                <i class="fas fa-user-tie fa-5x text-secondary mb-3"></i>
                <h3 class="fw-bold"><?php echo htmlspecialchars($customer['name']); ?></h3>
                <p class="text-muted mb-1"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($customer['phone'] ?: 'No Phone'); ?></p>
                <p class="text-muted"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($customer['email'] ?: 'No Email'); ?></p>
            </div>
        </div>

        <?php if($customer['credit_balance'] > 0): ?>
            <div class="card shadow border-danger">
                <div class="card-header bg-danger text-white fs-5 fw-bold"><i class="fas fa-exclamation-circle"></i> Outstanding Debt</div>
                <div class="card-body bg-light text-center py-4">
                    <h5 class="text-muted">Current Balance Due:</h5>
                    <h1 class="text-danger fw-bold mb-4"><?php echo format_money($customer['credit_balance']); ?></h1>
                    
                    <form method="POST" onsubmit="return confirm('Confirm receipt of payment?');">
                        <div class="input-group mb-3">
                            <span class="input-group-text bg-white"><?php echo htmlspecialchars($global_settings['currency_symbol']); ?></span>
                            <input type="number" step="0.01" name="amount" class="form-control form-control-lg fw-bold text-success" max="<?php echo $customer['credit_balance']; ?>" required placeholder="Amount to Pay">
                        </div>
                        <select name="payment_method" class="form-select mb-3 border-secondary" required>
                            <option value="Cash">💵 Cash</option>
                            <option value="Mobile Money">📱 Mobile Money</option>
                            <option value="Bank Transfer">🏦 Bank Transfer</option>
                        </select>
                        <button type="submit" name="pay_debt" class="btn btn-success btn-lg w-100 shadow fw-bold"><i class="fas fa-hand-holding-usd"></i> Receive Payment</button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="card shadow border-success">
                <div class="card-body text-center py-4 bg-light">
                    <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                    <h4 class="text-success fw-bold">Account Cleared</h4>
                    <p class="text-muted mb-0">This customer has no outstanding debt.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Ledger & Receipt History -->
    <div class="col-md-8 mb-4">
        <!-- Tabs for Sales vs Payments -->
        <ul class="nav nav-tabs" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-bold fs-5" id="sales-tab" data-bs-toggle="tab" data-bs-target="#sales" type="button" role="tab"><i class="fas fa-receipt"></i> Receipt History</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold fs-5 text-success" id="payments-tab" data-bs-toggle="tab" data-bs-target="#payments" type="button" role="tab"><i class="fas fa-money-bill-wave"></i> Debt Repayments</button>
            </li>
        </ul>
        
        <div class="tab-content bg-white border border-top-0 shadow-sm p-0" id="myTabContent">
            <!-- SALES TAB -->
            <div class="tab-pane fade show active" id="sales" role="tabpanel">
                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>Invoice #</th>
                                <th>Date</th>
                                <th>Cashier</th>
                                <th>Method</th>
                                <th>Total Bill</th>
                                <th>Paid</th>
                                <th>Debt Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($sales as $s): ?>
                            <tr>
                                <td><a href="#" onclick="window.open('print_receipt.php?id=<?php echo $s['id']; ?>&size=80mm', '_blank', 'width=800,height=600'); return false;" class="text-decoration-none fw-bold">INV-<?php echo str_pad($s['id'], 5, '0', STR_PAD_LEFT); ?></a></td>
                                <td><small><?php echo date('d M Y', strtotime($s['created_at'])); ?></small></td>
                                <td><?php echo htmlspecialchars($s['cashier_name']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($s['payment_method']); ?></span></td>
                                <td class="fw-bold"><?php echo format_money($s['total_amount']); ?></td>
                                <td class="text-success"><?php echo format_money($s['paid_amount']); ?></td>
                                <td class="text-danger fw-bold"><?php echo $s['due_amount'] > 0 ? format_money($s['due_amount']) : '-'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(!$sales) echo "<tr><td colspan='7' class='text-center py-4 text-muted'>No purchases found.</td></tr>"; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- PAYMENTS TAB -->
            <div class="tab-pane fade" id="payments" role="tabpanel">
                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>Date Received</th>
                                <th>Received By</th>
                                <th>Payment Method</th>
                                <th>Amount Paid</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($payments as $p): ?>
                            <tr>
                                <td><?php echo date('d M Y, h:i A', strtotime($p['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($p['cashier_name']); ?></td>
                                <td><span class="badge bg-success"><i class="fas fa-wallet"></i> <?php echo htmlspecialchars($p['payment_method']); ?></span></td>
                                <td class="text-success fw-bold fs-5">+ <?php echo format_money($p['amount']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(!$payments) echo "<tr><td colspan='4' class='text-center py-4 text-muted'>No debt repayment history.</td></tr>"; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>