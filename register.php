<?php
require 'includes/db_connect.php';
include 'includes/header.php';

if (!has_permission('pos_access') && !has_permission('all_access')) {
    die("<div class='alert alert-danger m-4'><i class='fas fa-lock'></i> Access Denied.</div>");
}

$success = '';
$error = isset($_GET['error']) ? $_GET['error'] : '';
$user_id = $_SESSION['user_id'];

// 1. HANDLE OPENING THE REGISTER
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['open_register'])) {
    $opening_cash = floatval($_POST['opening_cash']);
    $stmt = $pdo->prepare("INSERT INTO cash_registers (user_id, opening_cash) VALUES (?, ?)");
    $stmt->execute([$user_id, $opening_cash]);
    $success = "Register opened successfully! You can now make sales.";
}

// 2. HANDLE CLOSING THE REGISTER
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['close_register'])) {
    $register_id = $_POST['register_id'];
    $closing_cash = floatval($_POST['closing_cash']);
    $expected_cash = floatval($_POST['expected_cash']);
    $difference = $closing_cash - $expected_cash; // Negative means shortage, Positive means overage

    $stmt = $pdo->prepare("UPDATE cash_registers SET closing_cash = ?, expected_cash = ?, difference = ?, status = 'Closed', closed_at = NOW() WHERE id = ?");
    $stmt->execute([$closing_cash, $expected_cash, $difference, $register_id]);
    $success = "Shift closed successfully! Difference recorded: " . format_money($difference);
}

// 3. CHECK IF USER CURRENTLY HAS AN OPEN REGISTER
$stmt_active = $pdo->prepare("SELECT * FROM cash_registers WHERE user_id = ? AND status = 'Open' LIMIT 1");
$stmt_active->execute([$user_id]);
$active_reg = $stmt_active->fetch();

// Calculate Expected Cash if register is open
$cash_sales = 0;
$expected_total = 0;
if ($active_reg) {
    // 1. Sum CASH collected from direct POS sales during this shift
    $stmt_sales = $pdo->prepare("SELECT IFNULL(SUM(paid_cash), 0) FROM sales WHERE created_by = ? AND created_at >= ?");
    $stmt_sales->execute([$user_id, $active_reg['opened_at']]);
    $cash_from_sales = floatval($stmt_sales->fetchColumn());

    // 2. Sum CASH collected from Customers paying off their debts during this shift
    $stmt_debts = $pdo->prepare("SELECT IFNULL(SUM(amount), 0) FROM customer_payments WHERE created_by = ? AND payment_method = 'Cash' AND created_at >= ?");
    $stmt_debts->execute([$user_id, $active_reg['opened_at']]);
    $cash_from_debts = floatval($stmt_debts->fetchColumn());

    // Total Cash collected
    $cash_sales = $cash_from_sales + $cash_from_debts;
    
    // Expected physical money in the drawer
    $expected_total = floatval($active_reg['opening_cash']) + $cash_sales;
}

// 4. FETCH SHIFT HISTORY
$is_admin = has_permission('all_access');
// Admin sees everyone's shifts. Cashiers see only theirs.
$history_sql = "SELECT cr.*, u.name as cashier_name FROM cash_registers cr JOIN users u ON cr.user_id = u.id ";
$history_sql .= $is_admin ? "ORDER BY cr.id DESC LIMIT 20" : "WHERE cr.user_id = ? ORDER BY cr.id DESC LIMIT 20";

$stmt_history = $pdo->prepare($history_sql);
if ($is_admin) {
    $stmt_history->execute();
} else {
    $stmt_history->execute([$user_id]);
}
$history = $stmt_history->fetchAll();
?>

<div class="d-flex justify-content-between mb-4">
    <h2 class="text-dark"><i class="fas fa-cash-register text-success"></i> Shift & Till Management</h2>
</div>

<?php if($success) echo "<div class='alert alert-success shadow fs-5'><i class='fas fa-check-circle'></i> $success</div>"; ?>
<?php if($error) echo "<div class='alert alert-danger shadow fs-5'><i class='fas fa-exclamation-triangle'></i> $error</div>"; ?>

<div class="row">
    <!-- REGISTER CONTROLS -->
    <div class="col-md-5 mb-4">
        
        <?php if(!$active_reg): ?>
            <!-- FORM TO OPEN REGISTER -->
            <div class="card shadow border-primary h-100">
                <div class="card-header bg-primary text-white fs-5"><i class="fas fa-lock-open"></i> Open Register (Start Shift)</div>
                <div class="card-body bg-light text-center py-5">
                    <i class="fas fa-cash-register fa-4x text-muted mb-3"></i>
                    <h4 class="mb-4">Your register is currently closed.</h4>
                    
                    <form method="POST">
                        <div class="mb-4 text-start px-4">
                            <label class="fw-bold">Opening Cash (Float in Drawer)</label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text"><?php echo htmlspecialchars($global_settings['currency_symbol']); ?></span>
                                <input type="number" step="0.01" name="opening_cash" class="form-control" required placeholder="e.g. 5000">
                            </div>
                            <small class="text-muted">Enter the exact physical cash you are starting with.</small>
                        </div>
                        <button type="submit" name="open_register" class="btn btn-primary btn-lg w-75 shadow fw-bold"><i class="fas fa-play-circle"></i> Open Shift</button>
                    </form>
                </div>
            </div>

        <?php else: ?>
            <!-- FORM TO CLOSE REGISTER -->
            <div class="card shadow border-danger h-100">
                <div class="card-header bg-danger text-white fs-5"><i class="fas fa-lock"></i> Close Register (End Shift)</div>
                <div class="card-body bg-light py-4">
                    <div class="alert alert-warning text-dark border-warning shadow-sm">
                        <i class="fas fa-clock"></i> Shift started at: <strong><?php echo date('h:i A', strtotime($active_reg['opened_at'])); ?></strong>
                    </div>
                    
                    <div class="d-flex justify-content-between mb-2 border-bottom pb-2">
                        <span class="fs-5 text-muted">Opening Cash:</span>
                        <span class="fs-5 fw-bold"><?php echo format_money($active_reg['opening_cash']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                        <span class="fs-5 text-muted">Cash Sales Made:</span>
                        <span class="fs-5 fw-bold text-success">+ <?php echo format_money($cash_sales); ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 border rounded shadow-sm">
                        <span class="fs-4 fw-bold">Expected in Drawer:</span>
                        <span class="fs-3 fw-bold text-primary"><?php echo format_money($expected_total); ?></span>
                    </div>

                    <form method="POST" onsubmit="return confirm('Are you sure you want to close this shift? You will not be able to make sales until you open a new one.');">
                        <input type="hidden" name="register_id" value="<?php echo $active_reg['id']; ?>">
                        <input type="hidden" name="expected_cash" value="<?php echo $expected_total; ?>">
                        
                        <div class="mb-4">
                            <label class="fw-bold text-danger">Actual Counted Cash <span class="text-dark">*</span></label>
                            <div class="input-group input-group-lg border-danger">
                                <span class="input-group-text bg-danger text-white"><?php echo htmlspecialchars($global_settings['currency_symbol']); ?></span>
                                <input type="number" step="0.01" name="closing_cash" class="form-control fw-bold text-danger" required placeholder="Count your cash and enter it here">
                            </div>
                        </div>
                        <button type="submit" name="close_register" class="btn btn-danger btn-lg w-100 shadow-lg fw-bold"><i class="fas fa-stop-circle"></i> Close Shift & Log Cash</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

    </div>

    <!-- SHIFT HISTORY TABLE -->
    <div class="col-md-7 mb-4">
        <div class="card shadow border-dark h-100">
            <div class="card-header bg-dark text-white fs-5 d-flex justify-content-between align-items-center">
                <span><i class="fas fa-history"></i> Shift History</span>
                <?php if($is_admin): ?><span class="badge bg-primary fs-6">Admin View (All Staff)</span><?php endif; ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <?php if($is_admin): ?><th>Cashier</th><?php endif; ?>
                                <th>Opened</th>
                                <th>Closed</th>
                                <th>Expected</th>
                                <th>Counted</th>
                                <th>Difference</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($history as $h): ?>
                                <?php 
                                    $diff = floatval($h['difference']);
                                    $diff_class = 'text-muted';
                                    if ($diff < 0) $diff_class = 'text-danger fw-bold'; // Shortage
                                    if ($diff > 0) $diff_class = 'text-success fw-bold'; // Overage
                                ?>
                            <tr>
                                <?php if($is_admin): ?><td><strong><?php echo htmlspecialchars($h['cashier_name']); ?></strong></td><?php endif; ?>
                                <td><small><?php echo date('d M, h:i A', strtotime($h['opened_at'])); ?></small></td>
                                
                                <td>
                                    <?php if($h['status'] == 'Open'): ?>
                                        <span class="badge bg-success">Active Now</span>
                                    <?php else: ?>
                                        <small><?php echo date('d M, h:i A', strtotime($h['closed_at'])); ?></small>
                                    <?php endif; ?>
                                </td>
                                
                                <td><?php echo $h['expected_cash'] !== null ? format_money($h['expected_cash']) : '-'; ?></td>
                                <td><?php echo $h['closing_cash'] !== null ? format_money($h['closing_cash']) : '-'; ?></td>
                                <td class="<?php echo $diff_class; ?>">
                                    <?php 
                                        if ($h['status'] == 'Open') echo '-';
                                        else echo ($diff > 0 ? '+' : '') . format_money($diff); 
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(!$history) echo "<tr><td colspan='6' class='text-center py-4 text-muted'>No shift history found.</td></tr>"; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>