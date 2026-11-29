<?php
require __DIR__ . '/includes/init.php';
require_login();
$userId = $_SESSION['user_id'];

// Count applications in each status.
$counts = array_fill_keys(STATUSES, 0);
$stmt = $db->prepare('SELECT status, COUNT(*) AS total FROM applications WHERE user_id = ? GROUP BY status');
$stmt->execute([$userId]);
foreach ($stmt as $row) {
    $counts[$row['status']] = (int) $row['total'];
}

// Follow-ups that are due today or overdue.
$stmt = $db->prepare("SELECT id, company, position, follow_up_date FROM applications
    WHERE user_id = ? AND follow_up_date <= ? AND status IN ('Applied', 'Interview')
    ORDER BY follow_up_date");
$stmt->execute([$userId, date('Y-m-d')]);
$due = $stmt->fetchAll();

// Follow-ups coming in the next 7 days.
$stmt = $db->prepare("SELECT id, company, position, follow_up_date FROM applications
    WHERE user_id = ? AND follow_up_date > ? AND follow_up_date <= ? AND status IN ('Applied', 'Interview')
    ORDER BY follow_up_date");
$stmt->execute([$userId, date('Y-m-d'), date('Y-m-d', strtotime('+7 days'))]);
$upcoming = $stmt->fetchAll();

// Applications sent in each of the last 6 months.
$months = [];
$firstOfMonth = new DateTime('first day of this month');
for ($i = 5; $i >= 0; $i--) {
    $months[(clone $firstOfMonth)->modify("-$i months")->format('Y-m')] = 0;
}
$stmt = $db->prepare('SELECT applied_date FROM applications WHERE user_id = ?');
$stmt->execute([$userId]);
foreach ($stmt as $row) {
    $key = substr($row['applied_date'], 0, 7);
    if (isset($months[$key])) {
        $months[$key]++;
    }
}
$total = array_sum($counts);

// Build the list using the search box and status filter.
$search = trim(query('search'));
$status = query('status');
$sql = 'SELECT * FROM applications WHERE user_id = ?';
$params = [$userId];
if ($search !== '') {
    $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
    $sql .= " AND (company LIKE ? ESCAPE '!' OR position LIKE ? ESCAPE '!')";
    array_push($params, $like, $like);
}
if (in_array($status, STATUSES, true)) {
    $sql .= ' AND status = ?';
    $params[] = $status;
}
$stmt = $db->prepare($sql . ' ORDER BY applied_date DESC, id DESC');
$stmt->execute($params);
$applications = $stmt->fetchAll();

$colors = ['Applied' => 'primary', 'Interview' => 'warning', 'Offer' => 'success', 'Rejected' => 'danger'];
$title = 'Dashboard';
$width = '1140px';
require __DIR__ . '/includes/header.php';
?>
<div class="hero d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h1 class="h3 mb-1">Welcome, <?= e($_SESSION['user_name']) ?> 👋</h1>
    <div><?= date('l, j F Y') ?></div>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-light" href="export.php">Export CSV</a>
    <a class="btn btn-light" href="application.php">+ Add application</a>
  </div>
</div>

<div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3 mb-4">
  <?php foreach (['Total' => $total] + $counts as $label => $number): ?>
    <div class="col"><div class="card stat-card stat-<?= strtolower($label) ?> p-3 h-100">
      <div class="text-secondary"><?= e($label) ?></div>
      <div class="stat"><?= $number ?></div>
    </div></div>
  <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-4"><section class="card p-3 h-100">
    <h2 class="h6 mb-3">Applications by status</h2>
    <?php foreach ($counts as $label => $number): ?>
      <?php $percent = $total ? round($number / $total * 100) : 0; ?>
      <div class="mb-3" title="<?= e($label) ?>: <?= $number ?> of <?= $total ?>">
        <div class="d-flex justify-content-between small"><span><?= e($label) ?></span><span><?= $number ?> (<?= $percent ?>%)</span></div>
        <div class="track"><div class="fill" style="width:<?= $percent ?>%"></div></div>
      </div>
    <?php endforeach; ?>
  </section></div>

  <div class="col-lg-4"><section class="card p-3 h-100">
    <h2 class="h6 mb-3">Applied in the last 6 months</h2>
    <div class="columns">
      <?php $highest = max(1, max($months)); ?>
      <?php foreach ($months as $month => $number): ?>
        <?php $name = date('M', strtotime($month . '-01')); ?>
        <div class="column" title="<?= e($name) ?>: <?= $number ?>">
          <span class="small"><?= $number ?></span>
          <div class="bar" style="height:<?= round($number / $highest * 130) ?>px"></div>
          <span class="small text-secondary"><?= e($name) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section></div>

  <div class="col-lg-4"><section class="card p-3 h-100">
    <h2 class="h6 mb-3">Follow-ups</h2>
    <?php if (!$due && !$upcoming): ?>
      <p class="text-secondary mb-0">Nothing due in the next 7 days. 🎉</p>
    <?php endif; ?>
    <div class="followups">
      <?php foreach (array_merge($due, $upcoming) as $item): ?>
        <?php $isDue = $item['follow_up_date'] <= date('Y-m-d'); ?>
        <a class="followup" href="application.php?id=<?= (int) $item['id'] ?>">
          <span><strong><?= e($item['company']) ?></strong><br><small><?= e($item['position']) ?></small></span>
          <span class="text-end"><span class="badge text-bg-<?= $isDue ? 'warning' : 'secondary' ?>"><?= $isDue ? '⚠ Due' : 'Upcoming' ?></span><br><small><?= e($item['follow_up_date']) ?></small></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section></div>
</div>

<section class="card p-3" id="list">
<h2 class="h5 mb-3">My applications</h2>
<form class="row g-2 mb-3" action="dashboard.php#list">
  <div class="col-md-6"><input class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search company or position" aria-label="Search"></div>
  <div class="col-md-3">
    <select class="form-select" name="status" aria-label="Status">
      <option value="">All statuses</option>
      <?php foreach (STATUSES as $option): ?>
        <option <?= $status === $option ? 'selected' : '' ?>><?= e($option) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3 d-flex gap-2">
    <button class="btn btn-primary flex-fill">Filter</button>
    <a class="btn btn-outline-light" href="dashboard.php">Clear</a>
  </div>
</form>

<?php if (!$applications): ?>
  <p>No applications found.</p>
<?php else: ?>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Company</th><th>Position</th><th>Status</th><th>Applied</th><th>Follow-up</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($applications as $a): ?>
        <tr>
          <td><?= e($a['company']) ?></td>
          <td><?= e($a['position']) ?></td>
          <td><span class="badge text-bg-<?= $colors[$a['status']] ?>"><?= e($a['status']) ?></span></td>
          <td><?= e($a['applied_date']) ?></td>
          <td><?= e($a['follow_up_date'] ?? '-') ?></td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-outline-info" href="application.php?id=<?= (int) $a['id'] ?>">Edit</a>
            <form class="d-inline" method="post" action="delete.php" onsubmit="return confirm('Delete this application?')">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
