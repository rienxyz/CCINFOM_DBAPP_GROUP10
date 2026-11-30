<?php
require_once __DIR__ . '/../functions.php';

$items = $pdo->query("SELECT item_id, item_name, stock_quantity, reorder_level
                      FROM Menu_Item ORDER BY item_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $iid  = (int) post('item_id');
    $qty  = (int) post('quantity_added');
    $note = post('remarks');
    if ($qty < 1) { flash('error', "Quantity must be > 0."); redirect('restock.php'); }
    try {
        $pdo->beginTransaction();
        $s = $pdo->prepare("SELECT stock_quantity FROM Menu_Item WHERE item_id=? FOR UPDATE");
        $s->execute([$iid]); $it = $s->fetch();
        if (!$it) throw new Exception("Item not found.");
        $prev = (int) $it['stock_quantity'];
        $new  = $prev + $qty;

        // 1. Audit log (immutable)
        $pdo->prepare(
            "INSERT INTO Inventory_Log (item_id, quantity_added, previous_stock, new_stock, remarks)
             VALUES (?, ?, ?, ?, ?)")->execute([$iid, $qty, $prev, $new, $note]);

        // 2. Update menu item
        $pdo->prepare(
            "UPDATE Menu_Item
             SET stock_quantity=?, last_restocked=CURDATE(),
                 available_status = IF(available_status='unavailable','available',available_status)
             WHERE item_id=?")->execute([$new, $iid]);

        $pdo->commit();
        flash('success', "Restocked. New stock: $new.");
    } catch (Exception $e) {
        $pdo->rollBack();
        flash('error', $e->getMessage());
    }
    redirect('restock.php');
}

include __DIR__ . '/../header.php';
?>
<h2>Restock Menu Item</h2>
<form method="post" class="bg-white p-3 rounded shadow-sm">
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Item</label>
      <select name="item_id" class="form-select" required>
        <option value="">— select —</option>
        <?php foreach ($items as $it): ?>
          <option value="<?= $it['item_id'] ?>">
            #<?= $it['item_id'] ?> — <?= h($it['item_name']) ?>
            (stock: <?= $it['stock_quantity'] ?>, reorder: <?= $it['reorder_level'] ?>)
          </option>
        <?php endforeach; ?>
      </select></div>
    <div class="col-md-3"><label class="form-label">Quantity to add</label>
      <input type="number" name="quantity_added" min="1" class="form-control" required></div>
    <div class="col-md-3"><label class="form-label">Remarks</label>
      <input name="remarks" class="form-control" placeholder="e.g. weekly restock"></div>
  </div>
  <button class="btn btn-success mt-3">Restock</button>
</form>

<?php include __DIR__ . '/../footer.php'; ?>