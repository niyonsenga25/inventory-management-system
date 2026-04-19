<?php
// Start session and connect to DB
session_start();
require 'includes/db_connect.php';

// Ensure ID and Size exist
if (!isset($_GET['id']) || !isset($_GET['size'])) {
    die("Invalid Receipt Request.");
}

$sale_id = $_GET['id'];
$size = $_GET['size']; // Will be '80mm', '58mm', or 'A4'

// Fetch Company Settings
$stmt = $pdo->query("SELECT * FROM settings LIMIT 1");
$company = $stmt->fetch();

// Fetch Sale Header Data
$stmt_sale = $pdo->prepare("
    SELECT s.*, u.name as cashier_name, c.name as customer_name 
    FROM sales s 
    LEFT JOIN users u ON s.created_by = u.id 
    LEFT JOIN customers c ON s.customer_id = c.id 
    WHERE s.id = ?
");
$stmt_sale->execute([$sale_id]);
$sale = $stmt_sale->fetch();

if (!$sale) die("Receipt not found.");

// Fetch Sale Items
$stmt_items = $pdo->prepare("
    SELECT si.*, p.name as product_name 
    FROM sale_items si 
    JOIN products p ON si.product_id = p.id 
    WHERE si.sale_id = ?
");
$stmt_items->execute([$sale_id]);
$items = $stmt_items->fetchAll();

// Determine container CSS based on requested size
$container_css = "";
if ($size == '80mm') {
    $container_css = "width: 78mm; font-size: 13px; margin: 0 auto; padding: 2mm;";
} elseif ($size == '58mm') {
    $container_css = "width: 56mm; font-size: 11px; margin: 0 auto; padding: 1mm;";
} else {
    // A4 Size
    $container_css = "width: 210mm; font-size: 16px; margin: 0 auto; padding: 20mm; border: 1px solid #ccc; box-shadow: 0 0 10px rgba(0,0,0,0.1);";
}

// Calculate Math for Subtotal and Tax
$subtotal = 0;
$total_tax = 0;
foreach($items as $i) {
    $item_sub = $i['price'] * $i['quantity'];
    $subtotal += $item_sub;
    $total_tax += $i['tax_amount'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt #INV-<?php echo str_pad($sale['id'], 5, '0', STR_PAD_LEFT); ?></title>
    <!-- Use basic system fonts so it prints clean on thermal printers -->
    <style>
        body { font-family: 'Courier New', Courier, monospace; color: #000; background: #fff; margin: 0; padding: 10px; }
        .receipt-container { <?php echo $container_css; ?> }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .fw-bold { font-weight: bold; }
        .border-bottom { border-bottom: 1px dashed #000; padding-bottom: 5px; margin-bottom: 5px; }
        .border-top { border-top: 1px dashed #000; padding-top: 5px; margin-top: 5px; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 2px 0; }
        th.right, td.right { text-align: right; }
        
        /* A4 Specific Enhancements */
        <?php if($size == 'A4'): ?>
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        .receipt-container { background: #fff; }
        .border-bottom { border-bottom: 2px solid #333; }
        .border-top { border-top: 2px solid #333; }
        th, td { padding: 8px 0; border-bottom: 1px solid #eee; }
        <?php endif; ?>

        /* Hide elements when actually printing */
        @media print {
            body { background: #fff; padding: 0; }
            .receipt-container { box-shadow: none; border: none; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<!-- The Action Bar (Will disappear when printing) -->
<div class="text-center no-print" style="margin-bottom: 20px;">
    <button onclick="window.print();" style="padding: 10px 20px; font-size: 16px; cursor: pointer; background: #28a745; color: white; border: none; font-weight: bold;">🖨️ PRINT RECEIPT</button>
    <button onclick="window.close();" style="padding: 10px 20px; font-size: 16px; cursor: pointer; background: #dc3545; color: white; border: none; font-weight: bold; margin-left: 10px;">❌ CLOSE WINDOW</button>
</div>

<div class="receipt-container">
    <!-- Receipt Header -->
    <div class="text-center border-bottom">
        <h2 style="margin: 5px 0;"><?php echo htmlspecialchars($company['company_name']); ?></h2>
        <?php if(!empty($company['address'])): ?>
            <p style="margin: 2px 0;"><?php echo nl2br(htmlspecialchars($company['address'])); ?></p>
        <?php endif; ?>
        <?php if(!empty($company['phone'])): ?>
            <p style="margin: 2px 0;">Tel: <?php echo htmlspecialchars($company['phone']); ?></p>
        <?php endif; ?>
    </div>

    <!-- Receipt Details -->
    <div class="border-bottom" style="margin-top: 10px;">
        <p style="margin: 2px 0;"><strong>Receipt #:</strong> INV-<?php echo str_pad($sale['id'], 5, '0', STR_PAD_LEFT); ?></p>
        <p style="margin: 2px 0;"><strong>Date:</strong> <?php echo date('d M Y, h:i A', strtotime($sale['created_at'])); ?></p>
        <p style="margin: 2px 0;"><strong>Cashier:</strong> <?php echo htmlspecialchars($sale['cashier_name']); ?></p>
        <?php if(!empty($sale['customer_name'])): ?>
            <p style="margin: 2px 0;"><strong>Customer:</strong> <?php echo htmlspecialchars($sale['customer_name']); ?></p>
        <?php endif; ?>
    </div>

    <!-- Items Table -->
    <table class="border-bottom">
        <thead>
            <tr>
                <th width="50%">Item</th>
                <th width="20%">Qty</th>
                <th width="30%" class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($items as $i): ?>
                <?php 
                    $item_tax = $i['tax_amount'];
                    $item_total = ($i['price'] * $i['quantity']) + $item_tax;
                ?>
                <tr>
                    <td>
                        <?php echo htmlspecialchars($i['product_name']); ?><br>
                        <small>@ <?php echo number_format($i['price'], 2); ?></small>
                    </td>
                    <td>x<?php echo $i['quantity']; ?></td>
                    <td class="right"><?php echo number_format($item_total, 2); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Totals -->
    <table style="margin-top: 5px;">
        <tr>
            <td width="70%" class="right">Subtotal:</td>
            <td width="30%" class="right"><?php echo format_money($subtotal); ?></td>
        </tr>
        <tr>
            <td class="right">Tax Collected:</td>
            <td class="right"><?php echo format_money($total_tax); ?></td>
        </tr>
        <tr class="fw-bold" style="font-size: 1.2em;">
            <td class="right border-top">GRAND TOTAL:</td>
            <td class="right border-top"><?php echo format_money($sale['total_amount']); ?></td>
        </tr>
    </table>

       <!-- Payment Info -->
    <div class="text-center border-top" style="margin-top: 15px; padding-top: 10px;">
        <table style="width: 100%; margin-bottom: 10px;">
            <?php if($sale['paid_cash'] > 0): ?>
                <tr><td class="right">Cash Paid:</td><td class="right fw-bold"><?php echo format_money($sale['paid_cash']); ?></td></tr>
            <?php endif; ?>
            <?php if($sale['paid_momo'] > 0): ?>
                <tr><td class="right">MoMo Paid:</td><td class="right fw-bold"><?php echo format_money($sale['paid_momo']); ?></td></tr>
            <?php endif; ?>
            <?php if($sale['paid_card'] > 0): ?>
                <tr><td class="right">Card Paid:</td><td class="right fw-bold"><?php echo format_money($sale['paid_card']); ?></td></tr>
            <?php endif; ?>
            <?php if($sale['due_amount'] > 0): ?>
                <tr><td class="right text-danger">Remaining Debt:</td><td class="right fw-bold text-danger"><?php echo format_money($sale['due_amount']); ?></td></tr>
            <?php endif; ?>
        </table>
        
        <p style="margin: 15px 0 5px 0; font-weight: bold; font-size: 1.1em;">Thank you for your business!</p>
        <p style="margin: 2px 0; font-size: 0.8em; color: #555;">Powered by Pro Inventory System</p>
    </div>

<!-- Automatically trigger the print dialog when the page loads -->
<script>
    window.onload = function() {
        window.print();
    };
</script>

</body>
</html>