<?php
require_once __DIR__ . '/../functions.php';

$customers   = $pdo->query("SELECT * FROM Customer WHERE account_status='active'")->fetchAll();
$restaurants = $pdo->query("SELECT * FROM Restaurant WHERE active_status='active'")->fetchAll();
$riders      = $pdo->query("SELECT * FROM Delivery_Rider WHERE delivery_status='available'")->fetchAll();
$menu_items  = $pdo->query(
    "SELECT item_id, restaurant_id, item_name, price, stock_quantity
     FROM Menu_Item
     WHERE available_status='available' AND stock_quantity > 0
     ORDER BY item_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cust_id     = (int) post('customer_id');
    $rest_id     = (int) post('restaurant_id');
    $rider_id    = (int) post('rider_id');
    $address     = post('delivery_address');
    $redeem_pts  = (int) post('points_redeemed', 0);

    // items come as arrays: item_id[], quantity[]
    $item_ids = $_POST['item_id'] ?? [];
    $qtys     = $_POST['quantity'] ?? [];

    $errors = [];
    if (!$cust_id || !$rest_id || !$rider_id) $errors[] = "Customer, restaurant, rider required.";
    if (count($item_ids) === 0) $errors[] = "Add at least one item.";

    try {
        $pdo->beginTransaction();

        // 1. Verify customer active
        $c = $pdo->prepare("SELECT loyalty_points FROM Customer WHERE customer_id=? AND account_status='active'");
        $c->execute([$cust_id]);
        $cust = $c->fetch();
        if (!$cust) throw new Exception("Customer not active.");

        // 2. Validate items belong to restaurant, available, enough stock
        $subtotal = 0;
        $validated = [];
        $check = $pdo->prepare("SELECT item_id, price, stock_quantity, available_status
                                FROM Menu_Item WHERE item_id=? AND restaurant_id=?");
        foreach ($item_ids as $i => $iid) {
            $qty = (int) $qtys[$i];
            if ($qty < 1) throw new Exception("Invalid quantity.");
            $check->execute([(int)$iid, $rest_id]);
            $it = $check->fetch();
            if (!$it) throw new Exception("Item $iid not from this restaurant.");
            if ($it['available_status'] !== 'available') throw new Exception("Item {$iid} unavailable.");
            if ($it['stock_quantity'] < $qty) throw new Exception("Not enough stock for item $iid.");
            $validated[] = ['id' => (int)$iid, 'qty' => $qty, 'price' => $it['price']];
            $subtotal += $it['price'] * $qty;
        }

        // 3. Loyalty redemption (1 pt = PHP 1)
        $discount = 0;
        if ($redeem_pts > 0) {
            if ($redeem_pts > $cust['loyalty_points']) throw new Exception("Not enough points.");
            $discount = min($redeem_pts, $subtotal); // cap at subtotal
            $pdo->prepare("UPDATE Customer SET loyalty_points = loyalty_points - ? WHERE customer_id=?")
                ->execute([$discount, $cust_id]);
        }
        $total = $subtotal - $discount;

        // 4. Insert order
        $ins = $pdo->prepare(
            "INSERT INTO customer_order
             (customer_id, restaurant_id, rider_id, order_timestamp, delivery_address,
              subtotal, points_redeemed, discount_amount, total_amount, order_status)
             VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?, 'pending')");
        $ins->execute([$cust_id, $rest_id, $rider_id, $address,
                       $subtotal, $discount, $discount, $total]);
        $order_id = $pdo->lastInsertId();

        // 5. Insert order items + deduct stock
        $ins_item = $pdo->prepare(
            "INSERT INTO Order_Item (order_id, item_id, quantity, unit_price, line_total)
             VALUES (?, ?, ?, ?, ?)");
        $dec_stock = $pdo->prepare(
            "UPDATE Menu_Item SET stock_quantity = stock_quantity - ? WHERE item_id=?");
        foreach ($validated as $v) {
            $line = $v['price'] * $v['qty'];
            $ins_item->execute([$order_id, $v['id'], $v['qty'], $v['price'], $line]);
            $dec_stock->execute([$v['qty'], $v['id']]);
        }

        // 6. Assign rider -> busy
        $pdo->prepare("UPDATE Delivery_Rider SET delivery_status='busy' WHERE rider_id=?")
            ->execute([$rider_id]);

        // 7. Auto-create Payment (unpaid)
        $pdo->prepare(
            "INSERT INTO Payment (order_id, amount_paid, payment_method, payment_status)
             VALUES (?, ?, 'cash', 'unpaid')")
            ->execute([$order_id, $total]);

        $pdo->commit();
        flash('success', "Order #$order_id placed. Total: ₱" . number_format($total, 2));
        redirect('/food_delivery/orders/view.php?id=' . $order_id);

    } catch (Exception $e) {
        $pdo->rollBack();
        $errors[] = $e->getMessage();
    }
}

include __DIR__ . '/../header.php';
?>
<h2>Place Food Order</h2>
<?php foreach (($errors ?? []) as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" class="bg-white p-3 rounded shadow-sm">
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label">Customer</label>
      <select name="customer_id" class="form-select" required>
        <option value="">- select -</option>
        <?php foreach ($customers as $c): ?>
          <option value="<?= $c['customer_id'] ?>">
            #<?= $c['customer_id'] ?> - <?= h($c['first_name'].' '.$c['last_name']) ?>
            (<?= $c['loyalty_points'] ?> pts)
          </option>
        <?php endforeach; ?>
      </select></div>
    <div class="col-md-4"><label class="form-label">Restaurant</label>
      <select name="restaurant_id" id="restaurant_select" class="form-select" required>
        <option value="">- select -</option>
        <?php foreach ($restaurants as $r): ?>
          <option value="<?= $r['restaurant_id'] ?>"><?= h($r['restaurant_name']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="col-md-4"><label class="form-label">Rider (available only)</label>
      <select name="rider_id" class="form-select" required>
        <option value="">- select -</option>
        <?php foreach ($riders as $r): ?>
          <option value="<?= $r['rider_id'] ?>">
            #<?= $r['rider_id'] ?> - <?= h($r['first_name'].' '.$r['last_name']) ?>
          </option>
        <?php endforeach; ?>
      </select></div>
    <div class="col-md-8"><label class="form-label">Delivery Address</label>
      <input name="delivery_address" class="form-control" required></div>
    <div class="col-md-4"><label class="form-label">Redeem Points</label>
      <input type="number" min="0" name="points_redeemed" class="form-control" value="0"></div>
  </div>

  <h5 class="mt-4">Items</h5>
  <div id="item-rows">
    <div class="row g-2 mb-2 item-row">
      <div class="col-md-8">
        <select class="form-select item-select" name="item_id[]" required>
          <option value="">- select a restaurant first -</option>
        </select>
      </div>
      <div class="col-md-3">
        <input class="form-control" name="quantity[]" type="number" min="1" value="1" required>
      </div>
    </div>
  </div>
  <button type="button" class="btn btn-sm btn-outline-primary" onclick="addRow()">+ Add item row</button>

  <div class="mt-3">
    <button class="btn btn-success">Place Order (transaction)</button>
    <a href="/food_delivery/index.php" class="btn btn-secondary">Cancel</a>
  </div>
</form>

<script>
const allMenuItems = <?= json_encode($menu_items) ?>;

function populateSelect(selectEl) {
  const restId = document.getElementById('restaurant_select').value;
  selectEl.innerHTML = '';

  if (!restId) {
    selectEl.innerHTML = '<option value="">- select a restaurant first -</option>';
    return;
  }

  const filtered = allMenuItems.filter(it => String(it.restaurant_id) === String(restId));
  if (filtered.length === 0) {
    selectEl.innerHTML = '<option value="">No available items for this restaurant</option>';
    return;
  }

  selectEl.innerHTML = '<option value="">- select item -</option>';
  filtered.forEach(it => {
    const opt = document.createElement('option');
    opt.value = it.item_id;
    opt.textContent = `#${it.item_id} - ${it.item_name} (₱${parseFloat(it.price).toFixed(2)} | Stock: ${it.stock_quantity})`;
    selectEl.appendChild(opt);
  });
}

document.getElementById('restaurant_select').addEventListener('change', () => {
  document.querySelectorAll('.item-select').forEach(populateSelect);
});

function addRow() {
  const r = document.querySelector('.item-row').cloneNode(true);
  r.querySelector('input[name="quantity[]"]').value = 1;
  populateSelect(r.querySelector('.item-select'));
  document.getElementById('item-rows').appendChild(r);
}
</script>

<?php include __DIR__ . '/../footer.php'; ?>