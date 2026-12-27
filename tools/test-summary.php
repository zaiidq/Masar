<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

require_once __DIR__ . '/../includes/academic-record-analyzer.php';

$cases = [
    'separate colons' => [
        "Attempted Hrs | : | 99 | Graded Hrs | : | 90\nEarned Hrs | : | 87 | GPA | : | 3.05\nPlan Hrs | : | 135 | Remain Hrs | : | 48",
        ['attempted_hours' => 99, 'graded_hours' => 90, 'earned_hours' => 87,
         'gpa' => 3.05, 'plan_hours' => 135, 'remaining_hours' => 48],
    ],
    'inline' => ['Plan Hrs: 135 | GPA: 3.50', ['plan_hours' => 135, 'gpa' => 3.5]],
    'adjacent' => ['Earned Hrs | 87 | Remain Hrs | : 48', ['earned_hours' => 87, 'remaining_hours' => 48]],
    'zero' => ['Remain Hrs | : | 0', ['remaining_hours' => 0]],
    'next row' => ["Plan Hrs | Remain Hrs\n135 | 48", ['plan_hours' => 135, 'remaining_hours' => 48]],
    'no value' => ['Remain Hrs | :', ['remaining_hours' => null]],
    'no borrowing' => ['Remain Hrs | : | GPA | : | 3', ['remaining_hours' => null, 'gpa' => 3.0]],
    'conflict' => ["Remain Hrs | : | 48\nRemain Hrs | 49", ['remaining_hours' => null]],
    'invalid hours' => ['Earned Hrs | : | 3.5', ['earned_hours' => null]],
    'course row' => ['0123456 | GPA | : | 3.5', ['gpa' => null]],
];

$failures = 0;
foreach ($cases as $name => [$rows, $expected]) {
    $actual = extractDeterministicSummary($rows);
    foreach ($expected as $key => $value) {
        if (!array_key_exists($key, $actual) || $actual[$key] !== $value) {
            fwrite(STDERR, "FAIL $name ($key)\n");
            $failures++;
        }
    }
}

$model = normaliseSummary(['earned_hours' => 87, 'remaining_hours' => 87]);
$checked = reconcileSummaryWithRecord($model, $cases['separate colons'][0]);
if ($checked['remaining_hours'] !== 48 || $checked['earned_hours'] !== 87) {
    fwrite(STDERR, "FAIL model value from another field\n");
    $failures++;
}
echo count($cases) + 1, " scenarios, $failures failed checks\n";
exit($failures ? 1 : 0);
