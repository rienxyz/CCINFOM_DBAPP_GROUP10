<?php
require_once __DIR__ . '/../functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('list.php');
$id = (int) post('id');

$chk = $pdo->prepare("SELECT COUNT(*) FROM customer_order WHERE customer_id=?");
$chk->execute([$id]);
$count = $chk->fetchColumn();

if ($count == 0) {
    $pdo->prepare("DELETE FROM Customer WHERE customer_id=?")->execute([$id]);
    flash('success', "Customer permanently deleted.");
} else {
    $pdo->prepare("UPDATE Customer SET account_status='inactive' WHERE customer_id=?")
        ->execute([$id]);
    flash('success', "Customer has orders — set to inactive instead.");
}
redirect('list.php');