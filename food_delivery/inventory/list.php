<?php
require_once __DIR__ . '/../functions.php';

$where = [];
$params = [];

if ($v = get('item_id'))       { $where[] = "il.item_id = ?";       $params[] = (int)$v; }
if ($v = get('restaurant_id')) { $where[] = "mi.restaurant_id = ?"; $params[] = (int)$v; }
if ($v = get('date_from'))     { $where[] = "DATE(il.restock_timestamp) >= ?"; $params[] = $v; }
if ($v = get('date_to'))       { $where[] = "DATE(il.restock_timestamp) <= ?"; $params[] = $v; }
if (($v = get('min_qty')) !== null && $v !== '') {
    $where[] = "il.quantity_added >= ?"; $params[] = (int)$v;
}

$sql = "SELECT il.*, mi.item_name, mi.restaurant_id, r.restaurant_name
        FROM Inventory_Log il
        JOIN Menu_Item mi  ON il.item_id      = mi.item_id
        JOIN Restaurant r  ON mi.restaurant_id = r.restaurant_id";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY il.restock_timestamp DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$restaurants = $pdo->query("SELECT restaurant_id, restaurant_name FROM Restaurant ORDER BY restaurant_name")->fetchAll();

include __DIR__ . '/../header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2>Inventory Log</h2>
  <a href="/food_delivery/transactions/restock.php" class="btn btn-primary">+ Restock Item</a>
</div>
<p class="text-muted small">
  Inventory log records are <b>immutable</b>: they cannot be edited or deleted.
  New entries are created only through the Restock Menu Item transaction.
</p>

<form class="row g-2 mb-3 bg-white p-3 rounded shadow-sm" method="get">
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
  <div class="col-md-2"><input type="number" min="0" name="min_qty" class="form-control"
       placeholder="Min qty added" value="<?= h(get('min_qty')) ?>"></div>
  <div class="col-md-1"><button class="btn btn-secondary w-100">Go</button></div>
</form>

<table class="table table-striped table-hover bg-white">
  <thead class="table-dark">
    <tr><th>#</th><th>Timestamp</th><th>Restaurant</th><th>Item</th>
        <th class="text-end">Prev</th><th class="text-end">Added</th>
        <th class="text-end">New</th><th>Remarks</th><th></th></tr>
  </thead>
  <tbody>
  <?php foreach ($logs as $l): ?>
    <tr>
      <td><?= $l['log_id'] ?></td>
      <td><?= h($l['restock_timestamp']) ?></td>
      <td><?= h($l['restaurant_name']) ?></td>
      <td><?= h($l['item_name']) ?></td>
      <td class="text-end"><?= $l['previous_stock'] ?></td>
      <td class="text-end text-success fw-bold">+<?= $l['quantity_added'] ?></td>
      <td class="text-end"><?= $l['new_stock'] ?></td>
      <td><?= h($l['remarks'] ?? '—') ?></td>
      <td><a class="btn btn-sm btn-info" href="view.php?id=<?= $l['log_id'] ?>">View</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$logs): ?>
    <tr><td colspan="9" class="text-center text-muted">No inventory logs found.</td></tr>
  <?php endif; ?>
  </tbody>
</table>

<?php include __DIR__ . '/../footer.php'; ?>