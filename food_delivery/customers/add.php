<?php
require_once __DIR__ . '/../functions.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $last  = post('last_name');
    $first = post('first_name');
    $email = post('email');
    $phone = post('phone');
    $addr  = post('address');

    if ($last === '')  $errors[] = "Last name required.";
    if ($first === '') $errors[] = "First name required.";
    if ($email === '') $errors[] = "Email required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
    if ($phone === '') $errors[] = "Phone required.";
    if ($addr === '')  $errors[] = "Address required.";

    if (!$errors) {
        $chk = $pdo->prepare("SELECT 1 FROM Customer WHERE email=?");
        $chk->execute([$email]);
        if ($chk->fetch()) $errors[] = "Email already registered.";
    }

    if (!$errors) {
        try {
            $pdo->prepare(
                "INSERT INTO Customer
                 (last_name, first_name, email, phone, address, account_status, loyalty_points)
                 VALUES (?, ?, ?, ?, ?, 'active', 0)")
                ->execute([$last, $first, $email, $phone, $addr]);
            flash('success', "Customer registered.");
            redirect('list.php');
        } catch (PDOException $e) {
            $errors[] = "DB error: " . $e->getMessage();
        }
    }
}

include __DIR__ . '/../header.php';
?>
<h2>Register Customer</h2>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" class="bg-white p-3 rounded shadow-sm">
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Last Name</label>
      <input name="last_name" class="form-control" value="<?= h(post('last_name')) ?>" required></div>
    <div class="col-md-6"><label class="form-label">First Name</label>
      <input name="first_name" class="form-control" value="<?= h(post('first_name')) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" value="<?= h(post('email')) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Phone</label>
      <input name="phone" class="form-control" value="<?= h(post('phone')) ?>" required></div>
    <div class="col-md-12"><label class="form-label">Address</label>
      <input name="address" class="form-control" value="<?= h(post('address')) ?>" required></div>
  </div>
  <p class="text-muted small mt-3 mb-0">
    New accounts start with <b>0 loyalty points</b> and status <b>active</b>.
  </p>
  <button class="btn btn-primary mt-3">Save</button>
  <a href="list.php" class="btn btn-secondary mt-3">Cancel</a>
</form>

<?php include __DIR__ . '/../footer.php'; ?>