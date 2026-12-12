<?php
require_once 'db.php';
require_once 'functions.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$firstName = '';
$lastName  = '';
$email     = '';
$phone     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName       = trim($_POST['first_name'] ?? '');
    $lastName        = trim($_POST['last_name'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $phone           = trim($_POST['phone'] ?? '');
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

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
    if (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $checkStmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($checkStmt, "s", $email);
        mysqli_stmt_execute($checkStmt);
        $checkResult = mysqli_stmt_get_result($checkStmt);

        if (mysqli_num_rows($checkResult) > 0) {
            $errors['email'] = 'This email is already registered.';
        }
        mysqli_stmt_close($checkStmt);
    }

    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $role = 'user';

        $insertStmt = mysqli_prepare(
            $conn,
            "INSERT INTO users (first_name, last_name, email, phone, password, role) VALUES (?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($insertStmt, "ssssss", $firstName, $lastName, $email, $phone, $hashedPassword, $role);

        if (mysqli_stmt_execute($insertStmt)) {
            mysqli_stmt_close($insertStmt);
            mysqli_close($conn);
            header('Location: login.php?registered=1');
            exit;
        } else {
            $errors['general'] = 'Registration failed. Please try again.';
        }
        mysqli_stmt_close($insertStmt);
    }
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>PowerGym - Register</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php renderNav('register'); ?>

    <div class="page-header">
        <h1>Create <span>Account</span></h1>
        <p>Sign up to join PowerGym and manage your memberships.</p>
    </div>

    <div class="auth-container">
        <div class="form-card">
            <h2>Member Registration</h2>

            <?php if (isset($errors['general'])): ?>
                <div class="error-msg"><?= clean($errors['general']) ?></div>
            <?php endif; ?>

            <form method="post" action="register.php">
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">First Name</label>
                        <input type="text" id="first_name" name="first_name" placeholder="Ahmed" value="<?= clean($firstName) ?>">
                        <?= showError($errors, 'first_name') ?>
                    </div>
                    <div class="form-group">
                        <label for="last_name">Last Name</label>
                        <input type="text" id="last_name" name="last_name" placeholder="Ali" value="<?= clean($lastName) ?>">
                        <?= showError($errors, 'last_name') ?>
                    </div>
                </div>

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

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="At least 6 characters">
                    <?= showError($errors, 'password') ?>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter password">
                    <?= showError($errors, 'confirm_password') ?>
                </div>

                <button type="submit" class="submit-btn">Create Account</button>
            </form>

            <div class="switch-link">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </div>
    </div>

    <?php renderFooter(); ?>

</body>
</html>
