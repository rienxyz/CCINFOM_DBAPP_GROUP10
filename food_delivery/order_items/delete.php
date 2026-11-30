<?php
require_once __DIR__ . '/../functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('list.php');
$id = (int) post('id');

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT oi.*, o.order_status
         FROM Order_Item oi JOIN customer_order o ON oi.order_id = o.order_id
         WHERE oi.order_item_id = ? FOR UPDATE");
    $stmt->execute([$id]);
    $r = $stmt->fetch();
    if (!$r) throw new Exception("Order item not found.");
    if ($r['order_status'] !== 'pending')
        throw new Exception("Only items in pending orders can be removed.");

    // ensure at least one other item remains
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM Order_Item WHERE order_id=? AND order_item_id<>?");
    $cnt->execute([$r['order_id'], $id]);
    if ($cnt->fetchColumn() < 1)
        throw new Exception("An order must keep at least one item. Cancel the order instead.");

    // delete line
    $pdo->prepare("DELETE FROM Order_Item WHERE order_item_id=?")->execute([$id]);

    // restore stock
    $pdo->prepare("UPDATE Menu_Item SET stock_quantity = stock_quantity + ? WHERE item_id=?")
        ->execute([$r['quantity'], $r['item_id']]);

    // recalc totals
    $sum = $pdo->prepare("SELECT COALESCE(SUM(line_total),0) FROM Order_Item WHERE order_id=?");
    $sum->execute([$r['order_id']]);
    $subtotal = (float)$sum->fetchColumn();

    $d = $pdo->prepare("SELECT points_redeemed FROM customer_order WHERE order_id=?");
    $d->execute([$r['order_id']]);
    $discount = (float)$d->fetchColumn();

    $pdo->prepare("UPDATE customer_order SET subtotal=?, total_amount=? WHERE order_id=?")
        ->execute([$subtotal, max(0, $subtotal - $discount), $r['order_id']]);

    $pdo->commit();
    flash('success', "Line removed. Stock restored and totals recalculated.");
} catch (Exception $e) {
    $pdo->rollBack();
    flash('error', $e->getMessage());
}
redirect('list.php');