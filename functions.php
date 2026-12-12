<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function clean(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function isValidEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function showError(array $errors, string $field): string {
    if (!isset($errors[$field])) {
        return '';
    }
    return '<span class="field-error">' . clean($errors[$field]) . '</span>';
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin(): void {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
    if (!isAdmin()) {
        header('Location: index.php');
        exit;
    }
}

function ensureDefaultAdmin($conn): void {
    $checkSql = "SELECT id FROM users WHERE role = 'admin' LIMIT 1";
    $checkRes = mysqli_query($conn, $checkSql);

    if ($checkRes && mysqli_num_rows($checkRes) === 0) {
        $firstName = 'PowerGym';
        $lastName  = 'Admin';
        $email     = 'admin@powergym.iq';
        $phone     = '+964 770 000 0000';
        $hash      = password_hash('admin123', PASSWORD_DEFAULT);
        $role      = 'admin';

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO users (first_name, last_name, email, phone, password, role) VALUES (?, ?, ?, ?, ?, ?)"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ssssss", $firstName, $lastName, $email, $phone, $hash, $role);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

function renderNav(string $activePage = ''): void {
    ?>
    <nav>
        <div class="logo">PowerGym</div>
        <ul>
            <li><a href="index.php" class="<?= $activePage === 'home' ? 'active' : '' ?>">Home</a></li>
            <li><a href="schedule.php" class="<?= $activePage === 'schedule' ? 'active' : '' ?>">Schedule</a></li>
            <li><a href="trainers.php" class="<?= $activePage === 'trainers' ? 'active' : '' ?>">Trainers</a></li>
            <li><a href="membership.php" class="<?= $activePage === 'membership' ? 'active' : '' ?>">Join Now</a></li>
            <?php if (isLoggedIn()): ?>
                <li><a href="my_subscriptions.php" class="<?= $activePage === 'subscriptions' ? 'active' : '' ?>">My Plans</a></li>
                <?php if (isAdmin()): ?>
                    <li><a href="admin.php" class="<?= $activePage === 'admin' ? 'active' : '' ?>">Admin</a></li>
                <?php endif; ?>
                <li><span class="nav-user"><?= clean($_SESSION['user_name'] ?? 'Member') ?></span></li>
                <li><a href="logout.php" class="nav-btn">Logout</a></li>
            <?php else: ?>
                <li><a href="login.php" class="<?= $activePage === 'login' ? 'active' : '' ?>">Login</a></li>
                <li><a href="register.php" class="nav-btn <?= $activePage === 'register' ? 'active' : '' ?>">Register</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    <?php
}

function renderFooter(): void {
    ?>
    <footer>
        &copy; 2026 PowerGym &nbsp;|&nbsp; by moammed mahdi &nbsp;|&nbsp; All rights reserved.<br>
        <a href="index.php">Home</a>
        <a href="schedule.php">Schedule</a>
        <a href="trainers.php">Trainers</a>
        <a href="membership.php">Join Now</a>
        <?php if (isLoggedIn()): ?>
            <a href="my_subscriptions.php">My Plans</a>
            <?php if (isAdmin()): ?>
                <a href="admin.php">Admin</a>
            <?php endif; ?>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </footer>
    <?php
}
