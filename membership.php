<?php
require_once 'db.php';
require_once 'functions.php';

$plans = [];
$plansRes = mysqli_query($conn, "SELECT id, name, price, duration_days, description FROM plans ORDER BY price ASC");
if ($plansRes) {
    while ($row = mysqli_fetch_assoc($plansRes)) {
        $plans[] = $row;
    }
}

$trainersList = [];
$allowedTrainers = [''];
$trainersRes = mysqli_query($conn, "SELECT id, name, specialty_label FROM trainers ORDER BY name ASC");
if ($trainersRes) {
    while ($row = mysqli_fetch_assoc($trainersRes)) {
        $trainersList[] = $row;
        $allowedTrainers[] = $row['name'];
    }
}

$errors = [];

$firstName        = $_SESSION['first_name'] ?? '';
$lastName         = $_SESSION['last_name'] ?? '';
$email            = $_SESSION['user_email'] ?? '';
$phone            = $_SESSION['user_phone'] ?? '';
$birthdate        = '';
$age              = '';
$gender           = 'male';
$planId           = isset($_GET['plan_id']) ? intval($_GET['plan_id']) : 0;
$startDate        = date('Y-m-d');
$preferredTrainer = trim($_GET['trainer'] ?? '');
$fitnessGoal      = '';
$healthNotes      = '';
$paymentMethod    = '';
$terms            = false;
$newsletter       = false;

$allowedGoals    = ['loss', 'muscle', 'cardio', 'flex', 'general'];
$allowedMethods  = ['Cash', 'Card', 'ZainCash'];

if (!in_array($preferredTrainer, $allowedTrainers, true)) {
    $preferredTrainer = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isLoggedIn()) {
        mysqli_close($conn);
        header('Location: login.php?login_required=1');
        exit;
    }

    $firstName        = trim($_POST['first_name'] ?? '');
    $lastName         = trim($_POST['last_name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $phone            = trim($_POST['phone'] ?? '');
    $birthdate        = trim($_POST['birthdate'] ?? '');
    $age              = trim($_POST['age'] ?? '');
    $gender           = $_POST['gender'] ?? 'male';
    $planId           = intval($_POST['plan_id'] ?? 0);
    $startDate        = trim($_POST['start_date'] ?? '');
    $preferredTrainer = $_POST['preferred_trainer'] ?? '';
    $fitnessGoal      = $_POST['fitness_goal'] ?? '';
    $healthNotes      = trim($_POST['health_notes'] ?? '');
    $paymentMethod    = $_POST['payment_method'] ?? '';
    $terms            = isset($_POST['terms']);
    $newsletter       = isset($_POST['newsletter']);

    if ($firstName === '') {
        $errors['first_name'] = 'First name is required.';
    }
    if ($lastName === '') {
        $errors['last_name'] = 'Last name is required.';
    }
    if (!isValidEmail($email)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if ($phone === '') {
        $errors['phone'] = 'Phone number is required.';
    }

    $ageInt = filter_var($age, FILTER_VALIDATE_INT);
    if ($ageInt === false || $ageInt < 15 || $ageInt > 80) {
        $errors['age'] = 'Please enter a valid age (15-80).';
    }

    if (!in_array($gender, ['male', 'female'], true)) {
        $errors['gender'] = 'Please select a valid gender.';
    }

    if ($startDate === '') {
        $errors['start_date'] = 'Please choose a start date.';
    }

    if (!in_array($preferredTrainer, $allowedTrainers, true)) {
        $preferredTrainer = '';
    }

    if (!in_array($fitnessGoal, $allowedGoals, true)) {
        $errors['fitness_goal'] = 'Please select your fitness goal.';
    }

    if (!in_array($paymentMethod, $allowedMethods, true)) {
        $errors['payment_method'] = 'Please select a payment method.';
    }

    if (!$terms) {
        $errors['terms'] = 'You must agree to the Terms & Conditions.';
    }

    $selectedPlan = null;
    if ($planId <= 0) {
        $errors['plan_id'] = 'Please select a membership plan.';
    } else {
        $planStmt = mysqli_prepare($conn, "SELECT id, name, price FROM plans WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($planStmt, "i", $planId);
        mysqli_stmt_execute($planStmt);
        $planRes = mysqli_stmt_get_result($planStmt);
        $selectedPlan = mysqli_fetch_assoc($planRes);
        mysqli_stmt_close($planStmt);

        if (!$selectedPlan) {
            $errors['plan_id'] = 'Selected plan does not exist.';
        }
    }

    if (empty($errors) && $selectedPlan) {
        $userId        = (int) $_SESSION['user_id'];
        $newsletterInt = $newsletter ? 1 : 0;
        $birthdateVal  = ($birthdate !== '') ? $birthdate : null;
        $notesVal      = ($healthNotes !== '') ? $healthNotes : null;
        $trainerVal    = ($preferredTrainer !== '') ? $preferredTrainer : null;
        $status        = 'active';

        $subStmt = mysqli_prepare(
            $conn,
            "INSERT INTO subscriptions (user_id, plan_id, preferred_trainer, fitness_goal, health_notes, gender, age, birthdate, start_date, newsletter, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param(
            $subStmt,
            "iissssissis",
            $userId,
            $planId,
            $trainerVal,
            $fitnessGoal,
            $notesVal,
            $gender,
            $ageInt,
            $birthdateVal,
            $startDate,
            $newsletterInt,
            $status
        );

        if (mysqli_stmt_execute($subStmt)) {
            $subscriptionId = mysqli_insert_id($conn);
            mysqli_stmt_close($subStmt);

            $amount        = (float) $selectedPlan['price'];
            $paymentStatus = 'paid';

            $payStmt = mysqli_prepare(
                $conn,
                "INSERT INTO payments (subscription_id, user_id, amount, payment_method, payment_status)
                 VALUES (?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($payStmt, "iidss", $subscriptionId, $userId, $amount, $paymentMethod, $paymentStatus);
            mysqli_stmt_execute($payStmt);
            mysqli_stmt_close($payStmt);

            mysqli_close($conn);
            header('Location: membership.php?success=1&sub_id=' . $subscriptionId);
            exit;
        } else {
            mysqli_stmt_close($subStmt);
            $errors['general'] = 'Could not save your subscription. Please try again.';
        }
    }
}

$successInfo = null;
if (isset($_GET['success']) && isLoggedIn()) {
    $subId  = intval($_GET['sub_id'] ?? 0);
    $userId = (int) $_SESSION['user_id'];

    $infoStmt = mysqli_prepare(
        $conn,
        "SELECT s.id, p.name AS plan_name, pay.amount, pay.payment_method
         FROM subscriptions s
         JOIN plans p ON s.plan_id = p.id
         JOIN payments pay ON pay.subscription_id = s.id
         WHERE s.id = ? AND s.user_id = ?
         LIMIT 1"
    );
    mysqli_stmt_bind_param($infoStmt, "ii", $subId, $userId);
    mysqli_stmt_execute($infoStmt);
    $infoRes = mysqli_stmt_get_result($infoStmt);
    $successInfo = mysqli_fetch_assoc($infoRes);
    mysqli_stmt_close($infoStmt);
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>PowerGym - Join Now</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php renderNav('membership'); ?>

    <div class="page-header">
        <h1>Join <span>PowerGym</span> Today</h1>
        <p>Fill the form below to subscribe and complete your payment.</p>
    </div>

    <div class="content">
        <div class="form-card">
            <h2>Membership & Payment Form</h2>

            <?php if ($successInfo): ?>
                <div class="success-msg">
                    <h3>Subscription Confirmed</h3>
                    <p>
                        Your <strong><?= clean($successInfo['plan_name']) ?></strong> subscription is now active.<br>
                        Paid <strong>$<?= number_format((float) $successInfo['amount'], 2) ?></strong>
                        via <strong><?= clean($successInfo['payment_method']) ?></strong>.
                    </p>
                    <p><a href="my_subscriptions.php">View My Subscriptions</a></p>
                </div>
            <?php endif; ?>

            <?php if (!isLoggedIn()): ?>
                <div class="notice-box">
                    You need an account to save your subscription and payment.
                    Please <a href="login.php">Login</a> or <a href="register.php">Register</a> first.
                </div>
            <?php endif; ?>

            <?php if (isset($errors['general'])): ?>
                <div class="error-msg"><?= clean($errors['general']) ?></div>
            <?php endif; ?>

            <form method="post" action="membership.php" id="membershipForm">
                <div class="divider">Personal Information</div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="firstName">First Name</label>
                        <input type="text" id="firstName" name="first_name" placeholder="Ahmed" value="<?= clean($firstName) ?>">
                        <?= showError($errors, 'first_name') ?>
                    </div>
                    <div class="form-group">
                        <label for="lastName">Last Name</label>
                        <input type="text" id="lastName" name="last_name" placeholder="Ali" value="<?= clean($lastName) ?>">
                        <?= showError($errors, 'last_name') ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="example@email.com" value="<?= clean($email) ?>">
                        <?= showError($errors, 'email') ?>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone" placeholder="+964 770 000 0000" value="<?= clean($phone) ?>">
                        <?= showError($errors, 'phone') ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="birthdate">Date of Birth</label>
                        <input type="date" id="birthdate" name="birthdate" value="<?= clean($birthdate) ?>">
                    </div>
                    <div class="form-group">
                        <label for="age">Age</label>
                        <input type="number" id="age" name="age" placeholder="25" min="15" max="80" value="<?= clean($age) ?>">
                        <?= showError($errors, 'age') ?>
                    </div>
                </div>

                <div class="form-group">
                    <label>Gender</label>
                    <div class="radio-group">
                        <label><input type="radio" name="gender" value="male" <?= $gender === 'male' ? 'checked' : '' ?>> Male</label>
                        <label><input type="radio" name="gender" value="female" <?= $gender === 'female' ? 'checked' : '' ?>> Female</label>
                    </div>
                    <?= showError($errors, 'gender') ?>
                </div>

                <div class="divider">Membership Details</div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="plan">Plan</label>
                        <select id="plan" name="plan_id">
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
                        <label for="startDate">Start Date</label>
                        <input type="date" id="startDate" name="start_date" value="<?= clean($startDate) ?>">
                        <?= showError($errors, 'start_date') ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="trainer">Preferred Trainer</label>
                    <select id="trainer" name="preferred_trainer">
                        <option value="">-- No Preference --</option>
                        <?php foreach ($trainersList as $tr): ?>
                            <option value="<?= clean($tr['name']) ?>" <?= $preferredTrainer === $tr['name'] ? 'selected' : '' ?>>
                                <?= clean($tr['name']) ?> - <?= clean($tr['specialty_label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="goal">Fitness Goal</label>
                    <select id="goal" name="fitness_goal">
                        <option value="">-- Select Your Goal --</option>
                        <option value="loss"    <?= $fitnessGoal === 'loss'    ? 'selected' : '' ?>>Weight Loss</option>
                        <option value="muscle"  <?= $fitnessGoal === 'muscle'  ? 'selected' : '' ?>>Muscle Building</option>
                        <option value="cardio"  <?= $fitnessGoal === 'cardio'  ? 'selected' : '' ?>>Endurance & Cardio</option>
                        <option value="flex"    <?= $fitnessGoal === 'flex'    ? 'selected' : '' ?>>Flexibility</option>
                        <option value="general" <?= $fitnessGoal === 'general' ? 'selected' : '' ?>>General Fitness</option>
                    </select>
                    <?= showError($errors, 'fitness_goal') ?>
                </div>

                <div class="form-group">
                    <label for="notes">Health Notes (optional)</label>
                    <textarea id="notes" name="health_notes" placeholder="e.g. knee injury, back pain..."><?= clean($healthNotes) ?></textarea>
                </div>

                <div class="divider">Payment Details</div>

                <div class="form-group">
                    <label for="payment_method">Payment Method</label>
                    <select id="payment_method" name="payment_method">
                        <option value="">-- Select Payment Method --</option>
                        <option value="Cash"     <?= $paymentMethod === 'Cash'     ? 'selected' : '' ?>>Cash at Reception</option>
                        <option value="Card"     <?= $paymentMethod === 'Card'     ? 'selected' : '' ?>>Credit / Debit Card</option>
                        <option value="ZainCash" <?= $paymentMethod === 'ZainCash' ? 'selected' : '' ?>>ZainCash</option>
                    </select>
                    <?= showError($errors, 'payment_method') ?>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" id="terms" name="terms" value="1" <?= $terms ? 'checked' : '' ?>>
                        I agree to the PowerGym Terms & Conditions.
                    </label>
                    <?= showError($errors, 'terms') ?>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" id="newsletter" name="newsletter" value="1" <?= $newsletter ? 'checked' : '' ?>>
                        Subscribe to our newsletter.
                    </label>
                </div>

                <button type="submit" class="submit-btn">Subscribe & Pay</button>
                <button type="button" class="reset-btn" onclick="resetForm()">Reset</button>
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

    <?php renderFooter(); ?>

    <script src="js/main.js"></script>

</body>
</html>
