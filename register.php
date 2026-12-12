<?php
require_once 'db.php';
require_once 'functions.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors   = [];
$fullName = '';
$email    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($fullName === '') {
        $errors['full_name'] = 'Full name is required.';
    }
    if (!isValidEmail($email)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirm) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $chkStmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($chkStmt, "s", $email);
        mysqli_stmt_execute($chkStmt);
        $exists = mysqli_num_rows(mysqli_stmt_get_result($chkStmt)) > 0;
        mysqli_stmt_close($chkStmt);

        if ($exists) {
            $errors['email'] = 'This email is already registered.';
        }
    }

    if (empty($errors)) {
        $hash    = password_hash($password, PASSWORD_DEFAULT);
        $role    = 'user';
        $insStmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($insStmt, "ssss", $fullName, $email, $hash, $role);
        mysqli_stmt_execute($insStmt);
        mysqli_stmt_close($insStmt);

        mysqli_close($conn);
        header('Location: login.php?registered=1');
        exit;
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
            <h2>Register</h2>

            <form method="post" action="register.php">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" placeholder="Ahmed Ali" value="<?= clean($fullName) ?>">
                    <?= showError($errors, 'full_name') ?>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="example@email.com" value="<?= clean($email) ?>">
                    <?= showError($errors, 'email') ?>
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
