<?php
// includes/db_connect.php

$host = 'localhost';
$db_name = 'inventory_system_db';
$username = 'root'; 
$password = ''; 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Fetch Global Settings so they are available on every page
    $stmt = $pdo->query("SELECT * FROM settings LIMIT 1");
    $global_settings = $stmt->fetch();

    // Create a helper function to format money instantly anywhere in the app
    function format_money($amount) {
        global $global_settings;
        $symbol = $global_settings['currency_symbol'] ?? '$';
        $position = $global_settings['currency_position'] ?? 'Left';
        $formatted = number_format($amount, 2); // Change to 0 decimals if you prefer 1,000 instead of 1,000.00
        
        if ($position == 'Left') {
            return $symbol . ' ' . $formatted; // e.g., $ 1,000.00
        } else {
            return $formatted . ' ' . $symbol; // e.g., 1,000.00 Frw
        }
        
    }
        // Helper function to check if the logged-in user has a specific permission
    function has_permission($permission_name) {
        // Super Admin gets access to everything automatically
        if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Super Admin') {
            return true;
        }
        // Check if the permission exists in their session array
        if (isset($_SESSION['permissions']) && is_array($_SESSION['permissions'])) {
            return in_array($permission_name, $_SESSION['permissions']) || in_array('all_access', $_SESSION['permissions']);
        }
        return false;
    }

} catch(PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}
?>