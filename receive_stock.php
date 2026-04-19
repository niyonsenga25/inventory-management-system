<?php
session_start(); // START SESSION HERE FIRST!
require 'includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['receive_stock'])) {
    $supplier_id = $_POST['supplier_id'];
    $purchase_date = $_POST['purchase_date'];
    $product_id = $_POST['product_id'];
    $qty = $_POST['quantity'];
    $unit_cost = $_POST['unit_cost'];
    $total_amount = $qty * $unit_cost;
    
    // Now $_SESSION is available!
    $user_id = $_SESSION['user_id']; 

    try {
        // 1. START TRANSACTION
        $pdo->beginTransaction();

        // 2. Create the Purchase Invoice Record
        $stmt1 = $pdo->prepare("INSERT INTO purchases (supplier_id, total_amount, purchase_date, created_by) VALUES (?, ?, ?, ?)");
        $stmt1->execute([$supplier_id, $total_amount, $purchase_date, $user_id]);
        $purchase_id = $pdo->lastInsertId(); // Get the ID of the invoice we just created

        // 3. Add the Item to the Purchase Items table
        $stmt2 = $pdo->prepare("INSERT INTO purchase_items (purchase_id, product_id, quantity, unit_cost) VALUES (?, ?, ?, ?)");
        $stmt2->execute([$purchase_id, $product_id, $qty, $unit_cost]);

        // 4. UPDATE THE ACTUAL STOCK LEVEL IN PRODUCTS TABLE
        $stmt3 = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ?, purchase_price = ? WHERE id = ?");
        $stmt3->execute([$qty, $unit_cost, $product_id]);

        // 5. Create the Audit Trail (Stock Movement)
        $stmt4 = $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, reason, created_by) VALUES (?, 'IN', ?, 'Supplier Purchase', ?)");
        $stmt4->execute([$product_id, $qty, $user_id]);

        // 6. COMMIT ALL CHANGES
        $pdo->commit();

        header("Location: products.php?success=Stock Successfully Received!");
        exit();

    } catch (Exception $e) {
        // IF ANYTHING FAILS, ROLLBACK EVERYTHING
        $pdo->rollBack();
        die("Transaction failed: " . $e->getMessage());
    }
}

include 'includes/header.php';

// Fetch Dropdowns
$suppliers = $pdo->query("SELECT * FROM suppliers ORDER BY name ASC")->fetchAll();
$products = $pdo->query("SELECT * FROM products ORDER BY name ASC")->fetchAll();
?>

<div class="d-flex justify-content-between mb-3">
    <h3>Receive Stock (Purchase)</h3>
    <a href="purchases.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> View Purchases</a>
</div>

<div class="card shadow">
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label>Supplier <span class="text-danger">*</span></label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">Select Supplier</option>
                        <?php foreach($suppliers as $sup): ?>
                            <option value="<?php echo $sup['id']; ?>"><?php echo htmlspecialchars($sup['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label>Purchase Date <span class="text-danger">*</span></label>
                    <input type="date" name="purchase_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            <hr>
            <h5>Product Details</h5>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label>Select Product <span class="text-danger">*</span></label>
                    <select name="product_id" class="form-select" required>
                        <option value="">Select Product</option>
                        <?php foreach($products as $prod): ?>
                            <option value="<?php echo $prod['id']; ?>"><?php echo htmlspecialchars($prod['name']); ?> (In Stock: <?php echo $prod['stock_quantity']; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label>Quantity Received <span class="text-danger">*</span></label>
                    <input type="number" name="quantity" class="form-control" min="1" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label>Unit Cost (Purchase Price) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" name="unit_cost" class="form-control" required placeholder="Cost per item">
                </div>
            </div>
            
            <button type="submit" name="receive_stock" class="btn btn-success mt-3"><i class="fas fa-check"></i> Process Stock Receipt</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>