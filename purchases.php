<?php
require 'includes/db_connect.php';
include 'includes/header.php';

// Fetch all purchase records by joining tables
$sql = "SELECT p.id, p.total_amount, p.purchase_date, s.name as supplier_name, u.name as buyer_name
        FROM purchases p
        JOIN suppliers s ON p.supplier_id = s.id
        JOIN users u ON p.created_by = u.id
        ORDER BY p.id DESC";
$purchases = $pdo->query($sql)->fetchAll();
?>

<div class="d-flex justify-content-between mb-3">
    <h3>Purchase History</h3>
    <a href="receive_stock.php" class="btn btn-success"><i class="fas fa-plus"></i> Receive New Stock</a>
</div>

<div class="card shadow">
    <div class="card-body">
        <table class="table table-bordered table-hover">
            <thead class="table-dark">
                <tr>
                    <th>Invoice ID</th>
                    <th>Date</th>
                    <th>Supplier</th>
                    <th>Received By</th>
                    <th>Total Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($purchases as $pur): ?>
                <tr>
                    <td>#PUR-<?php echo str_pad($pur['id'], 4, '0', STR_PAD_LEFT); ?></td>
                    <td><?php echo date('d M Y', strtotime($pur['purchase_date'])); ?></td>
                    <td><strong><?php echo htmlspecialchars($pur['supplier_name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($pur['buyer_name']); ?></td>
                    <td class="text-success fw-bold">$<?php echo number_format($pur['total_amount'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if(!$purchases) echo "<tr><td colspan='5' class='text-center'>No purchases recorded yet.</td></tr>"; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>