<?php
require_once __DIR__ . '/../functions.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $last  = post('last_name');
    $first = post('first_name');
    $phone = post('phone');
    $veh   = post('vehicle_type');

    if ($last === '' || $first === '' || $phone === '') $errors[] = "All fields required.";
    if (!in_array($veh, ['motorcycle','bicycle','car'])) $errors[] = "Invalid vehicle.";

    if (!$errors) {
        $pdo->prepare(
            "INSERT INTO Delivery_Rider
             (last_name, first_name, phone, vehicle_type, delivery_status)
             VALUES (?, ?, ?, ?, 'available')")
            ->execute([$last, $first, $phone, $veh]);
        flash('success', "Rider added. Default status: available.");
        redirect('list.php');
    }
}

include __DIR__ . '/../header.php';
?>
<h2>Add Delivery Rider</h2>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" class="bg-white p-3 rounded shadow-sm">
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Last Name</label>
      <input name="last_name" class="form-control" value="<?= h(post('last_name')) ?>" required></div>
    <div class="col-md-6"><label class="form-label">First Name</label>
      <input name="first_name" class="form-control" value="<?= h(post('first_name')) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Phone</label>
      <input name="phone" class="form-control" value="<?= h(post('phone')) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Vehicle</label>
      <select name="vehicle_type" class="form-select">
        <option>motorcycle</option><option>bicycle</option><option>car</option>
      </select></div>
  </div>
  <button class="btn btn-primary mt-3">Save</button>
  <a href="list.php" class="btn btn-secondary mt-3">Cancel</a>
</form>

<?php include __DIR__ . '/../footer.php'; ?>