<?php
/**
 * Export the student list as CSV.
 *
 * GET params (same as the list view, so an export matches what is shown):
 *   q    — optional search filter (name or NIM)
 *   sort — column to sort by (allow-listed by Student::normalizeSort())
 *   dir  — asc | desc
 *
 * Streams the file with fputcsv (commas/quotes in values are escaped
 * automatically) — no temp file, no memory blow-up on large lists.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Student.php';

$search = trim($_GET['q'] ?? '');
$filter = $search === '' ? null : $search;
[$sortBy, $sortDir] = Student::normalizeSort($_GET['sort'] ?? 'id', $_GET['dir'] ?? 'desc');

$rows = Student::exportRows($filter, $sortBy, $sortDir);

$filename = 'students-' . date('Ymd') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');

// UTF-8 BOM so Excel opens non-ASCII names correctly.
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, ['id', 'nim', 'name', 'email', 'major', 'enrollment_year']);

foreach ($rows as $row) {
    fputcsv($out, [
        $row['id'],
        $row['nim'],
        $row['name'],
        $row['email'],
        $row['major'],
        $row['enrollment_year'],
    ]);
}

fclose($out);
