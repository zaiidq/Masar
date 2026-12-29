<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../includes/academic-record-analyzer.php';

$cases = [
    ['remaining_hours', 90, "Graded Hrs | 90\nHours Left | 51", null],
    ['remaining_hours', 12, 'Printed on 12/11/2026', null],
    ['remaining_hours', 132, "Remain Hrs | :\nPlan Hrs | 132", null],
    ['remaining_hours', 40, "Remain Hrs | 12\nRemain Hrs | 40", null],
    ['remaining_hours', 51, 'Hours Left | 51', 51],
    ['remaining_hours', 51, "Hours Left | 51\nRemaining Credit Hours | 49", null],
    ['remaining_hours', 40, 'Remain Hrs | : | : | 0', 0],
    ['earned_hours', 87, 'Total Earned Hours: 87', 87],
    ['gpa', 3, 'Page | 3', null],
    ['gpa', 3.5, 'Semester GPA | 3.50', null],
];
foreach ($cases as $i => [$field, $model, $rows, $expected]) {
    $actual = reconcileSummaryWithRecord(normaliseSummary([$field => $model]), $rows);
    if ($actual[$field] !== $expected) {
        throw new RuntimeException("Incorrect reconciliation for case $i");
    }
}

$rows = "0411200 | Intro | 3 | Pass\n0411201 | Practice | 3 | Fail\n"
    . "(0411200 &\n0411201)\n0411300 | Boarding Pass Systems | 3";
$facts = extractDeterministicCourseFacts($rows);
$result = validateRecommendations([['course_code' => '0411300']], $facts, []);
if ($facts['0411300']['completion_state'] !== 'remaining'
    || $facts['0411300']['prerequisite_codes'] !== ['0411200', '0411201']
    || $result[0]['is_accepted'] !== 0
    || !str_contains($result[0]['rejection_reason'], '0411201')) {
    throw new RuntimeException('Wrapped prerequisites must still block the dependent course.');
}
echo "10 summary cases and 1 wrapped prerequisite case passed.\n";
