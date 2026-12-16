<?php
/**
 * Backup and restore drill (Chapter 7.4 of the report).
 * Usage:  php tests/backup_restore_drill.php
 * On XAMPP, point the script at the MySQL tools first, for example:
 *   set GYM_MYSQLDUMP=C:\xampp\mysql\bin\mysqldump.exe
 *   set GYM_MYSQL=C:\xampp\mysql\bin\mysql.exe
 *
 * Steps: create a working database with one payment, back it up with mysqldump,
 * delete the payment by mistake, restore the backup into a separate database,
 * and confirm through the running application that the payment is back.
 */
require __DIR__ . '/lib.php';

$dump = getenv('GYM_MYSQLDUMP') ?: 'mysqldump';
$mysql = getenv('GYM_MYSQL') ?: 'mysql';
$s = db_settings();
$auth = sprintf('-h%s -P%s -u%s %s', escapeshellarg($s['host']), escapeshellarg($s['port']),
    escapeshellarg($s['user']), $s['pass'] !== '' ? '-p' . escapeshellarg($s['pass']) : '');

$WORK = 'gym_drill_working';
$RESTORE = 'gym_drill_restored';
$backup = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gym_backup_' . date('Ymd_His') . '.sql';
$obs = [];

// 1. Working database with one member and one payment.
$pdo = fresh_database($WORK);
$pdo->exec("INSERT INTO membership_plans (plan_name, duration, fee_amount) VALUES ('Monthly Standard','Monthly',3000)");
$pdo->exec("INSERT INTO members (name, phone, plan_id, joining_date) VALUES ('Recovery Demo','03005550000',1,CURDATE())");
$pdo->exec("INSERT INTO payments (member_id, amount, payment_date) VALUES (1, 3000, CURDATE())");
$obs['payment_recorded_before_backup'] = (int)$pdo->query('SELECT COUNT(*) FROM payments')->fetchColumn() === 1;

// 2. Back up with mysqldump.
$start = microtime(true);
exec("$dump $auth --single-transaction --routines " . escapeshellarg($WORK) . ' > ' . escapeshellarg($backup), $o, $rc);
$obs['backup_created'] = $rc === 0 && filesize($backup) > 0;
$backupHash = hash_file('sha256', $backup);

// 3. Mistake after the backup: the payment is deleted from the working database.
$pdo->exec('DELETE FROM payments');
$obs['working_copy_payment_deleted'] = (int)$pdo->query('SELECT COUNT(*) FROM payments')->fetchColumn() === 0;

// 4. Restore the backup into a separate database (the working copy is kept for comparison).
$r = server_pdo();
$r->exec("DROP DATABASE IF EXISTS `$RESTORE`");
$r->exec("CREATE DATABASE `$RESTORE` CHARACTER SET utf8mb4");
exec("$mysql $auth " . escapeshellarg($RESTORE) . ' < ' . escapeshellarg($backup), $o2, $rc2);
$restoreSeconds = round(microtime(true) - $start, 2);
$r->exec("USE `$RESTORE`");
$obs['restore_completed'] = $rc2 === 0;
$obs['restored_payment_present'] = $r->query("SELECT COUNT(*) FROM payments WHERE amount = 3000")->fetchColumn() == 1;

// 5. The application, started on the restored database, shows the payment again.
$app = start_app($RESTORE);
login($app);
$dash = http($app, 'dashboard.php')[2];
$pay = http($app, 'payments.php')[2];
stop_app($app);
$obs['restored_dashboard_shows_pkr_3000'] = str_contains($dash, 'data-stat="Collected This Month">PKR 3,000');
$obs['restored_payments_page_lists_recovery_demo'] = str_contains($pay, 'Recovery Demo');

// Working copy, for comparison, still shows nothing collected.
$app = start_app($WORK);
login($app);
$obs['working_dashboard_shows_pkr_0'] = str_contains(http($app, 'dashboard.php')[2], 'data-stat="Collected This Month">PKR 0');
stop_app($app);

$passed = !in_array(false, $obs, true);
$out = array_merge(['release' => '1.0', 'procedure' => 'mysqldump backup, accidental delete, restore to a separate database',
    'source_sha256' => source_hash()], environment($pdo),
    ['backup_sha256' => $backupHash, 'backup_bytes' => filesize($backup), 'backup_to_restore_seconds' => $restoreSeconds,
     'observations' => $obs, 'passed' => $passed]);
drop_database($WORK);
drop_database($RESTORE);
@unlink($backup);
file_put_contents(APP_ROOT . '/evidence/backup-restore.json', json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
foreach ($obs as $k => $v) {
    printf("%s  %s\n", $v ? 'PASS' : 'FAIL', $k);
}
echo $passed ? "Drill passed.\n" : "Drill failed.\n";
exit($passed ? 0 : 1);
