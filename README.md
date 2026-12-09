# SiliconVault

SiliconVault is a small computer parts shop built with PHP 8+, MySQL, PDO, and Bootstrap 5. It includes a customer storefront, a session cart, checkout, order history, and an admin area.

## Setup with Laragon or XAMPP

1. Place this project folder in your web server's document root. For XAMPP, that is usually htdocs; for Laragon, it is usually www.
2. Start Apache and MySQL from the Laragon or XAMPP control panel.
3. Open phpMyAdmin, choose **Import**, select database.sql from this folder, and run the import. The script creates and seeds siliconvault_db.
4. The default local database settings are in config/db.php: host 127.0.0.1, database siliconvault_db, user root, and an empty password. Change these values if your MySQL setup uses a different account.
5. Open the local URL for the folder name in a browser, such as http://localhost/siliconvault/.
6. Make sure assets/uploads/products/ is writable by PHP if you want to upload product images.

## Demo accounts

| Role | Email | Password |
| --- | --- | --- |
| Admin | admin@siliconvault.com | admin123 |
| Customer | user@siliconvault.com | user123 |

## Main pages

- index.php lists products and supports category filters and keyword search.
- product.php?id=1 shows a part and its specifications.
- cart.php stores cart quantities in the browser session.
- checkout.php saves the order and its item price snapshots in one database transaction.
- my_orders.php shows the signed-in customer's orders.
- admin/dashboard.php, admin/products.php, and admin/orders.php are restricted to admin accounts.

## Notes

Passwords are stored as PHP password hashes. Forms use session CSRF tokens, database values use PDO prepared statements, and displayed values are escaped with htmlspecialchars(). Bootstrap is loaded from a CDN, so the pages need an internet connection for Bootstrap styling and icons.
