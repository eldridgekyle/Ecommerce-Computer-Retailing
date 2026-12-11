# Core PHP and Laravel Development Comparison

This migration keeps the SiliconVault store's existing data model and customer/admin features while moving request handling into Laravel's MVC structure.

## Architecture mapping

| Core PHP project | Laravel project | What changed |
| --- | --- | --- |
| `config/db.php` creates a PDO connection and sets fetch/error options. | `.env` and `config/database.php` configure MySQL; Eloquent uses Laravel's database connection. | Credentials are environment settings. Controllers use models and relationships instead of issuing PDO statements. |
| `database.sql` creates `users`, `categories`, `products`, `orders`, and `order_items`. | `database/migrations` defines the same tables, columns, indexes, foreign keys, enums, and checks. | `php artisan migrate` creates the schema; migrations can be reviewed, versioned, and rolled back. |
| `database.sql` inserts demo accounts, six categories, and ten products. | `DemoUserSeeder` and `HardwareCatalogSeeder` create the same sample data. | `php artisan db:seed` repeats these seeders safely by matching account email, category slug, and product name. |
| The PDO connection and associative rows are used directly in each page. | `User`, `Category`, `Product`, `Order`, and `OrderItem` are Eloquent models. | Relationships describe users' orders, categories' products, orders' items, and products' order items. |
| Each PHP page checks `$_SERVER['REQUEST_METHOD']` and dispatches its own POST logic. | `routes/web.php` maps named URLs and HTTP verbs to controller methods. | Laravel route model binding, CSRF middleware, and HTTP method spoofing handle common request plumbing. |
| `includes/bootstrap.php` starts a PHP session; `login.php` stores a custom `$_SESSION['user']`. | Laravel's session guard authenticates the Eloquent `User` model. | The model maps Laravel's password check to the retained `password_hash` column; the session ID is regenerated after login. |
| `require_login()` and `require_role('admin')` protect pages. | `auth`, `guest`, `admin`, and `customer` middleware protect route groups. | Authorization is applied before protected controller actions run. |
| Each page validates `$_POST` and renders error strings. | Controllers use `$request->validate()` and Laravel's validation error bag. | Validation failures return to the form with field errors and escaped old input. |
| PHP files include header/footer templates and use `e()` for HTML escaping. | Blade views extend `layouts/app.blade.php`. | Blade escapes `{{ }}` output and the shared layout holds the Bootstrap navigation and footer. |
| Static CSS, placeholder SVG, and uploaded images live under `assets/`. | Assets are retained under `public/assets/`; uploads keep the `assets/uploads/products/` URL prefix. | Existing image paths continue to resolve, and uploads use server-generated names and image validation. |

## Tables, roles, and store behavior retained

- `users` retains `full_name`, unique email, `password_hash`, and the `admin` / `customer` roles.
- `categories` retains its unique name, slug, and description.
- `products` retains category, brand, descriptions, multiline specifications, PHP price, stock, image path, and timestamps.
- `orders` retains the customer, shipping address, `COD` / `GCash` / `Card` payment choices, status, and creation time.
- `order_items` retains product references and snapshots of product name, quantity, and unit price.
- Checkout locks product rows in a transaction, checks stock, creates the order and snapshots, and decrements stock atomically. Canceling an order restores stock; reopening a cancelled order reserves it again only when stock is sufficient.
- Admin users can view sales metrics, create/update/delete products, upload product images, and change order status. Products already referenced by an order remain protected from deletion.
- Customer users can register, sign in, browse/search/filter the catalog, maintain a session cart, check out, and view their own order history.

## Development process comparison

In the core PHP version, developers edit SQL, PDO calls, request checks, validation, session handling, HTML, and redirects across page scripts. Security practices such as parameter binding, CSRF verification, output escaping, and role checks are implemented and repeated manually.

In Laravel, developers first define the schema and sample data as migrations and seeders. Eloquent models then express table identity and relationships. Named routes connect HTTP requests to focused controllers, middleware handles authentication and role checks, and Blade templates render shared presentation. Laravel supplies CSRF verification, session management, password hashing integration, validation redirects, and escaped output through its standard request lifecycle.

The Laravel workflow adds Composer dependencies and Artisan commands, but gives the application a consistent structure for schema changes, local setup, and future feature work. The supplied test suite exercises registration/login, catalog and cart behavior, checkout and order history, admin product CRUD, role restrictions, and inventory changes when orders are cancelled or reopened.

## Local setup

1. Create the `ecommerce_computer_retailing_laravel` database in Laragon/phpMyAdmin if it does not exist.
2. Install dependencies with `composer install` and copy `.env.example` to `.env` if no local `.env` exists.
3. Keep the MySQL settings from `.env.example`, then run `php artisan key:generate`.
4. From this directory, run `php artisan migrate:fresh --seed`.
5. Point the Laragon virtual host/document root at this project's `public` directory, or run `php artisan serve` and open the printed local URL.

Demo accounts are `admin@siliconvault.com` / `admin123` and `user@siliconvault.com` / `user123`.
