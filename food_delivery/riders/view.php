<?php
require_once __DIR__ . '/../functions.php';

$id  = (int) get('id');
$day = get('day', date('Y-m-d'));

$stmt = $pdo->prepare("SELECT * FROM Delivery_Rider WHERE rider_id=?");
$stmt->execute([$id]);
$r = $stmt->fetch();
if (!$r) { flash('error', "Rider not found."); redirect('list.php'); }

$del = $pdo->prepare(
    "SELECT order_id, delivery_timestamp, delivery_time_minutes
     FROM customer_order
     WHERE rider_id = ? AND order_status = 'delivered'
       AND DATE(delivery_timestamp) = ?
     ORDER BY delivery_timestamp DESC");
$del->execute([$id, $day]);
$deliveries = $del->fetchAll();

include __DIR__ . '/../header.php';
?>
<div class="card mb-4"><div class="card-body">
  <h2><?= h($r['first_name'].' '.$r['last_name']) ?></h2>
  <p class="mb-1"><?= h($r['phone']) ?> · <?= h($r['vehicle_type']) ?></p>
  <p class="mb-0">Status:
    <span class="badge bg-<?= ['available'=>'success','busy'=>'warning','inactive'=>'secondary'][$r['delivery_status']] ?>">
      <?= $r['delivery_status'] ?></span></p>
</div></div>

<form class="row g-2 mb-3 bg-white p-3 rounded shadow-sm" method="get">
  <input type="hidden" name="id" value="<?= $id ?>">
  <div class="col-md-4"><label class="form-label">Deliveries on</label>
    <input type="date" name="day" class="form-control" value="<?= h($day) ?>"></div>
  <div class="col-md-2 align-self-end"><button class="btn btn-primary w-100">View</button></div>
</form>

<h4>Completed Deliveries on <?= h($day) ?> (<?= count($deliveries) ?>)</h4>
<table class="table table-sm bg-white">
  <thead class="table-dark">
    <tr><th>Order #</th><th>Delivered At</th><th class="text-end">Duration (min)</th></tr>
  </thead>
  <tbody>
  <?php foreach ($deliveries as $d): ?>
    <tr>
      <td><a href="/food_delivery/orders/view.php?id=<?= $d['order_id'] ?>">#<?= $d['order_id'] ?></a></td>
      <td><?= h($d['delivery_timestamp']) ?></td>
      <td class="text-end"><?= $d['delivery_time_minutes'] ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$deliveries): ?>
    <tr><td colspan="3" class="text-center text-muted">No deliveries on this day.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
<a href="list.php" class="btn btn-secondary">← Back</a>

<?php include __DIR__ . '/../footer.php'; ?>