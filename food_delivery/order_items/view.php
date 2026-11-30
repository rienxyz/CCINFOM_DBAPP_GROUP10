<?php
require_once __DIR__ . '/../functions.php';

$id = (int) get('id');
$stmt = $pdo->prepare(
    "SELECT oi.*, mi.item_name, r.restaurant_name
     FROM Order_Item oi
     JOIN Menu_Item mi ON oi.item_id = mi.item_id
     JOIN Restaurant r ON mi.restaurant_id = r.restaurant_id
     WHERE oi.order_item_id = ?");
$stmt->execute([$id]);
$r = $stmt->fetch();
if (!$r) { flash('error', "Order item not found."); redirect('list.php'); }

include __DIR__ . '/../header.php';
?>
<h2>Order Item #<?= $r['order_item_id'] ?></h2>
<div class="card"><div class="card-body">
  <p class="mb-1"><b>Item:</b> <?= h($r['item_name']) ?> (<?= h($r['restaurant_name']) ?>)</p>
  <p class="mb-1"><b>Quantity:</b> <?= $r['quantity'] ?></p>
  <p class="mb-1"><b>Unit Price:</b> ₱<?= number_format($r['unit_price'],2) ?></p>
  <p class="mb-1"><b>Line Total:</b> ₱<?= number_format($r['line_total'],2) ?></p>
  <p class="mb-0"><b>Parent Order:</b>
    <a href="/food_delivery/orders/view.php?id=<?= $r['order_id'] ?>">#<?= $r['order_id'] ?></a></p>
</div></div>
<a href="list.php" class="btn btn-secondary mt-3">← Back</a>

<?php include __DIR__ . '/../footer.php'; ?>