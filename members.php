<?php
/** Members Page (FR002 add, FR003 update, FR004 delete). */
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/MemberController.php';
require_once __DIR__ . '/controllers/PlanController.php';

AuthController::checkSession();

$errors = [];
$editing = null;
$form = ['name' => '', 'phone' => '', 'address' => '', 'plan_id' => '', 'joining_date' => date('Y-m-d'), 'status' => 'Active'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $errors = MemberController::addMember($_POST);
        if (!$errors) {
            flash('success', 'Member ' . trim($_POST['name']) . ' was added.');
            redirect('members.php');
        }
        $form = array_merge($form, $_POST);
    } elseif ($action === 'update') {
        $id = (int)($_POST['member_id'] ?? 0);
        $errors = MemberController::updateMember($id, $_POST);
        if (!$errors) {
            flash('success', 'Member details were updated.');
            redirect('members.php');
        }
        $editing = $id;
        $form = array_merge($form, $_POST);
    } elseif ($action === 'delete') {
        $problem = MemberController::deleteMember((int)($_POST['member_id'] ?? 0));
        $problem ? flash('warning', $problem) : flash('success', 'Member was deleted.');
        redirect('members.php');
    }
} elseif (isset($_GET['edit'])) {
    $member = MemberController::getMember((int)$_GET['edit']);
    if ($member) {
        $editing = (int)$member['member_id'];
        $form = array_merge($form, $member);
    }
}

$search = trim($_GET['q'] ?? '');
$members = MemberController::listMembers($search);
$plans = PlanController::listPlans();

$pageTitle = 'Members';
$activePage = 'members';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h2 class="h5 mb-3"><?= $editing ? 'Update member' : 'Add new member' ?></h2>
                <?php if (!$plans): ?>
                    <div class="alert alert-info">Create a membership plan first on the Membership Plans page.</div>
                <?php endif; ?>
                <form method="post" action="members.php">
                    <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
                    <?php if ($editing): ?><input type="hidden" name="member_id" value="<?= $editing ?>"><?php endif; ?>
                    <div class="mb-2">
                        <label class="form-label" for="name">Member name</label>
                        <input class="form-control" id="name" name="name" value="<?= e($form['name']) ?>" required maxlength="100">
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="phone">Phone number</label>
                        <input class="form-control" id="phone" name="phone" value="<?= e($form['phone']) ?>" required
                               placeholder="03001234567" inputmode="numeric">
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="address">Address <span class="text-muted small">(optional)</span></label>
                        <textarea class="form-control" id="address" name="address" rows="2" maxlength="255"><?= e($form['address']) ?></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="plan_id">Membership plan</label>
                        <select class="form-select" id="plan_id" name="plan_id" required>
                            <option value="">Select a plan</option>
                            <?php foreach ($plans as $p): ?>
                                <option value="<?= (int)$p['plan_id'] ?>" <?= (string)$form['plan_id'] === (string)$p['plan_id'] ? 'selected' : '' ?>>
                                    <?= e($p['plan_name']) ?> (<?= money($p['fee_amount']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="joining_date">Joining date</label>
                        <input type="date" class="form-control" id="joining_date" name="joining_date"
                               value="<?= e($form['joining_date']) ?>" max="<?= date('Y-m-d') ?>" required>
                    </div>
                    <?php if ($editing): ?>
                        <div class="mb-2">
                            <label class="form-label" for="status">Status</label>
                            <select class="form-select" id="status" name="status">
                                <?php foreach (MemberController::STATUSES as $s): ?>
                                    <option <?= $form['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="mt-3 d-flex gap-2">
                        <button class="btn btn-primary" type="submit"><?= $editing ? 'Update member' : 'Add member' ?></button>
                        <?php if ($editing): ?><a class="btn btn-outline-secondary" href="members.php">Cancel</a><?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                    <h2 class="h5 mb-0">All members (<?= count($members) ?>)</h2>
                    <form class="d-flex gap-2" method="get" action="members.php" role="search">
                        <input class="form-control form-control-sm" name="q" value="<?= e($search) ?>" placeholder="Search name or phone" aria-label="Search members">
                        <button class="btn btn-sm btn-outline-secondary" type="submit">Search</button>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Plan</th><th>Joined</th><th>Status</th><th>Fee paid until</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($members as $m): ?>
                            <tr>
                                <td><?= (int)$m['member_id'] ?></td>
                                <td><?= e($m['name']) ?></td>
                                <td><?= e($m['phone']) ?></td>
                                <td><?= e($m['plan_name']) ?></td>
                                <td><?= e(date('j M Y', strtotime($m['joining_date']))) ?></td>
                                <td><span class="badge <?= $m['status'] === 'Active' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= e($m['status']) ?></span></td>
                                <td><?php if ($m['status'] !== 'Active'): ?><span class="text-muted">n/a</span>
                                    <?php elseif ($m['paid_until'] && $m['paid_until'] > date('Y-m-d')): ?><?= e(date('j M Y', strtotime($m['paid_until']))) ?>
                                    <?php else: ?><strong class="text-danger">Due</strong><?php endif; ?></td>
                                <td class="text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="members.php?edit=<?= (int)$m['member_id'] ?>">Edit</a>
                                    <form class="d-inline" method="post" action="members.php"
                                          data-confirm="Delete <?= e($m['name']) ?>? This cannot be undone.">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="member_id" value="<?= (int)$m['member_id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$members): ?><tr><td colspan="8" class="text-muted">No members found.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
