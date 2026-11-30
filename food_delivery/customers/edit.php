<?php
require_once __DIR__ . '/../functions.php';

$id = (int) get('id');
$stmt = $pdo->prepare("SELECT * FROM Customer WHERE customer_id=?");
$stmt->execute([$id]);
$c = $stmt->fetch();
if (!$c) { flash('error', "Customer not found."); redirect('list.php'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $last  = post('last_name');
    $first = post('first_name');
    $email = post('email');
    $phone = post('phone');
    $addr  = post('address');
    $stat  = post('account_status');

    if ($last === '' || $first === '' || $email === '' || $phone === '' || $addr === '')
        $errors[] = "All fields required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";

    if (!$errors) {
        $chk = $pdo->prepare("SELECT 1 FROM Customer WHERE email=? AND customer_id<>?");
        $chk->execute([$email, $id]);
        if ($chk->fetch()) $errors[] = "Email already used by another customer.";
    }

    if (!$errors) {
        $pdo->prepare(
            "UPDATE Customer SET last_name=?, first_name=?, email=?, phone=?,
                    address=?, account_status=?
             WHERE customer_id=?")
            ->execute([$last, $first, $email, $phone, $addr, $stat, $id]);
        flash('success', "Customer updated.");
        redirect('list.php');
    }
    $c = array_merge($c, $_POST);
}

include __DIR__ . '/../header.php';
?>
<h2>Edit Customer #<?= $id ?></h2>
<p class="text-muted small">
  <b>Loyalty points are never edited manually</b> — they change only through
  Place Food Order (redemption) and Complete Delivery (earning).
</p>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" class="bg-white p-3 rounded shadow-sm">
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Last Name</label>
      <input name="last_name" class="form-control" value="<?= h($c['last_name']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">First Name</label>
      <input name="first_name" class="form-control" value="<?= h($c['first_name']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" value="<?= h($c['email']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Phone</label>
      <input name="phone" class="form-control" value="<?= h($c['phone']) ?>" required></div>
    <div class="col-md-8"><label class="form-label">Address</label>
      <input name="address" class="form-control" value="<?= h($c['address']) ?>" required></div>
    <div class="col-md-4"><label class="form-label">Status</label>
      <select name="account_status" class="form-select">
        <option <?= $c['account_status']==='active'?'selected':'' ?>>active</option>
        <option <?= $c['account_status']==='inactive'?'selected':'' ?>>inactive</option>
      </select></div>
  </div>
  <div class="mt-3 p-2 bg-light rounded small">
    Loyalty points: <b><?= $c['loyalty_points'] ?></b> (read-only)
  </div>
  <button class="btn btn-primary mt-3">Update</button>
  <a href="list.php" class="btn btn-secondary mt-3">Cancel</a>
</form>

<?php include __DIR__ . '/../footer.php'; ?>