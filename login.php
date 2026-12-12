<?php
require_once 'db.php';
require_once 'functions.php';

ensureDefaultAdmin($conn);

if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? 'admin.php' : 'index.php'));
    exit;
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!isValidEmail($email)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors['password'] = 'Password is required.';
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, first_name, last_name, email, phone, password, role FROM users WHERE email = ? LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id']    = (int) $user['id'];
                $_SESSION['user_name']  = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name']  = $user['last_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_phone'] = $user['phone'];
                $_SESSION['role']       = $user['role'];

                mysqli_stmt_close($stmt);
                mysqli_close($conn);

                if ($user['role'] === 'admin') {
                    header('Location: admin.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            }
        }

        mysqli_stmt_close($stmt);
        $errors['general'] = 'Invalid email or password.';
    }
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>PowerGym - Login</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php renderNav('login'); ?>

    <div class="page-header">
        <h1>Member <span>Login</span></h1>
        <p>Sign in to access your PowerGym account.</p>
    </div>

    <div class="auth-container">
        <div class="form-card">
            <h2>Sign In</h2>

            <?php if (isset($_GET['registered'])): ?>
                <div class="success-msg">Account created successfully. You can now log in.</div>
            <?php endif; ?>

            <?php if (isset($_GET['login_required'])): ?>
                <div class="error-msg">Please log in first to subscribe to a membership plan.</div>
            <?php endif; ?>

            <?php if (isset($errors['general'])): ?>
                <div class="error-msg"><?= clean($errors['general']) ?></div>
            <?php endif; ?>

            <form method="post" action="login.php">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="example@email.com" value="<?= clean($email) ?>">
                    <?= showError($errors, 'email') ?>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password">
                    <?= showError($errors, 'password') ?>
                </div>

                <button type="submit" class="submit-btn">Login</button>
            </form>

            <div class="switch-link">
                New to PowerGym? <a href="register.php">Create an account</a>
            </div>
        </div>
    </div>

    <?php renderFooter(); ?>

</body>
</html>
