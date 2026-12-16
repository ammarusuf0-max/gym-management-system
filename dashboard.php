<?php
/** Dashboard (FR008): summary cards and the list of members whose fee is due this month. */
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/DashboardController.php';

AuthController::checkSession();
$stats = DashboardController::getStatistics();
$feeDue = DashboardController::feeDueList();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/includes/header.php';

$cards = [
    ['Total Members', $stats['total_members']],
    ['Active Memberships', $stats['active_members']],
    ['Fees Up to Date', $stats['fees_up_to_date']],
    ['Fee Due', $stats['fee_due']],
    ['Collected This Month', money($stats['collected_month'])],
    ["Today's Attendance", $stats['attendance_today']],
];
?>
<p class="text-muted mb-3"><?= date('l, j F Y') ?></p>
<div class="row g-3 mb-4">
    <?php foreach ($cards as [$label, $value]): ?>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="stat-label"><?= e($label) ?></div>
                    <div class="stat-value" data-stat="<?= e($label) ?>"><?= e($value) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-body">
        <h2 class="h5">Members with fee due</h2>
        <?php if (!$feeDue): ?>
            <p class="text-muted mb-0">All active members have paid up to date.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm mb-2">
                    <thead><tr><th>Member</th><th>Phone</th><th>Plan</th><th>Plan fee</th><th>Paid until</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($feeDue as $row): ?>
                        <tr>
                            <td><?= e($row['name']) ?></td>
                            <td><?= e($row['phone']) ?></td>
                            <td><?= e($row['plan_name']) ?></td>
                            <td><?= money($row['fee_amount']) ?></td>
                            <td><?= $row['paid_until'] ? e(date('j M Y', strtotime($row['paid_until']))) : 'No payment yet' ?></td>
                            <td><a class="btn btn-sm btn-outline-secondary" href="payments.php?member=<?= (int)$row['member_id'] ?>">Record payment</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($stats['fee_due'] > count($feeDue)): ?>
                <p class="small text-muted mb-0">Showing the first <?= count($feeDue) ?> of <?= $stats['fee_due'] ?> members. See the Members page for the full list.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
