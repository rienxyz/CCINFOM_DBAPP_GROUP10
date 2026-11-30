<?php
require_once __DIR__ . '/../functions.php';

$where = [];
$params = [];

if ($v = get('account_status')) { $where[] = "account_status = ?"; $params[] = $v; }
if ($v = get('date_from'))      { $where[] = "registration_date >= ?"; $params[] = $v; }
if ($v = get('date_to'))        { $where[] = "registration_date <= ?"; $params[] = $v; }
if (($v = get('min_points')) !== null && $v !== '') {
    $where[] = "loyalty_points >= ?"; $params[] = (int)$v;
}
if ($v = get('keyword'))        { $where[] = "last_name LIKE ?"; $params[] = "%$v%"; }

$sql = "SELECT * FROM Customer";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY last_name, first_name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

include __DIR__ . '/../header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2>Customers</h2>
  <a href="add.php" class="btn btn-primary">+ Add Customer</a>
</div>

<form class="row g-2 mb-3 bg-white p-3 rounded shadow-sm" method="get">
  <div class="col-md-2">
    <input class="form-control" name="keyword" placeholder="Last name keyword"
           value="<?= h(get('keyword')) ?>">
  </div>
  <div class="col-md-2">
    <select class="form-select" name="account_status">
      <option value="">Any status</option>
      <option <?= get('account_status')==='active'?'selected':'' ?>>active</option>
      <option <?= get('account_status')==='inactive'?'selected':'' ?>>inactive</option>
    </select>
  </div>
  <div class="col-md-2"><input type="date" name="date_from" class="form-control"
       value="<?= h(get('date_from')) ?>" title="Registered from"></div>
  <div class="col-md-2"><input type="date" name="date_to" class="form-control"
       value="<?= h(get('date_to')) ?>" title="Registered to"></div>
  <div class="col-md-2">
    <input type="number" min="0" name="min_points" class="form-control"
           placeholder="Min loyalty pts" value="<?= h(get('min_points')) ?>">
  </div>
  <div class="col-md-2"><button class="btn btn-secondary w-100">Filter</button></div>
</form>

<table class="table table-striped table-hover bg-white">
  <thead class="table-dark">
    <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Registered</th>
        <th class="text-end">Points</th><th>Status</th><th>Actions</th></tr>
  </thead>
  <tbody>
  <?php foreach ($customers as $c): ?>
    <tr>
      <td><?= $c['customer_id'] ?></td>
      <td><?= h($c['last_name'].', '.$c['first_name']) ?></td>
      <td><?= h($c['email']) ?></td>
      <td><?= h($c['phone']) ?></td>
      <td><?= h($c['registration_date']) ?></td>
      <td class="text-end"><?= $c['loyalty_points'] ?></td>
      <td><span class="badge bg-<?= $c['account_status']==='active'?'success':'secondary' ?>">
        <?= $c['account_status'] ?></span></td>
      <td>
        <a class="btn btn-sm btn-info" href="view.php?id=<?= $c['customer_id'] ?>">View</a>
        <a class="btn btn-sm btn-warning" href="edit.php?id=<?= $c['customer_id'] ?>">Edit</a>
        <form method="post" action="delete.php" class="d-inline"
              onsubmit="return confirm('Delete or deactivate this customer?')">
          <input type="hidden" name="id" value="<?= $c['customer_id'] ?>">
          <button class="btn btn-sm btn-danger">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$customers): ?>
    <tr><td colspan="8" class="text-center text-muted">No customers found.</td></tr>
  <?php endif; ?>
  </tbody>
</table>

<?php include __DIR__ . '/../footer.php'; ?>