<?php
require_once 'db.php';
require_once 'functions.php';

$plans = [];
$plansRes = mysqli_query($conn, "SELECT id, name, price, duration_days FROM plans ORDER BY price ASC");
if ($plansRes) {
    while ($row = mysqli_fetch_assoc($plansRes)) {
        $plans[] = $row;
    }
}

$errors        = [];
$planId        = isset($_GET['plan_id']) ? intval($_GET['plan_id']) : 0;
$fitnessGoal   = '';
$paymentMethod = '';
$startDate     = date('Y-m-d');
$terms         = false;

$allowedGoals   = ['Weight Loss', 'Muscle Building', 'Cardio', 'General Fitness'];
$allowedMethods = ['Cash', 'Card', 'ZainCash'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isLoggedIn()) {
        mysqli_close($conn);
        header('Location: login.php?login_required=1');
        exit;
    }

    $action = $_POST['action'] ?? '';
    $userId = (int) $_SESSION['user_id'];

    if ($action === 'subscribe') {
        $planId        = intval($_POST['plan_id'] ?? 0);
        $fitnessGoal   = $_POST['fitness_goal'] ?? '';
        $paymentMethod = $_POST['payment_method'] ?? '';
        $startDate     = trim($_POST['start_date'] ?? '');
        $terms         = isset($_POST['terms']);

        if (!in_array($fitnessGoal, $allowedGoals, true)) {
            $errors['fitness_goal'] = 'Please select your fitness goal.';
        }
        if (!in_array($paymentMethod, $allowedMethods, true)) {
            $errors['payment_method'] = 'Please select a payment method.';
        }
        if ($startDate === '') {
            $errors['start_date'] = 'Please choose a start date.';
        }
        if (!$terms) {
            $errors['terms'] = 'You must agree to the Terms & Conditions.';
        }

        $selectedPlan = null;
        if ($planId <= 0) {
            $errors['plan_id'] = 'Please select a membership plan.';
        } else {
            $pStmt = mysqli_prepare($conn, "SELECT id, name, price FROM plans WHERE id = ? LIMIT 1");
            mysqli_stmt_bind_param($pStmt, "i", $planId);
            mysqli_stmt_execute($pStmt);
            $selectedPlan = mysqli_fetch_assoc(mysqli_stmt_get_result($pStmt));
            mysqli_stmt_close($pStmt);

            if (!$selectedPlan) {
                $errors['plan_id'] = 'Selected plan does not exist.';
            }
        }

        if (empty($errors) && $selectedPlan) {
            $amount = (float) $selectedPlan['price'];
            $status = 'active';
            $stmt   = mysqli_prepare(
                $conn,
                "INSERT INTO subscriptions (user_id, plan_id, fitness_goal, payment_method, amount, start_date, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, "iissdss", $userId, $planId, $fitnessGoal, $paymentMethod, $amount, $startDate, $status);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            mysqli_close($conn);
            header('Location: membership.php?success=1');
            exit;
        }
    }

    if ($action === 'cancel_subscription') {
        $subId = intval($_POST['subscription_id'] ?? 0);
        if ($subId > 0) {
            $cStmt = mysqli_prepare($conn, "UPDATE subscriptions SET status = 'cancelled' WHERE id = ? AND user_id = ?");
            mysqli_stmt_bind_param($cStmt, "ii", $subId, $userId);
            mysqli_stmt_execute($cStmt);
            mysqli_stmt_close($cStmt);

            mysqli_close($conn);
            header('Location: membership.php?cancelled=1');
            exit;
        }
    }
}

$mySubs = [];
if (isLoggedIn()) {
    $uid   = (int) $_SESSION['user_id'];
    $sStmt = mysqli_prepare(
        $conn,
        "SELECT s.id, p.name AS plan_name, s.fitness_goal, s.payment_method, s.amount, s.start_date,
                DATE_ADD(s.start_date, INTERVAL p.duration_days DAY) AS end_date, s.status
         FROM subscriptions s
         JOIN plans p ON s.plan_id = p.id
         WHERE s.user_id = ?
         ORDER BY s.id DESC"
    );
    mysqli_stmt_bind_param($sStmt, "i", $uid);
    mysqli_stmt_execute($sStmt);
    $sRes = mysqli_stmt_get_result($sStmt);
    while ($row = mysqli_fetch_assoc($sRes)) {
        $mySubs[] = $row;
    }
    mysqli_stmt_close($sStmt);
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>PowerGym - Membership</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php renderNav('membership'); ?>

    <div class="page-header">
        <h1>PowerGym <span>Membership</span></h1>
        <p>Subscribe to a plan and manage your active memberships.</p>
    </div>

    <div class="content">
        <div class="form-card">
            <h2>Subscribe Now</h2>

            <?php if (isset($_GET['success'])): ?>
                <div class="success-msg">Subscription confirmed and payment recorded successfully.</div>
            <?php endif; ?>
            <?php if (isset($_GET['cancelled'])): ?>
                <div class="success-msg">Subscription has been cancelled.</div>
            <?php endif; ?>
            <?php if (!isLoggedIn()): ?>
                <div class="notice-box">
                    Please <a href="login.php">Login</a> or <a href="register.php">Register</a> first to subscribe to a plan.
                </div>
            <?php endif; ?>

            <form method="post" action="membership.php">
                <input type="hidden" name="action" value="subscribe">

                <?php if (isLoggedIn()): ?>
                    <div class="form-group">
                        <label>Member</label>
                        <input type="text" value="<?= clean($_SESSION['full_name'] . ' (' . $_SESSION['email'] . ')') ?>" disabled>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="plan_id">Plan</label>
                    <select id="plan_id" name="plan_id">
                        <option value="">-- Select a Plan --</option>
                        <?php foreach ($plans as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= $planId === (int) $p['id'] ? 'selected' : '' ?>>
                                <?= clean($p['name']) ?> - $<?= number_format((float) $p['price'], 2) ?> / <?= (int) $p['duration_days'] ?> days
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= showError($errors, 'plan_id') ?>
                </div>

                <div class="form-group">
                    <label for="fitness_goal">Fitness Goal</label>
                    <select id="fitness_goal" name="fitness_goal">
                        <option value="">-- Select Your Goal --</option>
                        <?php foreach ($allowedGoals as $g): ?>
                            <option value="<?= clean($g) ?>" <?= $fitnessGoal === $g ? 'selected' : '' ?>><?= clean($g) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= showError($errors, 'fitness_goal') ?>
                </div>

                <div class="form-group">
                    <label for="start_date">Start Date</label>
                    <input type="date" id="start_date" name="start_date" value="<?= clean($startDate) ?>">
                    <?= showError($errors, 'start_date') ?>
                </div>

                <div class="form-group">
                    <label for="payment_method">Payment Method</label>
                    <select id="payment_method" name="payment_method">
                        <option value="">-- Select Payment Method --</option>
                        <?php foreach ($allowedMethods as $m): ?>
                            <option value="<?= clean($m) ?>" <?= $paymentMethod === $m ? 'selected' : '' ?>><?= clean($m) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= showError($errors, 'payment_method') ?>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="terms" value="1" <?= $terms ? 'checked' : '' ?>>
                        I agree to the PowerGym Terms & Conditions.
                    </label>
                    <?= showError($errors, 'terms') ?>
                </div>

                <button type="submit" class="submit-btn">Subscribe & Pay</button>
            </form>
        </div>

        <div class="side-card">
            <div class="info-box">
                <h3>What You Get</h3>
                <ul>
                    <li>Access to all gym equipment</li>
                    <li>Certified trainer guidance</li>
                    <li>Group class bookings</li>
                    <li>Locker room & showers</li>
                    <li>Free parking</li>
                </ul>
            </div>

            <div class="info-box">
                <h3>Contact Us</h3>
                <ul>
                    <li>Baghdad, Al-Mansour</li>
                    <li>+964 770 000 0000</li>
                    <li>info@powergym.iq</li>
                    <li>Open 6AM - 11PM Daily</li>
                </ul>
            </div>
        </div>
    </div>

    <?php if (isLoggedIn()): ?>
        <div class="section">
            <h2>My Subscriptions</h2>
            <?php if (empty($mySubs)): ?>
                <div class="empty-box">You do not have any subscriptions yet.</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <tr>
                            <th>#</th>
                            <th>Plan</th>
                            <th>Goal</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                        <?php foreach ($mySubs as $sub): ?>
                            <?php $active = ($sub['status'] === 'active'); ?>
                            <tr>
                                <td><?= (int) $sub['id'] ?></td>
                                <td><strong><?= clean($sub['plan_name']) ?></strong></td>
                                <td><?= clean($sub['fitness_goal']) ?></td>
                                <td><?= clean($sub['start_date']) ?></td>
                                <td><?= clean($sub['end_date']) ?></td>
                                <td>$<?= number_format((float) $sub['amount'], 2) ?></td>
                                <td><?= clean($sub['payment_method']) ?></td>
                                <td>
                                    <span class="badge <?= $active ? 'status-active' : 'status-cancelled' ?>">
                                        <?= clean(ucfirst($sub['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($active): ?>
                                        <form method="post" action="membership.php" class="inline-form" data-confirm="Cancel this subscription?">
                                            <input type="hidden" name="action" value="cancel_subscription">
                                            <input type="hidden" name="subscription_id" value="<?= (int) $sub['id'] ?>">
                                            <button type="submit" class="btn-sm btn-red">Cancel</button>
                                        </form>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php renderFooter(); ?>

    <script src="js/main.js"></script>

</body>
</html>
