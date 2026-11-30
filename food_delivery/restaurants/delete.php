<?php
require_once __DIR__ . '/../functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('list.php');
$id = (int) post('id');

try {
    // Check dependents
    $a = $pdo->prepare("SELECT COUNT(*) FROM Menu_Item WHERE restaurant_id=?");
    $a->execute([$id]); $menu = $a->fetchColumn();

    $b = $pdo->prepare("SELECT COUNT(*) FROM customer_order WHERE restaurant_id=?");
    $b->execute([$id]); $orders = $b->fetchColumn();

    if ($menu == 0 && $orders == 0) {
        // Safe to delete
        $pdo->prepare("DELETE FROM Restaurant WHERE restaurant_id=?")->execute([$id]);
        flash('success', "Restaurant permanently deleted.");
    } else {
        // Has dependents -> soft delete
        $pdo->prepare("UPDATE Restaurant SET active_status='inactive' WHERE restaurant_id=?")->execute([$id]);
        flash('success', "Restaurant has related Menu Items or Orders, so it was set to 'inactive' to preserve history.");
    }
} catch (PDOException $e) {
    flash('error', "Database error: " . $e->getMessage());
}

redirect('list.php');
?>