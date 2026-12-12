<?php
require_once 'db.php';
require_once 'functions.php';

requireAdmin();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_plan') {
        $name        = trim($_POST['name'] ?? '');
        $price       = trim($_POST['price'] ?? '');
        $duration    = intval($_POST['duration_days'] ?? 30);
        $description = trim($_POST['description'] ?? '');

        if ($name === '' || !is_numeric($price) || (float) $price <= 0 || $duration <= 0) {
            $errors[] = 'Please provide a valid plan name, positive price, and duration.';
        } else {
            $dupStmt = mysqli_prepare($conn, "SELECT id FROM plans WHERE name = ? LIMIT 1");
            mysqli_stmt_bind_param($dupStmt, "s", $name);
            mysqli_stmt_execute($dupStmt);
            $exists = mysqli_num_rows(mysqli_stmt_get_result($dupStmt)) > 0;
            mysqli_stmt_close($dupStmt);

            if ($exists) {
                $errors[] = 'A plan with this name already exists.';
            } else {
                $priceFloat = (float) $price;
                $stmt = mysqli_prepare($conn, "INSERT INTO plans (name, price, duration_days, description) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sdis", $name, $priceFloat, $duration, $description);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                mysqli_close($conn);
                header('Location: admin.php?msg=plan_added');
                exit;
            }
        }
    }

    if ($action === 'update_plan') {
        $id          = intval($_POST['id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $price       = trim($_POST['price'] ?? '');
        $duration    = intval($_POST['duration_days'] ?? 30);
        $description = trim($_POST['description'] ?? '');

        if ($id <= 0 || $name === '' || !is_numeric($price) || (float) $price <= 0 || $duration <= 0) {
            $errors[] = 'Please provide valid details to update the plan.';
        } else {
            $dupStmt = mysqli_prepare($conn, "SELECT id FROM plans WHERE name = ? AND id <> ? LIMIT 1");
            mysqli_stmt_bind_param($dupStmt, "si", $name, $id);
            mysqli_stmt_execute($dupStmt);
            $exists = mysqli_num_rows(mysqli_stmt_get_result($dupStmt)) > 0;
            mysqli_stmt_close($dupStmt);

            if ($exists) {
                $errors[] = 'Another plan with this name already exists.';
            } else {
                $priceFloat = (float) $price;
                $stmt = mysqli_prepare($conn, "UPDATE plans SET name = ?, price = ?, duration_days = ?, description = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "sdisi", $name, $priceFloat, $duration, $description, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                mysqli_close($conn);
                header('Location: admin.php?msg=plan_updated');
                exit;
            }
        }
    }

    if ($action === 'delete_plan') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $chkStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM subscriptions WHERE plan_id = ?");
            mysqli_stmt_bind_param($chkStmt, "i", $id);
            mysqli_stmt_execute($chkStmt);
            $chkRow = mysqli_fetch_assoc(mysqli_stmt_get_result($chkStmt));
            mysqli_stmt_close($chkStmt);

            if ((int) $chkRow['cnt'] > 0) {
                $errors[] = 'Cannot delete this plan because users have existing subscriptions to it.';
            } else {
                $delStmt = mysqli_prepare($conn, "DELETE FROM plans WHERE id = ?");
                mysqli_stmt_bind_param($delStmt, "i", $id);
                mysqli_stmt_execute($delStmt);
                mysqli_stmt_close($delStmt);

                mysqli_close($conn);
                header('Location: admin.php?msg=plan_deleted');
                exit;
            }
        }
    }

    if ($action === 'add_service') {
        $title       = trim($_POST['title'] ?? '');
        $icon        = trim($_POST['icon'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($title === '' || $icon === '' || $description === '') {
            $errors[] = 'Please fill in service title, code, and description.';
        } else {
            $dupStmt = mysqli_prepare($conn, "SELECT id FROM services WHERE title = ? LIMIT 1");
            mysqli_stmt_bind_param($dupStmt, "s", $title);
            mysqli_stmt_execute($dupStmt);
            $exists = mysqli_num_rows(mysqli_stmt_get_result($dupStmt)) > 0;
            mysqli_stmt_close($dupStmt);

            if ($exists) {
                $errors[] = 'A service with this title already exists.';
            } else {
                $stmt = mysqli_prepare($conn, "INSERT INTO services (title, icon, description) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sss", $title, $icon, $description);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                mysqli_close($conn);
                header('Location: admin.php?msg=service_added');
                exit;
            }
        }
    }

    if ($action === 'update_service') {
        $id          = intval($_POST['id'] ?? 0);
        $title       = trim($_POST['title'] ?? '');
        $icon        = trim($_POST['icon'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($id <= 0 || $title === '' || $icon === '' || $description === '') {
            $errors[] = 'Please provide valid details to update the service.';
        } else {
            $dupStmt = mysqli_prepare($conn, "SELECT id FROM services WHERE title = ? AND id <> ? LIMIT 1");
            mysqli_stmt_bind_param($dupStmt, "si", $title, $id);
            mysqli_stmt_execute($dupStmt);
            $exists = mysqli_num_rows(mysqli_stmt_get_result($dupStmt)) > 0;
            mysqli_stmt_close($dupStmt);

            if ($exists) {
                $errors[] = 'Another service with this title already exists.';
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE services SET title = ?, icon = ?, description = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "sssi", $title, $icon, $description, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                mysqli_close($conn);
                header('Location: admin.php?msg=service_updated');
                exit;
            }
        }
    }

    if ($action === 'delete_service') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $delStmt = mysqli_prepare($conn, "DELETE FROM services WHERE id = ?");
            mysqli_stmt_bind_param($delStmt, "i", $id);
            mysqli_stmt_execute($delStmt);
            mysqli_stmt_close($delStmt);

            mysqli_close($conn);
            header('Location: admin.php?msg=service_deleted');
            exit;
        }
    }

    if ($action === 'add_trainer') {
        $name           = trim($_POST['name'] ?? '');
        $code           = strtoupper(trim($_POST['code'] ?? ''));
        $specialty      = trim($_POST['specialty'] ?? '');
        $specialtyLabel = trim($_POST['specialty_label'] ?? '');
        $experience     = trim($_POST['experience'] ?? '');
        $classesPerWeek = trim($_POST['classes_per_week'] ?? '');
        $certification  = trim($_POST['certification'] ?? '');
        $organization   = trim($_POST['organization'] ?? '');
        $certYearRaw    = trim($_POST['cert_year'] ?? '');

        if ($name === '' || $code === '' || $specialty === '' || $specialtyLabel === '' || $experience === '' || $classesPerWeek === '') {
            $errors[] = 'Please fill in all required trainer fields.';
        } else {
            $dupStmt = mysqli_prepare($conn, "SELECT id FROM trainers WHERE name = ? LIMIT 1");
            mysqli_stmt_bind_param($dupStmt, "s", $name);
            mysqli_stmt_execute($dupStmt);
            $exists = mysqli_num_rows(mysqli_stmt_get_result($dupStmt)) > 0;
            mysqli_stmt_close($dupStmt);

            if ($exists) {
                $errors[] = 'A trainer with this name already exists.';
            } else {
                $certVal = ($certification !== '') ? $certification : null;
                $orgVal  = ($organization !== '') ? $organization : null;
                $yearVal = ($certYearRaw !== '' && is_numeric($certYearRaw)) ? intval($certYearRaw) : null;

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO trainers (name, code, specialty, specialty_label, experience, classes_per_week, certification, organization, cert_year)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt, "ssssssssi", $name, $code, $specialty, $specialtyLabel, $experience, $classesPerWeek, $certVal, $orgVal, $yearVal);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                mysqli_close($conn);
                header('Location: admin.php?msg=trainer_added');
                exit;
            }
        }
    }

    if ($action === 'update_trainer') {
        $id             = intval($_POST['id'] ?? 0);
        $name           = trim($_POST['name'] ?? '');
        $code           = strtoupper(trim($_POST['code'] ?? ''));
        $specialty      = trim($_POST['specialty'] ?? '');
        $specialtyLabel = trim($_POST['specialty_label'] ?? '');
        $experience     = trim($_POST['experience'] ?? '');
        $classesPerWeek = trim($_POST['classes_per_week'] ?? '');
        $certification  = trim($_POST['certification'] ?? '');
        $organization   = trim($_POST['organization'] ?? '');
        $certYearRaw    = trim($_POST['cert_year'] ?? '');

        if ($id <= 0 || $name === '' || $code === '' || $specialty === '' || $specialtyLabel === '' || $experience === '' || $classesPerWeek === '') {
            $errors[] = 'Please provide valid details to update the trainer.';
        } else {
            $dupStmt = mysqli_prepare($conn, "SELECT id FROM trainers WHERE name = ? AND id <> ? LIMIT 1");
            mysqli_stmt_bind_param($dupStmt, "si", $name, $id);
            mysqli_stmt_execute($dupStmt);
            $exists = mysqli_num_rows(mysqli_stmt_get_result($dupStmt)) > 0;
            mysqli_stmt_close($dupStmt);

            if ($exists) {
                $errors[] = 'Another trainer with this name already exists.';
            } else {
                $certVal = ($certification !== '') ? $certification : null;
                $orgVal  = ($organization !== '') ? $organization : null;
                $yearVal = ($certYearRaw !== '' && is_numeric($certYearRaw)) ? intval($certYearRaw) : null;

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE trainers
                     SET name = ?, code = ?, specialty = ?, specialty_label = ?, experience = ?, classes_per_week = ?, certification = ?, organization = ?, cert_year = ?
                     WHERE id = ?"
                );
                mysqli_stmt_bind_param($stmt, "ssssssssii", $name, $code, $specialty, $specialtyLabel, $experience, $classesPerWeek, $certVal, $orgVal, $yearVal, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                mysqli_close($conn);
                header('Location: admin.php?msg=trainer_updated');
                exit;
            }
        }
    }

    if ($action === 'delete_trainer') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $delStmt = mysqli_prepare($conn, "DELETE FROM trainers WHERE id = ?");
            mysqli_stmt_bind_param($delStmt, "i", $id);
            mysqli_stmt_execute($delStmt);
            mysqli_stmt_close($delStmt);

            mysqli_close($conn);
            header('Location: admin.php?msg=trainer_deleted');
            exit;
        }
    }

    if ($action === 'add_class') {
        $className   = trim($_POST['class_name'] ?? '');
        $classType   = trim($_POST['class_type'] ?? '');
        $dayName     = trim($_POST['day_name'] ?? '');
        $classTime   = trim($_POST['class_time'] ?? '');
        $trainerName = trim($_POST['trainer_name'] ?? '');
        $spots       = intval($_POST['spots'] ?? 0);

        if ($className === '' || $classType === '' || $dayName === '' || $classTime === '' || $trainerName === '' || $spots <= 0) {
            $errors[] = 'Please fill in all class fields with a positive number of spots.';
        } else {
            $dupStmt = mysqli_prepare($conn, "SELECT id FROM classes WHERE class_name = ? AND day_name = ? AND class_time = ? LIMIT 1");
            mysqli_stmt_bind_param($dupStmt, "sss", $className, $dayName, $classTime);
            mysqli_stmt_execute($dupStmt);
            $exists = mysqli_num_rows(mysqli_stmt_get_result($dupStmt)) > 0;
            mysqli_stmt_close($dupStmt);

            if ($exists) {
                $errors[] = 'This class is already scheduled at that day and time.';
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO classes (class_name, class_type, day_name, class_time, trainer_name, spots)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt, "sssssi", $className, $classType, $dayName, $classTime, $trainerName, $spots);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                mysqli_close($conn);
                header('Location: admin.php?msg=class_added');
                exit;
            }
        }
    }

    if ($action === 'update_class') {
        $id          = intval($_POST['id'] ?? 0);
        $className   = trim($_POST['class_name'] ?? '');
        $classType   = trim($_POST['class_type'] ?? '');
        $dayName     = trim($_POST['day_name'] ?? '');
        $classTime   = trim($_POST['class_time'] ?? '');
        $trainerName = trim($_POST['trainer_name'] ?? '');
        $spots       = intval($_POST['spots'] ?? 0);

        if ($id <= 0 || $className === '' || $classType === '' || $dayName === '' || $classTime === '' || $trainerName === '' || $spots <= 0) {
            $errors[] = 'Please provide valid details to update the class.';
        } else {
            $dupStmt = mysqli_prepare($conn, "SELECT id FROM classes WHERE class_name = ? AND day_name = ? AND class_time = ? AND id <> ? LIMIT 1");
            mysqli_stmt_bind_param($dupStmt, "sssi", $className, $dayName, $classTime, $id);
            mysqli_stmt_execute($dupStmt);
            $exists = mysqli_num_rows(mysqli_stmt_get_result($dupStmt)) > 0;
            mysqli_stmt_close($dupStmt);

            if ($exists) {
                $errors[] = 'Another class already uses this name, day, and time.';
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE classes
                     SET class_name = ?, class_type = ?, day_name = ?, class_time = ?, trainer_name = ?, spots = ?
                     WHERE id = ?"
                );
                mysqli_stmt_bind_param($stmt, "sssssii", $className, $classType, $dayName, $classTime, $trainerName, $spots, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                mysqli_close($conn);
                header('Location: admin.php?msg=class_updated');
                exit;
            }
        }
    }

    if ($action === 'delete_class') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $delStmt = mysqli_prepare($conn, "DELETE FROM classes WHERE id = ?");
            mysqli_stmt_bind_param($delStmt, "i", $id);
            mysqli_stmt_execute($delStmt);
            mysqli_stmt_close($delStmt);

            mysqli_close($conn);
            header('Location: admin.php?msg=class_deleted');
            exit;
        }
    }

    if ($action === 'toggle_sub_status') {
        $id        = intval($_POST['id'] ?? 0);
        $newStatus = ($_POST['new_status'] ?? '') === 'active' ? 'active' : 'cancelled';

        if ($id > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE subscriptions SET status = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $newStatus, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            mysqli_close($conn);
            header('Location: admin.php?msg=sub_updated');
            exit;
        }
    }

    if ($action === 'toggle_user_role') {
        $id      = intval($_POST['id'] ?? 0);
        $newRole = ($_POST['new_role'] ?? '') === 'admin' ? 'admin' : 'user';

        if ($id === (int) $_SESSION['user_id']) {
            $errors[] = 'You cannot change your own role.';
        } elseif ($id > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE users SET role = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $newRole, $id);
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
            $errors[] = 'You cannot delete your own active admin account.';
        } elseif ($id > 0) {
            $delStmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
            mysqli_stmt_bind_param($delStmt, "i", $id);
            mysqli_stmt_execute($delStmt);
            mysqli_stmt_close($delStmt);

            mysqli_close($conn);
            header('Location: admin.php?msg=user_deleted');
            exit;
        }
    }

    if ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $adminId         = (int) $_SESSION['user_id'];

        if ($currentPassword === '' || strlen($newPassword) < 6 || $newPassword !== $confirmPassword) {
            $errors[] = 'Please enter your current password and a matching new password (at least 6 characters).';
        } else {
            $passStmt = mysqli_prepare($conn, "SELECT password FROM users WHERE id = ? LIMIT 1");
            mysqli_stmt_bind_param($passStmt, "i", $adminId);
            mysqli_stmt_execute($passStmt);
            $adminRow = mysqli_fetch_assoc(mysqli_stmt_get_result($passStmt));
            mysqli_stmt_close($passStmt);

            if (!$adminRow || !password_verify($currentPassword, $adminRow['password'])) {
                $errors[] = 'Current password is incorrect.';
            } else {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $updStmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
                mysqli_stmt_bind_param($updStmt, "si", $newHash, $adminId);
                mysqli_stmt_execute($updStmt);
                mysqli_stmt_close($updStmt);

                mysqli_close($conn);
                header('Location: admin.php?msg=password_updated');
                exit;
            }
        }
    }
}

$editPlan = null;
if (isset($_GET['edit_plan'])) {
    $editPlanId = intval($_GET['edit_plan']);
    $stmt = mysqli_prepare($conn, "SELECT id, name, price, duration_days, description FROM plans WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $editPlanId);
    mysqli_stmt_execute($stmt);
    $editPlan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

$editService = null;
if (isset($_GET['edit_service'])) {
    $editServiceId = intval($_GET['edit_service']);
    $stmt = mysqli_prepare($conn, "SELECT id, title, icon, description FROM services WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $editServiceId);
    mysqli_stmt_execute($stmt);
    $editService = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

$editTrainer = null;
if (isset($_GET['edit_trainer'])) {
    $editTrainerId = intval($_GET['edit_trainer']);
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, name, code, specialty, specialty_label, experience, classes_per_week, certification, organization, cert_year
         FROM trainers WHERE id = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "i", $editTrainerId);
    mysqli_stmt_execute($stmt);
    $editTrainer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

$editClass = null;
if (isset($_GET['edit_class'])) {
    $editClassId = intval($_GET['edit_class']);
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, class_name, class_type, day_name, class_time, trainer_name, spots
         FROM classes WHERE id = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "i", $editClassId);
    mysqli_stmt_execute($stmt);
    $editClass = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

$statsUsers   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users"))['c'] ?? 0;
$statsSubs    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM subscriptions"))['c'] ?? 0;
$statsPlans   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM plans"))['c'] ?? 0;
$statsRevenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE payment_status = 'paid'"))['total'] ?? 0;

$plansRes    = mysqli_query($conn, "SELECT id, name, price, duration_days, description FROM plans ORDER BY id ASC");
$servicesRes = mysqli_query($conn, "SELECT id, title, icon, description FROM services ORDER BY id ASC");
$classesRes  = mysqli_query($conn, "SELECT id, class_name, class_type, day_name, class_time, trainer_name, spots FROM classes ORDER BY id ASC");
$usersRes    = mysqli_query($conn, "SELECT id, first_name, last_name, email, phone, role, created_at FROM users ORDER BY id DESC");

$trainersRows = [];
$trainersRes  = mysqli_query($conn, "SELECT id, name, code, specialty, specialty_label, experience, classes_per_week, certification, organization, cert_year FROM trainers ORDER BY id ASC");
if ($trainersRes) {
    while ($trRow = mysqli_fetch_assoc($trainersRes)) {
        $trainersRows[] = $trRow;
    }
}

$subsRes = mysqli_query(
    $conn,
    "SELECT s.id, u.first_name, u.last_name, u.email, p.name AS plan_name,
            s.preferred_trainer, s.fitness_goal, s.start_date, s.status,
            pay.amount, pay.payment_method, pay.payment_status, pay.payment_date
     FROM subscriptions s
     JOIN users u ON s.user_id = u.id
     JOIN plans p ON s.plan_id = p.id
     LEFT JOIN payments pay ON pay.subscription_id = s.id
     ORDER BY s.id DESC"
);

$messages = [
    'plan_added'       => 'Membership plan added successfully.',
    'plan_updated'     => 'Membership plan updated successfully.',
    'plan_deleted'     => 'Membership plan deleted successfully.',
    'service_added'    => 'Service added successfully.',
    'service_updated'  => 'Service updated successfully.',
    'service_deleted'  => 'Service deleted successfully.',
    'trainer_added'    => 'Trainer added successfully.',
    'trainer_updated'  => 'Trainer updated successfully.',
    'trainer_deleted'  => 'Trainer deleted successfully.',
    'class_added'      => 'Class added to schedule successfully.',
    'class_updated'    => 'Class updated successfully.',
    'class_deleted'    => 'Class deleted successfully.',
    'sub_updated'      => 'Subscription status updated successfully.',
    'user_updated'     => 'User role updated successfully.',
    'user_deleted'     => 'User deleted successfully.',
    'password_updated' => 'Admin password updated successfully.',
];
$flashMsg = $messages[$_GET['msg'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>PowerGym - Admin Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>

    <?php renderNav('admin'); ?>

    <div class="page-header">
        <h1>Admin <span>Dashboard</span></h1>
        <p>Manage PowerGym plans, services, trainers, schedule, and members.</p>
    </div>

    <div class="stats">
        <div class="stat"><h2><?= (int) $statsUsers ?></h2><p>Registered Users</p></div>
        <div class="stat"><h2><?= (int) $statsPlans ?></h2><p>Membership Plans</p></div>
        <div class="stat"><h2><?= (int) $statsSubs ?></h2><p>Subscriptions</p></div>
        <div class="stat"><h2>$<?= number_format((float) $statsRevenue, 2) ?></h2><p>Total Revenue</p></div>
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
            <h2>Manage Membership Plans</h2>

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
                    <label>Duration (Days)</label>
                    <input type="number" name="duration_days" value="<?= clean((string) ($editPlan['duration_days'] ?? '30')) ?>" required>
                </div>
                <div class="crud-field wide">
                    <label>Description</label>
                    <input type="text" name="description" placeholder="Short plan description" value="<?= clean($editPlan['description'] ?? '') ?>">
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
                    <?php while ($plan = mysqli_fetch_assoc($plansRes)): ?>
                        <tr>
                            <td><?= (int) $plan['id'] ?></td>
                            <td><strong><?= clean($plan['name']) ?></strong></td>
                            <td>$<?= number_format((float) $plan['price'], 2) ?></td>
                            <td><?= (int) $plan['duration_days'] ?> days</td>
                            <td><?= clean($plan['description'] ?? '') ?></td>
                            <td class="actions-cell">
                                <a href="admin.php?edit_plan=<?= (int) $plan['id'] ?>" class="btn btn-dark btn-sm">Edit</a>
                                <form method="post" action="admin.php" class="inline-form" data-confirm="Delete this plan?">
                                    <input type="hidden" name="action" value="delete_plan">
                                    <input type="hidden" name="id" value="<?= (int) $plan['id'] ?>">
                                    <button type="submit" class="btn btn-red btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

        <div class="card-box">
            <h2>Manage Gym Services</h2>

            <form method="post" action="admin.php" class="crud-form">
                <input type="hidden" name="action" value="<?= $editService ? 'update_service' : 'add_service' ?>">
                <?php if ($editService): ?>
                    <input type="hidden" name="id" value="<?= (int) $editService['id'] ?>">
                <?php endif; ?>

                <div class="crud-field">
                    <label>Service Title</label>
                    <input type="text" name="title" placeholder="e.g. Swimming" value="<?= clean($editService['title'] ?? '') ?>" required>
                </div>
                <div class="crud-field narrow">
                    <label>Code</label>
                    <input type="text" name="icon" placeholder="e.g. SW" value="<?= clean($editService['icon'] ?? '') ?>" required>
                </div>
                <div class="crud-field wide">
                    <label>Description</label>
                    <input type="text" name="description" placeholder="Short service description" value="<?= clean($editService['description'] ?? '') ?>" required>
                </div>
                <div>
                    <button type="submit" class="btn btn-red"><?= $editService ? 'Update Service' : 'Add Service' ?></button>
                    <?php if ($editService): ?>
                        <a href="admin.php" class="btn btn-gray">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="table-wrap">
                <table>
                    <tr>
                        <th>ID</th>
                        <th>Code</th>
                        <th>Title</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                    <?php while ($srv = mysqli_fetch_assoc($servicesRes)): ?>
                        <tr>
                            <td><?= (int) $srv['id'] ?></td>
                            <td><span class="service-code"><?= clean($srv['icon']) ?></span></td>
                            <td><strong><?= clean($srv['title']) ?></strong></td>
                            <td><?= clean($srv['description']) ?></td>
                            <td class="actions-cell">
                                <a href="admin.php?edit_service=<?= (int) $srv['id'] ?>" class="btn btn-dark btn-sm">Edit</a>
                                <form method="post" action="admin.php" class="inline-form" data-confirm="Delete this service?">
                                    <input type="hidden" name="action" value="delete_service">
                                    <input type="hidden" name="id" value="<?= (int) $srv['id'] ?>">
                                    <button type="submit" class="btn btn-red btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

        <div class="card-box">
            <h2>Manage Trainers</h2>

            <form method="post" action="admin.php" class="crud-form">
                <input type="hidden" name="action" value="<?= $editTrainer ? 'update_trainer' : 'add_trainer' ?>">
                <?php if ($editTrainer): ?>
                    <input type="hidden" name="id" value="<?= (int) $editTrainer['id'] ?>">
                <?php endif; ?>

                <div class="crud-field">
                    <label>Trainer Name</label>
                    <input type="text" name="name" placeholder="e.g. Zaid Tariq" value="<?= clean($editTrainer['name'] ?? '') ?>" required>
                </div>
                <div class="crud-field narrow">
                    <label>Initials</label>
                    <input type="text" name="code" placeholder="e.g. ZT" maxlength="10" value="<?= clean($editTrainer['code'] ?? '') ?>" required>
                </div>
                <div class="crud-field">
                    <label>Specialty Key</label>
                    <select name="specialty" required>
                        <?php $selSpec = $editTrainer['specialty'] ?? 'strength'; ?>
                        <option value="strength" <?= $selSpec === 'strength' ? 'selected' : '' ?>>Strength</option>
                        <option value="cardio"   <?= $selSpec === 'cardio'   ? 'selected' : '' ?>>Cardio</option>
                        <option value="yoga"     <?= $selSpec === 'yoga'     ? 'selected' : '' ?>>Yoga</option>
                        <option value="boxing"   <?= $selSpec === 'boxing'   ? 'selected' : '' ?>>Boxing</option>
                        <option value="cycling"  <?= $selSpec === 'cycling'  ? 'selected' : '' ?>>Cycling</option>
                    </select>
                </div>
                <div class="crud-field">
                    <label>Specialty Label</label>
                    <input type="text" name="specialty_label" placeholder="e.g. Strength Training" value="<?= clean($editTrainer['specialty_label'] ?? '') ?>" required>
                </div>
                <div class="crud-field">
                    <label>Experience</label>
                    <input type="text" name="experience" placeholder="e.g. 5 years" value="<?= clean($editTrainer['experience'] ?? '') ?>" required>
                </div>
                <div class="crud-field">
                    <label>Classes / Week</label>
                    <input type="text" name="classes_per_week" placeholder="e.g. 10/week" value="<?= clean($editTrainer['classes_per_week'] ?? '') ?>" required>
                </div>
                <div class="crud-field wide">
                    <label>Certification (optional)</label>
                    <input type="text" name="certification" placeholder="e.g. Certified Personal Trainer" value="<?= clean($editTrainer['certification'] ?? '') ?>">
                </div>
                <div class="crud-field">
                    <label>Organization</label>
                    <input type="text" name="organization" placeholder="e.g. NSCA" value="<?= clean($editTrainer['organization'] ?? '') ?>">
                </div>
                <div class="crud-field narrow">
                    <label>Year</label>
                    <input type="number" name="cert_year" placeholder="2024" value="<?= clean((string) ($editTrainer['cert_year'] ?? '')) ?>">
                </div>
                <div>
                    <button type="submit" class="btn btn-red"><?= $editTrainer ? 'Update Trainer' : 'Add Trainer' ?></button>
                    <?php if ($editTrainer): ?>
                        <a href="admin.php" class="btn btn-gray">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="table-wrap">
                <table>
                    <tr>
                        <th>ID</th>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Specialty</th>
                        <th>Experience</th>
                        <th>Classes</th>
                        <th>Certification</th>
                        <th>Actions</th>
                    </tr>
                    <?php foreach ($trainersRows as $tr): ?>
                        <tr>
                            <td><?= (int) $tr['id'] ?></td>
                            <td><span class="service-code"><?= clean($tr['code']) ?></span></td>
                            <td><strong><?= clean($tr['name']) ?></strong></td>
                            <td><?= clean($tr['specialty_label']) ?></td>
                            <td><?= clean($tr['experience']) ?></td>
                            <td><?= clean($tr['classes_per_week']) ?></td>
                            <td><?= $tr['certification'] ? clean($tr['certification']) . ($tr['organization'] ? ' (' . clean($tr['organization']) . ')' : '') : '-' ?></td>
                            <td class="actions-cell">
                                <a href="admin.php?edit_trainer=<?= (int) $tr['id'] ?>" class="btn btn-dark btn-sm">Edit</a>
                                <form method="post" action="admin.php" class="inline-form" data-confirm="Delete this trainer?">
                                    <input type="hidden" name="action" value="delete_trainer">
                                    <input type="hidden" name="id" value="<?= (int) $tr['id'] ?>">
                                    <button type="submit" class="btn btn-red btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>

        <div class="card-box">
            <h2>Manage Class Schedule</h2>

            <form method="post" action="admin.php" class="crud-form">
                <input type="hidden" name="action" value="<?= $editClass ? 'update_class' : 'add_class' ?>">
                <?php if ($editClass): ?>
                    <input type="hidden" name="id" value="<?= (int) $editClass['id'] ?>">
                <?php endif; ?>

                <div class="crud-field">
                    <label>Class Name</label>
                    <input type="text" name="class_name" placeholder="e.g. CrossFit" value="<?= clean($editClass['class_name'] ?? '') ?>" required>
                </div>
                <div class="crud-field">
                    <label>Type</label>
                    <select name="class_type" required>
                        <?php $selType = $editClass['class_type'] ?? 'strength'; ?>
                        <option value="strength" <?= $selType === 'strength' ? 'selected' : '' ?>>Strength</option>
                        <option value="cardio"   <?= $selType === 'cardio'   ? 'selected' : '' ?>>Cardio</option>
                        <option value="yoga"     <?= $selType === 'yoga'     ? 'selected' : '' ?>>Yoga</option>
                        <option value="boxing"   <?= $selType === 'boxing'   ? 'selected' : '' ?>>Boxing</option>
                        <option value="cycling"  <?= $selType === 'cycling'  ? 'selected' : '' ?>>Cycling</option>
                    </select>
                </div>
                <div class="crud-field">
                    <label>Day</label>
                    <select name="day_name" required>
                        <?php
                        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                        $selDay = $editClass['day_name'] ?? 'Sunday';
                        foreach ($days as $d):
                        ?>
                            <option value="<?= $d ?>" <?= $selDay === $d ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="crud-field">
                    <label>Time</label>
                    <input type="text" name="class_time" placeholder="e.g. 6:00 PM" value="<?= clean($editClass['class_time'] ?? '') ?>" required>
                </div>
                <div class="crud-field">
                    <label>Trainer</label>
                    <select name="trainer_name" required>
                        <?php $selTrainer = $editClass['trainer_name'] ?? ''; ?>
                        <?php foreach ($trainersRows as $tr): ?>
                            <option value="<?= clean($tr['name']) ?>" <?= $selTrainer === $tr['name'] ? 'selected' : '' ?>>
                                <?= clean($tr['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="crud-field narrow">
                    <label>Spots</label>
                    <input type="number" name="spots" min="1" value="<?= clean((string) ($editClass['spots'] ?? '10')) ?>" required>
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
                        <th>Class</th>
                        <th>Type</th>
                        <th>Day</th>
                        <th>Time</th>
                        <th>Trainer</th>
                        <th>Spots</th>
                        <th>Actions</th>
                    </tr>
                    <?php while ($cls = mysqli_fetch_assoc($classesRes)): ?>
                        <tr>
                            <td><?= (int) $cls['id'] ?></td>
                            <td><strong><?= clean($cls['class_name']) ?></strong></td>
                            <td><?= clean(ucfirst($cls['class_type'])) ?></td>
                            <td><?= clean($cls['day_name']) ?></td>
                            <td><?= clean($cls['class_time']) ?></td>
                            <td><?= clean($cls['trainer_name']) ?></td>
                            <td><?= (int) $cls['spots'] ?></td>
                            <td class="actions-cell">
                                <a href="admin.php?edit_class=<?= (int) $cls['id'] ?>" class="btn btn-dark btn-sm">Edit</a>
                                <form method="post" action="admin.php" class="inline-form" data-confirm="Delete this class?">
                                    <input type="hidden" name="action" value="delete_class">
                                    <input type="hidden" name="id" value="<?= (int) $cls['id'] ?>">
                                    <button type="submit" class="btn btn-red btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

        <div class="card-box">
            <h2>Subscriptions & Payments</h2>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>#</th>
                        <th>Member</th>
                        <th>Email</th>
                        <th>Plan</th>
                        <th>Goal</th>
                        <th>Start Date</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                    <?php if (mysqli_num_rows($subsRes) === 0): ?>
                        <tr><td colspan="10" class="empty-cell">No subscriptions found.</td></tr>
                    <?php else: ?>
                        <?php while ($sub = mysqli_fetch_assoc($subsRes)): ?>
                            <?php $isSubActive = ($sub['status'] === 'active'); ?>
                            <tr>
                                <td><?= (int) $sub['id'] ?></td>
                                <td><?= clean($sub['first_name'] . ' ' . $sub['last_name']) ?></td>
                                <td><?= clean($sub['email']) ?></td>
                                <td><strong><?= clean($sub['plan_name']) ?></strong></td>
                                <td><?= clean($sub['fitness_goal']) ?></td>
                                <td><?= clean($sub['start_date']) ?></td>
                                <td>$<?= number_format((float) ($sub['amount'] ?? 0), 2) ?></td>
                                <td><?= clean($sub['payment_method'] ?? 'N/A') ?></td>
                                <td>
                                    <span class="badge <?= $isSubActive ? 'status-active' : 'status-cancelled' ?>">
                                        <?= clean(ucfirst($sub['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="post" action="admin.php" class="inline-form">
                                        <input type="hidden" name="action" value="toggle_sub_status">
                                        <input type="hidden" name="id" value="<?= (int) $sub['id'] ?>">
                                        <input type="hidden" name="new_status" value="<?= $isSubActive ? 'cancelled' : 'active' ?>">
                                        <button type="submit" class="btn btn-sm <?= $isSubActive ? 'btn-warn' : 'btn-dark' ?>">
                                            <?= $isSubActive ? 'Cancel' : 'Activate' ?>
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
            <h2>Registered Users</h2>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                    <?php while ($u = mysqli_fetch_assoc($usersRes)): ?>
                        <?php $isSelf = ((int) $u['id'] === (int) $_SESSION['user_id']); ?>
                        <tr>
                            <td><?= (int) $u['id'] ?></td>
                            <td><?= clean($u['first_name'] . ' ' . $u['last_name']) ?></td>
                            <td><?= clean($u['email']) ?></td>
                            <td><?= clean($u['phone']) ?></td>
                            <td>
                                <span class="badge <?= $u['role'] === 'admin' ? 'badge-admin' : 'badge-user' ?>">
                                    <?= clean(ucfirst($u['role'])) ?>
                                </span>
                            </td>
                            <td><?= clean($u['created_at']) ?></td>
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
                                    <form method="post" action="admin.php" class="inline-form" data-confirm="Delete this user and all their subscriptions?">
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

        <div class="card-box">
            <h2>Change Admin Password</h2>

            <form method="post" action="admin.php" class="crud-form">
                <input type="hidden" name="action" value="change_password">

                <div class="crud-field">
                    <label>Current Password</label>
                    <input type="password" name="current_password" placeholder="Enter current password" required>
                </div>
                <div class="crud-field">
                    <label>New Password</label>
                    <input type="password" name="new_password" placeholder="At least 6 characters" required>
                </div>
                <div class="crud-field">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" placeholder="Re-enter new password" required>
                </div>
                <div>
                    <button type="submit" class="btn btn-red">Update Password</button>
                </div>
            </form>
        </div>

    </div>

    <?php renderFooter(); ?>

    <script src="js/main.js"></script>

</body>
</html>
<?php mysqli_close($conn); ?>
