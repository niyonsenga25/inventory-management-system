<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) { die("Access Denied."); }
if (!isset($_GET['id'])) { die("Product ID missing."); }

$product_id = $_GET['id'];

// Fetch the product
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) { die("Product not found."); }

// Fetch currency from global settings
$stmt_set = $pdo->query("SELECT currency_symbol FROM settings LIMIT 1");
$settings = $stmt_set->fetch();
$currency = $settings['currency_symbol'] ?? 'Frw';

// If product has no barcode, generate a fallback one using its ID
$barcode_value = !empty($product['barcode']) ? $product['barcode'] : 'SKU' . str_pad($product['id'], 5, '0', STR_PAD_LEFT);
$product_name = htmlspecialchars($product['name']);
$product_price = number_format($product['sales_price'], 2) . ' ' . $currency;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print Barcode - <?php echo $product_name; ?></title>
    <!-- Bootstrap for the Control Panel -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- JsBarcode Library -->
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js"></script>

    <style>
        body { background: #f4f6f9; color: #000; }
        
        /* The Control Panel (Hidden when printing) */
        .control-panel { background: #fff; padding: 20px; border-bottom: 2px solid #ddd; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 20px; }
        
        /* BASE LABEL STYLES */
        .label-box {
            background: #fff;
            border: 1px dashed #ccc; /* Dashed line helps see boundaries before printing */
            text-align: center;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            box-sizing: border-box;
            padding: 5px;
        }
        .label-name { font-weight: bold; font-size: 12px; margin-bottom: 2px; text-transform: uppercase; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; width: 95%; }
        .label-price { font-weight: bold; font-size: 14px; margin-top: 2px; color: #000; }
        .label-barcode svg { height: 40px !important; width: auto; max-width: 100%; margin: 0; } /* Forces barcode to fit */

        /* LAYOUT: A4 SHEET (e.g. Avery 3x10 grid) */
        .layout-a4 {
            width: 210mm;
            min-height: 297mm;
            background: #fff;
            margin: 0 auto;
            padding: 10mm;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            display: grid;
            grid-template-columns: repeat(3, 1fr); /* 3 columns */
            grid-auto-rows: 35mm; /* Height of each label */
            gap: 5mm; /* Space between stickers */
        }
        .layout-a4 .label-box { width: 100%; height: 100%; border: 1px solid #eee; border-radius: 4px; }

        /* LAYOUT: SINGLE THERMAL STICKER (e.g. 50mm x 30mm) */
        .layout-single { display: flex; flex-direction: column; align-items: center; gap: 10px; }
        .layout-single .label-box { width: 50mm; height: 30mm; border: 1px solid #000; border-radius: 4px; page-break-after: always; }

        /* PRINT MEDIA QUERIES */
        @media print {
            body { background: transparent; }
            .no-print, .control-panel { display: none !important; }
            .layout-a4 { box-shadow: none; margin: 0; padding: 0; width: 100%; }
            .label-box { border: none !important; } /* Remove visible borders when actually printing */
        }
    </style>
</head>
<body>

    <!-- CONTROL PANEL (NO PRINT) -->
    <div class="control-panel no-print">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-4">
                    <h4 class="mb-0 fw-bold"><i class="fas fa-barcode text-dark me-2"></i> Barcode Generator</h4>
                    <span class="text-muted"><?php echo $product_name; ?></span>
                </div>
                <div class="col-md-8">
                    <div class="d-flex justify-content-end align-items-center gap-3">
                        
                        <!-- Layout Selector -->
                        <div class="input-group" style="width: auto;">
                            <span class="input-group-text bg-light fw-bold">Paper Size</span>
                            <select id="layoutSelect" class="form-select border-secondary fw-bold" onchange="renderLabels()">
                                <option value="a4">A4 Sheet (3-Column Grid)</option>
                                <option value="single">Thermal Printer (Single Stickers)</option>
                            </select>
                        </div>

                        <!-- Quantity Selector -->
                        <div class="input-group" style="width: auto;">
                            <span class="input-group-text bg-light fw-bold">Qty</span>
                            <input type="number" id="labelQty" class="form-control border-secondary text-center fw-bold" value="12" min="1" max="100" style="width: 80px;" onchange="renderLabels()">
                        </div>

                        <button class="btn btn-primary fw-bold px-4" onclick="window.print()"><i class="fas fa-print me-2"></i> Print Now</button>
                        <button class="btn btn-outline-danger fw-bold" onclick="window.close()"><i class="fas fa-times"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- PRINT AREA -->
    <!-- JS will inject the labels inside this container -->
    <div id="printArea" class="layout-a4"></div>

    <script>
        const productName = "<?php echo addslashes($product_name); ?>";
        const productPrice = "<?php echo addslashes($product_price); ?>";
        const barcodeValue = "<?php echo addslashes($barcode_value); ?>";

        function renderLabels() {
            const printArea = document.getElementById('printArea');
            const layout = document.getElementById('layoutSelect').value;
            const qty = parseInt(document.getElementById('labelQty').value) || 1;

            // Apply layout class
            printArea.className = layout === 'a4' ? 'layout-a4' : 'layout-single';
            printArea.innerHTML = '';

            // Generate the requested number of labels
            for (let i = 0; i < qty; i++) {
                // Create label container
                const label = document.createElement('div');
                label.className = 'label-box';
                
                // Add Name
                const nameDiv = document.createElement('div');
                nameDiv.className = 'label-name';
                nameDiv.innerText = productName;
                label.appendChild(nameDiv);

                // Add Barcode SVG Container
                const svgDiv = document.createElement('div');
                svgDiv.className = 'label-barcode';
                const svgElement = document.createElementNS("http://www.w3.org/2000/svg", "svg");
                svgDiv.appendChild(svgElement);
                label.appendChild(svgDiv);

                // Add Price
                const priceDiv = document.createElement('div');
                priceDiv.className = 'label-price';
                priceDiv.innerText = productPrice;
                label.appendChild(priceDiv);

                // Append to DOM
                printArea.appendChild(label);

                // Initialize JsBarcode on the newly created SVG element
                JsBarcode(svgElement, barcodeValue, {
                    format: "CODE128", // Standard format
                    width: 1.5,        // Bar width
                    height: 40,        // Bar height
                    displayValue: true,// Show the number below the barcode
                    fontSize: 12,
                    margin: 0
                });
            }
        }

        // Render immediately on page load
        document.addEventListener("DOMContentLoaded", renderLabels);
    </script>
</body>
</html>