<?php
require __DIR__ . '/includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $stmt = $db->prepare('DELETE FROM applications WHERE id = ? AND user_id = ?');
    $stmt->execute([(int) field('id'), $_SESSION['user_id']]);
}
redirect('dashboard.php');
