<?php
require_once __DIR__ . '/../functions.php';

$where = [];
$params = [];

if ($v = get('order_status'))  { $where[] = "o.order_status = ?"; $params[] = $v; }
if ($v = get('customer_id'))   { $where[] = "o.customer_id = ?";  $params[] = (int)$v; }
if ($v = get('restaurant_id')) { $where[] = "o.restaurant_id = ?"; $params[] = (int)$v; }
if ($v = get('rider_id'))      { $where[] = "o.rider_id = ?";      $params[] = (int)$v; }
if ($v = get('date_from'))     { $where[] = "DATE(o.order_timestamp) >= ?"; $params[] = $v; }
if ($v = get('date_to'))       { $where[] = "DATE(o.order_timestamp) <= ?"; $params[] = $v; }

$sql = "SELECT o.*, c.first_name AS cust_first, c.last_name AS cust_last,
               r.restaurant_name, d.first_name AS rider_first, d.last_name AS rider_last
        FROM customer_order o
        JOIN Customer c       ON o.customer_id   = c.customer_id
        JOIN Restaurant r     ON o.restaurant_id = r.restaurant_id
        JOIN Delivery_Rider d ON o.rider_id      = d.rider_id";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY o.order_timestamp DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Dropdown sources
$customers   = $pdo->query("SELECT customer_id, first_name, last_name FROM Customer ORDER BY last_name")->fetchAll();
$restaurants = $pdo->query("SELECT restaurant_id, restaurant_name FROM Restaurant ORDER BY restaurant_name")->fetchAll();
$riders      = $pdo->query("SELECT rider_id, first_name, last_name FROM Delivery_Rider ORDER BY last_name")->fetchAll();

include __DIR__ . '/../header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2>Orders</h2>
  <a href="/food_delivery/transactions/place_order.php" class="btn btn-primary">+ Place Order</a>
</div>

<form class="row g-2 mb-3 bg-white p-3 rounded shadow-sm" method="get">
  <div class="col-md-2">
    <select class="form-select" name="order_status">
      <option value="">Any status</option>
      <?php foreach (['pending','preparing','delivered','cancelled'] as $s): ?>
        <option <?= get('order_status')===$s?'selected':'' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2">
    <select class="form-select" name="customer_id">
      <option value="">Any customer</option>
      <?php foreach ($customers as $c): ?>
        <option value="<?= $c['customer_id'] ?>" <?= get('customer_id')==$c['customer_id']?'selected':'' ?>>
          <?= h($c['first_name'].' '.$c['last_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2">
    <select class="form-select" name="restaurant_id">
      <option value="">Any restaurant</option>
      <?php foreach ($restaurants as $r): ?>
        <option value="<?= $r['restaurant_id'] ?>" <?= get('restaurant_id')==$r['restaurant_id']?'selected':'' ?>>
          <?= h($r['restaurant_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2">
    <select class="form-select" name="rider_id">
      <option value="">Any rider</option>
      <?php foreach ($riders as $r): ?>
        <option value="<?= $r['rider_id'] ?>" <?= get('rider_id')==$r['rider_id']?'selected':'' ?>>
          <?= h($r['first_name'].' '.$r['last_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-1"><input type="date" name="date_from" class="form-control" value="<?= h(get('date_from')) ?>" title="From"></div>
  <div class="col-md-1"><input type="date" name="date_to"   class="form-control" value="<?= h(get('date_to')) ?>"   title="To"></div>
  <div class="col-md-2"><button class="btn btn-secondary w-100">Filter</button></div>
</form>

<table class="table table-striped table-hover bg-white">
  <thead class="table-dark">
    <tr>
      <th>#</th><th>Date</th><th>Customer</th><th>Restaurant</th><th>Rider</th>
      <th class="text-end">Total</th><th>Status</th><th>Actions</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($orders as $o): ?>
    <?php
      $badge = [
        'pending'=>'warning','preparing'=>'info',
        'delivered'=>'success','cancelled'=>'secondary'
      ][$o['order_status']] ?? 'secondary';
    ?>
    <tr>
      <td><?= $o['order_id'] ?></td>
      <td><?= h($o['order_timestamp']) ?></td>
      <td><?= h($o['cust_first'].' '.$o['cust_last']) ?></td>
      <td><?= h($o['restaurant_name']) ?></td>
      <td><?= h($o['rider_first'].' '.$o['rider_last']) ?></td>
      <td class="text-end">₱<?= number_format($o['total_amount'],2) ?></td>
      <td><span class="badge bg-<?= $badge ?>"><?= $o['order_status'] ?></span></td>
      <td>
        <a class="btn btn-sm btn-info" href="view.php?id=<?= $o['order_id'] ?>">View</a>
        <?php if ($o['order_status'] === 'pending'): ?>
          <a class="btn btn-sm btn-warning" href="edit.php?id=<?= $o['order_id'] ?>">Edit</a>
          <form method="post" action="cancel.php" class="d-inline"
                onsubmit="return confirm('Cancel this order? Stock, points, and rider will be restored.')">
            <input type="hidden" name="id" value="<?= $o['order_id'] ?>">
            <button class="btn btn-sm btn-danger">Cancel</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$orders): ?>
    <tr><td colspan="8" class="text-center text-muted">No orders found.</td></tr>
  <?php endif; ?>
  </tbody>
</table>

<?php include __DIR__ . '/../footer.php'; ?>