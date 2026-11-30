-- 1. Restaurant
CREATE TABLE Restaurant (
    restaurant_id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_name VARCHAR(100) NOT NULL,
    address VARCHAR(200) NOT NULL,
    contact_number VARCHAR(15) NOT NULL,
    cuisine_type VARCHAR(50) NOT NULL,
    rating DECIMAL(2,1) DEFAULT 0.0 CHECK (rating BETWEEN 0.0 AND 5.0),
    active_status ENUM('active','inactive') DEFAULT 'active',
    UNIQUE KEY uq_rest_name_addr (restaurant_name, address)
);

-- 2. Customer
CREATE TABLE Customer (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    last_name VARCHAR(50) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(15) NOT NULL,
    address VARCHAR(200) NOT NULL,
    registration_date DATE NOT NULL DEFAULT (CURRENT_DATE),
    account_status ENUM('active','inactive') DEFAULT 'active',
    loyalty_points INT DEFAULT 0 CHECK (loyalty_points >= 0)
);

-- 3. Delivery Rider
CREATE TABLE Delivery_Rider (
    rider_id INT AUTO_INCREMENT PRIMARY KEY,
    last_name VARCHAR(50) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    vehicle_type ENUM('motorcycle','bicycle','car') NOT NULL,
    delivery_status ENUM('available','busy','inactive') DEFAULT 'available'
);

-- 4. Menu Item
CREATE TABLE Menu_Item (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    item_name VARCHAR(100) NOT NULL,
    description VARCHAR(255),
    price DECIMAL(8,2) NOT NULL CHECK (price > 0),
    category VARCHAR(50) NOT NULL,
    available_status ENUM('available','unavailable') DEFAULT 'available',
    stock_quantity INT DEFAULT 0 CHECK (stock_quantity >= 0),
    reorder_level INT DEFAULT 5 CHECK (reorder_level >= 0),
    last_restocked DATE,
    FOREIGN KEY (restaurant_id) REFERENCES Restaurant(restaurant_id),
    UNIQUE KEY uq_item_per_rest (restaurant_id, item_name)
);

-- 5. customer_order (ORDER is reserved)
CREATE TABLE customer_order (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    restaurant_id INT NOT NULL,
    rider_id INT NOT NULL,
    order_timestamp DATETIME NOT NULL,
    delivery_address VARCHAR(200) NOT NULL,
    subtotal DECIMAL(10,2) DEFAULT 0 CHECK (subtotal >= 0),
    points_redeemed INT DEFAULT 0 CHECK (points_redeemed >= 0),
    discount_amount DECIMAL(10,2) DEFAULT 0 CHECK (discount_amount >= 0),
    total_amount DECIMAL(10,2) DEFAULT 0,
    order_status ENUM('pending','preparing','delivered','cancelled') DEFAULT 'pending',
    delivery_timestamp DATETIME NULL,
    delivery_time_minutes INT NULL,
    FOREIGN KEY (customer_id) REFERENCES Customer(customer_id),
    FOREIGN KEY (restaurant_id) REFERENCES Restaurant(restaurant_id),
    FOREIGN KEY (rider_id) REFERENCES Delivery_Rider(rider_id)
);

-- 6. Order Item
CREATE TABLE Order_Item (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL CHECK (quantity >= 1),
    unit_price DECIMAL(8,2) NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES customer_order(order_id),
    FOREIGN KEY (item_id) REFERENCES Menu_Item(item_id),
    UNIQUE KEY uq_order_item (order_id, item_id)
);

-- 7. Payment
CREATE TABLE Payment (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL UNIQUE,
    amount_paid DECIMAL(10,2) NOT NULL CHECK (amount_paid >= 0),
    payment_method ENUM('cash','e-wallet','card') NOT NULL,
    payment_reference VARCHAR(50),
    payment_timestamp DATETIME,
    payment_status ENUM('unpaid','paid') DEFAULT 'unpaid',
    FOREIGN KEY (order_id) REFERENCES customer_order(order_id)
);

-- 8. Inventory Log
CREATE TABLE Inventory_Log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    restock_timestamp DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    quantity_added INT NOT NULL CHECK (quantity_added > 0),
    previous_stock INT NOT NULL CHECK (previous_stock >= 0),
    new_stock INT NOT NULL CHECK (new_stock >= 0),
    remarks VARCHAR(255),
    FOREIGN KEY (item_id) REFERENCES Menu_Item(item_id)
);