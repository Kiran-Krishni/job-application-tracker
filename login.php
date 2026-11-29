<?php
require __DIR__ . '/includes/init.php';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = strtolower(trim(field('email')));

    $query = $db->prepare('SELECT id, name, password_hash FROM users WHERE email = ?');
    $query->execute([$email]);
    $user = $query->fetch();

    if ($user && password_verify(field('password'), $user['password_hash'])) {
        log_in((int) $user['id'], $user['name']);
        redirect('dashboard.php');
    }
    $error = 'Wrong email or password.';
}

$title = 'Log in';
$width = '960px';
$bodyClass = 'auth-page';
require __DIR__ . '/includes/header.php';
?>
<div class="card auth overflow-hidden mt-md-4">
<div class="row g-0">
<?php require __DIR__ . '/includes/auth_intro.php'; ?>
<div class="col-md-6 p-4 p-lg-5">
<h1 class="h3">Log in</h1>
<p class="text-secondary">Welcome back! Log in to continue.</p>
<?php if ($error): ?>
  <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <label class="form-label" for="email">Email</label>
  <input class="form-control mb-3" id="email" type="email" name="email" value="<?= e($email) ?>" required>
  <label class="form-label" for="password">Password</label>
  <input class="form-control mb-3" id="password" type="password" name="password" required>
  <button class="btn btn-primary btn-lg w-100">Log in</button>
</form>
<p class="mt-3">New here? <a href="register.php">Create an account</a></p>
</div>
</div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
