<?php
require_once __DIR__ . '/../functions.php';

$id = (int) get('id');
$stmt = $pdo->prepare(
    "SELECT il.*, mi.item_name, r.restaurant_name
     FROM Inventory_Log il
     JOIN Menu_Item mi ON il.item_id = mi.item_id
     JOIN Restaurant r ON mi.restaurant_id = r.restaurant_id
     WHERE il.log_id = ?");
$stmt->execute([$id]);
$l = $stmt->fetch();
if (!$l) { flash('error', "Inventory log not found."); redirect('list.php'); }

include __DIR__ . '/../header.php';
?>
<h2>Inventory Log #<?= $l['log_id'] ?></h2>
<p class="text-muted small">
  This record is read-only. Inventory log entries are immutable to preserve audit integrity.
</p>
<div class="card"><div class="card-body">
  <p class="mb-1"><b>Item:</b> <?= h($l['item_name']) ?> (<?= h($l['restaurant_name']) ?>)</p>
  <p class="mb-1"><b>Timestamp:</b> <?= h($l['restock_timestamp']) ?></p>
  <p class="mb-1"><b>Previous stock:</b> <?= $l['previous_stock'] ?></p>
  <p class="mb-1"><b>Quantity added:</b> <?= $l['quantity_added'] ?></p>
  <p class="mb-1"><b>New stock:</b> <?= $l['new_stock'] ?></p>
  <p class="mb-0"><b>Remarks:</b> <?= h($l['remarks'] ?? '—') ?></p>
</div></div>
<a href="list.php" class="btn btn-secondary mt-3">← Back</a>

<?php include __DIR__ . '/../footer.php'; ?>