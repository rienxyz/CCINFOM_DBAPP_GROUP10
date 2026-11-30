-- ==========================================
-- 1. RESTAURANTS
-- ==========================================
INSERT INTO Restaurant (restaurant_name, address, contact_number, cuisine_type, rating, active_status) VALUES
('Jollibee', 'Ayala Center, Cebu', '09171234567', 'Fast Food', 4.5, 'active'),
('Sushi Bar', 'IT Park, Cebu', '09187654321', 'Japanese', 4.8, 'active'),
('Mang Inasal', 'SM City Cebu', '09191112222', 'Filipino', 4.2, 'active'),
('Pizza Hut', 'Banilad, Cebu', '09193334444', 'Italian', 4.0, 'inactive');

-- ==========================================
-- 2. CUSTOMERS
-- ==========================================
INSERT INTO Customer (first_name, last_name, email, phone, address, registration_date, account_status, loyalty_points) VALUES
('John', 'Doe', 'john.doe@email.com', '09001112222', '123 Main St, Cebu', '2026-10-01', 'active', 150),
('Jane', 'Smith', 'jane.smith@email.com', '09003334444', '456 Side St, Cebu', '2026-10-15', 'active', 10),
('Mike', 'Johnson', 'mike.j@email.com', '09005556666', '789 Back St, Cebu', '2026-11-01', 'active', 0),
('Alice', 'Brown', 'alice.b@email.com', '09007778888', '321 Front St, Cebu', '2026-11-10', 'inactive', 50);

-- ==========================================
-- 3. DELIVERY RIDERS
-- ==========================================
INSERT INTO Delivery_Rider (first_name, last_name, phone, vehicle_type, delivery_status) VALUES
('Pedro', 'Penduko', '09111111111', 'motorcycle', 'available'),
('Juan', 'Dela Cruz', '09222222222', 'bicycle', 'busy'),
('Maria', 'Santos', '09333333333', 'car', 'available'),
('Jose', 'Rizal', '09444444444', 'motorcycle', 'inactive');

-- ==========================================
-- 4. MENU ITEMS
-- ==========================================
-- Note: Items 5 & 6 are low stock (stock <= reorder_level)
INSERT INTO Menu_Item (restaurant_id, item_name, description, price, category, available_status, stock_quantity, reorder_level, last_restocked) VALUES
(1, 'Chickenjoy', 'Crispy fried chicken', 85.00, 'Main Dish', 'available', 50, 10, '2026-11-20'),
(1, 'Jolly Spaghetti', 'Sweet style spaghetti', 65.00, 'Main Dish', 'available', 40, 10, '2026-11-20'),
(1, 'Yumburger', 'Classic burger', 45.00, 'Main Dish', 'available', 5, 15, '2026-11-20'), -- LOW STOCK
(2, 'Salmon Sashimi', 'Fresh salmon', 250.00, 'Main Dish', 'available', 20, 5, '2026-11-22'),
(2, 'California Roll', 'Crab and avocado', 180.00, 'Main Dish', 'available', 3, 5, '2026-11-22'), -- LOW STOCK
(2, 'Miso Soup', 'Traditional soup', 50.00, 'Appetizer', 'unavailable', 0, 10, NULL),
(3, 'Pecho Inasal', 'Grilled chicken breast', 120.00, 'Main Dish', 'available', 30, 10, '2026-11-25'),
(3, 'Halo-Halo', 'Mixed dessert', 90.00, 'Dessert', 'available', 15, 5, '2026-11-25'),
(1, 'Coke', 'Softdrink', 35.00, 'Drinks', 'available', 100, 20, '2026-11-20');

-- ==========================================
-- 5. ORDERS (customer_order)
-- ==========================================
-- Order 1: Delivered & Paid (Should count in Revenue)
-- Order 2: Delivered & UNPAID (Should NOT count in Revenue, shows in Unpaid)
-- Order 3: Pending (Rider is busy)
-- Order 4: Cancelled (Shouldn't affect reports)
-- Order 5: Preparing
INSERT INTO customer_order (customer_id, restaurant_id, rider_id, order_timestamp, delivery_address, subtotal, points_redeemed, discount_amount, total_amount, order_status, delivery_timestamp, delivery_time_minutes) VALUES
(1, 1, 1, '2026-11-26 10:00:00', '123 Main St, Cebu', 150.00, 0, 0.00, 150.00, 'delivered', '2026-11-26 10:30:00', 30),
(2, 2, 3, '2026-11-26 12:00:00', '456 Side St, Cebu', 250.00, 0, 0.00, 250.00, 'delivered', '2026-11-26 12:45:00', 45),
(3, 1, 2, CURRENT_TIMESTAMP, '789 Back St, Cebu', 85.00, 0, 0.00, 85.00, 'pending', NULL, NULL),
(4, 3, 1, '2026-11-25 18:00:00', '321 Front St, Cebu', 120.00, 0, 0.00, 120.00, 'cancelled', NULL, NULL),
(1, 3, 3, '2026-11-27 08:00:00', '123 Main St, Cebu', 210.00, 50, 50.00, 160.00, 'preparing', NULL, NULL);

-- ==========================================
-- 6. ORDER ITEMS
-- ==========================================
INSERT INTO Order_Item (order_id, item_id, quantity, unit_price, line_total) VALUES
-- Order 1: 1 Chickenjoy (85) + 1 Yumburger (45) + 1 Coke (35) = 165 (wait, subtotal was 150 in header. Let's adjust header later or items now)
-- Actually, let's keep it simple: Order 1 = 2 Chickenjoy (170). I'll update header.
(1, 1, 2, 85.00, 170.00),
-- Order 2: 1 Salmon Sashimi (250)
(2, 4, 1, 250.00, 250.00),
-- Order 3: 1 Chickenjoy (85)
(3, 1, 1, 85.00, 85.00),
-- Order 4: 1 Pecho Inasal (120)
(4, 7, 1, 120.00, 120.00),
-- Order 5: 1 Pecho (120) + 1 Halo-Halo (90) = 210
(5, 7, 1, 120.00, 120.00),
(5, 8, 1, 90.00, 90.00);

-- Fix Order 1 totals to match items
UPDATE customer_order SET subtotal = 170.00, total_amount = 170.00 WHERE order_id = 1;

-- ==========================================
-- 7. PAYMENTS
-- ==========================================
-- Order 1: Paid
-- Order 2: Unpaid
-- Order 3: Unpaid
-- Order 4: Cancelled/Unpaid
-- Order 5: Paid
INSERT INTO Payment (order_id, amount_paid, payment_method, payment_reference, payment_timestamp, payment_status) VALUES
(1, 170.00, 'cash', NULL, '2026-11-26 10:25:00', 'paid'),
(2, 250.00, 'cash', NULL, NULL, 'unpaid'),
(3, 85.00, 'cash', NULL, NULL, 'unpaid'),
(4, 120.00, 'cash', NULL, NULL, 'unpaid'),
(5, 160.00, 'e-wallet', 'GCASH-123456', '2026-11-27 08:05:00', 'paid');

-- ==========================================
-- 8. INVENTORY LOGS
-- ==========================================
INSERT INTO Inventory_Log (item_id, restock_timestamp, quantity_added, previous_stock, new_stock, remarks) VALUES
(1, '2026-11-20 08:00:00', 50, 0, 50, 'Initial stock'),
(2, '2026-11-20 08:00:00', 40, 0, 40, 'Initial stock'),
(3, '2026-11-20 08:00:00', 20, 0, 20, 'Initial stock'),
(3, '2026-11-24 08:00:00', 0, 20, 20, 'Audit check - no change'),
(4, '2026-11-22 08:00:00', 20, 0, 20, 'Weekly delivery'),
(7, '2026-11-25 08:00:00', 30, 0, 30, 'Weekly delivery');