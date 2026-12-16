<?php
/**
 * Measures page load times with a realistic amount of data (NFR02).
 * Usage:  php tests/measure_performance.php
 * Creates gym_perf with 500 members, about a year of payments and 60 days of
 * attendance, then loads four pages 30 times each in sequence.
 * Results are saved to evidence/performance.json.
 */
require __DIR__ . '/lib.php';

$DB = 'gym_perf';
$pdo = fresh_database($DB);
mt_srand(2026);   // fixed seed so every run creates the same data

$pdo->exec("INSERT INTO membership_plans (plan_name, duration, fee_amount) VALUES
            ('Monthly Standard','Monthly',3000), ('Quarterly Saver','Quarterly',8000), ('Yearly Pro','Yearly',30000)");
$fees = [1 => 3000, 2 => 8000, 3 => 30000];
$months = [1 => 1, 2 => 3, 3 => 12];

$insMember = $pdo->prepare('INSERT INTO members (name, phone, address, plan_id, joining_date, status) VALUES (?,?,?,?,?,?)');
$insPay = $pdo->prepare('INSERT INTO payments (member_id, amount, payment_date) VALUES (?,?,?)');
$insAtt = $pdo->prepare('INSERT INTO attendance (member_id, `date`) VALUES (?,?)');
$first = ['Ahmed', 'Bilal', 'Fatima', 'Usman', 'Ayesha', 'Hassan', 'Zainab', 'Imran', 'Sara', 'Daniyal', 'Hira', 'Kamran'];
$last = ['Khan', 'Hussain', 'Noor', 'Tariq', 'Malik', 'Raza', 'Ali', 'Shah', 'Javed', 'Ahmed', 'Iqbal', 'Butt'];

$pdo->beginTransaction();
for ($i = 1; $i <= 500; $i++) {
    $plan = [1, 1, 1, 2, 3][mt_rand(0, 4)];
    $joined = date('Y-m-d', strtotime('-' . mt_rand(10, 400) . ' days'));
    $status = $i % 10 === 0 ? 'Inactive' : 'Active';
    $insMember->execute([$first[mt_rand(0, 11)] . ' ' . $last[mt_rand(0, 11)], sprintf('0300%07d', $i),
        'Bahawalpur', $plan, $joined, $status]);
    // Payments every plan period from joining date, with some members falling behind.
    for ($d = strtotime($joined); $d <= time(); $d = strtotime("+{$months[$plan]} months", $d)) {
        if (mt_rand(1, 100) <= 85) {
            $insPay->execute([$i, $fees[$plan], date('Y-m-d', $d)]);
        }
    }
    if ($status === 'Active') {
        for ($day = 0; $day < 60; $day++) {
            if (mt_rand(1, 100) <= 35) {
                $insAtt->execute([$i, date('Y-m-d', strtotime("-$day days"))]);
            }
        }
    }
}
$pdo->commit();

$counts = [];
foreach (['members', 'payments', 'attendance'] as $t) {
    $counts[$t] = (int)$pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
}

$app = start_app($DB);
login($app);
$pages = ['dashboard.php', 'members.php', 'attendance.php', 'payments.php'];
$results = [];
try {
    foreach ($pages as $page) {
        http($app, $page);   // one warm-up request, not counted
        $times = [];
        $ok = true;
        for ($n = 0; $n < 30; $n++) {
            [$code, , , $ms] = http($app, $page);
            $ok = $ok && $code === 200;
            $times[] = round($ms, 2);
        }
        $results[$page] = [
            'all_200'   => $ok,
            'median_ms' => round(median($times), 2),
            'p95_ms'    => percentile($times, 0.95),
            'max_ms'    => max($times),
            'times_ms'  => $times,
        ];
        printf("%-15s median %6.1f ms   p95 %6.1f ms   max %6.1f ms\n", $page,
            $results[$page]['median_ms'], $results[$page]['p95_ms'], $results[$page]['max_ms']);
    }
} finally {
    stop_app($app);
}

$target = 1000;
$passed = !array_filter($results, fn($r) => !$r['all_200'] || $r['p95_ms'] >= $target);
$out = array_merge(['release' => '1.0', 'source_sha256' => source_hash()], environment($pdo),
    ['data' => $counts, 'requests_per_page' => 30, 'target_p95_ms' => $target, 'passed' => $passed, 'pages' => $results]);
drop_database($DB);
file_put_contents(APP_ROOT . '/evidence/performance.json', json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo "Data: {$counts['members']} members, {$counts['payments']} payments, {$counts['attendance']} attendance records\n";
echo $passed ? "All pages met the 1000 ms p95 target.\n" : "Target missed.\n";
exit($passed ? 0 : 1);
