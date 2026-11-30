<?php
require_once __DIR__ . '/../functions.php';

$where = [];
$params = [];

if ($v = get('delivery_status')) { $where[] = "delivery_status = ?"; $params[] = $v; }
if ($v = get('vehicle_type'))    { $where[] = "vehicle_type = ?";    $params[] = $v; }
if ($v = get('keyword'))         { $where[] = "last_name LIKE ?";    $params[] = "%$v%"; }

$sql = "SELECT * FROM Delivery_Rider";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY last_name, first_name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$riders = $stmt->fetchAll();

include __DIR__ . '/../header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2>Delivery Riders</h2>
  <a href="add.php" class="btn btn-primary">+ Add Rider</a>
</div>

<form class="row g-2 mb-3 bg-white p-3 rounded shadow-sm" method="get">
  <div class="col-md-3"><input class="form-control" name="keyword"
       placeholder="Last name keyword" value="<?= h(get('keyword')) ?>"></div>
  <div class="col-md-3">
    <select class="form-select" name="delivery_status">
      <option value="">Any status</option>
      <?php foreach (['available','busy','inactive'] as $s): ?>
        <option <?= get('delivery_status')===$s?'selected':'' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3">
    <select class="form-select" name="vehicle_type">
      <option value="">Any vehicle</option>
      <?php foreach (['motorcycle','bicycle','car'] as $v): ?>
        <option <?= get('vehicle_type')===$v?'selected':'' ?>><?= $v ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3"><button class="btn btn-secondary w-100">Filter</button></div>
</form>

<table class="table table-striped table-hover bg-white">
  <thead class="table-dark">
    <tr><th>ID</th><th>Name</th><th>Phone</th><th>Vehicle</th><th>Status</th><th>Actions</th></tr>
  </thead>
  <tbody>
  <?php foreach ($riders as $r): ?>
    <?php
      $badge = ['available'=>'success','busy'=>'warning','inactive'=>'secondary'][$r['delivery_status']];
    ?>
    <tr>
      <td><?= $r['rider_id'] ?></td>
      <td><?= h($r['last_name'].', '.$r['first_name']) ?></td>
      <td><?= h($r['phone']) ?></td>
      <td><?= h($r['vehicle_type']) ?></td>
      <td><span class="badge bg-<?= $badge ?>"><?= $r['delivery_status'] ?></span></td>
      <td>
        <a class="btn btn-sm btn-info" href="view.php?id=<?= $r['rider_id'] ?>">View</a>
        <a class="btn btn-sm btn-warning" href="edit.php?id=<?= $r['rider_id'] ?>">Edit</a>
        <form method="post" action="delete.php" class="d-inline"
              onsubmit="return confirm('Delete or deactivate this rider?')">
          <input type="hidden" name="id" value="<?= $r['rider_id'] ?>">
          <button class="btn btn-sm btn-danger">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$riders): ?>
    <tr><td colspan="6" class="text-center text-muted">No riders found.</td></tr>
  <?php endif; ?>
  </tbody>
</table>

<?php include __DIR__ . '/../footer.php'; ?>