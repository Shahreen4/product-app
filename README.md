# product-app

# Product Management Web Application (PHP CRUD)

A simple, responsive Product Management Web Application built with **PHP, MySQL, Bootstrap 5, jQuery, and jQuery DataTables**.

## Features
- **Public Landing Page (`index.php`)**: Displays all available products dynamically from the MySQL database with images, prices, and descriptions.
- **Admin Authentication (`login.php` & `logout.php`)**: Session-based login system using a hardcoded admin account in the database (no public registration page).
- **Protected Admin Dashboard (`admin.php`)**: Accessible only after login. Includes a **jQuery DataTable** with search, sorting, and pagination.
- **Inline Add & CRUD Operations**: Add new products directly via an inline form row, edit existing products, and delete records with live updates reflected on the public landing page.
- **Local Image Uploads (`uploads/`)**: Supports uploading product images directly from the computer and storing them in the `uploads/` folder.
- **Bootstrap-Only Styling**: Clean UI built strictly using `bootstrap.min.css` (no custom `style.css` file).

## Folder Structure
```text
product_app/
├── css/
│   └── bootstrap.min.css
├── js/
│   ├── jquery.min.js
│   ├── bootstrap.bundle.min.js
│   └── app.js
├── uploads/
├── admin.php
├── database.sql
├── db.php
├── index.php
├── login.php
└── logout.php