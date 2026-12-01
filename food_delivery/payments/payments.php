<?php
require_once __DIR__ . '/../functions.php';

$where = [];
$params = [];

if ($v = get('status')) { $where[] = "p.payment_status = ?"; $params[] = $v; }
if ($v = get('method')) { $where[] = "p.payment_method = ?"; $params[] = $v; }

$sql = "SELECT p.*, o.total_amount, c.first_name, c.last_name 
        FROM Payment p
        JOIN customer_order o ON p.order_id = o.order_id
        JOIN Customer c ON o.customer_id = c.customer_id";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY p.payment_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

include __DIR__ . '/../header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="fw-bold m-0">Payments</h2>
</div>

<form class="row g-2 mb-4 bg-white p-3 rounded shadow-sm border" method="get">
  <div class="col-md-3">
    <select class="form-select" name="status">
      <option value="">All Statuses</option>
      <option value="unpaid" <?= get('status')==='unpaid'?'selected':'' ?>>Unpaid</option>
      <option value="paid" <?= get('status')==='paid'?'selected':'' ?>>Paid</option>
    </select>
  </div>
  <div class="col-md-3">
    <select class="form-select" name="method">
      <option value="">All Methods</option>
      <option value="cash" <?= get('method')==='cash'?'selected':'' ?>>Cash</option>
      <option value="e-wallet" <?= get('method')==='e-wallet'?'selected':'' ?>>E-Wallet</option>
      <option value="card" <?= get('method')==='card'?'selected':'' ?>>Card</option>
    </select>
  </div>
  <div class="col-md-2">
    <button class="btn btn-secondary w-100 fw-bold">Filter</button>
  </div>
</form>

<div class="card shadow-sm border-0">
  <div class="card-body p-0">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th>ID</th><th>Order #</th><th>Customer</th><th>Amount</th><th>Method</th><th>Status</th><th class="text-end">Actions</th></tr>
      </thead>
      <tbody>
      <?php foreach ($payments as $p): ?>
        <tr>
          <td><?= $p['payment_id'] ?></td>
          <td><a href="../orders/view.php?id=<?= $p['order_id'] ?>" class="text-decoration-none fw-bold">#<?= $p['order_id'] ?></a></td>
          <td><?= h($p['first_name'] . ' ' . $p['last_name']) ?></td>
          <td class="fw-bold text-success">₱<?= number_format($p['amount_paid'], 2) ?></td>
          <td><?= h($p['payment_method']) ?></td>
          <td><span class="badge bg-<?= $p['payment_status']==='paid'?'success':'warning text-dark' ?>"><?= $p['payment_status'] ?></span></td>
          <td class="text-end">
            <a class="btn btn-sm btn-info text-white" href="view.php?id=<?= $p['payment_id'] ?>">View</a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$payments): ?><tr><td colspan="7" class="text-center text-muted py-4">No payments found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
