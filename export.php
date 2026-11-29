<?php
// Downloads the user's applications as a spreadsheet-friendly CSV file.
require __DIR__ . '/includes/init.php';
require_login();

$stmt = $db->prepare('SELECT company, position, status, applied_date, follow_up_date, notes
    FROM applications WHERE user_id = ? ORDER BY applied_date DESC');
$stmt->execute([$_SESSION['user_id']]);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="applications.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Company', 'Position', 'Status', 'Applied', 'Follow-up', 'Notes'], ',', '"', '');
foreach ($stmt as $row) {
    // Stop text such as =SUM() from running as a spreadsheet formula.
    $safe = array_map(fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v, $row);
    fputcsv($out, $safe, ',', '"', '');
}
fclose($out);
