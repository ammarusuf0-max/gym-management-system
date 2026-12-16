<?php
/** Payments Page (FR007). */
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/PaymentController.php';

AuthController::checkSession();

$errors = [];
$form = ['member_id' => (string)(int)($_GET['member'] ?? 0), 'amount' => '', 'payment_date' => date('Y-m-d')];
$members = PaymentController::listMembersForPayment();

// When opened from the dashboard with ?member=ID, pre-fill that member's plan fee.
foreach ($members as $m) {
    if ((string)$m['member_id'] === $form['member_id']) {
        $form['amount'] = (string)(int)$m['fee_amount'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = PaymentController::recordPayment($_POST);
    if (!$errors) {
        flash('success', 'Payment of ' . money($_POST['amount']) . ' was recorded.');
        redirect('payments.php?month=' . substr($_POST['payment_date'], 0, 7));
    }
    $form = array_merge($form, $_POST);
}

$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$payments = PaymentController::listPayments($month);
$total = array_sum(array_column($payments, 'amount'));

$pageTitle = 'Payments';
$activePage = 'payments';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h2 class="h5 mb-3">Record payment</h2>
                <form method="post" action="payments.php">
                    <div class="mb-2">
                        <label class="form-label" for="payment-member">Member</label>
                        <select class="form-select" id="payment-member" name="member_id" required>
                            <option value="">Select a member</option>
                            <?php foreach ($members as $m): ?>
                                <option value="<?= (int)$m['member_id'] ?>" data-fee="<?= (int)$m['fee_amount'] ?>"
                                    <?= (string)$form['member_id'] === (string)$m['member_id'] ? 'selected' : '' ?>>
                                    <?= e($m['name']) ?><?= $m['status'] !== 'Active' ? ' (Inactive)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="payment-amount">Amount (PKR)</label>
                        <input type="number" class="form-control" id="payment-amount" name="amount" min="1" step="1"
                               value="<?= e($form['amount']) ?>" required>
                        <div class="form-text">Filled with the plan fee when a member is selected. You can change it.</div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="payment_date">Payment date</label>
                        <input type="date" class="form-control" id="payment_date" name="payment_date"
                               value="<?= e($form['payment_date']) ?>" max="<?= date('Y-m-d') ?>" required>
                    </div>
                    <button class="btn btn-primary mt-2" type="submit">Record payment</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                    <h2 class="h5 mb-0">Payments in <?= e(date('F Y', strtotime($month . '-01'))) ?>: <?= money($total) ?></h2>
                    <form class="d-flex gap-2" method="get" action="payments.php">
                        <input type="month" class="form-control form-control-sm" name="month" value="<?= e($month) ?>" aria-label="Month">
                        <button class="btn btn-sm btn-outline-secondary" type="submit">View</button>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Receipt</th><th>Date</th><th>Member</th><th>Plan</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><?= (int)$p['payment_id'] ?></td>
                                <td><?= e(date('j M Y', strtotime($p['payment_date']))) ?></td>
                                <td><?= e($p['name']) ?></td>
                                <td><?= e($p['plan_name']) ?></td>
                                <td class="text-end"><?= money($p['amount']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$payments): ?><tr><td colspan="5" class="text-muted">No payments recorded in this month.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
