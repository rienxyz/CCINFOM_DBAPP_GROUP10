<?php
require_once __DIR__ . '/../functions.php';

$id = (int) get('id');
$stmt = $pdo->prepare(
    "SELECT oi.*, o.order_status, mi.item_name, mi.price, mi.stock_quantity
     FROM Order_Item oi
     JOIN customer_order o ON oi.order_id = o.order_id
     JOIN Menu_Item mi     ON oi.item_id  = mi.item_id
     WHERE oi.order_item_id = ?");
$stmt->execute([$id]);
$r = $stmt->fetch();
if (!$r) { flash('error', "Order item not found."); redirect('list.php'); }
if ($r['order_status'] !== 'pending') {
    flash('error', "Only items in pending orders can be edited.");
    redirect('list.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_qty = (int) post('quantity');
    if ($new_qty < 1) $errors[] = "Quantity must be at least 1.";

    // stock delta: if increasing, need enough stock
    $delta = $new_qty - (int)$r['quantity'];
    if ($delta > 0 && $r['stock_quantity'] < $delta)
        $errors[] = "Not enough stock to increase quantity (available extra: {$r['stock_quantity']}).";

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // update line
            $pdo->prepare("UPDATE Order_Item SET quantity=?, line_total=? WHERE order_item_id=?")
                ->execute([$new_qty, $new_qty * $r['unit_price'], $id]);

            // adjust stock
            $pdo->prepare("UPDATE Menu_Item SET stock_quantity = stock_quantity - ? WHERE item_id=?")
                ->execute([$delta, $r['item_id']]);

            // recalc parent order totals
            $sum = $pdo->prepare(
                "SELECT COALESCE(SUM(line_total),0) FROM Order_Item WHERE order_id=?");
            $sum->execute([$r['order_id']]);
            $subtotal = (float)$sum->fetchColumn();
            $total = max(0, $subtotal - (float)$r['discount_amount'] ?? 0);

            // fetch current discount
            $o = $pdo->prepare("SELECT points_redeemed FROM customer_order WHERE order_id=?");
            $o->execute([$r['order_id']]);
            $discount = (float)$o->fetchColumn();

            $pdo->prepare(
                "UPDATE customer_order SET subtotal=?, total_amount=? WHERE order_id=?")
                ->execute([$subtotal, max(0, $subtotal - $discount), $r['order_id']]);

            $pdo->commit();
            flash('success', "Quantity updated, stock and order totals recalculated.");
            redirect('/food_delivery/orders/view.php?id=' . $r['order_id']);
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

include __DIR__ . '/../header.php';
?>
<h2>Edit Quantity — Order Item #<?= $id ?></h2>
<p class="text-muted">Item: <b><?= h($r['item_name']) ?></b> ·
  Unit price: ₱<?= number_format($r['unit_price'],2) ?> ·
  Currently in stock: <?= $r['stock_quantity'] ?></p>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" class="bg-white p-3 rounded shadow-sm">
  <label class="form-label">Quantity</label>
  <input type="number" min="1" name="quantity" class="form-control mb-3"
         value="<?= h(post('quantity', $r['quantity'])) ?>" required>
  <button class="btn btn-primary">Update</button>
  <a href="/food_delivery/orders/view.php?id=<?= $r['order_id'] ?>" class="btn btn-secondary">Cancel</a>
</form>

<?php include __DIR__ . '/../footer.php'; ?>