# SiliconVault Laravel

SiliconVault is the Laravel MVC migration of the original PHP 8+ and PDO computer parts shop. It uses Laravel 13, PHP 8.3+, MySQL/MariaDB, Eloquent, Blade, and Bootstrap 5.

## Run locally with Laragon

1. Create a MySQL database named `ecommerce_computer_retailing_laravel` in Laragon or phpMyAdmin.
2. Run `composer install` in this folder. Copy `.env.example` to `.env` if needed and keep its MySQL settings for a default Laragon root account.
3. Run `php artisan key:generate`.
4. Run `php artisan migrate:fresh --seed` to create all tables and load demo accounts, six hardware categories, and ten products.
5. Run `php artisan test` to verify the customer and admin flows.
6. Point a Laragon virtual host at this project's `public` folder, or run `php artisan serve`.

The default test accounts are:

| Role | Email | Password |
| --- | --- | --- |
| Admin | admin@siliconvault.com | admin123 |
| Customer | user@siliconvault.com | user123 |

See [MIGRATION_COMPARISON.md](MIGRATION_COMPARISON.md) for the core PHP to Laravel architecture mapping and feature coverage.
