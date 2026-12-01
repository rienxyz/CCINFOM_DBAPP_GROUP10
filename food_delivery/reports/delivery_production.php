<?php
require_once __DIR__ . '/../functions.php';

$year  = (int) get('year',  date('Y'));
$month = (int) get('month', date('n'));

$sql = "SELECT d.rider_id,
        CONCAT(d.first_name, ' ', d.last_name) AS rider_name,
        d.vehicle_type,
        d.delivery_status,
        COUNT(o.order_id) AS total_deliveries,
        COALESCE(AVG(o.delivery_time_minutes), 0) AS avg_delivery_time,
        COALESCE(SUM(o.total_amount), 0.00) AS total_order_value
        FROM Delivery_Rider d
        LEFT JOIN customer_order o
          ON d.rider_id = o.rider_id
         AND o.order_status = 'delivered'
         AND YEAR(o.delivery_timestamp) = :yr
         AND MONTH(o.delivery_timestamp) = :mo
        GROUP BY d.rider_id, d.first_name, d.last_name, d.vehicle_type, d.delivery_status
        ORDER BY total_deliveries DESC, avg_delivery_time ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':yr' => $year, ':mo' => $month]);
$rows = $stmt->fetchAll();

include __DIR__ . '/../header.php';
?>
<h2>Delivery Production Report</h2>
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
    <th>Rider</th>
    <th>Vehicle</th>
    <th>Status</th>
    <th class="text-end">Completed Deliveries</th>
    <th class="text-end">Avg Delivery Time (mins)</th>
    <th class="text-end">Total Order Value (₱)</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['rider_name']) ?></td>
      <td><?= h(ucfirst($r['vehicle_type'])) ?></td>
      <td><?= h(ucfirst($r['delivery_status'])) ?></td>
      <td class="text-end"><?= $r['total_deliveries'] ?></td>
      <td class="text-end"><?= number_format($r['avg_delivery_time'], 1) ?></td>
      <td class="text-end"><?= number_format($r['total_order_value'], 2) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<?php include __DIR__ . '/../footer.php'; ?>