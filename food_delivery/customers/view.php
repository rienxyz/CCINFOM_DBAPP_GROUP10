<?php
require_once __DIR__ . '/../functions.php';

$id = (int) get('id');
$stmt = $pdo->prepare("SELECT * FROM Customer WHERE customer_id=?");
$stmt->execute([$id]);
$c = $stmt->fetch();
if (!$c) { flash('error', "Customer not found."); redirect('list.php'); }

$hist = $pdo->prepare(
    "SELECT order_id, order_timestamp, total_amount, order_status
     FROM customer_order WHERE customer_id=?
     ORDER BY order_timestamp DESC");
$hist->execute([$id]);
$orders = $hist->fetchAll();

include __DIR__ . '/../header.php';
?>
<div class="card mb-4"><div class="card-body">
  <h2><?= h($c['first_name'].' '.$c['last_name']) ?></h2>
  <p class="mb-1"><?= h($c['email']) ?> · <?= h($c['phone']) ?></p>
  <p class="mb-1"><?= h($c['address']) ?></p>
  <p class="mb-1">Registered: <b><?= h($c['registration_date']) ?></b> |
     Status: <span class="badge bg-<?= $c['account_status']==='active'?'success':'secondary' ?>">
       <?= $c['account_status'] ?></span> |
     Loyalty points: <b><?= $c['loyalty_points'] ?></b></p>
</div></div>

<h4>Order History (<?= count($orders) ?>)</h4>
<table class="table table-sm bg-white">
  <thead class="table-dark">
    <tr><th>#</th><th>Date</th><th class="text-end">Total</th><th>Status</th><th></th></tr>
  </thead>
  <tbody>
  <?php foreach ($orders as $o): ?>
    <tr>
      <td><?= $o['order_id'] ?></td>
      <td><?= h($o['order_timestamp']) ?></td>
      <td class="text-end">₱<?= number_format($o['total_amount'],2) ?></td>
      <td><?= $o['order_status'] ?></td>
      <td><a class="btn btn-sm btn-info"
             href="/food_delivery/orders/view.php?id=<?= $o['order_id'] ?>">View</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$orders): ?>
    <tr><td colspan="5" class="text-center text-muted">No orders yet.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
<a href="list.php" class="btn btn-secondary">← Back</a>

<?php include __DIR__ . '/../footer.php'; ?>