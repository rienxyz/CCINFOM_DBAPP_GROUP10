<?php
require_once __DIR__ . '/../functions.php';

$year  = (int) get('year',  date('Y'));
$month = (int) get('month', date('n'));

$sql = "SELECT r.restaurant_id, r.restaurant_name,
        COUNT(p.payment_id) AS total_orders,
        COALESCE(SUM(p.amount_paid), 0.00) AS total_revenue,
        COALESCE(AVG(p.amount_paid), 0.00) AS average_order_value
        FROM Restaurant r
        LEFT JOIN customer_order o
          ON r.restaurant_id = o.restaurant_id
         AND o.order_status = 'delivered'
         AND YEAR(o.order_timestamp) = :yr
         AND MONTH(o.order_timestamp) = :mo
        LEFT JOIN Payment p
          ON o.order_id = p.order_id AND p.payment_status = 'paid'
        GROUP BY r.restaurant_id, r.restaurant_name
        ORDER BY total_revenue DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':yr' => $year, ':mo' => $month]);
$rows = $stmt->fetchAll();

include __DIR__ . '/../header.php';
?>
<h2>Restaurant Sales Report</h2>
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
    <th>Restaurant</th><th class="text-end">Total Orders</th>
    <th class="text-end">Revenue (₱)</th><th class="text-end">Avg Order Value (₱)</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['restaurant_name']) ?></td>
      <td class="text-end"><?= $r['total_orders'] ?></td>
      <td class="text-end"><?= number_format($r['total_revenue'],2) ?></td>
      <td class="text-end"><?= number_format($r['average_order_value'],2) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<?php include __DIR__ . '/../footer.php'; ?>