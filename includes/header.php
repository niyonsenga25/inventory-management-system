<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require_once 'includes/db_connect.php';

// HANDLE: Mark as Read OR Reply from the Modal
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['handle_message'])) {
    $msg_id = $_POST['message_id'];
    $sender_id = $_POST['sender_id'];
    $reply_text = trim($_POST['reply_text']);
    
    $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ? AND receiver_id = ?");
    $stmt->execute([$msg_id, $_SESSION['user_id']]);

    if (!empty($reply_text)) {
        $stmt2 = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, reply_to_id) VALUES (?, ?, ?, ?)");
        $stmt2->execute([$_SESSION['user_id'], $sender_id, $reply_text, $msg_id]);
    }

    header("Location: " . $_SERVER['REQUEST_URI']); 
    exit();
}

// CHECK FOR UNREAD MESSAGES
$stmt = $pdo->prepare("
    SELECT m.*, u.name as sender_name, r.role_name as sender_role 
    FROM messages m 
    JOIN users u ON m.sender_id = u.id 
    LEFT JOIN roles r ON u.role_id = r.id 
    WHERE m.receiver_id = ? AND m.is_read = 0 
    ORDER BY m.created_at ASC LIMIT 1
");
$stmt->execute([$_SESSION['user_id']]);
$unread_msg = $stmt->fetch();

$is_admin = (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Super Admin');

if (!function_exists('has_permission')) {
    function has_permission($permission_name) {
        if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Super Admin') return true;
        if (isset($_SESSION['permissions']) && is_array($_SESSION['permissions'])) {
            return in_array($permission_name, $_SESSION['permissions']) || in_array('all_access', $_SESSION['permissions']);
        }
        return false;
    }
}

// CURRENT PAGE LOGIC
$current_page = basename($_SERVER['PHP_SELF']);
$inventory_pages = ['categories.php', 'products.php', 'suppliers.php', 'purchases.php'];
$sales_pages = ['pos.php', 'customers.php', 'register.php', 'sales.php'];
$admin_pages = ['users.php', 'roles.php', 'settings.php'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pro Inventory System</title>
    
    <!-- DARK MODE PRE-LOAD SCRIPT -->
    <script>
        const savedTheme = localStorage.getItem('appTheme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* THEME BACKGROUNDS */
        body { background-color: #f4f6f9; transition: background-color 0.3s ease, color 0.3s ease; }
        [data-bs-theme="dark"] body { background-color: #212529; }
        
        /* ---------------------------------------------------
           PROFESSIONAL FIXED SIDEBAR
           --------------------------------------------------- */
        .sidebar { 
            height: 100vh; 
            background-color: #343a40; 
            padding-top: 20px; 
            color: white; 
            overflow-y: auto; 
            /* Locks sidebar to the left */
            position: fixed; 
            top: 0; 
            left: 0; 
            bottom: 0;
            z-index: 100;
        }

        /* Keep sidebar exactly 2 columns wide on desktop */
        @media (min-width: 768px) {
            .sidebar { width: 16.666667%; } 
        }

        /* Sleek modern scrollbar for the sidebar */
        .sidebar::-webkit-scrollbar { width: 6px; }
        .sidebar::-webkit-scrollbar-track { background: #212529; }
        .sidebar::-webkit-scrollbar-thumb { background: #6c757d; border-radius: 10px; }
        .sidebar::-webkit-scrollbar-thumb:hover { background: #adb5bd; }

        /* SIDEBAR LINKS */
        .sidebar a { color: #c2c7d0; text-decoration: none; padding: 12px 20px; display: block; margin: 2px 10px; border-radius: 5px; transition: all 0.2s;}
        .sidebar a:hover { background-color: #495057; color: white; }
        .sidebar a.active-link { background-color: #0d6efd !important; color: white !important; font-weight: bold; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .sidebar .dropdown-toggle.parent-active { color: white !important; }

        /* MAIN CONTENT AREA */
        .main-content { padding: 20px; }
        .system-locked { filter: blur(4px); pointer-events: none; user-select: none; }
        
        /* DROPDOWN ARROWS */
        .sidebar .dropdown-toggle { display: flex; justify-content: space-between; align-items: center; }
        .sidebar .dropdown-toggle::after { content: '\f107'; font-family: 'Font Awesome 6 Free'; font-weight: 900; border: none; transition: transform 0.3s ease; }
        .sidebar .dropdown-toggle[aria-expanded="true"]::after { transform: rotate(180deg); }
        .sidebar .submenu { background-color: #2b3035; margin: 0 10px; border-radius: 5px; }
        .sidebar .submenu a { padding-left: 35px; margin: 2px 5px; font-size: 0.95em; }
    </style>
</head>
<body class="<?php echo ($unread_msg && !$is_admin) ? 'overflow-hidden' : ''; ?>">

<div class="container-fluid <?php echo ($unread_msg && !$is_admin) ? 'system-locked' : ''; ?>">
    <div class="row">
        
        <!-- FIXED DYNAMIC SIDEBAR -->
        <nav class="col-md-2 d-none d-md-block sidebar" id="sidebarAccordion">
            <h5 class="text-center mb-4 mt-2"><i class="fas fa-box-open text-primary"></i> Pro Inventory</h5>
            
            <?php if(has_permission('view_dashboard')): ?>
                <a href="dashboard.php" class="<?php echo ($current_page == 'dashboard.php') ? 'active-link' : ''; ?>">
                    <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                </a>
            <?php endif; ?>
            
            <a href="messages.php" class="<?php echo ($current_page == 'messages.php') ? 'active-link' : ''; ?>">
                <i class="fas fa-envelope me-2"></i> Messages
            </a>

            <!-- GROUP 1: INVENTORY -->
            <?php if(has_permission('view_categories') || has_permission('view_products') || has_permission('view_suppliers') || has_permission('receive_stock')): ?>
                <?php $inv_active = in_array($current_page, $inventory_pages); ?>
                <a href="#inventoryMenu" data-bs-toggle="collapse" aria-expanded="<?php echo $inv_active ? 'true' : 'false'; ?>" class="dropdown-toggle <?php echo $inv_active ? 'parent-active' : ''; ?>">
                    <span><i class="fas fa-boxes me-2"></i> Inventory</span>
                </a>
                <div class="collapse submenu <?php echo $inv_active ? 'show' : ''; ?>" id="inventoryMenu" data-bs-parent="#sidebarAccordion">
                    <?php if(has_permission('view_categories')): ?>
                        <a href="categories.php" class="<?php echo ($current_page == 'categories.php') ? 'active-link' : ''; ?>"><i class="fas fa-tags me-2"></i> Categories</a>
                    <?php endif; ?>
                    <?php if(has_permission('view_products')): ?>
                        <a href="products.php" class="<?php echo ($current_page == 'products.php') ? 'active-link' : ''; ?>"><i class="fas fa-box me-2"></i> Products</a>
                    <?php endif; ?>
                    <?php if(has_permission('view_suppliers')): ?>
                        <a href="suppliers.php" class="<?php echo ($current_page == 'suppliers.php') ? 'active-link' : ''; ?>"><i class="fas fa-truck me-2"></i> Suppliers</a>
                    <?php endif; ?>
                    <?php if(has_permission('receive_stock')): ?>
                        <a href="purchases.php" class="<?php echo ($current_page == 'purchases.php') ? 'active-link' : ''; ?>"><i class="fas fa-file-invoice-dollar me-2"></i> Purchases</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- GROUP 2: SALES & POS -->
            <?php if(has_permission('pos_access') || has_permission('manage_customers') || has_permission('shift_management') || has_permission('view_sales')): ?>
                <?php $sales_active = in_array($current_page, $sales_pages); ?>
                <a href="#salesMenu" data-bs-toggle="collapse" aria-expanded="<?php echo $sales_active ? 'true' : 'false'; ?>" class="dropdown-toggle <?php echo $sales_active ? 'parent-active' : ''; ?>">
                    <span><i class="fas fa-shopping-cart me-2"></i> Sales & POS</span>
                </a>
                <div class="collapse submenu <?php echo $sales_active ? 'show' : ''; ?>" id="salesMenu" data-bs-parent="#sidebarAccordion">
                    <?php if(has_permission('pos_access')): ?>
                        <a href="pos.php" class="<?php echo ($current_page == 'pos.php') ? 'active-link' : ''; ?>"><i class="fas fa-desktop me-2"></i> POS Terminal</a>
                    <?php endif; ?>
                    <?php if(has_permission('manage_customers')): ?>
                        <a href="customers.php" class="<?php echo ($current_page == 'customers.php') ? 'active-link' : ''; ?>"><i class="fas fa-users me-2"></i> Customers & Credit</a>
                    <?php endif; ?>
                    <?php if(has_permission('shift_management')): ?>
                        <a href="register.php" class="<?php echo ($current_page == 'register.php') ? 'active-link' : ''; ?>"><i class="fas fa-cash-register me-2"></i> Shift Mgmt</a>
                    <?php endif; ?>
                    <?php if(has_permission('view_sales')): ?>
                        <a href="sales.php" class="<?php echo ($current_page == 'sales.php') ? 'active-link' : ''; ?>"><i class="fas fa-receipt me-2"></i> Sales History</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if(has_permission('view_reports')): ?>
                <a href="reports.php" class="<?php echo ($current_page == 'reports.php') ? 'active-link' : ''; ?>"><i class="fas fa-chart-pie me-2"></i> Financial Reports</a>
            <?php endif; ?>
            
            <!-- GROUP 3: ADMINISTRATION -->
            <?php if($is_admin || has_permission('manage_users') || has_permission('manage_roles')): ?>
                <?php $admin_active = in_array($current_page, $admin_pages); ?>
                <hr class="text-secondary mx-3">
                <a href="#adminMenu" data-bs-toggle="collapse" aria-expanded="<?php echo $admin_active ? 'true' : 'false'; ?>" class="dropdown-toggle <?php echo $admin_active ? 'parent-active' : ''; ?>">
                    <span><i class="fas fa-cogs me-2"></i> Administration</span>
                </a>
                <div class="collapse submenu <?php echo $admin_active ? 'show' : ''; ?>" id="adminMenu" data-bs-parent="#sidebarAccordion">
                    <?php if($is_admin || has_permission('manage_users')): ?>
                        <a href="users.php" class="<?php echo ($current_page == 'users.php') ? 'active-link' : ''; ?>"><i class="fas fa-user-tie me-2"></i> Staff Users</a>
                    <?php endif; ?>
                    <?php if($is_admin || has_permission('manage_roles')): ?>
                        <a href="roles.php" class="<?php echo ($current_page == 'roles.php') ? 'active-link' : ''; ?>"><i class="fas fa-users-cog me-2"></i> Access Roles</a>
                    <?php endif; ?>
                    <?php if($is_admin): ?>
                        <a href="settings.php" class="<?php echo ($current_page == 'settings.php') ? 'active-link' : ''; ?>"><i class="fas fa-cog me-2"></i> System Settings</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <hr class="text-secondary mx-3">
            <a href="logout.php" class="text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
            <br><br>
        </nav>

        <!-- MAIN CONTENT AREA (Offset to make room for fixed sidebar) -->
        <main class="col-md-10 offset-md-2 px-md-4 main-content">
            
            <!-- STICKY TOP HEADER -->
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom sticky-top bg-body shadow-sm px-3 rounded-bottom" style="top: 0; z-index: 1020; margin-top: -20px; padding-top: 20px !important;">
                
                <h2 class="h3 fw-bold mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h2>
                
                <div class="d-flex align-items-center">
                    <!-- THEME TOGGLE BUTTON -->
                    <button id="themeToggleBtn" class="btn btn-outline-secondary btn-sm rounded-pill px-3 me-3 shadow-sm" title="Toggle Dark/Light Mode">
                        <i class="fas fa-moon"></i>
                    </button>

                    <span class="badge bg-primary fs-6 px-3 py-2 shadow-sm me-3"><?php echo htmlspecialchars($_SESSION['user_role']); ?></span>
                    <a href="profile.php" class="btn btn-outline-secondary btn-sm fw-bold shadow-sm rounded-pill px-3 <?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>">
                        <i class="fas fa-user-cog me-1"></i> My Profile
                    </a>
                </div>
            </div>

            <!-- TOGGLE SCRIPT HANDLER -->
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const themeToggleBtn = document.getElementById('themeToggleBtn');
                    const icon = themeToggleBtn.querySelector('i');
                    const currentTheme = document.documentElement.getAttribute('data-bs-theme');

                    if (currentTheme === 'dark') { icon.classList.replace('fa-moon', 'fa-sun'); }

                    themeToggleBtn.addEventListener('click', () => {
                        const newTheme = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
                        document.documentElement.setAttribute('data-bs-theme', newTheme);
                        localStorage.setItem('appTheme', newTheme);
                        
                        if (newTheme === 'dark') {
                            icon.classList.replace('fa-moon', 'fa-sun');
                        } else {
                            icon.classList.replace('fa-sun', 'fa-moon');
                        }
                    });
                });
            </script>