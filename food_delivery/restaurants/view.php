<?php
require_once __DIR__ . '/../functions.php';

$id = (int) get('id');
$stmt = $pdo->prepare("SELECT * FROM Restaurant WHERE restaurant_id=?");
$stmt->execute([$id]);
$r = $stmt->fetch();
if (!$r) { flash('error', "Restaurant not found."); redirect('list.php'); }

$items = $pdo->prepare(
    "SELECT item_name, category, price, available_status
     FROM Menu_Item WHERE restaurant_id=? ORDER BY item_name");
$items->execute([$id]);
$items = $items->fetchAll();

include __DIR__ . '/../header.php';
?>
<div class="card mb-4"><div class="card-body">
  <h2><?= h($r['restaurant_name']) ?></h2>
  <p class="text-muted mb-1"><?= h($r['address']) ?> — <?= h($r['contact_number']) ?></p>
  <p class="mb-1">Cuisine: <b><?= h($r['cuisine_type']) ?></b> |
     Rating: <b><?= $r['rating'] ?> ⭐</b> |
     Status: <span class="badge bg-<?= $r['active_status']==='active'?'success':'secondary' ?>">
     <?= $r['active_status'] ?></span></p>
</div></div>

<h4>Menu Items (<?= count($items) ?>)</h4>
<table class="table table-sm bg-white">
  <thead class="table-dark"><tr><th>Name</th><th>Category</th><th>Price</th><th>Availability</th></tr></thead>
  <tbody>
  <?php foreach ($items as $it): ?>
    <tr>
      <td><?= h($it['item_name']) ?></td>
      <td><?= h($it['category']) ?></td>
      <td>₱<?= number_format($it['price'], 2) ?></td>
      <td><?= h($it['available_status']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$items): ?><tr><td colspan="4" class="text-muted text-center">No menu items yet.</td></tr><?php endif; ?>
  </tbody>
</table>
<a href="list.php" class="btn btn-secondary">← Back</a>

<?php include __DIR__ . '/../footer.php'; ?>