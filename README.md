# 🚚 FAST COURIER – Courier Management System
PHP 7.3+ (also 8.x) + MySQL/MariaDB + HTML5/CSS3/JavaScript. Runs on XAMPP. Navy blue & white, responsive (works on phones).

## 1. Folder structure
```
fast-courier/
├── index.php          Home page + public tracking box
├── register.php       Customer registration
├── login.php / logout.php
├── dashboard.php      Cards + recent packages (admin/employee/customer views)
├── module.php         Engine for: employees, customers, packages, vehicles, deliveries, payments
├── check.php          Setup check page (delete after use)
├── track.php          Public delivery tracking (progress steps)
├── reports.php        Reports + CSV export + print (admin)
├── users.php          User accounts & roles (admin)
├── config/config.php  Database settings + secure session setup
├── includes/          core.php (security helpers, layout) + modules.php (module definitions)
├── assets/css, js     Styles and scripts
├── database/fast_courier.sql   Tables, relationships, demo data
└── tests/test_app.py  Automated test script (77 checks)
```

## 2. Install with XAMPP (Windows)
1. Install XAMPP (PHP 7.3 or newer). Open **XAMPP Control Panel** → click **Start** for **Apache** and **MySQL**.
2. Copy the folder `fast-courier` into `C:\xampp\htdocs\` (final path must be `C:\xampp\htdocs\fast-courier\index.php` – NOT `fast-courier\fast-courier\index.php`; if you unzip and get a double folder, move the inner one up).
3. Open **http://localhost/phpmyadmin** → click **Import** → choose `database/fast_courier.sql` → **Go**.
   (This creates the database `fast_courier`, 7 tables and demo data.)
4. Open `config/config.php` in **VS Code**. XAMPP defaults (user `root`, empty password) already work. If you set a MySQL password, put it in `DB_PASS`.
5. Open **http://localhost/fast-courier/check.php** – every line should say OK (it checks PHP version, MySQL driver and database). Then open **http://localhost/fast-courier/** 🎉 and delete `check.php`.

### Demo accounts (change these passwords before real use!)
| Role | Email | Password |
|---|---|---|
| Admin | admin@fastcourier.com | Admin@123 |
| Employee | employee@fastcourier.com | Employee@123 |
| Customer | customer@fastcourier.com | Customer@123 |
Demo tracking number: `FC-DEMO0001`

## 3. Who can do what (role-based access)
| Module | Admin | Employee | Customer |
|---|---|---|---|
| Employees, Users, Reports | full | ❌ | ❌ |
| Customers | full | add/edit | ❌ |
| Packages | full | add/edit | add + view **own only** |
| Vehicles | full | view | ❌ |
| Deliveries | full | add/edit | ❌ |
| Payments | full | add/edit | view **own only** |

## 4. How it works
- Customer registers → sends a package (status `pending`, tracking number auto-generated).
- Staff sets the price → creates a **Delivery** (employee + vehicle) → package becomes `assigned`.
- Updating the delivery to `in_transit` / `delivered` updates the package status automatically (and the delivery time).
- Staff records a **Payment**; customers see their own payments. Anyone can track with the tracking number.

## 5. Security built in
Passwords hashed with `password_hash` (bcrypt) · PDO **prepared statements** (SQL injection protection) · CSRF token on every form · output escaping (XSS) · server-side validation of all inputs and dropdown values · role checks on every page and action · session ID regenerated on login, HttpOnly + SameSite cookies, 30-minute idle timeout · login lock for 60 s after 5 wrong attempts · `.htaccess` blocks web access to `config/`, `includes/`, `database/` · CSV export protected against formula injection.

## 6. Testing
**Automatic** (needs Python 3): `python tests/test_app.py http://localhost/fast-courier`
It checks public pages, login/CSRF/SQL-injection, registration, CRUD for every module, validation, delivery→package sync, payments, reports/CSV, foreign-key protection, and role restrictions. Expected last line: `RESULT: 77 passed, 0 failed`.

**Manual checklist**
1. Register a new customer → login → "Send a new package" → see tracking number.
2. Login as admin → Deliveries → Add → choose that package, an employee and a vehicle → Save.
3. Edit the delivery → status `delivered` → open Track → all 4 steps ticked.
4. Payments → Add → status `paid` → Dashboard "Revenue" increases.
5. Reports → download CSV files → Print.
6. Login as customer → try `module.php?m=employees` → must show **403**.

## 7. Troubleshooting
- *Database error / blank page*: MySQL not started in XAMPP, or database not imported. Temporarily edit `DEBUG` in `config/config.php` to `true` to see errors.
- *Page not found*: the folder name in `htdocs` must be `fast-courier`.
- *Port 80 busy (Skype/IIS)*: change Apache port in XAMPP (Config → httpd.conf) and use `http://localhost:8080/fast-courier/`.

## 8. Muri make (Kinyarwanda)
1. Fungura XAMPP, ukande **Start** kuri Apache na MySQL. 2. Shyira ububiko `fast-courier` muri `htdocs`. 3. Muri phpMyAdmin, **Import** dosiye `database/fast_courier.sql`. 4. Fungura **http://localhost/fast-courier/**. Injira nka admin ukoresheje imeri n'ijambo ry'ibanga biri hejuru, hanyuma uhindure ijambo ry'ibanga.
