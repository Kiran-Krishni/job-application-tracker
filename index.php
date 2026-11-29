<?php
require __DIR__ . '/includes/init.php';
redirect(empty($_SESSION['user_id']) ? 'login.php' : 'dashboard.php');
