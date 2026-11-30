<?php
require_once __DIR__ . '/../functions.php';

$id = (int) get('id');
$stmt = $pdo->prepare(
    "SELECT o.*,
            c.first_name AS cust_first, c.last_name AS cust_last,
            c.email AS cust_email, c.phone AS cust_phone,
            r.restaurant_name, r.address AS rest_address,
            d.first_name AS rider_first, d.last_name AS rider_last,
            d.phone AS rider_phone, d.vehicle_type,
            p.payment_id, p.payment_status, p.payment_method,
            p.payment_reference, p.payment_timestamp
     FROM customer_order o
     JOIN Customer c       ON o.customer_id   = c.customer_id
     JOIN Restaurant r     ON o.restaurant_id = r.restaurant_id
     JOIN Delivery_Rider d ON o.rider_id      = d.rider_id
     LEFT JOIN Payment p   ON o.order_id      = p.order_id
     WHERE o.order_id = ?");
$stmt->execute([$id]);
$o = $stmt->fetch();
if (!$o) { flash('error', "Order not found."); redirect('list.php'); }

$items = $pdo->prepare(
    "SELECT oi.*, mi.item_name, mi.category
     FROM Order_Item oi
     JOIN Menu_Item mi ON oi.item_id = mi.item_id
     WHERE oi.order_id = ?
     ORDER BY oi.order_item_id");
$items->execute([$id]);
$items = $items->fetchAll();

include __DIR__ . '/../header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2>Order #<?= $o['order_id'] ?></h2>
  <span class="badge bg-<?= ['pending'=>'warning','preparing'=>'info',
      'delivered'=>'success','cancelled'=>'secondary'][$o['order_status']] ?> fs-5">
    <?= $o['order_status'] ?></span>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-6"><div class="card"><div class="card-body">
    <h5 class="card-title">Customer</h5>
    <p class="mb-1"><?= h($o['cust_first'].' '.$o['cust_last']) ?></p>
    <p class="mb-1 text-muted small"><?= h($o['cust_email']) ?> · <?= h($o['cust_phone']) ?></p>
    <p class="mb-0"><b>Delivery address:</b> <?= h($o['delivery_address']) ?></p>
  </div></div></div>

  <div class="col-md-6"><div class="card"><div class="card-body">
    <h5 class="card-title">Restaurant & Rider</h5>
    <p class="mb-1"><b><?= h($o['restaurant_name']) ?></b></p>
    <p class="mb-1 text-muted small"><?= h($o['rest_address']) ?></p>
    <p class="mb-0">Rider: <?= h($o['rider_first'].' '.$o['rider_last']) ?>
       (<?= h($o['vehicle_type']) ?>) · <?= h($o['rider_phone']) ?></p>
  </div></div></div>
</div>

<h5>Items</h5>
<table class="table table-sm bg-white">
  <thead class="table-dark">
    <tr><th>Item</th><th>Category</th><th class="text-end">Qty</th>
        <th class="text-end">Unit Price</th><th class="text-end">Line Total</th></tr>
  </thead>
  <tbody>
  <?php foreach ($items as $it): ?>
    <tr>
      <td><?= h($it['item_name']) ?></td>
      <td><?= h($it['category']) ?></td>
      <td class="text-end"><?= $it['quantity'] ?></td>
      <td class="text-end">₱<?= number_format($it['unit_price'],2) ?></td>
      <td class="text-end">₱<?= number_format($it['line_total'],2) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr><td colspan="4" class="text-end">Subtotal</td>
        <td class="text-end">₱<?= number_format($o['subtotal'],2) ?></td></tr>
    <tr><td colspan="4" class="text-end">Points redeemed
        (<?= $o['points_redeemed'] ?> pts)</td>
        <td class="text-end">-₱<?= number_format($o['discount_amount'],2) ?></td></tr>
    <tr class="table-dark fw-bold">
        <td colspan="4" class="text-end">Total</td>
        <td class="text-end">₱<?= number_format($o['total_amount'],2) ?></td></tr>
  </tfoot>
</table>

<div class="row g-3">
  <div class="col-md-6"><div class="card"><div class="card-body">
    <h5 class="card-title">Timeline</h5>
    <p class="mb-1"><b>Placed:</b> <?= h($o['order_timestamp']) ?></p>
    <p class="mb-1"><b>Delivered:</b>
        <?= $o['delivery_timestamp'] ? h($o['delivery_timestamp']) : '<em>not yet</em>' ?></p>
    <p class="mb-0"><b>Delivery time:</b>
        <?= $o['delivery_time_minutes'] !== null ? $o['delivery_time_minutes'].' min' : '—' ?></p>
  </div></div></div>

  <div class="col-md-6"><div class="card"><div class="card-body">
    <h5 class="card-title">Payment</h5>
    <?php if ($o['payment_id']): ?>
      <p class="mb-1">Status:
        <span class="badge bg-<?= $o['payment_status']==='paid'?'success':'warning' ?>">
          <?= $o['payment_status'] ?></span></p>
      <p class="mb-1">Method: <?= h($o['payment_method']) ?></p>
      <p class="mb-1">Reference: <?= h($o['payment_reference'] ?? '—') ?></p>
      <p class="mb-0">Paid at: <?= $o['payment_timestamp'] ? h($o['payment_timestamp']) : '—' ?></p>
    <?php else: ?>
      <em class="text-muted">No payment record.</em>
    <?php endif; ?>
  </div></div></div>
</div>

<div class="mt-3">
  <a href="list.php" class="btn btn-secondary">← Back</a>
  <?php if ($o['order_status'] === 'pending'): ?>
    <a href="edit.php?id=<?= $o['order_id'] ?>" class="btn btn-warning">Edit address</a>
  <?php endif; ?>
  <?php if ($o['payment_status'] === 'unpaid'): ?>
    <a href="/food_delivery/transactions/process_payment.php" class="btn btn-success">Process Payment</a>
  <?php endif; ?>
  <?php if (in_array($o['order_status'], ['pending','preparing'])): ?>
    <a href="/food_delivery/transactions/complete_delivery.php" class="btn btn-primary">Complete Delivery</a>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../footer.php'; ?>