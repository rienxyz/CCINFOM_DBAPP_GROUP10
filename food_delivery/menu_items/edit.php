<?php
require_once __DIR__ . '/../functions.php';

$id = (int) get('id');
$stmt = $pdo->prepare("SELECT * FROM Menu_Item WHERE item_id=?");
$stmt->execute([$id]);
$it = $stmt->fetch();
if (!$it) { flash('error', "Menu item not found."); redirect('list.php'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = post('item_name');
    $desc  = post('description');
    $price = post('price');
    $cat   = post('category');
    $stat  = post('available_status');
    $stock = (int) post('stock_quantity');
    $reord = (int) post('reorder_level');

    if ($name === '' || $cat === '') $errors[] = "Name and category required.";
    if (!is_numeric($price) || $price <= 0) $errors[] = "Price must be > 0.";
    if ($stock < 0 || $reord < 0) $errors[] = "Stock and reorder must be >= 0.";

    // Item name unique within restaurant (excluding self)
    if (!$errors) {
        $chk = $pdo->prepare(
            "SELECT 1 FROM Menu_Item WHERE restaurant_id=? AND item_name=? AND item_id<>?");
        $chk->execute([$it['restaurant_id'], $name, $id]);
        if ($chk->fetch()) $errors[] = "Another item with that name exists for this restaurant.";
    }

    if (!$errors) {
        $pdo->prepare(
            "UPDATE Menu_Item SET item_name=?, description=?, price=?, category=?,
                    available_status=?, stock_quantity=?, reorder_level=?
             WHERE item_id=?")
            ->execute([$name, $desc, $price, $cat, $stat, $stock, $reord, $id]);
        flash('success', "Menu item updated.");
        redirect('list.php');
    }
    $it = array_merge($it, $_POST);
}

include __DIR__ . '/../header.php';
?>
<h2>Edit Menu Item #<?= $id ?></h2>
<p class="text-muted small">
  Restaurant cannot be changed. Price changes don't affect past orders because
  Order Item stores the price at the time of ordering.
</p>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" class="bg-white p-3 rounded shadow-sm">
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Item Name</label>
      <input name="item_name" class="form-control" value="<?= h($it['item_name']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Category</label>
      <input name="category" class="form-control" value="<?= h($it['category']) ?>" required></div>
    <div class="col-md-12"><label class="form-label">Description</label>
      <input name="description" class="form-control" value="<?= h($it['description']) ?>"></div>
    <div class="col-md-3"><label class="form-label">Price (₱)</label>
      <input type="number" step="0.01" min="0.01" name="price" class="form-control"
             value="<?= h($it['price']) ?>" required></div>
    <div class="col-md-3"><label class="form-label">Stock</label>
      <input type="number" min="0" name="stock_quantity" class="form-control"
             value="<?= h($it['stock_quantity']) ?>"></div>
    <div class="col-md-3"><label class="form-label">Reorder Level</label>
      <input type="number" min="0" name="reorder_level" class="form-control"
             value="<?= h($it['reorder_level']) ?>"></div>
    <div class="col-md-3"><label class="form-label">Availability</label>
      <select name="available_status" class="form-select">
        <option <?= $it['available_status']==='available'?'selected':'' ?>>available</option>
        <option <?= $it['available_status']==='unavailable'?'selected':'' ?>>unavailable</option>
      </select></div>
  </div>
  <button class="btn btn-primary mt-3">Update</button>
  <a href="list.php" class="btn btn-secondary mt-3">Cancel</a>
</form>

<?php include __DIR__ . '/../footer.php'; ?>