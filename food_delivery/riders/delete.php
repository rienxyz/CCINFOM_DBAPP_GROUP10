<?php
require_once __DIR__ . '/../functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('list.php');
$id = (int) post('id');

$chk = $pdo->prepare("SELECT COUNT(*) FROM customer_order WHERE rider_id=?");
$chk->execute([$id]);
$count = $chk->fetchColumn();

if ($count == 0) {
    $pdo->prepare("DELETE FROM Delivery_Rider WHERE rider_id=?")->execute([$id]);
    flash('success', "Rider permanently deleted.");
} else {
    $pdo->prepare("UPDATE Delivery_Rider SET delivery_status='inactive' WHERE rider_id=?")
        ->execute([$id]);
    flash('success', "Rider has orders — set to inactive instead.");
}
redirect('list.php');