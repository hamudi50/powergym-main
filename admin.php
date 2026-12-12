<?php
require_once 'db.php';
require_once 'functions.php';

requireAdmin();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_plan' || $action === 'update_plan') {
        $id       = intval($_POST['id'] ?? 0);
        $name     = trim($_POST['name'] ?? '');
        $price    = trim($_POST['price'] ?? '');
        $duration = intval($_POST['duration_days'] ?? 30);
        $desc     = trim($_POST['description'] ?? '');

        if ($name === '' || !is_numeric($price) || (float) $price <= 0 || $duration <= 0) {
            $errors[] = 'Please provide a valid plan name, positive price, and duration.';
        } else {
            $dupStmt = mysqli_prepare($conn, "SELECT id FROM plans WHERE name = ? AND id <> ? LIMIT 1");
            mysqli_stmt_bind_param($dupStmt, "si", $name, $id);
            mysqli_stmt_execute($dupStmt);
            $exists = mysqli_num_rows(mysqli_stmt_get_result($dupStmt)) > 0;
            mysqli_stmt_close($dupStmt);

            if ($exists) {
                $errors[] = 'A plan with this name already exists.';
            } else {
                $priceVal = (float) $price;
                if ($action === 'add_plan') {
                    $stmt = mysqli_prepare($conn, "INSERT INTO plans (name, price, duration_days, description) VALUES (?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, "sdis", $name, $priceVal, $duration, $desc);
                    $msg = 'plan_added';
                } else {
                    $stmt = mysqli_prepare($conn, "UPDATE plans SET name = ?, price = ?, duration_days = ?, description = ? WHERE id = ?");
                    mysqli_stmt_bind_param($stmt, "sdisi", $name, $priceVal, $duration, $desc, $id);
                    $msg = 'plan_updated';
                }
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                mysqli_close($conn);
                header('Location: admin.php?msg=' . $msg);
                exit;
            }
        }
    }

    if ($action === 'delete_plan') {
        $id = intval($_POST['id'] ?? 0);
        $chk = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM subscriptions WHERE plan_id = ?");
        mysqli_stmt_bind_param($chk, "i", $id);
        mysqli_stmt_execute($chk);
        $cnt = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($chk))['cnt'];
        mysqli_stmt_close($chk);

        if ($cnt > 0) {
            $errors[] = 'Cannot delete this plan because it has existing subscriptions.';
        } else {
            $del = mysqli_prepare($conn, "DELETE FROM plans WHERE id = ?");
            mysqli_stmt_bind_param($del, "i", $id);
            mysqli_stmt_execute($del);
            mysqli_stmt_close($del);
            mysqli_close($conn);
            header('Location: admin.php?msg=plan_deleted');
            exit;
        }
    }

    if ($action === 'add_class' || $action === 'update_class') {
        $id      = intval($_POST['id'] ?? 0);
        $title   = trim($_POST['title'] ?? '');
        $cat     = trim($_POST['category'] ?? '');
        $time    = trim($_POST['schedule_time'] ?? '');
        $trainer = trim($_POST['trainer_name'] ?? '');

        if ($title === '' || $cat === '' || $time === '' || $trainer === '') {
            $errors[] = 'Please fill in all class fields.';
        } else {
            $dupStmt = mysqli_prepare($conn, "SELECT id FROM classes WHERE title = ? AND schedule_time = ? AND id <> ? LIMIT 1");
            mysqli_stmt_bind_param($dupStmt, "ssi", $title, $time, $id);
            mysqli_stmt_execute($dupStmt);
            $exists = mysqli_num_rows(mysqli_stmt_get_result($dupStmt)) > 0;
            mysqli_stmt_close($dupStmt);

            if ($exists) {
                $errors[] = 'This class is already scheduled at that time.';
            } else {
                if ($action === 'add_class') {
                    $stmt = mysqli_prepare($conn, "INSERT INTO classes (title, category, schedule_time, trainer_name) VALUES (?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, "ssss", $title, $cat, $time, $trainer);
                    $msg = 'class_added';
                } else {
                    $stmt = mysqli_prepare($conn, "UPDATE classes SET title = ?, category = ?, schedule_time = ?, trainer_name = ? WHERE id = ?");
                    mysqli_stmt_bind_param($stmt, "ssssi", $title, $cat, $time, $trainer, $id);
                    $msg = 'class_updated';
                }
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                mysqli_close($conn);
                header('Location: admin.php?msg=' . $msg);
                exit;
            }
        }
    }

    if ($action === 'delete_class') {
        $id  = intval($_POST['id'] ?? 0);
        $del = mysqli_prepare($conn, "DELETE FROM classes WHERE id = ?");
        mysqli_stmt_bind_param($del, "i", $id);
        mysqli_stmt_execute($del);
        mysqli_stmt_close($del);
        mysqli_close($conn);
        header('Location: admin.php?msg=class_deleted');
        exit;
    }

    if ($action === 'toggle_sub_status') {
        $id     = intval($_POST['id'] ?? 0);
        $status = ($_POST['new_status'] ?? '') === 'active' ? 'active' : 'cancelled';
        $stmt   = mysqli_prepare($conn, "UPDATE subscriptions SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $status, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        header('Location: admin.php?msg=sub_updated');
        exit;
    }

    if ($action === 'toggle_user_role') {
        $id   = intval($_POST['id'] ?? 0);
        $role = ($_POST['new_role'] ?? '') === 'admin' ? 'admin' : 'user';
        if ($id === (int) $_SESSION['user_id']) {
            $errors[] = 'You cannot change your own role.';
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE users SET role = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $role, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            mysqli_close($conn);
            header('Location: admin.php?msg=user_updated');
            exit;
        }
    }

    if ($action === 'delete_user') {
        $id = intval($_POST['id'] ?? 0);
        if ($id === (int) $_SESSION['user_id']) {
            $errors[] = 'You cannot delete your own account.';
        } else {
            $del = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
            mysqli_stmt_bind_param($del, "i", $id);
            mysqli_stmt_execute($del);
            mysqli_stmt_close($del);
            mysqli_close($conn);
            header('Location: admin.php?msg=user_deleted');
            exit;
        }
    }
}

$editPlan = null;
if (isset($_GET['edit_plan'])) {
    $epId = intval($_GET['edit_plan']);
    $stmt = mysqli_prepare($conn, "SELECT id, name, price, duration_days, description FROM plans WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $epId);
    mysqli_stmt_execute($stmt);
    $editPlan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

$editClass = null;
if (isset($_GET['edit_class'])) {
    $ecId = intval($_GET['edit_class']);
    $stmt = mysqli_prepare($conn, "SELECT id, title, category, schedule_time, trainer_name FROM classes WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $ecId);
    mysqli_stmt_execute($stmt);
    $editClass = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

$statsUsers   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users"))['c'] ?? 0;
$statsPlans   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM plans"))['c'] ?? 0;
$statsClasses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM classes"))['c'] ?? 0;
$statsRevenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) AS total FROM subscriptions WHERE status = 'active'"))['total'] ?? 0;

$plansRes   = mysqli_query($conn, "SELECT id, name, price, duration_days, description FROM plans ORDER BY id ASC");
$classesRes = mysqli_query($conn, "SELECT id, title, category, schedule_time, trainer_name FROM classes ORDER BY id ASC");
$usersRes   = mysqli_query($conn, "SELECT id, full_name, email, role FROM users ORDER BY id DESC");
$subsRes    = mysqli_query(
    $conn,
    "SELECT s.id, u.full_name, u.email, p.name AS plan_name, s.fitness_goal, s.payment_method, s.amount, s.start_date, s.status
     FROM subscriptions s
     JOIN users u ON s.user_id = u.id
     JOIN plans p ON s.plan_id = p.id
     ORDER BY s.id DESC"
);

$messages = [
    'plan_added'    => 'Plan added successfully.',
    'plan_updated'  => 'Plan updated successfully.',
    'plan_deleted'  => 'Plan deleted successfully.',
    'class_added'   => 'Class added successfully.',
    'class_updated' => 'Class updated successfully.',
    'class_deleted' => 'Class deleted successfully.',
    'sub_updated'   => 'Subscription status updated.',
    'user_updated'  => 'User role updated.',
    'user_deleted'  => 'User deleted.',
];
$flashMsg = $messages[$_GET['msg'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>PowerGym - Admin</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php renderNav('admin'); ?>

    <div class="page-header">
        <h1>Admin <span>Dashboard</span></h1>
        <p>Manage membership plans, classes, subscriptions, and users.</p>
    </div>

    <div class="stats">
        <div class="stat"><h2><?= (int) $statsUsers ?></h2><p>Users</p></div>
        <div class="stat"><h2><?= (int) $statsPlans ?></h2><p>Plans</p></div>
        <div class="stat"><h2><?= (int) $statsClasses ?></h2><p>Classes</p></div>
        <div class="stat"><h2>$<?= number_format((float) $statsRevenue, 2) ?></h2><p>Active Revenue</p></div>
    </div>

    <div class="container">

        <?php if ($flashMsg !== ''): ?>
            <div class="success-msg"><?= clean($flashMsg) ?></div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="error-msg">
                <?php foreach ($errors as $err): ?>
                    <div><?= clean($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="card-box">
            <h2>Manage Plans</h2>

            <form method="post" action="admin.php" class="crud-form">
                <input type="hidden" name="action" value="<?= $editPlan ? 'update_plan' : 'add_plan' ?>">
                <?php if ($editPlan): ?>
                    <input type="hidden" name="id" value="<?= (int) $editPlan['id'] ?>">
                <?php endif; ?>

                <div class="crud-field">
                    <label>Plan Name</label>
                    <input type="text" name="name" placeholder="e.g. VIP" value="<?= clean($editPlan['name'] ?? '') ?>" required>
                </div>
                <div class="crud-field">
                    <label>Price ($)</label>
                    <input type="number" step="0.01" name="price" placeholder="50.00" value="<?= clean((string) ($editPlan['price'] ?? '')) ?>" required>
                </div>
                <div class="crud-field">
                    <label>Days</label>
                    <input type="number" name="duration_days" value="<?= clean((string) ($editPlan['duration_days'] ?? '30')) ?>" required>
                </div>
                <div class="crud-field wide">
                    <label>Description</label>
                    <input type="text" name="description" placeholder="Short description" value="<?= clean($editPlan['description'] ?? '') ?>">
                </div>
                <div>
                    <button type="submit" class="btn btn-red"><?= $editPlan ? 'Update Plan' : 'Add Plan' ?></button>
                    <?php if ($editPlan): ?>
                        <a href="admin.php" class="btn btn-gray">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="table-wrap">
                <table>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Duration</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                    <?php while ($p = mysqli_fetch_assoc($plansRes)): ?>
                        <tr>
                            <td><?= (int) $p['id'] ?></td>
                            <td><strong><?= clean($p['name']) ?></strong></td>
                            <td>$<?= number_format((float) $p['price'], 2) ?></td>
                            <td><?= (int) $p['duration_days'] ?> days</td>
                            <td><?= clean($p['description'] ?? '') ?></td>
                            <td class="actions-cell">
                                <a href="admin.php?edit_plan=<?= (int) $p['id'] ?>" class="btn btn-dark btn-sm">Edit</a>
                                <form method="post" action="admin.php" class="inline-form" data-confirm="Delete this plan?">
                                    <input type="hidden" name="action" value="delete_plan">
                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                    <button type="submit" class="btn btn-red btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

        <div class="card-box">
            <h2>Manage Classes</h2>

            <form method="post" action="admin.php" class="crud-form">
                <input type="hidden" name="action" value="<?= $editClass ? 'update_class' : 'add_class' ?>">
                <?php if ($editClass): ?>
                    <input type="hidden" name="id" value="<?= (int) $editClass['id'] ?>">
                <?php endif; ?>

                <div class="crud-field">
                    <label>Title</label>
                    <input type="text" name="title" placeholder="e.g. CrossFit" value="<?= clean($editClass['title'] ?? '') ?>" required>
                </div>
                <div class="crud-field">
                    <label>Category</label>
                    <select name="category" required>
                        <?php $selCat = $editClass['category'] ?? 'strength'; ?>
                        <option value="strength" <?= $selCat === 'strength' ? 'selected' : '' ?>>Strength</option>
                        <option value="cardio"   <?= $selCat === 'cardio'   ? 'selected' : '' ?>>Cardio</option>
                        <option value="yoga"     <?= $selCat === 'yoga'     ? 'selected' : '' ?>>Yoga</option>
                        <option value="boxing"   <?= $selCat === 'boxing'   ? 'selected' : '' ?>>Boxing</option>
                        <option value="cycling"  <?= $selCat === 'cycling'  ? 'selected' : '' ?>>Cycling</option>
                    </select>
                </div>
                <div class="crud-field">
                    <label>Schedule Time</label>
                    <input type="text" name="schedule_time" placeholder="e.g. Sunday - 6:00 PM" value="<?= clean($editClass['schedule_time'] ?? '') ?>" required>
                </div>
                <div class="crud-field">
                    <label>Trainer</label>
                    <input type="text" name="trainer_name" placeholder="e.g. Ahmed Ali" value="<?= clean($editClass['trainer_name'] ?? '') ?>" required>
                </div>
                <div>
                    <button type="submit" class="btn btn-red"><?= $editClass ? 'Update Class' : 'Add Class' ?></button>
                    <?php if ($editClass): ?>
                        <a href="admin.php" class="btn btn-gray">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="table-wrap">
                <table>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Schedule</th>
                        <th>Trainer</th>
                        <th>Actions</th>
                    </tr>
                    <?php while ($c = mysqli_fetch_assoc($classesRes)): ?>
                        <tr>
                            <td><?= (int) $c['id'] ?></td>
                            <td><strong><?= clean($c['title']) ?></strong></td>
                            <td><?= clean(ucfirst($c['category'])) ?></td>
                            <td><?= clean($c['schedule_time']) ?></td>
                            <td><?= clean($c['trainer_name']) ?></td>
                            <td class="actions-cell">
                                <a href="admin.php?edit_class=<?= (int) $c['id'] ?>" class="btn btn-dark btn-sm">Edit</a>
                                <form method="post" action="admin.php" class="inline-form" data-confirm="Delete this class?">
                                    <input type="hidden" name="action" value="delete_class">
                                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                    <button type="submit" class="btn btn-red btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

        <div class="card-box">
            <h2>Subscriptions</h2>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>#</th>
                        <th>Member</th>
                        <th>Plan</th>
                        <th>Goal</th>
                        <th>Method</th>
                        <th>Amount</th>
                        <th>Start Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                    <?php if (mysqli_num_rows($subsRes) === 0): ?>
                        <tr><td colspan="9" class="empty-cell">No subscriptions found.</td></tr>
                    <?php else: ?>
                        <?php while ($sub = mysqli_fetch_assoc($subsRes)): ?>
                            <?php $active = ($sub['status'] === 'active'); ?>
                            <tr>
                                <td><?= (int) $sub['id'] ?></td>
                                <td><?= clean($sub['full_name']) ?></td>
                                <td><strong><?= clean($sub['plan_name']) ?></strong></td>
                                <td><?= clean($sub['fitness_goal']) ?></td>
                                <td><?= clean($sub['payment_method']) ?></td>
                                <td>$<?= number_format((float) $sub['amount'], 2) ?></td>
                                <td><?= clean($sub['start_date']) ?></td>
                                <td>
                                    <span class="badge <?= $active ? 'status-active' : 'status-cancelled' ?>">
                                        <?= clean(ucfirst($sub['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="post" action="admin.php" class="inline-form">
                                        <input type="hidden" name="action" value="toggle_sub_status">
                                        <input type="hidden" name="id" value="<?= (int) $sub['id'] ?>">
                                        <input type="hidden" name="new_status" value="<?= $active ? 'cancelled' : 'active' ?>">
                                        <button type="submit" class="btn btn-sm <?= $active ? 'btn-warn' : 'btn-dark' ?>">
                                            <?= $active ? 'Cancel' : 'Activate' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="card-box">
            <h2>Users</h2>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                    <?php while ($u = mysqli_fetch_assoc($usersRes)): ?>
                        <?php $isSelf = ((int) $u['id'] === (int) $_SESSION['user_id']); ?>
                        <tr>
                            <td><?= (int) $u['id'] ?></td>
                            <td><?= clean($u['full_name']) ?></td>
                            <td><?= clean($u['email']) ?></td>
                            <td>
                                <span class="badge <?= $u['role'] === 'admin' ? 'badge-admin' : 'badge-user' ?>">
                                    <?= clean(ucfirst($u['role'])) ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <?php if ($isSelf): ?>
                                    <span>Current Admin</span>
                                <?php else: ?>
                                    <form method="post" action="admin.php" class="inline-form">
                                        <input type="hidden" name="action" value="toggle_user_role">
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <input type="hidden" name="new_role" value="<?= $u['role'] === 'admin' ? 'user' : 'admin' ?>">
                                        <button type="submit" class="btn btn-dark btn-sm">
                                            <?= $u['role'] === 'admin' ? 'Make User' : 'Make Admin' ?>
                                        </button>
                                    </form>
                                    <form method="post" action="admin.php" class="inline-form" data-confirm="Delete this user?">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <button type="submit" class="btn btn-red btn-sm">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

    </div>

    <?php renderFooter(); ?>

    <script src="js/main.js"></script>

</body>
</html>
<?php mysqli_close($conn); ?>
