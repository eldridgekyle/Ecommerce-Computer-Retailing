# SiliconVault — ELI5

## One-sentence version

**SiliconVault is an online toy shop for computer parts** — like Shopee/Lazada, but only for CPU, GPU, RAM, SSD, motherboard, and PSU. Built with plain **PHP + MySQL + Bootstrap 5** (no framework).

## The 3 jobs (like a real shop)

| Folder     | Job in simple words                                                                                                                                         |
| ---------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `pages/`   | 🪟 **The shop display.** What you see. Never talks to the database directly.                                                                                |
| `process/` | 🧑‍💼 **The cashier behind the counter.** Takes your form, checks it, gives instructions, then sends you to another page with a message like *"Saved!"*     |
| `dao/`     | 📓 **The notebook/librarian.** The *only* place allowed to talk to the database. Each file has one job: `UserDAO`, `ProductDAO`, `CategoryDAO`, `OrderDAO`. |

`index.php` just says: *"Go to the marketplace"* and redirects.

## What's stored (5 notebook tables)

1. **Users** — name, email, scrambled password, role (`admin` or `customer`)
2. **Categories** — CPU, GPU, RAM, Storage, Motherboard, PSU
3. **Products** — name, brand, price, stock (how many left), photo, owner
4. **Orders** — who bought, address, payment (COD / GCash / Card), status
5. **Order items** — the shopping list inside each order, with the price *snapshotted* at checkout time (so later price changes don't rewrite history)

## Who can do what

### 👀 Anyone (even not logged in)

- Browse the marketplace, search by name/brand, filter by category
- Open a product page to see specs, price, and stock

### 🛒 Customer (logged in)

- Register / login / logout
- Add things to the cart (kept in the session, like a basket you carry around), change quantities, remove items
- Checkout: give address + payment method → stock goes down automatically
- **My Orders** — track your order: `Pending → Processing → Shipped → Delivered`
- **My Items / Dashboard** — post your *own* parts for sale (with photo upload), edit or delete only your own listings

### 👑 Admin (the shop owner)

- Dashboard: total revenue, number of orders, low-stock warnings, recent orders
- **All Products** — edit/delete *anyone's* product
- **All Orders** — change any order's status. Cancelling an order **puts the stock back**; un-cancelling takes it again (only if there's enough stock)

## One full story: buying a Ryzen CPU

```
You click "Add to cart"  →  cashier (cartprocess) puts it in your basket
You click "Checkout"     →  cashier locks the items, re-checks stock,
                            writes the order + items, subtracts stock — all
                            in ONE transaction (all-or-nothing)
You view "My Orders"     →  librarian (OrderDAO) reads your orders
Admin ships it           →  status changes to Shipped, then Delivered
```

The **transaction lock** matters: if two people try to buy the last item at the same moment, it can't be sold twice — the second one fails safely instead of overselling.

## Safety tricks (in kid words)

- **Passwords scrambled** with `password_hash()` — even the shop owner can't read them. Registration also enforces a complexity regex (the Lab 3 rule, server + browser `pattern=`): 5–20 characters with at least 1 uppercase, 1 lowercase, and 1 number, and no spaces or special characters — so `aaaaaaaa`, `Abc123!`, and `Ab1` are all rejected
- **CSRF token** — a secret handshake code on every form, so another website can't submit forms pretending to be you
- **Prepared statements** — questions to the database are asked safely, so nobody can inject "SQL injection" tricks
- **Photo rules** — only JPG/PNG/WebP, max 3 MB, saved with a random name
- **Regex checks (only 2, both in `dao/helpers.php`)** — price must be digits with up to 2 decimal places (`/^\d{1,10}(\.\d{1,2})?$/D`), and an uploaded image filename must be exactly 32 hex characters + `.jpg`/`.png`/`.webp` before it can be deleted (`/^[a-f0-9]{32}\.(jpg|png|webp)$/`)
- **Ownership checks** — you can only edit/delete *your own* items (`findOwnedById`, `updateOwned`…) unless you're admin

**Demo accounts:** `admin@siliconvault.com / admin123` (owner) and `user@siliconvault.com / user123` (customer who owns the first seeded products).

---

Skipped: line-by-line audit of every page/process file — summary is based on README, schema, DAOs, and helpers.
Risk: demo passwords are in `database/seed.sql` and uploaded images reset on redeploy — rotate the admin password and don't rely on local uploads in production.