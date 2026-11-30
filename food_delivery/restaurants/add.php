<?php
require_once __DIR__ . '/../functions.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = post('restaurant_name');
    $address = post('address');
    $contact = post('contact_number');
    $cuisine = post('cuisine_type');
    $rating  = post('rating', '0.0');

    if ($name === '')    $errors[] = "Name is required.";
    if ($address === '') $errors[] = "Address is required.";
    if ($contact === '') $errors[] = "Contact is required.";
    if ($cuisine === '') $errors[] = "Cuisine is required.";
    if ($rating < 0 || $rating > 5) $errors[] = "Rating must be 0.0–5.0.";

    // uniqueness: name + address combo
    if (!$errors) {
        $chk = $pdo->prepare(
            "SELECT 1 FROM Restaurant WHERE restaurant_name=? AND address=?");
        $chk->execute([$name, $address]);
        if ($chk->fetch()) $errors[] = "That name+address combo already exists.";
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO Restaurant
                 (restaurant_name, address, contact_number, cuisine_type, rating, active_status)
                 VALUES (?, ?, ?, ?, ?, 'active')");
            $stmt->execute([$name, $address, $contact, $cuisine, $rating]);
            flash('success', "Restaurant added.");
            redirect('list.php');
        } catch (PDOException $e) {
            $errors[] = "DB error: " . $e->getMessage();
        }
    }
}

include __DIR__ . '/../header.php';
?>
<h2>Add Restaurant</h2>
<?php foreach ($errors as $e): ?>
  <div class="alert alert-danger"><?= h($e) ?></div>
<?php endforeach; ?>

<form method="post" class="bg-white p-3 rounded shadow-sm">
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Name</label>
      <input name="restaurant_name" class="form-control" value="<?= h(post('restaurant_name')) ?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Address</label>
      <input name="address" class="form-control" value="<?= h(post('address')) ?>" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">Contact Number</label>
      <input name="contact_number" class="form-control" value="<?= h(post('contact_number')) ?>" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">Cuisine</label>
      <input name="cuisine_type" class="form-control" value="<?= h(post('cuisine_type')) ?>" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">Rating (0.0–5.0)</label>
      <input type="number" step="0.1" min="0" max="5" name="rating"
             class="form-control" value="<?= h(post('rating', '0.0')) ?>">
    </div>
  </div>
  <button class="btn btn-primary mt-3">Save</button>
  <a href="list.php" class="btn btn-secondary mt-3">Cancel</a>
</form>

<?php include __DIR__ . '/../footer.php'; ?>