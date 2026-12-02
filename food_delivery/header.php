<?php // header.php
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Food Delivery System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/food_delivery/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container-fluid">
    <a class="navbar-brand" href="/food_delivery/index.php">🍔 Food Delivery DB</a>
    
    <div class="navbar-nav flex-wrap">
      <a class="nav-link" href="/food_delivery/index.php">Dashboard</a>
      <a class="nav-link" href="/food_delivery/restaurants/list.php">Restaurants</a>
      <a class="nav-link" href="/food_delivery/customers/list.php">Customers</a>
      <a class="nav-link" href="/food_delivery/riders/list.php">Riders</a>
      <a class="nav-link" href="/food_delivery/menu_items/list.php">Menu Items</a>
      <a class="nav-link" href="/food_delivery/orders/list.php">Orders</a>
      <a class="nav-link" href="/food_delivery/order_items/list.php">Order Items</a>
      <a class="nav-link" href="/food_delivery/payments/list.php">Payments</a>
      <a class="nav-link" href="/food_delivery/inventory/list.php">Inventory</a>
      
      <!-- Reports Dropdown -->
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Reports</a>
        <ul class="dropdown-menu">
          <li><a class="dropdown-item" href="/food_delivery/reports/restaurant_sales.php">Restaurant Sales</a></li>
          <li><a class="dropdown-item" href="/food_delivery/reports/delivery_production.php">Delivery Production</a></li>
          <li><a class="dropdown-item" href="/food_delivery/reports/customer_activity.php">Customer Activity</a></li>
          <li><a class="dropdown-item" href="/food_delivery/reports/popular_items.php">Popular Items</a></li>
        </ul>
      </li>

      <!-- Transactions Dropdown -->
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Transactions</a>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="/food_delivery/transactions/place_order.php">Place Food Order</a></li>
          <li><a class="dropdown-item" href="/food_delivery/transactions/process_payment.php">Process Payment</a></li>
          <li><a class="dropdown-item" href="/food_delivery/transactions/complete_delivery.php">Complete Delivery</a></li>
          <li><a class="dropdown-item" href="/food_delivery/transactions/restock.php">Restock Menu Item</a></li>
        </ul>
      </li>
    </div>
  </div>
</nav>
<main class="container pb-5">
<?php if ($msg = flash('success')): ?>
  <div class="alert alert-success shadow-sm"><?= h($msg) ?></div>
<?php endif; ?>
<?php if ($msg = flash('error')): ?>
  <div class="alert alert-danger shadow-sm"><?= h($msg) ?></div>
<?php endif; ?>