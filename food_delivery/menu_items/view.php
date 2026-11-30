<?php
require_once __DIR__ . '/../functions.php';

$id = (int) get('id');
$stmt = $pdo->prepare(
    "SELECT mi.*, r.restaurant_name
     FROM Menu_Item mi JOIN Restaurant r ON mi.restaurant_id = r.restaurant_id
     WHERE mi.item_id = ?");
$stmt->execute([$id]);
$it = $stmt->fetch();
if (!$it) { flash('error', "Menu item not found."); redirect('list.php'); }

$orders = $pdo->prepare(
    "SELECT o.order_id, o.order_timestamp, oi.quantity
     FROM Order_Item oi
     JOIN customer_order o ON oi.order_id = o.order_id
     WHERE oi.item_id = ?
     ORDER BY o.order_timestamp DESC");
$orders->execute([$id]);
$orders = $orders->fetchAll();

include __DIR__ . '/../header.php';
?>
<div class="card mb-4"><div class="card-body">
  <h2><?= h($it['item_name']) ?></h2>
  <p class="mb-1 text-muted"><?= h($it['restaurant_name']) ?> · <?= h($it['category']) ?></p>
  <p class="mb-1"><?= h($it['description'] ?? '') ?></p>
  <p class="mb-1">Price: <b>₱<?= number_format($it['price'],2) ?></b> |
     Stock: <b><?= $it['stock_quantity'] ?></b> (reorder at <?= $it['reorder_level'] ?>) |
     Status: <span class="badge bg-<?= $it['available_status']==='available'?'success':'secondary' ?>">
       <?= $it['available_status'] ?></span></p>
  <p class="mb-0">Last restocked: <?= $it['last_restocked'] ? h($it['last_restocked']) : '—' ?></p>
</div></div>

<h4>Orders Containing This Item (<?= count($orders) ?>)</h4>
<table class="table table-sm bg-white">
  <thead class="table-dark">
    <tr><th>Order #</th><th>Date</th><th class="text-end">Qty</th></tr>
  </thead>
  <tbody>
  <?php foreach ($orders as $o): ?>
    <tr>
      <td><a href="/food_delivery/orders/view.php?id=<?= $o['order_id'] ?>">#<?= $o['order_id'] ?></a></td>
      <td><?= h($o['order_timestamp']) ?></td>
      <td class="text-end"><?= $o['quantity'] ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$orders): ?>
    <tr><td colspan="3" class="text-center text-muted">This item has never been ordered.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
<a href="list.php" class="btn btn-secondary">← Back</a>

<?php include __DIR__ . '/../footer.php'; ?>