# Inventory Management System

This is a PHP and MySQL inventory management system designed to run locally with XAMPP.

## Requirements

- XAMPP or another Apache + MySQL stack
- PHP 8.0 or newer
- MySQL / MariaDB
- A web browser

## How to Run

1. Copy the project folder into your web server root.
   - With XAMPP, the folder should be placed at `C:\xampp\htdocs\inventory`.

2. Start Apache and MySQL from the XAMPP Control Panel.

3. Create a MySQL database named `inventory_system_db`.

4. Import the database dump.
   - Use `inventory_system_db.sql` from the project folder.
   - You can import it through phpMyAdmin or the MySQL command line.

5. Check the database connection if needed.
   - The connection settings are in `includes/db_connect.php`.
   - Default values are:
     - Host: `localhost`
     - Database: `inventory_system_db`
     - Username: `root`
     - Password: empty

6. Open the project in your browser.
   - Go to `http://localhost/inventory/`

## Default Login

The database seed includes a Super Admin account.

- Email: `admin@system.com`
- Password: `admin123`

## Main Pages

- `index.php` - login page
- `dashboard.php` - main dashboard after login
- `products.php` - product management
- `categories.php` - category management
- `customers.php` - customer management
- `suppliers.php` - supplier management
- `purchases.php` - purchase records
- `sales.php` - sales records
- `reports.php` - reports and summaries

## Notes

- The app uses Bootstrap and Font Awesome from CDN links.
- If you move the project to a different folder name, update the URL accordingly.