<?php
require_once 'db.php';
require_once 'functions.php';

requireLogin();

$userId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_subscription') {
    $subId = intval($_POST['subscription_id'] ?? 0);
    if ($subId > 0) {
        $cancelStmt = mysqli_prepare(
            $conn,
            "UPDATE subscriptions SET status = 'cancelled' WHERE id = ? AND user_id = ?"
        );
        mysqli_stmt_bind_param($cancelStmt, "ii", $subId, $userId);
        mysqli_stmt_execute($cancelStmt);
        mysqli_stmt_close($cancelStmt);

        mysqli_close($conn);
        header('Location: my_subscriptions.php?cancelled=1');
        exit;
    }
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT s.id, p.name AS plan_name, p.price, p.duration_days,
            s.preferred_trainer, s.fitness_goal, s.start_date,
            DATE_ADD(s.start_date, INTERVAL p.duration_days DAY) AS end_date,
            s.status, s.created_at,
            pay.amount, pay.payment_method, pay.payment_status, pay.payment_date
     FROM subscriptions s
     JOIN plans p ON s.plan_id = p.id
     LEFT JOIN payments pay ON pay.subscription_id = s.id
     WHERE s.user_id = ?
     ORDER BY s.created_at DESC"
);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>PowerGym - My Subscriptions</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php renderNav('subscriptions'); ?>

    <div class="page-header">
        <h1>My <span>Subscriptions</span></h1>
        <p>View your active membership plans and payment history.</p>
    </div>

    <div class="section">
        <div class="section-top">
            <h2>Subscription History</h2>
            <a href="membership.php" class="btn-primary">+ New Subscription</a>
        </div>

        <?php if (isset($_GET['cancelled'])): ?>
            <div class="success-msg">Subscription has been cancelled.</div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($result) === 0): ?>
            <div class="empty-box">
                <p>You do not have any subscriptions yet.</p>
                <a href="membership.php" class="btn-primary">Join a Plan Now</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>#</th>
                        <th>Plan</th>
                        <th>Goal</th>
                        <th>Trainer</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <?php $isActive = ($row['status'] === 'active'); ?>
                        <tr>
                            <td><?= (int) $row['id'] ?></td>
                            <td><strong><?= clean($row['plan_name']) ?></strong></td>
                            <td><?= clean($row['fitness_goal']) ?></td>
                            <td><?= $row['preferred_trainer'] ? clean(ucfirst($row['preferred_trainer'])) : 'No Preference' ?></td>
                            <td><?= clean($row['start_date']) ?></td>
                            <td><?= clean($row['end_date']) ?></td>
                            <td>$<?= number_format((float) ($row['amount'] ?? $row['price']), 2) ?></td>
                            <td><?= clean($row['payment_method'] ?? 'N/A') ?></td>
                            <td>
                                <span class="badge <?= $isActive ? 'status-active' : 'status-cancelled' ?>">
                                    <?= clean(ucfirst($row['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($isActive): ?>
                                    <form method="post" action="my_subscriptions.php" class="inline-form" data-confirm="Cancel this subscription?">
                                        <input type="hidden" name="action" value="cancel_subscription">
                                        <input type="hidden" name="subscription_id" value="<?= (int) $row['id'] ?>">
                                        <button type="submit" class="btn-sm">Cancel</button>
                                    </form>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php renderFooter(); ?>

    <script src="js/main.js"></script>

</body>
</html>
<?php
mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
