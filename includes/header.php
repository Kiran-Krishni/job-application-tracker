<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | Job Tracker</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
  <nav class="navbar">
    <div class="container">
      <span class="navbar-brand">Job Application Tracker</span>
      <?php if (!empty($_SESSION['user_id'])): ?>
        <form method="post" action="logout.php">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <button class="btn btn-outline-light btn-sm">Log out</button>
        </form>
      <?php endif; ?>
    </div>
  </nav>
  <main class="container py-4" style="max-width:<?= $width ?? '720px' ?>">
