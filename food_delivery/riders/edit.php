<?php
require_once __DIR__ . '/../functions.php';

$id = (int) get('id');
$stmt = $pdo->prepare("SELECT * FROM Delivery_Rider WHERE rider_id=?");
$stmt->execute([$id]);
$r = $stmt->fetch();
if (!$r) { flash('error', "Rider not found."); redirect('list.php'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $last  = post('last_name');
    $first = post('first_name');
    $phone = post('phone');
    $veh   = post('vehicle_type');
    $stat  = post('delivery_status');

    if ($last === '' || $first === '' || $phone === '') $errors[] = "All fields required.";
    if (!in_array($veh, ['motorcycle','bicycle','car'])) $errors[] = "Invalid vehicle.";

    // Business rule: busy rider cannot be set to inactive
    if ($r['delivery_status'] === 'busy' && $stat === 'inactive') {
        $errors[] = "Cannot set a busy rider to inactive. Complete the delivery first.";
    }

    if (!$errors) {
        $pdo->prepare(
            "UPDATE Delivery_Rider SET last_name=?, first_name=?, phone=?,
                    vehicle_type=?, delivery_status=?
             WHERE rider_id=?")
            ->execute([$last, $first, $phone, $veh, $stat, $id]);
        flash('success', "Rider updated.");
        redirect('list.php');
    }
    $r = array_merge($r, $_POST);
}

include __DIR__ . '/../header.php';
?>
<h2>Edit Rider #<?= $id ?></h2>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" class="bg-white p-3 rounded shadow-sm">
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Last Name</label>
      <input name="last_name" class="form-control" value="<?= h($r['last_name']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">First Name</label>
      <input name="first_name" class="form-control" value="<?= h($r['first_name']) ?>" required></div>
    <div class="col-md-4"><label class="form-label">Phone</label>
      <input name="phone" class="form-control" value="<?= h($r['phone']) ?>" required></div>
    <div class="col-md-4"><label class="form-label">Vehicle</label>
      <select name="vehicle_type" class="form-select">
        <?php foreach (['motorcycle','bicycle','car'] as $v): ?>
          <option <?= $r['vehicle_type']===$v?'selected':'' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="col-md-4"><label class="form-label">Status</label>
      <select name="delivery_status" class="form-select">
        <?php foreach (['available','busy','inactive'] as $s): ?>
          <option <?= $r['delivery_status']===$s?'selected':'' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <button class="btn btn-primary mt-3">Update</button>
  <a href="list.php" class="btn btn-secondary mt-3">Cancel</a>
</form>

<?php include __DIR__ . '/../footer.php'; ?>