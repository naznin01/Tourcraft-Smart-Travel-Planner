# TourCraft – Travel Planner & Package Booking System

TourCraft is a PHP + MySQL web application for planning and booking tours in Bangladesh
(Cox's Bazar, Sylhet, Bandarban, Sajek, Saint Martin). Customers can browse ready-made
packages or build a custom plan within their budget; admins manage all data from a dashboard.

## 🌐 Live Demo
**Live site:** https://tourcraft.alwaysdata.net

**Demo accounts:** Admin – `admin@tourcraft.com` / *(your admin password)* · Customer – `lina@gmail.com` / *(password)*

> Course project – group of 2: **Fahmida Naznin Lina** and **Irin Sultana Urmi** (see [CONTRIBUTIONS.md](CONTRIBUTIONS.md)).

## Features

**Customer side**
- Register / login / logout (hashed passwords, sessions)
- Browse destinations, hotels, activities and tour packages (with discounts)
- Custom trip planner (destination, hotel, days, people, budget -> estimated cost)
- Book a package, view and cancel bookings (`my_trips.php`)
- Profile management (phone, NID, address)

**Admin side** (`/admin`)
- Dashboard with summary
- Full CRUD for Destinations, Hotels, Activities, Packages, Discounts
- User management and booking management
- CSRF protection on all admin forms

## Technologies
- PHP 8 (PDO, prepared statements, sessions)
- MySQL / MariaDB
- HTML, CSS, JavaScript
- XAMPP / Apache for local run
- draw.io for the ER diagram

## Project structure
```
tourcraft/
├── admin/          # Admin panel (CRUD pages)
├── assets/         # CSS, images, video
├── includes/       # db connection, auth, header, footer, helpers
├── database/       # travel_planner.sql (schema + sample data)
├── docs/           # ER diagram + database schema
├── *.php           # Public pages (index, packages, plan, login, my_trips ...)
├── README.md
└── CONTRIBUTIONS.md
```

## Documentation
- ER diagram: [`docs/tourcraft_er_diagram.drawio`](docs/tourcraft_er_diagram.drawio) (open at https://app.diagrams.net)
- Database schema: [`docs/DATABASE_SCHEMA.md`](docs/DATABASE_SCHEMA.md)
- SQL script: [`database/travel_planner.sql`](database/travel_planner.sql)

## How to run locally (XAMPP)
1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Clone the repo into `htdocs`:
   ```bash
   cd C:/xampp/htdocs
   git clone https://github.com/<username>/tourcraft.git
   ```
3. Open phpMyAdmin (`http://localhost/phpmyadmin`) and create a database named **`travel_planner`**
   (collation `utf8mb4_unicode_ci`).
4. Select that database -> **Import** -> choose `database/travel_planner.sql`.
5. Database user: either create a MySQL user matching `includes/db.php`
   (`tourcraft_admin`, with all privileges on `travel_planner`), **or** edit `includes/db.php`
   to use your own credentials (e.g. `root` with empty password on XAMPP).
6. Open `http://localhost/tourcraft/` in the browser.
7. Admin panel: `http://localhost/tourcraft/admin/` (login with an `ADMIN` account from the `users` table).

## Deploying online (free hosting)
1. Create a free account on [alwaysdata](https://www.alwaysdata.com/) (or any PHP + MySQL host).
2. Create a MySQL database in the hosting panel and import `database/travel_planner.sql` via phpMyAdmin.
3. Upload all project files into the site's web root folder (FTP/SFTP or file manager).
4. Copy `includes/db.local.example.php` to `includes/db.local.php` on the server and enter the hosting DB details.

## Team
| Member | Contribution |
|--------|--------------|
| Fahmida Naznin Lina | Core setup, database script, authentication, home, packages, profile, my trips, README |
| Irin Sultana Urmi | Layout (header/footer), trip planner, about page, full admin CRUD panel, ER diagram and schema docs |

Details: [CONTRIBUTIONS.md](CONTRIBUTIONS.md)
