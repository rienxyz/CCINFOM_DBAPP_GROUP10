<?php
require_once __DIR__ . '/../functions.php';

// Build WHERE clause from filters
$where = [];
$params = [];

if ($v = get('cuisine_type'))   { $where[] = "cuisine_type = ?"; $params[] = $v; }
if ($v = get('active_status'))  { $where[] = "active_status = ?"; $params[] = $v; }
if (($v = get('min_rating')) !== null && $v !== '') {
    $where[] = "rating >= ?"; $params[] = $v;
}
if ($v = get('keyword'))        { $where[] = "restaurant_name LIKE ?"; $params[] = "%$v%"; }

$sql = "SELECT * FROM Restaurant";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);

// Sort
$sort = get('sort') === 'rating' ? 'rating DESC' : 'restaurant_name ASC';
$sql .= " ORDER BY $sort";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$restaurants = $stmt->fetchAll();

include __DIR__ . '/../header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2>Restaurants</h2>
  <a href="add.php" class="btn btn-primary">+ Add Restaurant</a>
</div>

<form class="row g-2 mb-3 bg-white p-3 rounded shadow-sm" method="get">
  <div class="col-md-2">
    <input class="form-control" name="keyword" placeholder="Name keyword"
           value="<?= h(get('keyword')) ?>">
  </div>
  <div class="col-md-2">
    <select class="form-select" name="cuisine_type">
      <option value="">All cuisines</option>
      <?php foreach (['Filipino','Japanese','Fast Food','Chinese','Italian'] as $c): ?>
        <option <?= get('cuisine_type')===$c?'selected':'' ?>><?= $c ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2">
    <select class="form-select" name="active_status">
      <option value="">Any status</option>
      <option <?= get('active_status')==='active'?'selected':'' ?>>active</option>
      <option <?= get('active_status')==='inactive'?'selected':'' ?>>inactive</option>
    </select>
  </div>
  <div class="col-md-2">
    <input type="number" step="0.1" min="0" max="5" class="form-control"
           name="min_rating" placeholder="Min rating" value="<?= h(get('min_rating')) ?>">
  </div>
  <div class="col-md-2">
    <select class="form-select" name="sort">
      <option value="name">Sort: Name</option>
      <option value="rating" <?= get('sort')==='rating'?'selected':'' ?>>Sort: Rating</option>
    </select>
  </div>
  <div class="col-md-2">
    <button class="btn btn-secondary w-100">Filter</button>
  </div>
</form>

<table class="table table-striped table-hover bg-white">
  <thead class="table-dark">
    <tr><th>ID</th><th>Name</th><th>Cuisine</th><th>Rating</th><th>Status</th><th>Actions</th></tr>
  </thead>
  <tbody>
  <?php foreach ($restaurants as $r): ?>
    <tr>
      <td><?= $r['restaurant_id'] ?></td>
      <td><?= h($r['restaurant_name']) ?></td>
      <td><?= h($r['cuisine_type']) ?></td>
      <td><?= $r['rating'] ?></td>
      <td><span class="badge bg-<?= $r['active_status']==='active'?'success':'secondary' ?>">
        <?= $r['active_status'] ?></span></td>
      <td>
        <a class="btn btn-sm btn-info" href="view.php?id=<?= $r['restaurant_id'] ?>">View</a>
        <a class="btn btn-sm btn-warning" href="edit.php?id=<?= $r['restaurant_id'] ?>">Edit</a>
        <form method="post" action="delete.php" class="d-inline"
              onsubmit="return confirm('Delete or deactivate this restaurant?')">
          <input type="hidden" name="id" value="<?= $r['restaurant_id'] ?>">
          <button class="btn btn-sm btn-danger">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$restaurants): ?>
    <tr><td colspan="6" class="text-center text-muted">No restaurants found.</td></tr>
  <?php endif; ?>
  </tbody>
</table>

<?php include __DIR__ . '/../footer.php'; ?>