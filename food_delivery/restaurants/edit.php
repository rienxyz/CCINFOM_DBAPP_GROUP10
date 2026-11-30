<?php
require_once __DIR__ . '/../functions.php';

$id = (int) get('id');
$stmt = $pdo->prepare("SELECT * FROM Restaurant WHERE restaurant_id=?");
$stmt->execute([$id]);
$r = $stmt->fetch();
if (!$r) { flash('error', "Restaurant not found."); redirect('list.php'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = post('restaurant_name');
    $address = post('address');
    $contact = post('contact_number');
    $cuisine = post('cuisine_type');
    $rating  = post('rating');
    $status  = post('active_status');

    if ($name === '' || $address === '' || $contact === '' || $cuisine === '')
        $errors[] = "All text fields required.";
    if ($rating < 0 || $rating > 5) $errors[] = "Rating must be 0.0–5.0.";

    if (!$errors) {
        $stmt = $pdo->prepare(
            "UPDATE Restaurant SET restaurant_name=?, address=?, contact_number=?,
                    cuisine_type=?, rating=?, active_status=?
             WHERE restaurant_id=?");
        $stmt->execute([$name, $address, $contact, $cuisine, $rating, $status, $id]);
        flash('success', "Restaurant updated.");
        redirect('list.php');
    }
    $r = array_merge($r, $_POST);
}

include __DIR__ . '/../header.php';
?>
<h2>Edit Restaurant #<?= $id ?></h2>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" class="bg-white p-3 rounded shadow-sm">
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Name</label>
      <input name="restaurant_name" class="form-control" value="<?= h($r['restaurant_name']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Address</label>
      <input name="address" class="form-control" value="<?= h($r['address']) ?>" required></div>
    <div class="col-md-4"><label class="form-label">Contact</label>
      <input name="contact_number" class="form-control" value="<?= h($r['contact_number']) ?>" required></div>
    <div class="col-md-4"><label class="form-label">Cuisine</label>
      <input name="cuisine_type" class="form-control" value="<?= h($r['cuisine_type']) ?>" required></div>
    <div class="col-md-4"><label class="form-label">Rating</label>
      <input type="number" step="0.1" min="0" max="5" name="rating"
             class="form-control" value="<?= h($r['rating']) ?>"></div>
    <div class="col-md-4"><label class="form-label">Status</label>
      <select name="active_status" class="form-select">
        <option <?= $r['active_status']==='active'?'selected':'' ?>>active</option>
        <option <?= $r['active_status']==='inactive'?'selected':'' ?>>inactive</option>
      </select></div>
  </div>
  <button class="btn btn-primary mt-3">Update</button>
  <a href="list.php" class="btn btn-secondary mt-3">Cancel</a>
</form>

<?php include __DIR__ . '/../footer.php'; ?>