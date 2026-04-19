<?php
require 'includes/db_connect.php';
include 'includes/header.php';

// Security Check: Kick out anyone who is not a Super Admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Super Admin') {
    die("<div class='alert alert-danger mt-5'>Access Denied. You do not have permission to view this page.</div>");
}

$success = '';

// Handle Form Submission to update settings
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_settings'])) {
    $company_name = trim($_POST['company_name']);
    $currency_symbol = $_POST['currency_symbol'];
    $currency_position = $_POST['currency_position'];
    $tax_rate = $_POST['tax_rate'];
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    $sql = "UPDATE settings SET company_name = ?, currency_symbol = ?, currency_position = ?, tax_rate = ?, phone = ?, address = ? WHERE id = 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$company_name, $currency_symbol, $currency_position, $tax_rate, $phone, $address]);

    $success = "System Settings updated successfully! Changes applied globally.";
    
    // Refresh the global settings variable for immediate display
    $global_settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch();
}
?>

<div class="d-flex justify-content-between mb-4">
    <h2 class="text-dark"><i class="fas fa-cogs text-secondary"></i> Global System Settings</h2>
</div>

<?php if($success): ?>
    <div class="alert alert-success shadow-sm"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card shadow border-0">
            <div class="card-header bg-dark text-white fs-5">
                Company & Localization Profile
            </div>
            <div class="card-body bg-light">
                <form method="POST">
                    <div class="row mb-3">
                        <div class="col-md-12 mb-3">
                            <label class="fw-bold">Company / Store Name</label>
                            <input type="text" name="company_name" class="form-control" value="<?php echo htmlspecialchars($global_settings['company_name']); ?>" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="fw-bold text-primary">System Currency</label>
                            <select name="currency_symbol" class="form-select border-primary" required>
                                <option value="Frw" <?php if($global_settings['currency_symbol'] == 'Frw') echo 'selected'; ?>>Rwandan Franc (Frw)</option>
                                <option value="KSh" <?php if($global_settings['currency_symbol'] == 'KSh') echo 'selected'; ?>>Kenyan Shilling (KSh)</option>
                                <option value="UGX" <?php if($global_settings['currency_symbol'] == 'UGX') echo 'selected'; ?>>Ugandan Shilling (UGX)</option>
                                <option value="$" <?php if($global_settings['currency_symbol'] == '$') echo 'selected'; ?>>US Dollar ($)</option>
                                <option value="€" <?php if($global_settings['currency_symbol'] == '€') echo 'selected'; ?>>Euro (€)</option>
                                <option value="£" <?php if($global_settings['currency_symbol'] == '£') echo 'selected'; ?>>British Pound (£)</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="fw-bold">Currency Position</label>
                            <select name="currency_position" class="form-select">
                                <option value="Left" <?php if($global_settings['currency_position'] == 'Left') echo 'selected'; ?>>Left (e.g., Frw 1,000)</option>
                                <option value="Right" <?php if($global_settings['currency_position'] == 'Right') echo 'selected'; ?>>Right (e.g., 1,000 Frw)</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="fw-bold">Default Global Tax Rate (%)</label>
                            <input type="number" step="0.01" name="tax_rate" class="form-control" value="<?php echo htmlspecialchars($global_settings['tax_rate']); ?>">
                            <small class="text-muted">This applies to items unless overridden.</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="fw-bold">Business Phone</label>
                            <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($global_settings['phone'] ?? ''); ?>">
                        </div>

                        <div class="col-md-12 mb-3">
                            <label class="fw-bold">Business Address (Printed on Receipts)</label>
                            <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($global_settings['address'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <hr>
                    <button type="submit" name="update_settings" class="btn btn-dark w-100 fs-5 shadow-sm"><i class="fas fa-save"></i> Save Global Settings</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Info Panel -->
    <div class="col-md-4">
        <div class="card shadow border-info">
            <div class="card-body text-center">
                <i class="fas fa-globe-africa fa-4x text-info mb-3"></i>
                <h4 class="fw-bold">Live Preview</h4>
                <p class="text-muted">How money will look across your web app:</p>
                <div class="p-3 bg-dark text-white rounded fs-3 fw-bold shadow-sm">
                    <?php 
                        // Using our new helper function from db_connect.php
                        echo format_money(50000.50); 
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>