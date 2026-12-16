<?php
/**
 * Release 1.0 acceptance tests.
 * Usage (from the project folder):  php tests/run_tests.php
 * Uses a separate database called gym_test, which is created and removed by the script.
 * Results are printed and saved to evidence/tests.json. Exit code 0 means every case passed.
 */
require __DIR__ . '/lib.php';

$DB = 'gym_test';
$pdo = fresh_database($DB);
$app = start_app($DB);
$cases = [];

function check(string $id, string $req, string $title, $expected, $observed): void
{
    global $cases;
    $passed = $expected === $observed;
    $cases[] = compact('id', 'req', 'title', 'expected', 'observed', 'passed');
    printf("%s %-4s %s\n", $passed ? 'PASS' : 'FAIL', $id, $title);
}
function count_rows(PDO $pdo, string $table, string $where = '1', array $p = []): int
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE $where");
    $st->execute($p);
    return (int)$st->fetchColumn();
}
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

try {
    // T01: protected pages redirect to the login page without a session.
    [$code, $loc] = http($app, 'dashboard.php');
    check('T01', 'FR001', 'Dashboard opened without logging in', [302, 'index.php'], [$code, $loc]);

    // T02: wrong password is rejected and no session is created.
    [$code, , $body] = http($app, 'index.php', ['username' => 'admin', 'password' => 'wrong-pass']);
    $after = http($app, 'dashboard.php')[0];
    check('T02', 'FR001', 'Login with a wrong password', [200, true, 302],
        [$code, str_contains($body, 'Invalid username or password'), $after]);

    // T03: an SQL-injection style username is treated as plain text.
    [$code, , $body] = http($app, 'index.php', ['username' => "' OR '1'='1", 'password' => "' OR '1'='1"]);
    check('T03', 'NFR03', 'Login with an SQL injection string', [200, true],
        [$code, str_contains($body, 'Invalid username or password')]);

    // T04: correct credentials open the dashboard.
    [$code, $loc] = http($app, 'index.php', ['username' => 'admin', 'password' => 'Admin@123']);
    [$dcode, , $dbody] = http($app, 'dashboard.php');
    check('T04', 'FR001', 'Login with the correct password', [302, 'dashboard.php', 200, true],
        [$code, $loc, $dcode, str_contains($dbody, 'Total Members')]);

    // T05: two valid plans are saved.
    $c1 = http($app, 'plans.php', ['action' => 'add', 'plan_name' => 'Monthly Standard', 'duration' => 'Monthly', 'fee_amount' => '3000'])[0];
    $c2 = http($app, 'plans.php', ['action' => 'add', 'plan_name' => 'Yearly Pro', 'duration' => 'Yearly', 'fee_amount' => '30000'])[0];
    $fee = $pdo->query("SELECT fee_amount FROM membership_plans WHERE plan_name = 'Monthly Standard'")->fetchColumn();
    check('T05', 'FR005', 'Add Monthly Standard (3,000) and Yearly Pro (30,000)', [302, 302, 2, '3000.00'],
        [$c1, $c2, count_rows($pdo, 'membership_plans'), $fee]);
    $monthly = (int)$pdo->query("SELECT plan_id FROM membership_plans WHERE plan_name = 'Monthly Standard'")->fetchColumn();
    $yearly = (int)$pdo->query("SELECT plan_id FROM membership_plans WHERE plan_name = 'Yearly Pro'")->fetchColumn();

    // T06: a zero fee and a duplicate plan name are rejected.
    [$c1, , $b1] = http($app, 'plans.php', ['action' => 'add', 'plan_name' => 'Free Trial', 'duration' => 'Monthly', 'fee_amount' => '0']);
    [$c2, , $b2] = http($app, 'plans.php', ['action' => 'add', 'plan_name' => 'monthly standard', 'duration' => 'Monthly', 'fee_amount' => '2500']);
    check('T06', 'FR005', 'Plan with fee 0 and a duplicate plan name', [200, true, 200, true, 2],
        [$c1, str_contains($b1, 'Fee must be a number greater than zero'), $c2,
         str_contains($b2, 'already exists'), count_rows($pdo, 'membership_plans')]);

    // T07: two valid members are added; the phone number is stored as digits only.
    $joined = date('Y-m-d', strtotime('-10 days'));
    $c1 = http($app, 'members.php', ['action' => 'add', 'name' => 'Ali Raza', 'phone' => '0300-1234567',
        'address' => 'Model Town, Bahawalpur', 'plan_id' => $monthly, 'joining_date' => $joined])[0];
    $c2 = http($app, 'members.php', ['action' => 'add', 'name' => 'Sana Iqbal', 'phone' => '03217654321',
        'address' => '', 'plan_id' => $monthly, 'joining_date' => $today])[0];
    $ali = $pdo->query("SELECT * FROM members WHERE name = 'Ali Raza'")->fetch();
    $sanaId = (int)$pdo->query("SELECT member_id FROM members WHERE name = 'Sana Iqbal'")->fetchColumn();
    check('T07', 'FR002', 'Add members Ali Raza and Sana Iqbal', [302, 302, 2, '03001234567', 'Active'],
        [$c1, $c2, count_rows($pdo, 'members'), $ali['phone'], $ali['status']]);
    $aliId = (int)$ali['member_id'];

    // T08: invalid name, invalid phone and a future joining date are rejected.
    [$c1, , $b1] = http($app, 'members.php', ['action' => 'add', 'name' => 'A1', 'phone' => '12ab',
        'plan_id' => $monthly, 'joining_date' => $today]);
    [$c2, , $b2] = http($app, 'members.php', ['action' => 'add', 'name' => 'Usman Ali', 'phone' => '03001112222',
        'plan_id' => $monthly, 'joining_date' => $tomorrow]);
    check('T08', 'FR002', 'Invalid name and phone; joining date in the future', [200, true, true, 200, true, 2],
        [$c1, str_contains($b1, 'Name must be'), str_contains($b1, 'Phone number must contain'),
         $c2, str_contains($b2, 'Joining date must be'), count_rows($pdo, 'members')]);

    // T09: member details are updated.
    $code = http($app, 'members.php', ['action' => 'update', 'member_id' => $aliId, 'name' => 'Ali Raza',
        'phone' => '03009876543', 'address' => 'Model Town, Bahawalpur', 'plan_id' => $yearly,
        'joining_date' => $joined, 'status' => 'Active'])[0];
    $row = $pdo->query("SELECT phone, plan_id FROM members WHERE member_id = $aliId")->fetch();
    check('T09', 'FR003', 'Update phone and move Ali Raza to Yearly Pro', [302, '03009876543', $yearly],
        [$code, $row['phone'], (int)$row['plan_id']]);

    // T10: attendance is marked for today.
    $code = http($app, 'attendance.php', ['member_id' => $aliId, 'date' => $today])[0];
    check('T10', 'FR006', 'Mark Ali Raza present today', [302, 1],
        [$code, count_rows($pdo, 'attendance', 'member_id = ?', [$aliId])]);

    // T11: the same member cannot be marked twice on the same day.
    http($app, 'attendance.php', ['member_id' => $aliId, 'date' => $today]);
    $body = http($app, "attendance.php?date=$today")[2];
    check('T11', 'FR006', 'Mark Ali Raza present again on the same day', [true, 1],
        [str_contains($body, 'already marked present'), count_rows($pdo, 'attendance', 'member_id = ?', [$aliId])]);

    // T12: attendance cannot be recorded for a future date.
    http($app, 'attendance.php', ['member_id' => $aliId, 'date' => $tomorrow]);
    $body = http($app, "attendance.php?date=$today")[2];
    check('T12', 'FR006', 'Attendance for tomorrow', [true, 1],
        [str_contains($body, 'not in the future'), count_rows($pdo, 'attendance')]);

    // T13: a valid payment is saved and extends the paid-until date by the plan duration.
    $code = http($app, 'payments.php', ['member_id' => $aliId, 'amount' => '30000', 'payment_date' => $today])[0];
    $members = http($app, 'members.php')[2];
    $paidUntil = date('j M Y', strtotime('+12 months'));
    check('T13', 'FR007', 'Record PKR 30,000 for Ali Raza (Yearly Pro)', [302, 1, true],
        [$code, count_rows($pdo, 'payments'), str_contains($members, $paidUntil)]);

    // T14: negative amounts and future dates are rejected.
    [$c1, , $b1] = http($app, 'payments.php', ['member_id' => $aliId, 'amount' => '-500', 'payment_date' => $today]);
    [$c2, , $b2] = http($app, 'payments.php', ['member_id' => $aliId, 'amount' => '3000', 'payment_date' => $tomorrow]);
    check('T14', 'FR007', 'Payment of -500; payment dated tomorrow', [200, true, 200, true, 1],
        [$c1, str_contains($b1, 'Amount must be'), $c2, str_contains($b2, 'Payment date must be'), count_rows($pdo, 'payments')]);

    // T15: dashboard figures match the stored records.
    $dash = http($app, 'dashboard.php')[2];
    preg_match_all('/data-stat="([^"]+)">([^<]*)/', $dash, $m);
    $shown = array_combine(array_map('html_entity_decode', $m[1]), $m[2]);
    check('T15', 'FR008', 'Dashboard after the steps above',
        ['Total Members' => '2', 'Active Memberships' => '2', 'Fees Up to Date' => '1', 'Fee Due' => '1',
         'Collected This Month' => 'PKR 30,000', "Today's Attendance" => '1'], $shown);

    // T16: an inactive member cannot be marked present, and leaves the fee-due count.
    http($app, 'members.php', ['action' => 'update', 'member_id' => $sanaId, 'name' => 'Sana Iqbal',
        'phone' => '03217654321', 'address' => '', 'plan_id' => $monthly, 'joining_date' => $today, 'status' => 'Inactive']);
    http($app, 'attendance.php', ['member_id' => $sanaId, 'date' => $today]);
    $body = http($app, "attendance.php?date=$today")[2];
    $dash = http($app, 'dashboard.php')[2];
    preg_match('/data-stat="Fee Due">(\d+)/', $dash, $due);
    check('T16', 'FR003, FR006', 'Set Sana Iqbal Inactive, then mark her present', [true, 0, '0'],
        [str_contains($body, 'is Inactive'), count_rows($pdo, 'attendance', 'member_id = ?', [$sanaId]), $due[1] ?? null]);

    // T17: a member with attendance or payment history is not deleted.
    http($app, 'members.php', ['action' => 'delete', 'member_id' => $aliId]);
    $body = http($app, 'members.php')[2];
    check('T17', 'FR004', 'Delete Ali Raza (has attendance and a payment)', [true, 1],
        [str_contains($body, 'Set the status to Inactive instead'), count_rows($pdo, 'members', 'member_id = ?', [$aliId])]);

    // T18: a member without history is deleted.
    http($app, 'members.php', ['action' => 'delete', 'member_id' => $sanaId]);
    $body = http($app, 'members.php')[2];
    check('T18', 'FR004', 'Delete Sana Iqbal (no history)', [true, 0],
        [str_contains($body, 'Member was deleted'), count_rows($pdo, 'members', 'member_id = ?', [$sanaId])]);

    // T19: a plan in use cannot be deleted; an unused plan can.
    http($app, 'plans.php', ['action' => 'delete', 'plan_id' => $yearly]);
    $b1 = http($app, 'plans.php')[2];
    http($app, 'plans.php', ['action' => 'delete', 'plan_id' => $monthly]);
    $b2 = http($app, 'plans.php')[2];
    check('T19', 'FR005', 'Delete Yearly Pro (in use), then Monthly Standard (unused)', [true, true, 1],
        [str_contains($b1, 'assigned to 1 member'), str_contains($b2, 'Plan was deleted'), count_rows($pdo, 'membership_plans')]);

    // T20: text typed into a form is shown as text, not run as script.
    http($app, 'members.php', ['action' => 'update', 'member_id' => $aliId, 'name' => 'Ali Raza',
        'phone' => '03009876543', 'address' => '<script>alert(1)</script>', 'plan_id' => $yearly,
        'joining_date' => $joined, 'status' => 'Active']);
    $body = http($app, "members.php?edit=$aliId")[2];
    check('T20', 'NFR03', 'Address containing a script tag', [true, false],
        [str_contains($body, '&lt;script&gt;alert(1)&lt;/script&gt;'), str_contains($body, '<script>alert(1)</script>')]);

    // T21: the password is stored as a bcrypt hash, never as plain text.
    $hash = $pdo->query("SELECT password FROM admin WHERE username = 'admin'")->fetchColumn();
    check('T21', 'NFR03', 'Stored admin password', [true, false],
        [str_starts_with($hash, '$2y$'), str_contains($hash, 'Admin@123')]);

    // T22: if the database cannot be reached, the admin sees a clear message (SRS UC001 exception).
    // A second copy of the application is started against a database that does not exist.
    // It shares the logged-in session cookie, so a protected page reaches the database call.
    $broken = start_app('gym_missing_database');
    [$c1, , $b1] = http($broken, 'index.php', ['username' => 'admin', 'password' => 'Admin@123']);   // fresh visitor
    @unlink($broken['cookies']);
    $broken['cookies'] = $app['cookies'];                                                           // logged-in admin
    [$c2, , $b2] = http($broken, 'dashboard.php');
    proc_terminate($broken['proc']);
    proc_close($broken['proc']);
    check('T22', 'NFR04', 'Login and dashboard while the database is unavailable', [200, true, 503, true],
        [$c1, str_contains($b1, 'database is not available'), $c2, str_contains($b2, 'database is not available')]);

    // T23: logging out ends the session.
    [$c1, $l1] = http($app, 'logout.php');
    [$c2, $l2] = http($app, 'dashboard.php');
    check('T23', 'FR001', 'Log out, then open the dashboard', [302, 'index.php', 302, 'index.php'], [$c1, $l1, $c2, $l2]);
} finally {
    stop_app($app);
}

$result = array_merge(['release' => '1.0', 'source_sha256' => source_hash()], environment($pdo), ['cases' => $cases]);
drop_database($DB);
@mkdir(APP_ROOT . '/evidence');
file_put_contents(APP_ROOT . '/evidence/tests.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
$passed = count(array_filter($cases, fn($c) => $c['passed']));
printf("\n%d of %d cases passed. Results saved to evidence/tests.json\n", $passed, count($cases));
exit($passed === count($cases) ? 0 : 1);
