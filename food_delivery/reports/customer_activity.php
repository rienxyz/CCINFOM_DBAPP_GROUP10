<?php
require_once __DIR__ . '/../functions.php';

$year  = (int) get('year',  date('Y'));
$month = (int) get('month', date('n'));

$sql = "SELECT c.customer_id, c.first_name, c.last_name, c.loyalty_points,
               COUNT(o.order_id) AS total_orders,
               SUM(CASE WHEN o.order_status = 'delivered' THEN 1 ELSE 0 END) AS delivered_orders,
               COALESCE(SUM(CASE WHEN o.order_status != 'cancelled' THEN o.total_amount ELSE 0 END), 0.00) AS total_spent,
               COALESCE(SUM(CASE WHEN o.order_status != 'cancelled' THEN o.points_redeemed ELSE 0 END), 0) AS points_used
        FROM Customer c
        LEFT JOIN customer_order o
          ON c.customer_id = o.customer_id
         AND YEAR(o.order_timestamp) = :yr
         AND MONTH(o.order_timestamp) = :mo
        GROUP BY c.customer_id, c.first_name, c.last_name, c.loyalty_points
        ORDER BY total_spent DESC, total_orders DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':yr' => $year, ':mo' => $month]);
$rows = $stmt->fetchAll();

include __DIR__ . '/../header.php';
?>
<h2>Customer Activity Report</h2>
<form class="row g-2 mb-3 bg-white p-3 rounded shadow-sm" method="get">
  <div class="col-md-2"><label class="form-label">Year</label>
    <input type="number" name="year" class="form-control" value="<?= $year ?>"></div>
  <div class="col-md-2"><label class="form-label">Month</label>
    <select name="month" class="form-select">
      <?php for ($m=1;$m<=12;$m++): ?>
        <option value="<?= $m ?>" <?= $m==$month?'selected':'' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
      <?php endfor; ?>
    </select></div>
  <div class="col-md-2 align-self-end"><button class="btn btn-primary w-100">Run</button></div>
</form>

<table class="table table-striped bg-white">
  <thead class="table-dark"><tr>
    <th>Customer</th>
    <th class="text-end">Total Orders</th>
    <th class="text-end">Delivered</th>
    <th class="text-end">Total Spent (₱)</th>
    <th class="text-end">Points Redeemed</th>
    <th class="text-end">Current Points</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['first_name'] . ' ' . $r['last_name']) ?></td>
      <td class="text-end"><?= $r['total_orders'] ?></td>
      <td class="text-end"><?= $r['delivered_orders'] ?? 0 ?></td>
      <td class="text-end"><?= number_format($r['total_spent'], 2) ?></td>
      <td class="text-end"><?= $r['points_used'] ?></td>
      <td class="text-end"><?= $r['loyalty_points'] ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<?php include __DIR__ . '/../footer.php'; ?>