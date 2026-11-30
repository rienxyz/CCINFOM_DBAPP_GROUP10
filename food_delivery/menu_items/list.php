<?php
require_once __DIR__ . '/../functions.php';

$restaurants = $pdo->query(
    "SELECT restaurant_id, restaurant_name FROM Restaurant
     WHERE active_status='active' ORDER BY restaurant_name")->fetchAll();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rid   = (int) post('restaurant_id');
    $name  = post('item_name');
    $desc  = post('description');
    $price = post('price');
    $cat   = post('category');
    $stock = (int) post('stock_quantity', 0);
    $reord = (int) post('reorder_level', 5);

    if (!$rid)          $errors[] = "Restaurant required.";
    if ($name === '')   $errors[] = "Item name required.";
    if ($cat === '')    $errors[] = "Category required.";
    if ($price === '' || !is_numeric($price) || $price <= 0) $errors[] = "Price must be > 0.";
    if ($stock < 0)     $errors[] = "Stock cannot be negative.";
    if ($reord < 0)     $errors[] = "Reorder level cannot be negative.";

    // restaurant must be active
    if (!$errors) {
        $chk = $pdo->prepare("SELECT 1 FROM Restaurant WHERE restaurant_id=? AND active_status='active'");
        $chk->execute([$rid]);
        if (!$chk->fetch()) $errors[] = "Selected restaurant is not active.";
    }

    // item_name unique per restaurant
    if (!$errors) {
        $chk = $pdo->prepare("SELECT 1 FROM Menu_Item WHERE restaurant_id=? AND item_name=?");
        $chk->execute([$rid, $name]);
        if ($chk->fetch()) $errors[] = "This item name already exists for that restaurant.";
    }

    if (!$errors) {
        $pdo->prepare(
            "INSERT INTO Menu_Item
             (restaurant_id, item_name, description, price, category,
              available_status, stock_quantity, reorder_level)
             VALUES (?, ?, ?, ?, ?, 'available', ?, ?)")
            ->execute([$rid, $name, $desc, $price, $cat, $stock, $reord]);
        flash('success', "Menu item added.");
        redirect('list.php');
    }
}

include __DIR__ . '/../header.php';
?>
<h2>Add Menu Item</h2>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" class="bg-white p-3 rounded shadow-sm">
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Restaurant (active only)</label>
      <select name="restaurant_id" class="form-select" required>
        <option value="">— select —</option>
        <?php foreach ($restaurants as $r): ?>
          <option value="<?= $r['restaurant_id'] ?>" <?= post('restaurant_id')==$r['restaurant_id']?'selected':'' ?>>
            <?= h($r['restaurant_name']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="col-md-6"><label class="form-label">Item Name</label>
      <input name="item_name" class="form-control" value="<?= h(post('item_name')) ?>" required></div>
    <div class="col-md-8"><label class="form-label">Description (optional)</label>
      <input name="description" class="form-control" value="<?= h(post('description')) ?>"></div>
    <div class="col-md-4"><label class="form-label">Category</label>
      <input name="category" class="form-control" value="<?= h(post('category')) ?>"
             placeholder="e.g. Main Dish" required></div>
    <div class="col-md-4"><label class="form-label">Price (₱)</label>
      <input type="number" step="0.01" min="0.01" name="price" class="form-control"
             value="<?= h(post('price')) ?>" required></div>
    <div class="col-md-4"><label class="form-label">Initial Stock</label>
      <input type="number" min="0" name="stock_quantity" class="form-control"
             value="<?= h(post('stock_quantity', '0')) ?>"></div>
    <div class="col-md-4"><label class="form-label">Reorder Level</label>
      <input type="number" min="0" name="reorder_level" class="form-control"
             value="<?= h(post('reorder_level', '5')) ?>"></div>
  </div>
  <button class="btn btn-primary mt-3">Save</button>
  <a href="list.php" class="btn btn-secondary mt-3">Cancel</a>
</form>

<?php include __DIR__ . '/../footer.php'; ?>