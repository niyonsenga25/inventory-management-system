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

// Security: Check POS permissions
if (!has_permission('pos_access')) {
    die("<div class='alert alert-danger m-4'><i class='fas fa-lock'></i> Access Denied. You do not have POS permissions.</div>");
}

// Security: Check if register is open
$stmt_check_reg = $pdo->prepare("SELECT id FROM cash_registers WHERE user_id = ? AND status = 'Open'");
$stmt_check_reg->execute([$_SESSION['user_id']]);
if (!$stmt_check_reg->fetch()) {
    header("Location: register.php?error=You must open your cash register before making sales.");
    exit();
}

// 1. PROCESS SALE (POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_sale'])) {
    
    $customer_id = !empty($_POST['customer_id']) ? $_POST['customer_id'] : null;
    $new_customer_name = trim($_POST['new_customer_name']);
    $new_customer_phone = trim($_POST['new_customer_phone']);
    $user_id = $_SESSION['user_id'];
    
    // Fetch Split Payment Data
    $in_cash = floatval($_POST['paid_cash']);
    $in_momo = floatval($_POST['paid_momo']);
    $in_card = floatval($_POST['paid_card']);
    $total_given_by_customer = $in_cash + $in_momo + $in_card;
    
    $product_ids = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];

    if (empty($product_ids)) {
        $_SESSION['error_msg'] = "Cannot process an empty cart!";
    } else {
        try {
            $pdo->beginTransaction();
            
            // CREATE NEW CUSTOMER ON THE FLY
            if (!empty($new_customer_name)) {
                $stmt_new_cust = $pdo->prepare("INSERT INTO customers (name, phone) VALUES (?, ?)");
                $stmt_new_cust->execute([$new_customer_name, $new_customer_phone]);
                $customer_id = $pdo->lastInsertId();
            }

            $grand_total = 0; $total_tax = 0;
            
            // Create Sale Header
            $stmt_sale = $pdo->prepare("INSERT INTO sales (customer_id, total_amount, paid_amount, due_amount, payment_method, paid_cash, paid_momo, paid_card, created_by) VALUES (?, 0, 0, 0, 'Pending', 0, 0, 0, ?)");
            $stmt_sale->execute([$customer_id, $user_id]);
            $sale_id = $pdo->lastInsertId();

            $stmt_item = $pdo->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, price, unit_cost, tax_amount) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_stock = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
            $stmt_audit = $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, reason, created_by) VALUES (?, 'OUT', ?, 'POS Sale', ?)");

            for ($i = 0; $i < count($product_ids); $i++) {
                $p_id = $product_ids[$i];
                $qty = (int)$quantities[$i];

                $prod_stmt = $pdo->prepare("SELECT name, stock_quantity, purchase_price, sales_price, tax_rate FROM products WHERE id = ?");
                $prod_stmt->execute([$p_id]);
                $p_data = $prod_stmt->fetch();

                if ($p_data['stock_quantity'] < $qty) throw new Exception("Not enough stock for " . $p_data['name']);

                $price = floatval($p_data['sales_price']);
                $cost = floatval($p_data['purchase_price']);
                $tax_rate = floatval($p_data['tax_rate']);
                
                $item_subtotal = $price * $qty;
                $item_tax = ($item_subtotal * $tax_rate) / 100;
                $item_total = $item_subtotal + $item_tax;

                $grand_total += $item_total;
                $total_tax += $item_tax;

                $stmt_item->execute([$sale_id, $p_id, $qty, $price, $cost, $item_tax]);
                $stmt_stock->execute([$qty, $p_id]);
                $stmt_audit->execute([$p_id, $qty, $user_id]);
            }

            // ACCOUNTING MATH FOR SPLIT PAYMENTS
            $due_amount = 0;
            $actual_paid = $total_given_by_customer;
            
            // Change Calculation (Assumed given back in cash)
            if ($total_given_by_customer > $grand_total) {
                $change = $total_given_by_customer - $grand_total;
                $in_cash = $in_cash - $change; 
                $actual_paid = $grand_total; 
            } 
            // Debt Calculation
            else if ($total_given_by_customer < $grand_total) {
                $due_amount = $grand_total - $total_given_by_customer;
                if (empty($customer_id)) {
                    throw new Exception("Walk-in customers cannot take debt. Please select a registered Client.");
                }
                $stmt_debt = $pdo->prepare("UPDATE customers SET credit_balance = credit_balance + ? WHERE id = ?");
                $stmt_debt->execute([$due_amount, $customer_id]);
            }

            $method_string = 'Split Payment';
            if ($in_cash > 0 && $in_momo == 0 && $in_card == 0) $method_string = 'Cash';
            if ($in_momo > 0 && $in_cash == 0 && $in_card == 0) $method_string = 'Mobile Money';
            if ($in_card > 0 && $in_cash == 0 && $in_momo == 0) $method_string = 'Card';

            $stmt_update = $pdo->prepare("UPDATE sales SET total_amount = ?, paid_amount = ?, due_amount = ?, payment_method = ?, paid_cash = ?, paid_momo = ?, paid_card = ? WHERE id = ?");
            $stmt_update->execute([$grand_total, $actual_paid, $due_amount, $method_string, $in_cash, $in_momo, $in_card, $sale_id]);

            $pdo->commit();
            $_SESSION['success_msg'] = "Sale Completed! Invoice #INV-" . str_pad($sale_id, 5, '0', STR_PAD_LEFT);
            $_SESSION['last_sale_id'] = $sale_id;

        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error_msg'] = "Transaction Failed: " . $e->getMessage();
        }
    }
    
    header("Location: pos.php");
    exit();
}

// 2. RENDER PAGE (GET)
include 'includes/header.php';

$success = ''; $error = ''; $last_sale_id = null;
if (isset($_SESSION['success_msg'])) { $success = $_SESSION['success_msg']; unset($_SESSION['success_msg']); }
if (isset($_SESSION['error_msg'])) { $error = $_SESSION['error_msg']; unset($_SESSION['error_msg']); }
if (isset($_SESSION['last_sale_id'])) { $last_sale_id = $_SESSION['last_sale_id']; unset($_SESSION['last_sale_id']); }

$customers = $pdo->query("SELECT * FROM customers ORDER BY name ASC")->fetchAll();
$products = $pdo->query("SELECT id, name, barcode, sales_price, tax_rate, stock_quantity FROM products WHERE is_active = 1 AND stock_quantity > 0 ORDER BY name ASC")->fetchAll();
$currency = $global_settings['currency_symbol'];
?>

<!-- INCLUDE SELECT2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container .select2-selection--single { height: 45px; border: 1px solid #ced4da; border-radius: 0.375rem; display: flex; align-items: center; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 43px; }
    .select2-selection__rendered { font-weight: 600; color: #495057 !important; }
</style>

<div class="d-flex justify-content-between mb-3">
    <h2 class="text-dark"><i class="fas fa-desktop text-primary"></i> POS Terminal</h2>
    <a href="sales.php" class="btn btn-outline-dark shadow-sm fw-bold"><i class="fas fa-history"></i> Sales History</a>
</div>

<!-- PRINT RECEIPT BANNER -->
<?php if($last_sale_id): ?>
<div class="alert alert-success shadow border-success d-flex justify-content-between align-items-center p-3 mb-4 rounded-3">
    <div>
        <h5 class="mb-1 fw-bold text-dark"><i class="fas fa-check-circle text-success me-2"></i> <?php echo $success; ?></h5>
        <small class="text-muted">Would you like to print a receipt?</small>
    </div>
    <div>
        <button class="btn btn-dark shadow-sm me-2 fw-bold" onclick="window.open('print_receipt.php?id=<?php echo $last_sale_id; ?>&size=80mm', '_blank', 'width=400,height=600');"><i class="fas fa-print"></i> Print 80mm</button>
        <button class="btn btn-outline-dark shadow-sm fw-bold" onclick="window.open('print_receipt.php?id=<?php echo $last_sale_id; ?>&size=A4', '_blank', 'width=800,height=600');"><i class="fas fa-file-pdf"></i> Print A4</button>
    </div>
</div>
<?php endif; ?>

<?php if($error): ?>
    <div class="alert alert-danger shadow fs-5"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- DEDICATED HARDWARE BARCODE SCANNER INPUT (SAFELY OUTSIDE THE FORM) -->
<div class="row mb-3">
    <div class="col-12">
        <div class="card shadow-sm border-0 bg-primary bg-opacity-10" style="border-radius: 12px; border: 1px solid rgba(67, 97, 238, 0.2) !important;">
            <div class="card-body p-3 d-flex align-items-center">
                <i class="fas fa-barcode fa-2x text-primary me-3"></i>
                <div class="w-100">
                    <label class="fw-bold text-primary mb-1" style="font-size: 0.85rem; text-transform: uppercase;">Hardware Scanner Input</label>
                    <input type="text" id="hardwareScannerInput" class="form-control form-control-lg border-primary shadow-sm fw-bold text-dark" placeholder="Scan barcode here or type and press Enter..." autofocus autocomplete="off">
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- LEFT SIDE: Product Selection -->
    <div class="col-md-5 mb-4">
        <div class="card shadow-sm border-0 bg-white h-100" style="border-radius: 12px;">
            <div class="card-header bg-dark text-white fs-6 fw-bold" style="border-radius: 12px 12px 0 0;"><i class="fas fa-search me-2"></i> Search Products</div>
            <div class="card-body bg-light p-4">
                <div class="mb-4">
                    <label class="fw-bold text-muted mb-2" style="font-size: 0.85rem;">Type Product Name to Search</label>
                    <select id="productSelector" class="form-select select2-search" style="width: 100%;">
                        <option value=""></option>
                        <?php foreach($products as $p): ?>
                            <option value="<?php echo $p['id']; ?>">
                                <?php echo htmlspecialchars($p['name']); ?> [Stock: <?php echo $p['stock_quantity']; ?>] - <?php echo format_money($p['sales_price']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="button" id="btnAddItem" class="btn btn-primary btn-lg w-100 shadow-sm fw-bold py-3"><i class="fas fa-cart-plus me-2"></i> Add to Cart</button>
            </div>
        </div>
    </div>

    <!-- RIGHT SIDE: The Cart & Checkout -->
    <div class="col-md-7 mb-4">
        <!-- MAIN POS FORM -->
        <form method="POST" action="pos.php" id="posForm">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
                <div class="card-header bg-primary text-white fs-5 fw-bold d-flex justify-content-between align-items-center" style="border-radius: 12px 12px 0 0;">
                    <span><i class="fas fa-shopping-basket me-2"></i> Current Order</span>
                    <span id="cartCount" class="badge bg-white text-primary rounded-pill px-3 shadow-sm">0 Items</span>
                </div>
                
                <div class="card-body p-0">
                    <div class="table-responsive" style="min-height: 200px; max-height: 250px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0 border-0" id="cartTable">
                            <thead class="table-light sticky-top text-muted" style="font-size: 0.8rem; text-transform: uppercase;">
                                <tr>
                                    <th class="ps-3 border-0">Item</th>
                                    <th width="15%" class="border-0 text-center">Qty</th>
                                    <th class="border-0">Price</th>
                                    <th class="border-0 text-end">Total</th>
                                    <th class="border-0 text-center pe-3">Remove</th>
                                </tr>
                            </thead>
                            <tbody id="cartBody">
                                <tr id="emptyCartMsg"><td colspan="5" class="text-center py-5 text-muted"><i class="fas fa-box-open fa-2x opacity-50 mb-2"></i><br>Cart is empty</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="card-footer bg-white border-top p-4" style="border-radius: 0 0 12px 12px;">
                    
                    <!-- CUSTOMER SELECTION -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <label class="fw-bold text-dark mb-2" style="font-size: 0.9rem;"><i class="fas fa-user-circle text-muted me-2"></i> Select Registered Client</label>
                            <div class="input-group shadow-sm">
                                <select name="customer_id" id="customerDropdown" class="form-select select2-search" style="width: 80%;">
                                    <option value="">Walk-in Customer (No Credit Allowed)</option>
                                    <?php foreach($customers as $c): ?>
                                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?> <?php if($c['phone']) echo '- '.$c['phone']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" class="btn btn-dark fw-bold px-3" id="btnToggleNewCust" onclick="toggleNewCustomer()" style="width: 20%;"><i class="fas fa-plus"></i> New</button>
                            </div>
                        </div>
                        <div id="newCustomerDiv" class="col-md-12 mt-3 p-3 bg-light rounded border border-primary" style="display:none;">
                            <h6 class="text-primary fw-bold mb-3"><i class="fas fa-user-plus"></i> Quick Register Client</h6>
                            <div class="row g-2">
                                <div class="col-6"><input type="text" name="new_customer_name" id="newCustName" class="form-control border-secondary" placeholder="Full Name or Company"></div>
                                <div class="col-6"><input type="text" name="new_customer_phone" class="form-control border-secondary" placeholder="Phone Number"></div>
                            </div>
                        </div>
                    </div>

                    <!-- TOTALS & SPLIT PAYMENT INPUTS -->
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-5">
                            <div class="bg-dark text-white p-4 rounded-4 text-center h-100 d-flex flex-column justify-content-center shadow-lg position-relative overflow-hidden">
                                <span class="text-white-50 fs-6 fw-bold text-uppercase tracking-wider mb-1">Amount Due</span>
                                <h2 class="fs-1 fw-bolder text-white mb-0" id="displayGrandTotal">0.00</h2>
                                <input type="hidden" id="rawGrandTotal" value="0">
                            </div>
                        </div>
                        
                        <div class="col-md-7">
                            <label class="fw-bold text-muted mb-2" style="font-size: 0.85rem; text-transform: uppercase;">Payment Details</label>
                            
                            <div class="input-group mb-2 shadow-sm">
                                <span class="input-group-text bg-success text-white fw-bold border-success" style="width: 90px;"><i class="fas fa-money-bill-wave me-1"></i> Cash</span>
                                <input type="number" step="0.01" name="paid_cash" id="paidCash" class="form-control border-success fs-5 fw-bold text-success" value="0" min="0">
                            </div>
                            
                            <div class="input-group mb-2 shadow-sm">
                                <span class="input-group-text bg-warning text-dark fw-bold border-warning" style="width: 90px;"><i class="fas fa-mobile-alt me-1"></i> MoMo</span>
                                <input type="number" step="0.01" name="paid_momo" id="paidMomo" class="form-control border-warning fs-5 fw-bold text-dark" value="0" min="0">
                            </div>
                            
                            <div class="input-group shadow-sm">
                                <span class="input-group-text bg-primary text-white fw-bold border-primary" style="width: 90px;"><i class="fas fa-credit-card me-1"></i> Card</span>
                                <input type="number" step="0.01" name="paid_card" id="paidCard" class="form-control border-primary fs-5 fw-bold text-primary" value="0" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <div id="paymentAlert" class="alert alert-secondary text-center fw-bold fs-6 py-2 mb-4 shadow-sm border-0 text-muted">
                        Enter payment amounts to calculate change or debt.
                    </div>

                    <button type="submit" name="process_sale" id="btnCheckout" class="btn btn-success btn-lg w-100 shadow-lg fw-bold py-3" style="font-size: 1.25rem;" disabled>
                        <i class="fas fa-lock me-2"></i> COMPLETE SECURE SALE
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- INCLUDE JQUERY & SELECT2 JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    // Initialize Select2
    $(document).ready(function() {
        $('.select2-search').select2({
            placeholder: "Search and select...",
            allowClear: true
        });

        // Auto-Add Workflow for Dropdown Search
        $('#productSelector').on('select2:select', function (e) {
            document.getElementById('btnAddItem').click();
            setTimeout(function() {
                $('#productSelector').val(null).trigger('change');
                $('#productSelector').select2('open');
            }, 100);
        });
    });

    const products = <?php echo json_encode($products); ?>;
    const currency = "<?php echo $currency; ?>";
    let cart = [];
    
    // UI Elements
    const selector = document.getElementById('productSelector');
    const btnAdd = document.getElementById('btnAddItem');
    const cartBody = document.getElementById('cartBody');
    const emptyMsg = document.getElementById('emptyCartMsg');
    const cartCount = document.getElementById('cartCount');
    const btnCheckout = document.getElementById('btnCheckout');
    
    // Payment Elements
    const rawTotalBox = document.getElementById('rawGrandTotal');
    const paidCash = document.getElementById('paidCash');
    const paidMomo = document.getElementById('paidMomo');
    const paidCard = document.getElementById('paidCard');
    const alertBox = document.getElementById('paymentAlert');

    // Trigger math on typing
    paidCash.addEventListener('input', calculatePayment);
    paidMomo.addEventListener('input', calculatePayment);
    paidCard.addEventListener('input', calculatePayment);

    // ==========================================
    // BULLETPROOF HARDWARE BARCODE SCANNER LOGIC
    // ==========================================
    const scannerInput = document.getElementById('hardwareScannerInput');
    
    scannerInput.addEventListener('keydown', function(e) {
        // Detect 'Enter' key press
        if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault(); // STOP THE PAGE FROM RELOADING
            
            let scannedCode = this.value.trim();
            if(scannedCode === "") { this.focus(); return; }

            // Find product
            const product = products.find(p => p.barcode == scannedCode);
            
            if (product) {
                const existingItem = cart.find(item => item.id == product.id);
                if (existingItem) {
                    if (existingItem.qty < product.stock_quantity) existingItem.qty++;
                    else alert("Stock limit reached for " + product.name);
                } else {
                    cart.push({ id: product.id, name: product.name, price: parseFloat(product.sales_price), tax_rate: parseFloat(product.tax_rate), stock: parseInt(product.stock_quantity), qty: 1 });
                }
                
                updateCartUI(); // Update UI
            } else {
                alert("Barcode '" + scannedCode + "' not found in the system!");
            }
            
            // Clear box and keep focus for next scan
            this.value = '';
            this.focus();
        }
    });

    // ==========================================
    // CART & MATH LOGIC
    // ==========================================
    function toggleNewCustomer() {
        const div = document.getElementById('newCustomerDiv');
        const nameInput = document.getElementById('newCustName');
        const btn = document.getElementById('btnToggleNewCust');
        
        if(div.style.display === 'none') {
            div.style.display = 'block'; 
            $('#customerDropdown').prop('disabled', true);
            nameInput.required = true;
            btn.innerHTML = '<i class="fas fa-times"></i>';
            btn.classList.replace('btn-dark', 'btn-danger');
        } else {
            div.style.display = 'none'; 
            $('#customerDropdown').prop('disabled', false);
            nameInput.required = false; nameInput.value = ''; 
            btn.innerHTML = '<i class="fas fa-plus"></i> New';
            btn.classList.replace('btn-danger', 'btn-dark');
        }
    }
    
    btnAdd.addEventListener('click', function() {
        const productId = selector.value;
        if (!productId) return;
        const product = products.find(p => p.id == productId);
        const existingItem = cart.find(item => item.id == productId);
        
        if (existingItem) {
            if (existingItem.qty < product.stock_quantity) existingItem.qty++;
            else alert("Stock limit reached.");
        } else {
            cart.push({ id: product.id, name: product.name, price: parseFloat(product.sales_price), tax_rate: parseFloat(product.tax_rate), stock: parseInt(product.stock_quantity), qty: 1 });
        }
        updateCartUI();
        $('#productSelector').val(null).trigger('change'); 
    });

    function updateCartUI() {
        cartBody.innerHTML = '';
        let subtotal = 0; let totalTax = 0;

        if (cart.length === 0) {
            cartBody.appendChild(emptyMsg);
            btnCheckout.disabled = true;
            cartCount.innerText = "0 Items";
            document.getElementById('displayGrandTotal').innerText = "0.00";
            rawTotalBox.value = 0;
            paidCash.value = 0; paidMomo.value = 0; paidCard.value = 0;
            calculatePayment();
            return;
        }

        btnCheckout.disabled = false;
        cartCount.innerText = cart.length + " Items";

        cart.forEach((item, index) => {
            const itemSubtotal = item.price * item.qty;
            const itemTax = (itemSubtotal * item.tax_rate) / 100;
            const itemTotal = itemSubtotal + itemTax;
            subtotal += itemSubtotal; totalTax += itemTax;

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="ps-3"><strong class="text-dark">${item.name}</strong><input type="hidden" name="product_id[]" value="${item.id}"></td>
                <td><input type="number" name="quantity[]" class="form-control form-control-sm text-center border-secondary fw-bold" value="${item.qty}" min="1" max="${item.stock}" onchange="changeQty(${index}, this.value)"></td>
                <td class="text-muted">${item.price.toFixed(2)}</td>
                <td class="fw-bolder text-end">${itemTotal.toFixed(2)}</td>
                <td class="text-center pe-3"><button type="button" class="btn btn-sm btn-outline-danger shadow-sm rounded-circle" onclick="removeItem(${index})"><i class="fas fa-times"></i></button></td>
            `;
            cartBody.appendChild(tr);
        });

        const grandTotal = subtotal + totalTax;
        document.getElementById('displayGrandTotal').innerText = grandTotal.toFixed(2);
        rawTotalBox.value = grandTotal.toFixed(2);
        
        paidCash.value = grandTotal.toFixed(2);
        paidMomo.value = 0; paidCard.value = 0;
        
        calculatePayment();
    }

    function calculatePayment() {
        const total = parseFloat(rawTotalBox.value) || 0;
        const c = parseFloat(paidCash.value) || 0;
        const m = parseFloat(paidMomo.value) || 0;
        const cd = parseFloat(paidCard.value) || 0;
        const sumPaid = c + m + cd;
        
        if (total === 0) {
            alertBox.className = 'alert alert-secondary text-center fw-bold fs-6 py-2 mb-4 shadow-sm border-0 text-muted';
            alertBox.innerHTML = 'Enter payment amounts to calculate change or debt.';
            return;
        }
        
        if (sumPaid === total) {
            alertBox.className = 'alert alert-success bg-success bg-opacity-10 text-success text-center fw-bold fs-5 py-2 mb-4 shadow-sm border border-success border-opacity-25';
            alertBox.innerHTML = '<i class="fas fa-check-circle me-1"></i> Exact Amount (No Change)';
        } 
        else if (sumPaid > total) {
            const change = sumPaid - total;
            alertBox.className = 'alert alert-primary bg-primary bg-opacity-10 text-primary text-center fw-bold fs-5 py-2 mb-4 shadow-sm border border-primary border-opacity-25';
            alertBox.innerHTML = `<i class="fas fa-hand-holding-usd me-1"></i> Give Cash Change: ${change.toFixed(2)} ${currency}`;
        } 
        else if (sumPaid < total) {
            const debt = total - sumPaid;
            alertBox.className = 'alert alert-danger bg-danger bg-opacity-10 text-danger text-center fw-bold fs-5 py-2 mb-4 shadow-sm border border-danger border-opacity-25';
            alertBox.innerHTML = `<i class="fas fa-exclamation-triangle me-1"></i> Debt Created: ${debt.toFixed(2)} ${currency}<br><small class="text-dark" style="font-size: 0.8rem;">Select a registered client to allow debt!</small>`;
        }
    }

    function changeQty(index, newQty) {
        newQty = parseInt(newQty);
        if (newQty > cart[index].stock) { alert("Exceeds stock!"); cart[index].qty = cart[index].stock; } 
        else if (newQty < 1) { cart[index].qty = 1; } 
        else { cart[index].qty = newQty; }
        updateCartUI();
    }

    function removeItem(index) {
        cart.splice(index, 1);
        updateCartUI();
    }
</script>

<?php include 'includes/footer.php'; ?>