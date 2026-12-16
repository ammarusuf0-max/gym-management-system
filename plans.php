<?php
/** Membership Plans Page (FR005). */
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/PlanController.php';

AuthController::checkSession();

$errors = [];
$editing = null;
$form = ['plan_name' => '', 'duration' => 'Monthly', 'fee_amount' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $errors = PlanController::addPlan($_POST);
        if (!$errors) {
            flash('success', 'Plan ' . trim($_POST['plan_name']) . ' was added.');
            redirect('plans.php');
        }
        $form = array_merge($form, $_POST);
    } elseif ($action === 'update') {
        $id = (int)($_POST['plan_id'] ?? 0);
        $errors = PlanController::updatePlan($id, $_POST);
        if (!$errors) {
            flash('success', 'Plan was updated.');
            redirect('plans.php');
        }
        $editing = $id;
        $form = array_merge($form, $_POST);
    } elseif ($action === 'delete') {
        $problem = PlanController::deletePlan((int)($_POST['plan_id'] ?? 0));
        $problem ? flash('warning', $problem) : flash('success', 'Plan was deleted.');
        redirect('plans.php');
    }
} elseif (isset($_GET['edit'])) {
    $plan = PlanController::getPlan((int)$_GET['edit']);
    if ($plan) {
        $editing = (int)$plan['plan_id'];
        $form = array_merge($form, $plan);
    }
}

$plans = PlanController::listPlans();
$pageTitle = 'Membership Plans';
$activePage = 'plans';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h2 class="h5 mb-3"><?= $editing ? 'Update plan' : 'Add new plan' ?></h2>
                <form method="post" action="plans.php">
                    <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
                    <?php if ($editing): ?><input type="hidden" name="plan_id" value="<?= $editing ?>"><?php endif; ?>
                    <div class="mb-2">
                        <label class="form-label" for="plan_name">Plan name</label>
                        <input class="form-control" id="plan_name" name="plan_name" value="<?= e($form['plan_name']) ?>" required maxlength="50">
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="duration">Duration</label>
                        <select class="form-select" id="duration" name="duration">
                            <?php foreach (PlanController::DURATIONS as $d): ?>
                                <option <?= $form['duration'] === $d ? 'selected' : '' ?>><?= $d ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="fee_amount">Fee amount (PKR)</label>
                        <input type="number" class="form-control" id="fee_amount" name="fee_amount" min="1" step="1"
                               value="<?= e($form['fee_amount']) ?>" required>
                    </div>
                    <div class="mt-3 d-flex gap-2">
                        <button class="btn btn-primary" type="submit"><?= $editing ? 'Update plan' : 'Add plan' ?></button>
                        <?php if ($editing): ?><a class="btn btn-outline-secondary" href="plans.php">Cancel</a><?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Available plans</h2>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Plan</th><th>Duration</th><th>Fee</th><th>Members on plan</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($plans as $p): ?>
                            <tr>
                                <td><?= e($p['plan_name']) ?></td>
                                <td><?= e($p['duration']) ?></td>
                                <td><?= money($p['fee_amount']) ?></td>
                                <td><?= (int)$p['member_count'] ?></td>
                                <td class="text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="plans.php?edit=<?= (int)$p['plan_id'] ?>">Edit</a>
                                    <form class="d-inline" method="post" action="plans.php" data-confirm="Delete the plan <?= e($p['plan_name']) ?>?">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="plan_id" value="<?= (int)$p['plan_id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$plans): ?><tr><td colspan="5" class="text-muted">No plans yet.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
