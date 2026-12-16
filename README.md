# IronForge Fitness

A gym equipment online store with an admin panel, built with PHP, MySQL, HTML, CSS and JavaScript.

**Author:** Hadi ul Hassan (70176300), The University of Lahore

## Features
- Store: search, categories, pagination, product variations, reviews, related products
- Cart and checkout: promo codes (IRON10, FORGE15), shipping and billing details, form validation
- Accounts: register, login, profile, password reset, order history, tracking, reorder
- Admin: dashboard, orders, products, categories, customers, reviews, analytics

## Run locally (XAMPP)
1. Copy this folder to `C:\xampp\htdocs\IronForge`.
2. Start Apache and MySQL.
3. In phpMyAdmin, import `database/ironforge.sql`.
4. Open `http://localhost/IronForge/` (admin: `/admin/`).

Demo logins are for local testing only: `admin@ironforge.pk` and `ahmed.raza@example.com`, password `Admin@123`.

## Live hosting
Import `database/ironforge_hosting.sql`, copy `config.local.example.php` to `config.local.php`, add your database details, upload the files, then change the demo passwords.

## Security
Password hashing, prepared statements, output escaping, CSRF tokens, login limits, upload validation, and transactions with row locks for stock.

## Limitations
Demo payments only (no gateway). Password reset checks personal details instead of sending email.
