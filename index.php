<?php
require_once 'db.php';
require_once 'functions.php';

$servicesResult = mysqli_query($conn, "SELECT id, title, icon, description FROM services ORDER BY id ASC");
$plansResult    = mysqli_query($conn, "SELECT id, name, price, duration_days, description FROM plans ORDER BY price ASC");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>PowerGym - Home</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php renderNav('home'); ?>

    <div class="hero">
        <h1>Train Hard. <span>Live Strong.</span></h1>
        <p>Baghdad fitness center - open 7 days a week.</p>
        <a href="membership.php">Join Now</a>
        <a href="schedule.php" class="outline">View Schedule</a>
    </div>

    <div class="stats">
        <div class="stat"><h2>500+</h2><p>Members</p></div>
        <div class="stat"><h2>12</h2><p>Trainers</p></div>
        <div class="stat"><h2>20+</h2><p>Classes / Week</p></div>
        <div class="stat"><h2>5</h2><p>Years Open</p></div>
    </div>

    <div class="section">
        <h2>Our Services</h2>
        <div class="cards">
            <?php if ($servicesResult && mysqli_num_rows($servicesResult) > 0): ?>
                <?php while ($service = mysqli_fetch_assoc($servicesResult)): ?>
                    <div class="card">
                        <div class="icon"><?= clean($service['icon']) ?></div>
                        <h3><?= clean($service['title']) ?></h3>
                        <p><?= clean($service['description']) ?></p>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No services available at the moment.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="section">
        <h2>Membership Plans</h2>
        <div class="cards">
            <?php if ($plansResult && mysqli_num_rows($plansResult) > 0): ?>
                <?php while ($plan = mysqli_fetch_assoc($plansResult)): ?>
                    <div class="card">
                        <h3><?= clean($plan['name']) ?></h3>
                        <div class="plan-price">
                            $<?= number_format((float) $plan['price'], 2) ?>
                            <span>/ <?= (int) $plan['duration_days'] ?> days</span>
                        </div>
                        <p><?= clean($plan['description'] ?? '') ?></p>
                        <a href="membership.php?plan_id=<?= (int) $plan['id'] ?>" class="plan-btn">Choose Plan</a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No plans available at the moment.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="section">
        <h2>Why Choose PowerGym?</h2>
        <ul class="why-list">
            <li>Modern equipment updated every year</li>
            <li>Certified personal trainers available daily</li>
            <li>Flexible membership plans for all budgets</li>
            <li>Clean and comfortable environment</li>
            <li>Open from 6:00 AM to 11:00 PM every day</li>
            <li>Free parking for all members</li>
        </ul>
    </div>

    <?php renderFooter(); ?>

</body>
</html>
<?php mysqli_close($conn); ?>
