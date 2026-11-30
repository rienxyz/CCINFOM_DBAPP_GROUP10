<?php
require_once __DIR__ . '/../functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('list.php');
$id = (int) post('id');

try {
    $pdo->beginTransaction();

    // 1. Lock & load the order
    $stmt = $pdo->prepare("SELECT * FROM customer_order WHERE order_id=? FOR UPDATE");
    $stmt->execute([$id]);
    $o = $stmt->fetch();
    if (!$o) throw new Exception("Order not found.");
    if ($o['order_status'] !== 'pending')
        throw new Exception("Only pending orders can be cancelled.");

    // 2. Mark cancelled
    $pdo->prepare("UPDATE customer_order SET order_status='cancelled' WHERE order_id=?")
        ->execute([$id]);

    // 3. Restore stock for each item
    $items = $pdo->prepare("SELECT item_id, quantity FROM Order_Item WHERE order_id=?");
    $items->execute([$id]);
    $restore = $pdo->prepare(
        "UPDATE Menu_Item SET stock_quantity = stock_quantity + ? WHERE item_id=?");
    foreach ($items->fetchAll() as $it) {
        $restore->execute([$it['quantity'], $it['item_id']]);
    }

    // 4. Refund redeemed points
    if ((int)$o['points_redeemed'] > 0) {
        $pdo->prepare(
            "UPDATE Customer SET loyalty_points = loyalty_points + ? WHERE customer_id=?")
            ->execute([$o['points_redeemed'], $o['customer_id']]);
    }

    // 5. Free the rider
    $pdo->prepare(
        "UPDATE Delivery_Rider SET delivery_status='available'
         WHERE rider_id=? AND delivery_status='busy'")
        ->execute([$o['rider_id']]);

    $pdo->commit();
    flash('success', "Order #$id cancelled. Stock and points restored.");
} catch (Exception $e) {
    $pdo->rollBack();
    flash('error', $e->getMessage());
}
redirect('list.php');