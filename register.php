<?php
require __DIR__ . '/includes/init.php';

$errors = [];
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name     = trim(field('name'));
    $email    = strtolower(trim(field('email')));
    $password = field('password');

    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Enter your name (up to 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if (!$errors) {
        $check = $db->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'That email is already registered.';
        } else {
            $insert = $db->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $insert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            log_in((int) $db->lastInsertId(), $name);
            redirect('dashboard.php');
        }
    }
}

$title = 'Register';
$width = '960px';
$bodyClass = 'auth-page';
require __DIR__ . '/includes/header.php';
?>
<div class="card auth overflow-hidden mt-md-4">
<div class="row g-0">
<?php require __DIR__ . '/includes/auth_intro.php'; ?>
<div class="col-md-6 p-4 p-lg-5">
<h1 class="h3">Create an account</h1>
<p class="text-secondary">It only takes a minute.</p>
<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <label class="form-label" for="name">Name</label>
  <input class="form-control mb-3" id="name" name="name" value="<?= e($name) ?>" maxlength="100" required>
  <label class="form-label" for="email">Email</label>
  <input class="form-control mb-3" id="email" type="email" name="email" value="<?= e($email) ?>" maxlength="150" required>
  <label class="form-label" for="password">Password (at least 8 characters)</label>
  <input class="form-control mb-3" id="password" type="password" name="password" minlength="8" required>
  <button class="btn btn-primary btn-lg w-100">Register</button>
</form>
<p class="mt-3">Already have an account? <a href="login.php">Log in</a></p>
</div>
</div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
