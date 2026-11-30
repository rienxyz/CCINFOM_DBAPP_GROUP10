<?php
require_once __DIR__ . '/../functions.php';

$where = [];
$params = [];

if ($v = get('order_id'))      { $where[] = "oi.order_id = ?"; $params[] = (int)$v; }
if ($v = get('item_id'))       { $where[] = "oi.item_id = ?"; $params[] = (int)$v; }
if ($v = get('restaurant_id')) { $where[] = "mi.restaurant_id = ?"; $params[] = (int)$v; }
if ($v = get('date_from'))     { $where[] = "DATE(o.order_timestamp) >= ?"; $params[] = $v; }
if ($v = get('date_to'))       { $where[] = "DATE(o.order_timestamp) <= ?"; $params[] = $v; }

$sql = "SELECT oi.*, mi.item_name, mi.restaurant_id, r.restaurant_name,
               o.order_timestamp, o.order_status
        FROM Order_Item oi
        JOIN Menu_Item mi      ON oi.item_id  = mi.item_id
        JOIN Restaurant r      ON mi.restaurant_id = r.restaurant_id
        JOIN customer_order o  ON oi.order_id = o.order_id";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY o.order_timestamp DESC, oi.order_item_id";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$restaurants = $pdo->query("SELECT restaurant_id, restaurant_name FROM Restaurant ORDER BY restaurant_name")->fetchAll();

include __DIR__ . '/../header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2>Order Items</h2>
  <span class="text-muted small">
    Order Items are created via Place Food Order; quantity/removal only while parent order is pending.
  </span>
</div>

<form class="row g-2 mb-3 bg-white p-3 rounded shadow-sm" method="get">
  <div class="col-md-2"><input type="number" name="order_id" class="form-control"
       placeholder="Order #" value="<?= h(get('order_id')) ?>"></div>
  <div class="col-md-2"><input type="number" name="item_id" class="form-control"
       placeholder="Item #" value="<?= h(get('item_id')) ?>"></div>
  <div class="col-md-3">
    <select class="form-select" name="restaurant_id">
      <option value="">All restaurants</option>
      <?php foreach ($restaurants as $r): ?>
        <option value="<?= $r['restaurant_id'] ?>" <?= get('restaurant_id')==$r['restaurant_id']?'selected':'' ?>>
          <?= h($r['restaurant_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2"><input type="date" name="date_from" class="form-control"
       value="<?= h(get('date_from')) ?>" title="From"></div>
  <div class="col-md-2"><input type="date" name="date_to" class="form-control"
       value="<?= h(get('date_to')) ?>" title="To"></div>
  <div class="col-md-1"><button class="btn btn-secondary w-100">Go</button></div>
</form>

<table class="table table-striped table-hover bg-white">
  <thead class="table-dark">
    <tr><th>Line #</th><th>Order</th><th>Item</th><th>Restaurant</th>
        <th class="text-end">Qty</th><th class="text-end">Unit ₱</th>
        <th class="text-end">Line Total</th><th>Order Status</th><th>Actions</th></tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= $r['order_item_id'] ?></td>
      <td><a href="/food_delivery/orders/view.php?id=<?= $r['order_id'] ?>">#<?= $r['order_id'] ?></a></td>
      <td><?= h($r['item_name']) ?></td>
      <td><?= h($r['restaurant_name']) ?></td>
      <td class="text-end"><?= $r['quantity'] ?></td>
      <td class="text-end">₱<?= number_format($r['unit_price'],2) ?></td>
      <td class="text-end">₱<?= number_format($r['line_total'],2) ?></td>
      <td><?= $r['order_status'] ?></td>
      <td>
        <a class="btn btn-sm btn-info" href="view.php?id=<?= $r['order_item_id'] ?>">View</a>
        <?php if ($r['order_status'] === 'pending'): ?>
          <a class="btn btn-sm btn-warning" href="edit.php?id=<?= $r['order_item_id'] ?>">Qty</a>
          <form method="post" action="delete.php" class="d-inline"
                onsubmit="return confirm('Remove this line? Stock will be restored and totals recalculated.')">
            <input type="hidden" name="id" value="<?= $r['order_item_id'] ?>">
            <button class="btn btn-sm btn-danger">Remove</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
    <tr><td colspan="9" class="text-center text-muted">No order items found.</td></tr>
  <?php endif; ?>
  </tbody>
</table>

<?php include __DIR__ . '/../footer.php'; ?>