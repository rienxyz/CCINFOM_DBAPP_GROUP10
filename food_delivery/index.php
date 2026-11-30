<?php
require_once __DIR__ . '/functions.php';

// ==========================================
// 1. FETCH DASHBOARD STATISTICS
// ==========================================
$rev_sql = "SELECT COALESCE(SUM(p.amount_paid), 0.00) AS revenue
            FROM Payment p
            JOIN customer_order o ON p.order_id = o.order_id
            WHERE p.payment_status = 'paid' 
              AND o.order_status = 'delivered'
              AND YEAR(o.order_timestamp) = YEAR(CURRENT_DATE())
              AND MONTH(o.order_timestamp) = MONTH(CURRENT_DATE())";
$revenue_this_month = $pdo->query($rev_sql)->fetchColumn();

$orders_today = $pdo->query("SELECT COUNT(*) FROM customer_order WHERE DATE(order_timestamp) = CURRENT_DATE()")->fetchColumn();
$in_progress = $pdo->query("SELECT COUNT(*) FROM customer_order WHERE order_status IN ('pending', 'preparing')")->fetchColumn();
$unpaid = $pdo->query("SELECT COUNT(*) FROM Payment WHERE payment_status = 'unpaid'")->fetchColumn();
$low_stock = $pdo->query("SELECT COUNT(*) FROM Menu_Item WHERE stock_quantity <= reorder_level")->fetchColumn();


// ==========================================
// 2. FETCH TABLE DATA
// ==========================================
$recent_orders = $pdo->query("SELECT o.order_id, c.first_name, c.last_name, r.restaurant_name, o.total_amount, o.order_status
                      FROM customer_order o
                      JOIN Customer c ON o.customer_id = c.customer_id
                      JOIN Restaurant r ON o.restaurant_id = r.restaurant_id
                      ORDER BY o.order_timestamp DESC LIMIT 5")->fetchAll();

$low_stock_items = $pdo->query("SELECT mi.item_id, mi.item_name, r.restaurant_name, mi.stock_quantity, mi.reorder_level
                        FROM Menu_Item mi
                        JOIN Restaurant r ON mi.restaurant_id = r.restaurant_id
                        WHERE mi.stock_quantity <= mi.reorder_level
                        ORDER BY mi.stock_quantity ASC LIMIT 5")->fetchAll();

include __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 mt-2">
    <h2 class="fw-bold m-0 text-dark">Dashboard</h2>
</div>

<!-- TOP STATS CARDS -->
<div class="row g-3 mb-5">
    <!-- Revenue Card -->
    <div class="col-md-3">
        <div class="card text-white shadow-sm h-100 border-0 bg-primary">
            <div class="card-body">
                <div class="text-uppercase small fw-bold mb-2 opacity-75">Revenue This Month</div>
                <h3 class="fw-bold mb-1">₱<?= number_format($revenue_this_month, 2) ?></h3>
                <small class="opacity-75">Delivered & paid orders only</small>
            </div>
        </div>
    </div>

    <!-- Orders Card -->
    <div class="col-md-3">
        <div class="card text-white shadow-sm h-100 border-0 bg-success">
            <div class="card-body">
                <div class="text-uppercase small fw-bold mb-2 opacity-75">Orders Today</div>
                <h3 class="fw-bold mb-1"><?= $orders_today ?></h3>
                <small class="opacity-75"><?= $in_progress ?> in progress</small>
            </div>
        </div>
    </div>

    <!-- Unpaid Card -->
    <div class="col-md-3">
        <div class="card text-dark shadow-sm h-100 border-0 bg-warning">
            <div class="card-body">
                <div class="text-uppercase small fw-bold mb-2 opacity-75">Unpaid Payments</div>
                <h3 class="fw-bold mb-1"><?= $unpaid ?></h3>
                <a href="transactions/process_payment.php" class="text-dark text-decoration-none small fw-bold">View &rarr;</a>
            </div>
        </div>
    </div>

    <!-- Low Stock Card -->
    <div class="col-md-3">
        <div class="card text-white shadow-sm h-100 border-0 bg-danger">
            <div class="card-body">
                <div class="text-uppercase small fw-bold mb-2 opacity-75">Low-Stock Items</div>
                <h3 class="fw-bold mb-1"><?= $low_stock ?></h3>
                <a href="menu_items/list.php?low_stock=1" class="text-white text-decoration-none small fw-bold">Restock &rarr;</a>
            </div>
        </div>
    </div>
</div>

<!-- QUICK ACTION BUTTONS -->
<div class="d-flex gap-2 mb-5">
    <a href="transactions/place_order.php" class="btn btn-primary fw-bold px-4 py-2 shadow-sm">+ Place Order</a>
    <a href="transactions/complete_delivery.php" class="btn btn-info text-white fw-bold px-4 py-2 shadow-sm">Complete Delivery</a>
    <a href="transactions/process_payment.php" class="btn btn-success fw-bold px-4 py-2 shadow-sm">Process Payment</a>
    <a href="transactions/restock.php" class="btn btn-warning text-dark fw-bold px-4 py-2 shadow-sm">Restock Item</a>
</div>

<!-- BOTTOM TABLES -->
<div class="row g-4">
    <!-- Recent Orders Table -->
    <div class="col-md-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                <h5 class="fw-bold m-0 text-dark">Recent Orders</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <!-- Added table-light to force clean Bootstrap styles -->
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Customer</th>
                                <th>Restaurant</th>
                                <th class="text-end">Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_orders as $o): ?>
                            <tr>
                                <td><?= $o['order_id'] ?></td>
                                <td><?= h($o['first_name'] . ' ' . $o['last_name']) ?></td>
                                <td><?= h($o['restaurant_name']) ?></td>
                                <td class="text-end">₱<?= number_format($o['total_amount'], 2) ?></td>
                                <td>
                                    <?php
                                        $badge = 'secondary';
                                        if ($o['order_status'] == 'delivered') $badge = 'success';
                                        if ($o['order_status'] == 'pending') $badge = 'warning text-dark';
                                        if ($o['order_status'] == 'preparing') $badge = 'info text-dark';
                                        if ($o['order_status'] == 'cancelled') $badge = 'danger';
                                    ?>
                                    <span class="badge bg-<?= $badge ?>"><?= $o['order_status'] ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$recent_orders): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No recent orders.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Low Stock Table -->
    <div class="col-md-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                <h5 class="fw-bold m-0 text-dark">Low Stock Alerts</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th>Restaurant</th>
                                <th class="text-center">Stock</th>
                                <th class="text-center">Reorder At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($low_stock_items as $item): ?>
                            <tr>
                                <td><?= h($item['item_name']) ?></td>
                                <td class="small text-muted"><?= h($item['restaurant_name']) ?></td>
                                <td class="text-center fw-bold text-danger"><?= $item['stock_quantity'] ?></td>
                                <td class="text-center"><?= $item['reorder_level'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$low_stock_items): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">All items are well-stocked.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>