<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../includes/academic-record-analyzer.php';

$pass = '0442501 | Requirements | (0442401) | 3 | C+ | Pass | Registered | 20251';
$fail = '0442501 | Requirements | 3 | F | Fail | Registered | 20232';
$incomplete = 'Incomplete Courses';
$outside = 'Not Calculated Out Of Plan : (  ) Hour / Hours';
$dependent = '0443501 | Design | (0442501) | 3';
$base = '0442401 | Basics | 3 | B | Pass | Registered | 20231';
$cases = [
    // Input rows, expected state, accept repeat, accept dependent, conflict.
    'M1 pass first' => [[$pass, $fail], 'completed', 0, 1, true],
    'M2 failure first' => [[$fail, $pass], 'completed', 0, 1, true],
    'M3 older incomplete' => [[$pass, $incomplete, $fail], 'completed', 0, 1, true],
    // Provisional handling of a later failed retake, not an MEU grading rule.
    'M4 later failure' => [[$pass, str_replace('20232', '20252', $fail)], 'completed', 0, 1, true],
    'M4 reversed' => [[str_replace('20232', '20252', $fail), $pass], 'completed', 0, 1, true],
    'newer passing grade' => [[$pass, str_replace(['20251', 'C+'], ['20242', 'D'], $pass)], 'completed', 0, 1, true],
    'N1 historical failure' => [[$pass, $outside, $fail, $incomplete], 'completed', 0, 1, true],
    'N2 outside only' => [[$outside, $fail], 'failed', 0, 0, false],
    'outside pass only' => [[$outside, $pass], 'completed', 0, 0, false],
    'incomplete only' => [[$incomplete, $fail], 'failed', 1, 0, false],
    'old incomplete without result' => [[$pass, $incomplete, '0442501 | Requirements | 3 | D- | 20232'], 'completed', 0, 1, true],
    'reversed sections' => [[$incomplete, $fail, 'Major Requirement Compulsory', $pass], 'completed', 0, 1, true],
    'prefixed code' => [[$fail, 'A' . $pass], 'completed', 0, 1, true],
    'ungraded and failed' => [['0442501 | Requirements | 3', $incomplete, $fail], 'failed', 1, 0, true],
    'same pass twice' => [[$pass, $pass], 'completed', 0, 1, false],
    'retake in progress' => [[$fail, '0442501 | Requirements | 3 | Registered | X | 20251'], 'in_progress', 0, 1, true],
];
$failed = 0;
foreach ($cases as $name => [$rows, $state, $repeat, $next, $warning]) {
    $facts = extractDeterministicCourseFacts(implode("\n", [$base, $dependent, ...$rows]));
    $course = $facts['0442501'];
    $results = validateRecommendations([['course_code'=>'0442501'], ['course_code'=>'0443501']], $facts, []);
    $ok = $course['completion_state'] === $state
        && $course['source_conflict'] === $warning
        && array_column($results, 'is_accepted') === [$repeat, $next]
        && $results[1]['conditional_on'] === ($state === 'in_progress' ? '0442501' : null);
    if ($state === 'completed' && $next) {
        $merged = mergeCourseWithDeterministicFacts(['semester_code'=>'20232'], $course);
        $ok = $ok && $merged['semester_code'] === '20251' && $merged['mark'] === 'C+'
            && $merged['prerequisite_codes'] === ['0442401'];
    }
    echo ($ok ? 'PASS ' : 'FAIL '), $name, ' ', $course['completion_state'], ' ', implode('/',array_column($results, 'is_accepted')), PHP_EOL;
    $failed += (int) !$ok;
}
echo count($cases), " scenarios, $failed failed\n";
exit($failed ? 1 : 0);
