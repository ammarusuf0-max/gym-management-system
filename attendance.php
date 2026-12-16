<?php
/** Attendance Page (FR006). */
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/AttendanceController.php';
require_once __DIR__ . '/controllers/MemberController.php';

AuthController::checkSession();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['date'] ?? date('Y-m-d');
    $problem = AttendanceController::markAttendance((int)($_POST['member_id'] ?? 0), $date);
    if ($problem) {
        flash('warning', $problem);
    } else {
        $m = MemberController::getMember((int)$_POST['member_id']);
        flash('success', $m['name'] . ' was marked present on ' . date('j M Y', strtotime($date)) . '.');
    }
    redirect('attendance.php?date=' . urlencode(valid_date($date) ? $date : date('Y-m-d')));
}

$viewDate = $_GET['date'] ?? date('Y-m-d');
if (!valid_date($viewDate)) {
    $viewDate = date('Y-m-d');
}
$records = AttendanceController::listAttendance($viewDate);
$activeMembers = MemberController::listActive();

$pageTitle = 'Attendance';
$activePage = 'attendance';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h2 class="h5 mb-3">Mark attendance</h2>
                <form method="post" action="attendance.php">
                    <div class="mb-2">
                        <label class="form-label" for="member_id">Member</label>
                        <select class="form-select" id="member_id" name="member_id" required>
                            <option value="">Select an active member</option>
                            <?php foreach ($activeMembers as $m): ?>
                                <option value="<?= (int)$m['member_id'] ?>"><?= e($m['name']) ?> (ID <?= (int)$m['member_id'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="date">Date</label>
                        <input type="date" class="form-control" id="date" name="date" value="<?= e($viewDate) ?>" max="<?= date('Y-m-d') ?>" required>
                    </div>
                    <button class="btn btn-primary mt-2" type="submit">Mark attendance</button>
                </form>
                <p class="small text-muted mt-3 mb-0">Only active members are listed. A member can be marked present once per day.</p>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                    <h2 class="h5 mb-0">Present on <?= e(date('j M Y', strtotime($viewDate))) ?> (<?= count($records) ?>)</h2>
                    <form class="d-flex gap-2" method="get" action="attendance.php">
                        <input type="date" class="form-control form-control-sm" name="date" value="<?= e($viewDate) ?>" aria-label="View date">
                        <button class="btn btn-sm btn-outline-secondary" type="submit">View</button>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Record</th><th>Member ID</th><th>Member</th><th>Plan</th></tr></thead>
                        <tbody>
                        <?php foreach ($records as $r): ?>
                            <tr>
                                <td><?= (int)$r['attendance_id'] ?></td>
                                <td><?= (int)$r['member_id'] ?></td>
                                <td><?= e($r['name']) ?></td>
                                <td><?= e($r['plan_name']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$records): ?><tr><td colspan="4" class="text-muted">No attendance recorded for this date.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
