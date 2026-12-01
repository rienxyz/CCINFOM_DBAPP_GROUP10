<?php
require_once __DIR__ . '/../functions.php';

// ==========================================
// 1. READ FILTERS (all optional)
// ==========================================
$start_date    = $_GET['start_date'] ?? '';
$end_date      = $_GET['end_date'] ?? '';
$restaurant_id = $_GET['restaurant_id'] ?? '';
$limit         = (int)($_GET['limit'] ?? 10);
if (!in_array($limit, [5, 10, 20, 50], true)) {
    $limit = 10;
}

// ==========================================
// 2. BUILD QUERY
// Counts every order except cancelled ones.
// ==========================================
$where  = ["o.order_status <> 'cancelled'"];
$params = [];

if ($start_date !== '') {
    $where[] = "DATE(o.order_timestamp) >= :start_date";
    $params[':start_date'] = $start_date;
}
if ($end_date !== '') {
    $where[] = "DATE(o.order_timestamp) <= :end_date";
    $params[':end_date'] = $end_date;
}
if ($restaurant_id !== '') {
    $where[] = "mi.restaurant_id = :restaurant_id";
    $params[':restaurant_id'] = (int)$restaurant_id;
}

$sql = "SELECT mi.item_id,
               mi.item_name,
               mi.category,
               r.restaurant_name,
               SUM(oi.quantity)             AS total_qty,
               COUNT(DISTINCT oi.order_id)  AS order_count,
               SUM(oi.line_total)           AS total_revenue
        FROM Order_Item oi
        JOIN customer_order o ON oi.order_id = o.order_id
        JOIN Menu_Item mi     ON oi.item_id = mi.item_id
        JOIN Restaurant r     ON mi.restaurant_id = r.restaurant_id
        WHERE " . implode(' AND ', $where) . "
        GROUP BY mi.item_id, mi.item_name, mi.category, r.restaurant_name
        ORDER BY total_qty DESC, total_revenue DESC, mi.item_name ASC
        LIMIT $limit";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$restaurants = $pdo->query("SELECT restaurant_id, restaurant_name FROM Restaurant ORDER BY restaurant_name")->fetchAll();

include __DIR__ . '/../header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 mt-2">
    <h2 class="fw-bold m-0 text-dark">Popular Items Report</h2>
</div>

<!-- FILTERS -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-bold">Start Date</label>
                <input type="date" name="start_date" class="form-control" value="<?= h($start_date) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">End Date</label>
                <input type="date" name="end_date" class="form-control" value="<?= h($end_date) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Restaurant</label>
                <select name="restaurant_id" class="form-select">
                    <option value="">All Restaurants</option>
                    <?php foreach ($restaurants as $r): ?>
                        <option value="<?= $r['restaurant_id'] ?>" <?= ((string)$restaurant_id === (string)$r['restaurant_id']) ? 'selected' : '' ?>>
                            <?= h($r['restaurant_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small fw-bold">Top</label>
                <select name="limit" class="form-select">
                    <?php foreach ([5, 10, 20, 50] as $n): ?>
                        <option value="<?= $n ?>" <?= $limit === $n ? 'selected' : '' ?>><?= $n ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary fw-bold">Filter</button>
                <a href="popular_items.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- RESULTS -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
        <h5 class="fw-bold m-0 text-dark">Top <?= $limit ?> Best-Selling Items</h5>
        <small class="text-muted">Based on quantity ordered. Cancelled orders are excluded.</small>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Rank</th>
                        <th>Item</th>
                        <th>Restaurant</th>
                        <th>Category</th>
                        <th class="text-center">Qty Sold</th>
                        <th class="text-center">Orders</th>
                        <th class="text-end">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $rank = 1; foreach ($items as $i): ?>
                    <tr>
                        <td class="fw-bold"><?= $rank++ ?></td>
                        <td><?= h($i['item_name']) ?></td>
                        <td class="small text-muted"><?= h($i['restaurant_name']) ?></td>
                        <td><?= h($i['category']) ?></td>
                        <td class="text-center fw-bold"><?= (int)$i['total_qty'] ?></td>
                        <td class="text-center"><?= (int)$i['order_count'] ?></td>
                        <td class="text-end">₱<?= number_format($i['total_revenue'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$items): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No items found for the selected filters.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
