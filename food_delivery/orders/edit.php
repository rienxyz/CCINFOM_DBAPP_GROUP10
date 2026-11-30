<?php
require_once __DIR__ . '/../functions.php';

$id = (int) get('id');
$stmt = $pdo->prepare("SELECT * FROM customer_order WHERE order_id=?");
$stmt->execute([$id]);
$o = $stmt->fetch();
if (!$o) { flash('error', "Order not found."); redirect('list.php'); }
if ($o['order_status'] !== 'pending') {
    flash('error', "Only pending orders can be edited.");
    redirect("view.php?id=$id");
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $addr = post('delivery_address');
    if ($addr === '') $errors[] = "Delivery address required.";
    if (!$errors) {
        $pdo->prepare("UPDATE customer_order SET delivery_address=? WHERE order_id=?")
            ->execute([$addr, $id]);
        flash('success', "Delivery address updated.");
        redirect("view.php?id=$id");
    }
    $o['delivery_address'] = $addr;
}

include __DIR__ . '/../header.php';
?>
<h2>Edit Order #<?= $id ?></h2>
<p class="text-muted">Only the delivery address can change while the order is
   <b>pending</b>. Status transitions happen through Complete Delivery.</p>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" class="bg-white p-3 rounded shadow-sm">
  <label class="form-label">Delivery Address</label>
  <input name="delivery_address" class="form-control mb-3"
         value="<?= h($o['delivery_address']) ?>" required>
  <button class="btn btn-primary">Update</button>
  <a href="view.php?id=<?= $id ?>" class="btn btn-secondary">Cancel</a>
</form>

<?php include __DIR__ . '/../footer.php'; ?>