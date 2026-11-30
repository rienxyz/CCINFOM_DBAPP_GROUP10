<?php
require_once __DIR__ . '/../functions.php';

$id = (int) get('id');
$stmt = $pdo->prepare(
    "SELECT p.*, o.order_id, o.total_amount, o.order_status, o.order_timestamp,
            c.first_name AS cust_first, c.last_name AS cust_last, c.email,
            r.restaurant_name
     FROM Payment p
     JOIN customer_order o ON p.order_id   = o.order_id
     JOIN Customer c       ON o.customer_id = c.customer_id
     JOIN Restaurant r     ON o.restaurant_id = r.restaurant_id
     WHERE p.payment_id = ?");
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) { flash('error', "Payment not found."); redirect('list.php'); }

include __DIR__ . '/../header.php';
?>
<h2>Payment #<?= $p['payment_id'] ?></h2>
<p class="text-muted">
  Payments are created automatically when an order is placed and can only be
  updated through the <b>Process Payment</b> transaction. Records are never deleted.
</p>

<div class="row g-3">
  <div class="col-md-6"><div class="card"><div class="card-body">
    <h5 class="card-title">Payment</h5>
    <p class="mb-1">Status:
      <span class="badge bg-<?= $p['payment_status']==='paid'?'success':'warning' ?>">
        <?= $p['payment_status'] ?></span></p>
    <p class="mb-1"><b>Amount:</b> ₱<?= number_format($p['amount_paid'],2) ?></p>
    <p class="mb-1"><b>Method:</b> <?= h($p['payment_method']) ?></p>
    <p class="mb-1"><b>Reference:</b> <?= h($p['payment_reference'] ?? '—') ?></p>
    <p class="mb-0"><b>Timestamp:</b>
        <?= $p['payment_timestamp'] ? h($p['payment_timestamp']) : '—' ?></p>
  </div></div></div>

  <div class="col-md-6"><div class="card"><div class="card-body">
    <h5 class="card-title">Order #<?= $p['order_id'] ?></h5>
    <p class="mb-1"><b>Customer:</b> <?= h($p['cust_first'].' '.$p['cust_last']) ?></p>
    <p class="mb-1 text-muted small"><?= h($p['email']) ?></p>
    <p class="mb-1"><b>Restaurant:</b> <?= h($p['restaurant_name']) ?></p>
    <p class="mb-1"><b>Order Total:</b> ₱<?= number_format($p['total_amount'],2) ?></p>
    <p class="mb-1"><b>Order Status:</b> <?= $p['order_status'] ?></p>
    <p class="mb-0"><b>Placed:</b> <?= h($p['order_timestamp']) ?></p>
  </div></div></div>
</div>

<div class="mt-3">
  <a href="list.php" class="btn btn-secondary">← Back</a>
  <a href="/food_delivery/orders/view.php?id=<?= $p['order_id'] ?>" class="btn btn-info">
    View Order</a>
  <?php if ($p['payment_status'] === 'unpaid'): ?>
    <a href="/food_delivery/transactions/process_payment.php" class="btn btn-success">
      Process Payment</a>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../footer.php'; ?>