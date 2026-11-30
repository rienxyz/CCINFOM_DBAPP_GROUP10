#  Food Delivery Management System (CCINFOM Group 10)

Welcome to the codebase! This is a Database Application Project for CCINFOM. 
It is built using **PHP (PDO)**, **MySQL**, and **Bootstrap 5**.

---

##  1. How to Setup the App Locally (XAMPP)

To run this project on your computer, follow these exact steps:

1. **Install XAMPP:** If you don't have it, download and install XAMPP.
2. **Move the folder:** Place the entire `food_delivery` folder inside your XAMPP `htdocs` directory.
   * *Windows:* `C:\xampp\htdocs\food_delivery`
   * *Mac:* `/Applications/XAMPP/xamppfiles/htdocs/food_delivery`
3. **Start the servers:** Open XAMPP Control Panel and click **Start** for both **Apache** and **MySQL**.
4. **Create the Database:**
   * Open your browser and go to `http://localhost/phpmyadmin`.
   * Click on **New** on the left sidebar, name the database `food_delivery`, and click **Create**.
5. **Import the Schema:**
   * Select the `food_delivery` database on the left.
   * Go to the **Import** tab.
   * Choose the `schema.sql` file (this creates all 8 empty tables).
   * Click **Go**.
6. **Import the Test Data (Optional but recommended):**
   * Go to the **Import** tab again.
   * Choose the `seed.sql` file (this fills the tables with dummy data so the dashboard isn't empty).
   * Click **Go**.
7. **Run the App:** Open your browser and go to `http://localhost/food_delivery/index.php`.

---

##  2. Project Structure

```text
food_delivery/
├── config.php              # Database connection (PDO)
├── functions.php           # Helper functions (redirect, flash messages, sanitize)
├── header.php              # Shared layout (Navbar, Bootstrap CDN, CSS)
├── footer.php              # Shared footer & JS scripts
├── index.php               # Dashboard (Stats, Recent Orders, Low Stock)
├── schema.sql              # SQL script to create tables
├── seed.sql                # SQL script for dummy test data
│
├── restaurants/            # CRUD for Restaurants
├── customers/              # CRUD for Customers
├── riders/                 # CRUD for Delivery Riders
├── menu_items/             # CRUD for Menu Items
├── orders/                 # View/List for Orders
├── order_items/            # View/List for Order Items
├── payments/               # View/List for Payments
├── inventory/              # View/List for Inventory Logs
│
├── transactions/           # The 4 Main Business Logic Transactions
│   ├── place_order.php
│   ├── complete_delivery.php
│   ├── process_payment.php
│   └── restock.php
│
└── reports/                # The 4 Required Reports
    ├── restaurant_sales.php
    ├── delivery_production.php
    ├── customer_activity.php
    └── popular_items.php
