# Farm2Door (`agro-ecom`)

**Farm2Door** is a direct-to-consumer agricultural e-commerce web application built to empower smallholder farmers in Africa by bridging the gap between producers and consumers.

## Overview

Smallholder farmers often face limited market access due to dependency on intermediaries, low digital literacy, inadequate infrastructure, and financial inclusion barriers that constrain profitability and sustainable income generation. Farm2Door provides a secure, user-friendly, and scalable platform that promotes digital inclusion, enhances market transparency, and helps farmers capture greater value from direct sales.

## Key Features

- **Role-Based Access Control:** Separate workflows and permissions for **Farmers**, **Consumers**, and **Administrators** (`admin/`).
- **User Authentication:** Secure account registration and login system.
- **Product Management:** Detailed listings with image upload support (`uploads/`).
- **Shopping Cart & Checkout:** Seamless checkout process with integrated mobile money payment handling (`payment-callback.php`, `payment-failed.php`).
- **Order Tracking & Favorites:** Track purchases (`my-orders.php`) and save preferred products (`favorites.php`).
- **Reporting:** Built-in report generation (`generate-report.php`).

## Tech Stack

- **Frontend:** HTML, CSS, JavaScript (`styles/`, `scripts/`, `assets/`, `icons/`)
- **Backend:** PHP (`includes/`, `config_files/`)
- **Database:** MySQL (`farm.sql`)
- **Methodology:** Agile Software Development

## Project Structure

```text
agro-ecom/
├── admin/                # Administrator dashboard & management tools
├── assets/               # Static assets
├── config_files/         # App & database configuration files
├── icons/                # UI icons
├── includes/             # Shared PHP includes/helpers
├── logs/                 # Application logs
├── scripts/              # Client-side JavaScript files
├── styles/               # CSS stylesheets
├── uploads/              # Uploaded product/user images
├── farm.sql              # MySQL database schema & seed data
├── favorites.php         # User favorites page
├── generate-report.php   # Report generation script
├── home.php              # Main storefront/home page
├── index.php             # Entry point
├── my-orders.php         # Order history & tracking
├── navbar.php            # Navigation bar component
├── payment-callback.php  # Mobile money payment callback handler
└── payment-failed.php    # Failed payment handling page
```

## Getting Started

### Prerequisites
- A local server environment with **PHP** and **MySQL** (e.g., XAMPP, WAMP, or Laragon)
- A web browser

### Installation

1. **Clone the repository** into your server's web root (e.g., `htdocs/` for XAMPP):
   ```bash
   git clone [https://github.com/jayudo17/agro-ecom.git](https://github.com/jayudo17/agro-ecom.git)
   ```
2. **Import the database:**
   - Open **phpMyAdmin** (or your MySQL client).
   - Create a new database (e.g., `farm`).
   - Import the `farm.sql` file into the newly created database.
3. **Configure the connection:**
   - Check the files inside `config_files/` and update your database credentials and any payment gateway keys as needed.
   - Set `SMTP_USERNAME` and `SMTP_PASSWORD` in the PHP server environment to enable outgoing email. Do not store SMTP credentials in tracked files; email sending will fall back to the existing local backup when these variables are missing.
   - Set `PAYSTACK_PUBLIC_KEY` and `PAYSTACK_SECRET_KEY` in the PHP server environment for payments. Do not store payment keys in tracked files; payment requests and webhooks will fail closed when the secret key is missing.
4. **Run the application:**
   - Start Apache and MySQL, then open `http://localhost/agro-ecom/` in your browser.
