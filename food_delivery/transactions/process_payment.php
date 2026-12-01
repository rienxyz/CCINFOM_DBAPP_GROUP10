<?php
require_once __DIR__ . '/../functions.php';

$unpaid = $pdo->query(
    "SELECT p.payment_id, p.order_id, p.amount_paid, o.order_status,
            c.first_name, c.last_name
     FROM Payment p
     JOIN customer_order o ON p.order_id = o.order_id
     JOIN Customer c ON o.customer_id = c.customer_id
     WHERE p.payment_status = 'unpaid' AND o.order_status != 'cancelled'
     ORDER BY p.payment_id DESC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid    = (int) post('payment_id');
    $method = post('payment_method');
    $ref    = post('payment_reference');
    try {
        $pdo->beginTransaction();
        $s = $pdo->prepare("SELECT order_id, amount_paid FROM Payment WHERE payment_id=? AND payment_status='unpaid'");
        $s->execute([$pid]); $p = $s->fetch();
        if (!$p) throw new Exception("Payment not found or already paid.");

        $pdo->prepare(
            "UPDATE Payment SET payment_status='paid', payment_method=?,
                    payment_reference=?, payment_timestamp=NOW()
             WHERE payment_id=?")->execute([$method, $ref, $pid]);

        // Optionally advance order to 'preparing'
        $pdo->prepare("UPDATE customer_order SET order_status='preparing'
                       WHERE order_id=? AND order_status='pending'")
            ->execute([$p['order_id']]);

        $pdo->commit();
        flash('success', "Payment #$pid marked paid. Order moved to preparing.");
    } catch (Exception $e) {
        $pdo->rollBack();
        flash('error', $e->getMessage());
    }
    redirect('process_payment.php');
}

include __DIR__ . '/../header.php';
?>
<h2>Process Payment</h2>
<form method="post" class="bg-white p-3 rounded shadow-sm">
  <label class="form-label">Unpaid payment</label>
  <select name="payment_id" class="form-select mb-3" required>
    <option value="">— select —</option>
    <?php foreach ($unpaid as $p): ?>
      <option value="<?= $p['payment_id'] ?>">
        Payment #<?= $p['payment_id'] ?> - Order #<?= $p['order_id'] ?>
        (<?= h($p['first_name'] . ' ' . $p['last_name']) ?>)
        - ₱<?= number_format($p['amount_paid'], 2) ?> [<?= $p['order_status'] ?>]
      </option>
    <?php endforeach; ?>
  </select>
  <div class="mb-3">
    <label class="form-label">Method</label>
    <select name="payment_method" class="form-select">
      <option>cash</option><option>e-wallet</option><option>card</option>
    </select>
  </div>
  <div class="mb-3">
    <label class="form-label">Reference #</label>
    <input name="payment_reference" class="form-control" placeholder="e.g. GCASH-12345">
  </div>
  <button class="btn btn-success">Mark Paid</button>
</form>

<?php include __DIR__ . '/../footer.php'; ?>