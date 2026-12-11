# SiliconVault

A computer-parts marketplace built with PHP + MySQL + PDO, in the
`dao / pages / process` structure taught in class (`oopcrud` activity):

```
index.php            entry point → pages/marketplace.php
dao/
  config.php         PDO connection ($db) from environment variables
  helpers.php        session bootstrap + e()/CSRF/flash/auth helpers
  UserDAO.php        users: findByEmail, create (password_hash at call site)
  CategoryDAO.php    categories: all, allForSelect, exists
  ProductDAO.php     products: search, find, byUser, CRUD (+ owned variants)
  OrderDAO.php       orders: transactional checkout, grouping, admin status
pages/               views only — marketplace, product, cart, checkout,
                     login/register, my_orders, dashboard (your posted
                     items), item_form, admin/ (dashboard, products, orders)
process/             form handlers only — validate → DAO → redirect with
                     flash message (login/register/logout, cart, checkout,
                     item create/update/delete, admin product/order)
bootstrap/           Bootstrap 5 CSS/JS + Bootstrap Icons (local files)
assets/css/          custom stylesheet
img/                 product images + uploads/products/
database/            schema.sql + seed.sql
```

Every SQL statement lives in `dao/` as a PDO prepared statement with bound
parameters. Pages never query the database directly; process files never
render HTML.

## Local setup

Requires PHP 8.1+ with `pdo_mysql`, and MySQL/MariaDB.

1. Create the database and import schema + seed:

   ```sh
   mysql -uroot -e "CREATE DATABASE siliconvault_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -uroot siliconvault_db < database/schema.sql
   mysql -uroot siliconvault_db < database/seed.sql
   ```

2. Copy `.env.example` to `.env` and adjust `DB_*` values for your setup
   (under Lerd: `DB_HOST=lerd-mysql`, `DB_USER=root`, `DB_PASSWORD=lerd`).
   On deployed hosts, set these as real environment variables instead.

3. Serve the project root, e.g. `php -S localhost:8000` or your Lerd site,
   and open <http://localhost:8000/>.

## Demo accounts

| Role | Email | Password |
| --- | --- | --- |
| Admin | admin@siliconvault.com | admin123 |
| Customer | user@siliconvault.com | user123 |

The customer account owns seeded products 1–5, visible under **My items**
after signing in. **Rotate the admin password after deploying.**

## Deploying (Railway)

1. Create a project from this repo; Railway builds the `Dockerfile`
   (PHP 8.3 + Apache, docroot = repo root).
2. Add the **MySQL** database template to the project.
3. Set the web service's variables from the MySQL service's reference
   variables: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`.
4. Import `database/schema.sql` + `database/seed.sql` into the MySQL
   service (Railway TCP proxy + a local MySQL client, or the service's
   data tools). Delete the TCP proxy when the import is done.
5. Generate a domain under the web service's Networking settings and set
   its **target port to 80** (Apache's listen port in the Dockerfile) —
   without this the domain returns 502.

Uploaded product images live on the container filesystem and reset on
redeploy; seeded products use the placeholder image.

### InfinityFree fallback

Upload the tree to `htdocs/`, create a MySQL database in the panel, import
`database/schema.sql` then `database/seed.sql` in phpMyAdmin, and put the
panel credentials in the service's environment (or a local-only
`dao/config.php` edit — never commit real passwords).

## Notes

- Passwords are stored only as PHP `password_hash()` hashes; login uses
  `password_verify()` and regenerates the session ID.
- Forms are CSRF-protected; displayed values are escaped with
  `htmlspecialchars()` via `e()`; product images are validated (JPG/PNG/WebP,
  ≤3 MB, random filenames into `img/uploads/products/`).
- Checkout is a single transaction: products are locked `FOR UPDATE`,
  stock re-checked, order + item price snapshots inserted, stock
  decremented. Cancelling an order in Admin → Orders restores stock.
