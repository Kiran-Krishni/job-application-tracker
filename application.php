<?php
// One page for both adding and editing an application.
require __DIR__ . '/includes/init.php';
require_login();
$userId = $_SESSION['user_id'];
$id = (int) query('id');

$data = ['company' => '', 'position' => '', 'status' => 'Applied',
         'applied_date' => date('Y-m-d'), 'follow_up_date' => '', 'notes' => ''];

if ($id) {
    // The user_id check stops people opening someone else's record.
    $stmt = $db->prepare('SELECT * FROM applications WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    $found = $stmt->fetch();
    if (!$found) {
        http_response_code(404);
        exit('Application not found.');
    }
    $data = array_intersect_key($found, $data);
}

function valid_date(string $value): bool {
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach (array_keys($data) as $key) {
        $data[$key] = trim(field($key));
    }
    if ($data['company'] === '' || strlen($data['company']) > 150) $errors[] = 'Enter a company name (up to 150 characters).';
    if ($data['position'] === '' || strlen($data['position']) > 150) $errors[] = 'Enter a position (up to 150 characters).';
    if (!in_array($data['status'], STATUSES, true)) $errors[] = 'Choose a valid status.';
    if (!valid_date($data['applied_date'])) $errors[] = 'Enter a valid applied date.';
    if ($data['follow_up_date'] !== '' && !valid_date($data['follow_up_date'])) $errors[] = 'Enter a valid follow-up date.';
    if (strlen($data['notes']) > 2000) $errors[] = 'Notes are too long.';

    if (!$errors) {
        $values = [$data['company'], $data['position'], $data['status'], $data['applied_date'],
                   $data['follow_up_date'] ?: null, $data['notes']];
        if ($id) {
            $sql = 'UPDATE applications SET company = ?, position = ?, status = ?, applied_date = ?,
                    follow_up_date = ?, notes = ? WHERE id = ? AND user_id = ?';
            array_push($values, $id, $userId);
        } else {
            $sql = 'INSERT INTO applications (company, position, status, applied_date, follow_up_date, notes, user_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?)';
            $values[] = $userId;
        }
        $db->prepare($sql)->execute($values);
        redirect('dashboard.php');
    }
}

$title = $id ? 'Edit application' : 'Add application';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-3"><?= e($title) ?></h1>
<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>
<form method="post" class="card p-3">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <label class="form-label" for="company">Company</label>
  <input class="form-control mb-3" id="company" name="company" value="<?= e($data['company']) ?>" maxlength="150" required>
  <label class="form-label" for="position">Position</label>
  <input class="form-control mb-3" id="position" name="position" value="<?= e($data['position']) ?>" maxlength="150" required>
  <label class="form-label" for="status">Status</label>
  <select class="form-select mb-3" id="status" name="status">
    <?php foreach (STATUSES as $option): ?>
      <option <?= $data['status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
    <?php endforeach; ?>
  </select>
  <label class="form-label" for="applied_date">Applied date</label>
  <input class="form-control mb-3" type="date" id="applied_date" name="applied_date" value="<?= e($data['applied_date']) ?>" required>
  <label class="form-label" for="follow_up_date">Follow-up date (optional)</label>
  <input class="form-control mb-3" type="date" id="follow_up_date" name="follow_up_date" value="<?= e($data['follow_up_date'] ?? '') ?>">
  <label class="form-label" for="notes">Notes</label>
  <textarea class="form-control mb-3" id="notes" name="notes" rows="3" maxlength="2000"><?= e($data['notes'] ?? '') ?></textarea>
  <div>
    <button class="btn btn-primary">Save</button>
    <a class="btn btn-outline-secondary" href="dashboard.php">Cancel</a>
  </div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
