<?php
require 'includes/db_connect.php';
include 'includes/header.php';

// Fetch all sales by joining customers and users tables
$sql = "SELECT s.id, s.total_amount, s.payment_method, s.created_at, c.name as customer_name, u.name as cashier_name
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        JOIN users u ON s.created_by = u.id
        ORDER BY s.id DESC";
$sales = $pdo->query($sql)->fetchAll();
?>

<div class="d-flex justify-content-between mb-3">
    <h3>Sales History</h3>
    <a href="pos.php" class="btn btn-primary"><i class="fas fa-cash-register"></i> New Sale</a>
</div>

<div class="card shadow">
    <div class="card-body">
        <table class="table table-bordered table-striped table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Receipt #</th>
                    <th>Date & Time</th>
                    <th>Customer</th>
                    <th>Cashier</th>
                    <th>Payment Method</th>
                    <th>Total Amount</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($sales as $sale): ?>
                <tr>
                    <td><strong>#INV-<?php echo str_pad($sale['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                    <td><?php echo date('d M Y, h:i A', strtotime($sale['created_at'])); ?></td>
                    <td><?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in'); ?></td>
                    <td><?php echo htmlspecialchars($sale['cashier_name']); ?></td>
                    <td>
                        <?php 
                            if($sale['payment_method'] == 'Cash') echo '<span class="badge bg-success"><i class="fas fa-money-bill"></i> Cash</span>';
                            else if($sale['payment_method'] == 'Card') echo '<span class="badge bg-primary"><i class="fas fa-credit-card"></i> Card</span>';
                            else echo '<span class="badge bg-warning text-dark"><i class="fas fa-mobile-alt"></i> '.$sale['payment_method'].'</span>';
                        ?>
                    </td>
                    <td class="text-success fw-bold fs-5">$<?php echo number_format($sale['total_amount'], 2); ?></td>
                    <td>
                        <button class="btn btn-sm btn-outline-dark" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(!$sales) echo "<tr><td colspan='7' class='text-center py-4'>No sales recorded yet. Go to POS to make a sale!</td></tr>"; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>