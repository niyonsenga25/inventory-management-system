<?php
require 'includes/db_connect.php';
include 'includes/header.php';

if (!has_permission('view_reports')) {
    die("<div class='alert alert-danger m-4'><i class='fas fa-lock'></i> Access Denied.</div>");
}

// 1. DATE RANGE FILTER
$start_date = $_GET['start_date'] ?? date('Y-m-d');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// ==========================================
// SECTION 1: SALES & PROFITABILITY (ACCRUAL)
// ==========================================
$stmt_sales = $pdo->prepare("
    SELECT 
        IFNULL(SUM(total_amount), 0) as gross_sales,
        IFNULL(SUM(due_amount), 0) as unpaid_debt_created
    FROM sales 
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$stmt_sales->execute([$start_date, $end_date]);
$sales_data = $stmt_sales->fetch();
$gross_sales = $sales_data['gross_sales'];
$unpaid_debt_created = $sales_data['unpaid_debt_created'];

$stmt_cogs = $pdo->prepare("
    SELECT 
        IFNULL(SUM(si.quantity * si.unit_cost), 0) as total_cogs,
        IFNULL(SUM(si.tax_amount), 0) as total_tax
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.id
    WHERE DATE(s.created_at) BETWEEN ? AND ?
");
$stmt_cogs->execute([$start_date, $end_date]);
$cogs_data = $stmt_cogs->fetch();
$total_cogs = $cogs_data['total_cogs'];
$total_tax = $cogs_data['total_tax'];

$gross_profit = $gross_sales - $total_cogs; 
$net_profit = $gross_profit - $total_tax;   

// ==========================================
// SECTION 2: CASH FLOW (MONEY IN BANK)
// ==========================================
$stmt_cashflow = $pdo->prepare("
    SELECT 
        IFNULL(SUM(paid_cash), 0) as total_cash,
        IFNULL(SUM(paid_momo), 0) as total_momo,
        IFNULL(SUM(paid_card), 0) as total_card
    FROM sales 
    WHERE DATE(created_at) BETWEEN ? AND ? 
");
$stmt_cashflow->execute([$start_date, $end_date]);
$cashflow = $stmt_cashflow->fetch();

$stmt_debt_col = $pdo->prepare("SELECT IFNULL(SUM(amount), 0) FROM customer_payments WHERE DATE(created_at) BETWEEN ? AND ?");
$stmt_debt_col->execute([$start_date, $end_date]);
$total_debt_collected = $stmt_debt_col->fetchColumn();

$actual_money_in = $cashflow['total_cash'] + $cashflow['total_momo'] + $cashflow['total_card'] + $total_debt_collected;
?>

<!-- ENTERPRISE UI/UX STYLES -->
<style>
    /* Color Palette & Base */
    :root {
        --saas-primary: #4361ee;
        --saas-success: #10b981;
        --saas-danger: #ef4444;
        --saas-warning: #f59e0b;
        --saas-dark: #1e293b;
        --saas-bg: #f8fafc;
        --saas-border: #e2e8f0;
    }
    
    body { background-color: var(--saas-bg); }

    /* Premium Cards */
    .saas-card { 
        background: #ffffff; 
        border-radius: 16px; 
        border: 1px solid var(--saas-border);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.02);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .saas-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.03);
    }

    /* Typography */
    .saas-title { font-size: 1.75rem; font-weight: 800; color: var(--saas-dark); letter-spacing: -0.025em; }
    .saas-label { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 0.5rem; display: block; }
    .saas-value { font-size: 1.8rem; font-weight: 800; color: var(--saas-dark); letter-spacing: -0.025em; line-height: 1; }
    
    /* Icon Containers */
    .icon-box { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; }
    .icon-box.primary { background: rgba(67, 97, 238, 0.1); color: var(--saas-primary); }
    .icon-box.danger { background: rgba(239, 68, 68, 0.1); color: var(--saas-danger); }
    .icon-box.warning { background: rgba(245, 158, 11, 0.1); color: var(--saas-warning); }

    /* Ledger Rows */
    .ledger-row { display: flex; justify-content: space-between; align-items: center; padding: 14px 0; border-bottom: 1px solid var(--saas-border); transition: background 0.2s; }
    .ledger-row:last-child { border-bottom: none; padding-bottom: 0; }
    .ledger-row:hover { background-color: #f8fafc; border-radius: 8px; padding-left: 8px; padding-right: 8px; margin-left: -8px; margin-right: -8px; }
    .ledger-title { font-weight: 600; color: #334155; font-size: 0.95rem; }
    .ledger-amount { font-weight: 700; font-size: 1.1rem; }

    /* Specific Elements */
    .filter-bar { background: #fff; border-radius: 50px; padding: 6px 6px 6px 20px; border: 1px solid var(--saas-border); display: inline-flex; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.02); }
    .filter-input { border: none; background: transparent; font-weight: 600; color: var(--saas-dark); outline: none; box-shadow: none; cursor: pointer; }
    .filter-input:focus { box-shadow: none; }
    .btn-print { border-radius: 50px; padding: 8px 24px; font-weight: 600; background: #fff; color: var(--saas-dark); border: 1px solid var(--saas-border); box-shadow: 0 2px 4px rgba(0,0,0,0.02); transition: all 0.2s; }
    .btn-print:hover { background: #f1f5f9; }
    
    /* Ultimate Total Box */
    .grand-total-box { background: linear-gradient(135deg, var(--saas-dark) 0%, #0f172a 100%); border-radius: 16px; padding: 24px; color: white; position: relative; overflow: hidden; }
    .grand-total-box::after { content: ''; position: absolute; top: 0; right: 0; width: 150px; height: 150px; background: rgba(255,255,255,0.05); border-radius: 50%; transform: translate(30%, -30%); }
    
    /* Callout Note */
    .callout { background: #fffbeb; border-left: 4px solid var(--saas-warning); border-radius: 0 8px 8px 0; padding: 16px; }
    .callout.cleared { background: #f8fafc; border-left-color: #cbd5e1; }
</style>

<div class="d-flex justify-content-between flex-wrap align-items-center mb-4">
    <div>
        <h1 class="saas-title">Financial Analytics</h1>
        <p class="text-muted mb-0" style="font-size: 0.95rem;">Executive overview of revenue, profit, and cash flow.</p>
    </div>
    <div class="d-flex align-items-center mt-3 mt-md-0">
        <!-- SLEEK DATE FILTER -->
        <form method="GET" class="filter-bar me-3">
            <i class="far fa-calendar-alt text-muted me-2"></i>
            <input type="date" name="start_date" class="filter-input form-control form-control-sm w-auto" value="<?php echo $start_date; ?>" max="<?php echo date('Y-m-d'); ?>" required onchange="this.form.submit()">
            <span class="text-muted mx-2 fw-bold text-uppercase" style="font-size: 0.7rem;">To</span>
            <input type="date" name="end_date" class="filter-input form-control form-control-sm w-auto pe-0" value="<?php echo $end_date; ?>" max="<?php echo date('Y-m-d'); ?>" required onchange="this.form.submit()">
        </form>
        <button class="btn-print" onclick="window.print()"><i class="fas fa-print me-2 text-muted"></i> Export / Print</button>
    </div>
</div>

<!-- KPI CARDS -->
<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="saas-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="saas-label">Gross Sales Value</span>
                    <div class="saas-value"><?php echo format_money($gross_sales); ?></div>
                </div>
                <div class="icon-box primary"><i class="fas fa-shopping-cart"></i></div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="saas-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="saas-label">Capital (COGS)</span>
                    <div class="saas-value"><?php echo format_money($total_cogs); ?></div>
                </div>
                <div class="icon-box danger"><i class="fas fa-boxes"></i></div>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-3">
        <div class="saas-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="saas-label">Tax Payable</span>
                    <div class="saas-value"><?php echo format_money($total_tax); ?></div>
                </div>
                <div class="icon-box warning"><i class="fas fa-landmark"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- ========================================== -->
    <!-- PROFITABILITY BREAKDOWN (BOOK PROFIT)      -->
    <!-- ========================================== -->
    <div class="col-md-6 mb-4">
        <div class="saas-card h-100 d-flex flex-column">
            <div class="p-4 pb-3 border-bottom border-light">
                <h5 class="fw-bold text-dark mb-0 d-flex align-items-center">
                    <div class="icon-box primary me-3" style="width: 32px; height: 32px; font-size: 0.9rem;"><i class="fas fa-chart-line"></i></div>
                    Sales Profitability
                </h5>
            </div>
            <div class="p-4 flex-grow-1 d-flex flex-column">
                
                <div class="ledger-row mt-2">
                    <div>
                        <div class="ledger-title">Gross Profit</div>
                        <small class="text-muted">Sales minus original capital</small>
                    </div>
                    <div class="ledger-amount text-dark"><?php echo format_money($gross_profit); ?></div>
                </div>

                <div class="ledger-row">
                    <div>
                        <div class="ledger-title">Tax Deduction</div>
                        <small class="text-muted">Taxes stripped from profit</small>
                    </div>
                    <div class="ledger-amount text-danger">- <?php echo format_money($total_tax); ?></div>
                </div>

                <div class="ledger-row mt-3 p-3 rounded" style="background: rgba(16, 185, 129, 0.1);">
                    <div class="ledger-title text-success" style="font-size: 1.1rem;">True Net Profit</div>
                    <div class="ledger-amount text-success" style="font-size: 1.4rem;"><?php echo format_money($net_profit); ?></div>
                </div>

                <!-- PROFESSIONAL CALLOUT NOTE -->
                <div class="mt-auto pt-4">
                    <div class="callout <?php echo $unpaid_debt_created == 0 ? 'cleared' : ''; ?>">
                        <div class="d-flex">
                            <i class="fas <?php echo $unpaid_debt_created > 0 ? 'fa-exclamation-circle text-warning' : 'fa-info-circle text-muted'; ?> mt-1 me-3"></i>
                            <div>
                                <strong class="d-block mb-1" style="font-size: 0.85rem; color: #475569;">ACCRUAL ACCOUNTING NOTE</strong>
                                <p class="mb-0" style="font-size: 0.85rem; color: #64748b; line-height: 1.5;">
                                    Net Profit includes goods sold on credit. 
                                    <span class="fw-bold <?php echo $unpaid_debt_created > 0 ? 'text-danger' : 'text-dark'; ?>">
                                        <?php echo format_money($unpaid_debt_created); ?>
                                    </span> 
                                    is currently tied up in Unpaid Debt.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- CASH FLOW BREAKDOWN (ACTUAL MONEY IN BANK) -->
    <!-- ========================================== -->
    <div class="col-md-6 mb-4">
        <div class="saas-card h-100 d-flex flex-column">
            <div class="p-4 pb-3 border-bottom border-light">
                <h5 class="fw-bold text-dark mb-0 d-flex align-items-center">
                    <div class="icon-box" style="width: 32px; height: 32px; font-size: 0.9rem; background: rgba(16, 185, 129, 0.1); color: #10b981;"><i class="fas fa-wallet"></i></div>
                    Cash Flow & Collections
                </h5>
            </div>
            <div class="p-4 flex-grow-1 d-flex flex-column">
                
                <div class="ledger-row mt-2">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-money-bill-wave fa-fw text-muted me-3 opacity-50"></i>
                        <span class="ledger-title">Cash Received</span>
                    </div>
                    <span class="ledger-amount text-dark"><?php echo format_money($cashflow['total_cash']); ?></span>
                </div>
                
                <div class="ledger-row">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-mobile-alt fa-fw text-muted me-3 opacity-50"></i>
                        <span class="ledger-title">Mobile Money</span>
                    </div>
                    <span class="ledger-amount text-dark"><?php echo format_money($cashflow['total_momo']); ?></span>
                </div>
                
                <div class="ledger-row">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-credit-card fa-fw text-muted me-3 opacity-50"></i>
                        <span class="ledger-title">Card / Bank</span>
                    </div>
                    <span class="ledger-amount text-dark"><?php echo format_money($cashflow['total_card']); ?></span>
                </div>

                <div class="ledger-row">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-hand-holding-usd fa-fw text-success me-3 opacity-75"></i>
                        <div>
                            <span class="ledger-title">Debt Collections</span><br>
                            <small class="text-muted" style="font-size: 0.75rem;">From past credit sales</small>
                        </div>
                    </div>
                    <span class="ledger-amount text-success">+ <?php echo format_money($total_debt_collected); ?></span>
                </div>
                
                <!-- GRAND TOTAL BOX -->
                <div class="mt-auto pt-4">
                    <div class="grand-total-box shadow-lg">
                        <div class="position-relative z-1">
                            <span class="saas-label text-white-50 mb-2">Total Funds Collected</span>
                            <div class="d-flex justify-content-between align-items-end">
                                <span style="font-size: 0.9rem; font-weight: 500; opacity: 0.9;">Actual Money in Bank</span>
                                <h2 class="mb-0 fw-bolder" style="font-size: 2.2rem; letter-spacing: -0.02em;"><?php echo format_money($actual_money_in); ?></h2>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>