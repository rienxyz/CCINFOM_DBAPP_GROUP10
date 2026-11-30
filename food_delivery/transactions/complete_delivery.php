<?php
require_once __DIR__ . '/../functions.php';

$orders = $pdo->query(
    "SELECT o.order_id, o.total_amount, o.order_timestamp, c.first_name, c.last_name, c.customer_id
     FROM customer_order o JOIN Customer c ON o.customer_id=c.customer_id
     WHERE o.order_status IN ('preparing','pending') ORDER BY o.order_id DESC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oid = (int) post('order_id');
    try {
        $pdo->beginTransaction();

        $s = $pdo->prepare("SELECT * FROM customer_order WHERE order_id=? AND order_status<>'delivered'");
        $s->execute([$oid]); $o = $s->fetch();
        if (!$o) throw new Exception("Order not found or already delivered.");

        // 1. Update order → delivered + timestamp
        $pdo->prepare(
            "UPDATE customer_order
             SET order_status='delivered',
                 delivery_timestamp=NOW(),
                 delivery_time_minutes=TIMESTAMPDIFF(MINUTE, order_timestamp, NOW())
             WHERE order_id=?")->execute([$oid]);

        // 2. Award points: 1 per 50 spent (floor)
        $pts = (int) floor($o['total_amount'] / 50);
        $pdo->prepare("UPDATE Customer SET loyalty_points = loyalty_points + ? WHERE customer_id=?")
            ->execute([$pts, $o['customer_id']]);

        // 3. Rider → available
        $pdo->prepare("UPDATE Delivery_Rider SET delivery_status='available' WHERE rider_id=?")
            ->execute([$o['rider_id']]);

        $pdo->commit();
        flash('success', "Order #$oid delivered. Customer earned $pts points.");
        redirect("/food_delivery/orders/view.php?id=$oid");
    } catch (Exception $e) {
        $pdo->rollBack();
        flash('error', $e->getMessage());
        redirect('complete_delivery.php');
    }
}

include __DIR__ . '/../header.php';
?>
<h2>Complete Delivery</h2>
<form method="post" class="bg-white p-3 rounded shadow-sm">
  <label class="form-label">Select order to mark delivered</label>
  <select name="order_id" class="form-select mb-3" required>
    <option value="">— select order —</option>
    <?php foreach ($orders as $o): ?>
      <option value="<?= $o['order_id'] ?>">
        #<?= $o['order_id'] ?> — <?= h($o['first_name'].' '.$o['last_name']) ?>
        — ₱<?= number_format($o['total_amount'],2) ?>
        (<?= $o['order_timestamp'] ?>)
      </option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-success">Mark Delivered</button>
</form>

<?php include __DIR__ . '/../footer.php'; ?>