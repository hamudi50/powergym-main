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
    return isset($errors[$field]) ? '<span class="field-error">' . clean($errors[$field]) . '</span>' : '';
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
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
    $res = mysqli_query($conn, "SELECT id FROM users WHERE role = 'admin' LIMIT 1");
    if ($res && mysqli_num_rows($res) === 0) {
        $name  = 'PowerGym Admin';
        $email = 'admin@powergym.iq';
        $hash  = password_hash('admin123', PASSWORD_DEFAULT);
        $role  = 'admin';
        $stmt  = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $hash, $role);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

function renderNav(string $active = ''): void {
    ?>
    <nav>
        <div class="logo">PowerGym</div>
        <ul>
            <li><a href="index.php" class="<?= $active === 'home' ? 'active' : '' ?>">Home</a></li>
            <li><a href="index.php#schedule">Schedule</a></li>
            <li><a href="index.php#trainers">Trainers</a></li>
            <li><a href="membership.php" class="<?= $active === 'membership' ? 'active' : '' ?>">Membership</a></li>
            <?php if (isLoggedIn()): ?>
                <?php if (isAdmin()): ?>
                    <li><a href="admin.php" class="<?= $active === 'admin' ? 'active' : '' ?>">Admin</a></li>
                <?php endif; ?>
                <li><span class="nav-user"><?= clean($_SESSION['full_name'] ?? 'Member') ?></span></li>
                <li><a href="logout.php" class="nav-btn">Logout</a></li>
            <?php else: ?>
                <li><a href="login.php" class="<?= $active === 'login' ? 'active' : '' ?>">Login</a></li>
                <li><a href="register.php" class="nav-btn <?= $active === 'register' ? 'active' : '' ?>">Register</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    <?php
}

function renderFooter(): void {
    ?>
    <footer>
        <p class="footer-copy">&copy; 2026 PowerGym | by moammed mahdi | All rights reserved.</p>
        <div class="footer-links">
            <a href="index.php">Home</a>
            <a href="index.php#schedule">Schedule</a>
            <a href="index.php#trainers">Trainers</a>
            <a href="membership.php">Membership</a>
            <?php if (isLoggedIn()): ?>
                <?php if (isAdmin()): ?>
                    <a href="admin.php">Admin</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </div>
    </footer>
    <?php
}
