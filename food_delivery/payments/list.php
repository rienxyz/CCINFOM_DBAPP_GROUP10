<?php
require_once __DIR__ . '/../functions.php';

$where = [];
$params = [];

if ($v = get('payment_status')) { $where[] = "p.payment_status = ?";    $params[] = $v; }
if ($v = get('payment_method')) { $where[] = "p.payment_method = ?";    $params[] = $v; }
if ($v = get('date_from'))      { $where[] = "DATE(p.payment_timestamp) >= ?"; $params[] = $v; }
if ($v = get('date_to'))        { $where[] = "DATE(p.payment_timestamp) <= ?"; $params[] = $v; }

$sql = "SELECT p.*, o.total_amount, o.order_status,
               c.first_name AS cust_first, c.last_name AS cust_last
        FROM Payment p
        JOIN customer_order o ON p.order_id = o.order_id
        JOIN Customer c       ON o.customer_id = c.customer_id";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY p.payment_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

include __DIR__ . '/../header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2>Payments</h2>
  <a href="/food_delivery/transactions/process_payment.php" class="btn btn-primary">
    + Process Payment</a>
</div>

<form class="row g-2 mb-3 bg-white p-3 rounded shadow-sm" method="get">
  <div class="col-md-3">
    <select class="form-select" name="payment_status">
      <option value="">Any status</option>
      <option <?= get('payment_status')==='unpaid'?'selected':'' ?>>unpaid</option>
      <option <?= get('payment_status')==='paid'?'selected':'' ?>>paid</option>
    </select>
  </div>
  <div class="col-md-3">
    <select class="form-select" name="payment_method">
      <option value="">Any method</option>
      <option <?= get('payment_method')==='cash'?'selected':'' ?>>cash</option>
      <option <?= get('payment_method')==='e-wallet'?'selected':'' ?>>e-wallet</option>
      <option <?= get('payment_method')==='card'?'selected':'' ?>>card</option>
    </select>
  </div>
  <div class="col-md-2"><input type="date" name="date_from" class="form-control"
       value="<?= h(get('date_from')) ?>" title="From"></div>
  <div class="col-md-2"><input type="date" name="date_to"   class="form-control"
       value="<?= h(get('date_to')) ?>"   title="To"></div>
  <div class="col-md-2"><button class="btn btn-secondary w-100">Filter</button></div>
</form>

<table class="table table-striped table-hover bg-white">
  <thead class="table-dark">
    <tr>
      <th>#</th><th>Order</th><th>Customer</th><th class="text-end">Amount</th>
      <th>Method</th><th>Reference</th><th>Status</th><th>Paid At</th><th></th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($payments as $p): ?>
    <tr>
      <td><?= $p['payment_id'] ?></td>
      <td>#<?= $p['order_id'] ?></td>
      <td><?= h($p['cust_first'].' '.$p['cust_last']) ?></td>
      <td class="text-end">₱<?= number_format($p['amount_paid'],2) ?></td>
      <td><?= h($p['payment_method']) ?></td>
      <td><?= h($p['payment_reference'] ?? '—') ?></td>
      <td><span class="badge bg-<?= $p['payment_status']==='paid'?'success':'warning' ?>">
          <?= $p['payment_status'] ?></span></td>
      <td><?= $p['payment_timestamp'] ? h($p['payment_timestamp']) : '—' ?></td>
      <td><a class="btn btn-sm btn-info" href="view.php?id=<?= $p['payment_id'] ?>">View</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$payments): ?>
    <tr><td colspan="9" class="text-center text-muted">No payments found.</td></tr>
  <?php endif; ?>
  </tbody>
</table>

<?php include __DIR__ . '/../footer.php'; ?>