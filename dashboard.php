<?php
// dashboard.php
require 'includes/db_connect.php';
include 'includes/header.php';

// 1. Get Total Products
$total_products = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();

// 2. Get Today's Sales Revenue
$today_sales = $pdo->query("SELECT SUM(total_amount) FROM sales WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$today_sales = $today_sales ? $today_sales : 0.00;

// 3. Get Low Stock Items Count
$low_stock_count = $pdo->query("SELECT COUNT(*) FROM products WHERE stock_quantity <= 10 AND is_active = 1")->fetchColumn();
// 4. Get Total Active Users
$total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();

// 5. FETCH RECENT ACTIVITY (Audit Trail)
$sql_activity = "SELECT sm.*, p.name as product_name, u.name as user_name 
                 FROM stock_movements sm 
                 JOIN products p ON sm.product_id = p.id 
                 JOIN users u ON sm.created_by = u.id 
                 ORDER BY sm.id DESC LIMIT 10";
$activities = $pdo->query($sql_activity)->fetchAll();

// 6. FETCH LOW STOCK ITEMS
$sql_low_stock = "SELECT name, stock_quantity, unit_of_measure FROM products WHERE stock_quantity <= 10 AND is_active = 1 ORDER BY stock_quantity ASC LIMIT 10";
$low_stock_items = $pdo->query($sql_low_stock)->fetchAll();

// 7. NEW: FETCH MOST SOLD PRODUCTS (Top 5 all time)
$sql_top_sold = "SELECT p.name, SUM(si.quantity) as total_sold, SUM(si.price * si.quantity) as total_revenue
                 FROM sale_items si
                 JOIN products p ON si.product_id = p.id
                 GROUP BY p.id
                 ORDER BY total_sold DESC
                 LIMIT 5";
$top_products = $pdo->query($sql_top_sold)->fetchAll();

// Helper for money
$formatted_sales = function_exists('format_money') ? format_money($today_sales) : '$' . number_format($today_sales, 2);
?>

<style>
    .stat-card { transition: transform 0.3s ease, box-shadow 0.3s ease; border-radius: 12px; }
    .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.15) !important; }
    
    /* Styles for the clickable menu cards */
    .menu-card { cursor: pointer; transition: all 0.2s ease; border: 2px solid transparent; }
    .menu-card:hover { border-color: #0d6efd; transform: translateY(-3px); }
    /* When a menu card is active (expanded) */
    .menu-card[aria-expanded="true"] { border-color: #0d6efd; background-color: rgba(13, 110, 253, 0.05); }

    .table-hover tbody tr:hover { background-color: rgba(0, 123, 255, 0.05); }
    .collapse-panel { border-radius: 12px; background: var(--bs-body-bg); }
</style>

<div class="d-flex justify-content-between align-items-center mb-4 pt-2">
    <h2 class="fw-bolder mb-0">Business Overview</h2>
    <span class="text-muted fs-5 fw-semibold"><i class="fas fa-calendar-alt text-primary me-1"></i> <?php echo date('l, F j, Y'); ?></span>
</div>

<!-- ============================================== -->
<!-- TOP 4 STAT CARDS (Overview)                    -->
<!-- ============================================== -->
<div class="row mb-5">
    <div class="col-md-3 mb-3">
        <div class="card stat-card text-white bg-primary shadow-sm h-100 border-0">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title text-uppercase text-white-50 fw-bold mb-1">Active Products</h6>
                        <h2 class="mb-0 fw-bolder" style="font-size: 2.2rem;"><?php echo number_format($total_products); ?></h2>
                    </div>
                    <i class="fas fa-boxes fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stat-card text-white bg-success shadow-sm h-100 border-0">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title text-uppercase text-white-50 fw-bold mb-1">Today's Sales</h6>
                        <h2 class="mb-0 fw-bolder" style="font-size: 2.2rem;"><?php echo $formatted_sales; ?></h2>
                    </div>
                    <i class="fas fa-hand-holding-usd fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-3">
        <div class="card stat-card text-white <?php echo $low_stock_count > 0 ? 'bg-danger' : 'bg-warning text-dark'; ?> shadow-sm h-100 border-0">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title text-uppercase fw-bold mb-1 <?php echo $low_stock_count > 0 ? 'text-white-50' : 'text-dark opacity-75'; ?>">Low Stock Alerts</h6>
                        <h2 class="mb-0 fw-bolder"><?php echo number_format($low_stock_count); ?></h2>
                    </div>
                    <i class="fas fa-exclamation-triangle fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-3">
        <div class="card stat-card text-white shadow-sm h-100 border-0" style="background-color: #6f42c1;">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title text-uppercase text-white-50 fw-bold mb-1">Active Staff</h6>
                        <h2 class="mb-0 fw-bolder" style="font-size: 2.2rem;"><?php echo number_format($total_users); ?></h2>
                    </div>
                    <i class="fas fa-users-cog fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- INTERACTIVE MENU CARDS ROW                     -->
<!-- ============================================== -->
<h4 class="fw-bold mb-3">Detailed Analytics</h4>
<div class="row mb-4" id="dashboardAccordion">
    
    <!-- Button 1: Most Sold -->
    <div class="col-md-4 mb-3">
        <div class="card menu-card shadow-sm h-100" data-bs-toggle="collapse" data-bs-target="#collapseTopSold" aria-expanded="true" aria-controls="collapseTopSold">
            <div class="card-body text-center p-4">
                <i class="fas fa-trophy fa-2x text-warning mb-2"></i>
                <h5 class="fw-bold">Top Selling Products</h5>
                <span class="text-muted small">Click to view highest volume items</span>
            </div>
        </div>
    </div>

    <!-- Button 2: Low Stock -->
    <div class="col-md-4 mb-3">
        <div class="card menu-card shadow-sm h-100" data-bs-toggle="collapse" data-bs-target="#collapseLowStock" aria-expanded="false" aria-controls="collapseLowStock">
            <div class="card-body text-center p-4">
                <i class="fas fa-siren-on fa-2x text-danger mb-2"></i>
                <h5 class="fw-bold">Low Stock Alerts</h5>
                <span class="text-muted small">Click to view items needing restock</span>
            </div>
        </div>
    </div>

    <!-- Button 3: Recent Activity -->
    <div class="col-md-4 mb-3">
        <div class="card menu-card shadow-sm h-100" data-bs-toggle="collapse" data-bs-target="#collapseActivity" aria-expanded="false" aria-controls="collapseActivity">
            <div class="card-body text-center p-4">
                <i class="fas fa-history fa-2x text-primary mb-2"></i>
                <h5 class="fw-bold">Recent Stock Activity</h5>
                <span class="text-muted small">Click to view latest movements</span>
            </div>
        </div>
    </div>

    <!-- ============================================== -->
    <!-- EXPANDABLE DATA PANELS (Only one shows at a time)-->
    <!-- ============================================== -->
    <div class="col-12 mt-2">
        
        <!-- PANEL 1: MOST SOLD PRODUCTS (Opens by default) -->
        <div id="collapseTopSold" class="collapse show collapse-panel shadow-sm border" data-bs-parent="#dashboardAccordion">
            <div class="p-4">
                <h5 class="fw-bold text-warning mb-4"><i class="fas fa-trophy me-2"></i> Top 5 Selling Products (All Time)</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Rank</th>
                                <th>Product Name</th>
                                <th class="text-center">Total Quantity Sold</th>
                                <th class="text-end">Total Revenue Generated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $rank = 1; foreach($top_products as $top): ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?php echo $rank++; ?></td>
                                <td class="fw-bold"><?php echo htmlspecialchars($top['name']); ?></td>
                                <td class="text-center"><span class="badge bg-success bg-opacity-25 text-success rounded-pill px-3 fs-6"><?php echo number_format($top['total_sold']); ?> units</span></td>
                                <td class="text-end fw-bolder text-primary"><?php echo function_exists('format_money') ? format_money($top['total_revenue']) : '$' . number_format($top['total_revenue'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(!$top_products) echo "<tr><td colspan='4' class='text-center py-4 text-muted'>No sales data available yet.</td></tr>"; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- PANEL 2: LOW STOCK -->
        <div id="collapseLowStock" class="collapse collapse-panel shadow-sm border" data-bs-parent="#dashboardAccordion">
            <div class="p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold text-danger mb-0"><i class="fas fa-exclamation-triangle me-2"></i> Low Stock Replenishment Required</h5>
                    <?php if($low_stock_items): ?>
                        <a href="purchases.php" class="btn btn-danger btn-sm rounded-pill px-3"><i class="fas fa-plus-circle me-1"></i> Create Purchase Order</a>
                    <?php endif; ?>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <tbody>
                            <?php foreach($low_stock_items as $item): ?>
                            <tr>
                                <td class="ps-4 py-3 border-bottom-0">
                                    <strong class="d-block mb-1 fs-5"><?php echo htmlspecialchars($item['name']); ?></strong>
                                </td>
                                <td class="text-end pe-4 border-bottom-0">
                                    <span class="badge <?php echo $item['stock_quantity'] <= 0 ? 'bg-danger' : 'bg-warning text-dark'; ?> fs-6 rounded-pill px-4 py-2 shadow-sm border <?php echo $item['stock_quantity'] <= 0 ? 'border-danger' : 'border-warning'; ?>">
                                        <?php echo $item['stock_quantity'] <= 0 ? 'OUT OF STOCK' : $item['stock_quantity'] . ' ' . $item['unit_of_measure']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(!$low_stock_items): ?>
                                <tr><td colspan="2" class="text-center py-5"><i class="fas fa-check-circle fa-3x text-success mb-3 opacity-50"></i><br><h5 class="fw-bold text-muted">All stock levels are healthy!</h5></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- PANEL 3: RECENT ACTIVITY -->
        <div id="collapseActivity" class="collapse collapse-panel shadow-sm border" data-bs-parent="#dashboardAccordion">
            <div class="p-4">
                <h5 class="fw-bold text-primary mb-4"><i class="fas fa-history me-2"></i> Latest Inventory Movements</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Type</th>
                                <th>Product Details</th>
                                <th>Qty</th>
                                <th>Processed By</th>
                                <th class="text-end">Date & Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($activities as $act): ?>
                            <tr>
                                <td style="width: 70px;">
                                    <?php if($act['movement_type'] == 'IN'): ?>
                                        <div class="bg-success bg-opacity-25 text-success rounded-circle d-flex justify-content-center align-items-center" style="width: 40px; height: 40px;"><i class="fas fa-arrow-down"></i></div>
                                    <?php else: ?>
                                        <div class="bg-primary bg-opacity-25 text-primary rounded-circle d-flex justify-content-center align-items-center" style="width: 40px; height: 40px;"><i class="fas fa-arrow-up"></i></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong class="d-block mb-1"><?php echo htmlspecialchars($act['product_name']); ?></strong>
                                    <span class="badge bg-secondary bg-opacity-25 text-body rounded-pill"><i class="fas fa-tag opacity-50"></i> <?php echo htmlspecialchars($act['reason']); ?></span>
                                </td>
                                <td>
                                    <span class="fs-5 fw-bolder <?php echo ($act['movement_type'] == 'IN') ? 'text-success' : 'text-primary'; ?>">
                                        <?php echo ($act['movement_type'] == 'IN' ? '+' : '-'); ?> <?php echo number_format($act['quantity']); ?>
                                    </span>
                                </td>
                                <td class="text-muted"><i class="fas fa-user-circle me-1 opacity-50"></i> <?php echo htmlspecialchars($act['user_name']); ?></td>
                                <td class="text-end text-muted"><small><i class="far fa-clock opacity-50"></i> <?php echo date('d M Y, h:i A', strtotime($act['created_at'])); ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(!$activities) echo "<tr><td colspan='5' class='text-center py-4 text-muted'>No recent activity.</td></tr>"; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>