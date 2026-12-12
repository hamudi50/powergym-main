<?php
require_once 'db.php';
require_once 'functions.php';

$plansRes = mysqli_query($conn, "SELECT id, name, price, duration_days, description FROM plans ORDER BY price ASC");

$classes = [];
$classesRes = mysqli_query($conn, "SELECT id, title, category, schedule_time, trainer_name FROM classes ORDER BY id ASC");
if ($classesRes) {
    while ($row = mysqli_fetch_assoc($classesRes)) {
        $classes[] = $row;
    }
}

$trainers = [
    ['name' => 'Ahmed Ali',   'code' => 'AA', 'spec' => 'strength', 'label' => 'Strength Training', 'exp' => '6 years', 'classes' => '12/week'],
    ['name' => 'Sara Hassan', 'code' => 'SH', 'spec' => 'yoga',     'label' => 'Yoga & Pilates',    'exp' => '5 years', 'classes' => '8/week'],
    ['name' => 'Omar Khalid', 'code' => 'OK', 'spec' => 'cardio',   'label' => 'Cardio & HIIT',     'exp' => '4 years', 'classes' => '10/week'],
    ['name' => 'Kareem Saad', 'code' => 'KS', 'spec' => 'boxing',   'label' => 'Boxing',            'exp' => '7 years', 'classes' => '6/week'],
    ['name' => 'Lina Farhan', 'code' => 'LF', 'spec' => 'cycling',  'label' => 'Indoor Cycling',    'exp' => '3 years', 'classes' => '8/week'],
];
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
        <a href="#schedule" class="outline">View Schedule</a>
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
            <div class="card">
                <div class="icon">WT</div>
                <h3>Weight Training</h3>
                <p>Full equipment room for all levels.</p>
            </div>
            <div class="card">
                <div class="icon">YG</div>
                <h3>Yoga</h3>
                <p>Relax your body and mind.</p>
            </div>
            <div class="card">
                <div class="icon">BX</div>
                <h3>Boxing</h3>
                <p>Learn technique and build strength.</p>
            </div>
            <div class="card">
                <div class="icon">CY</div>
                <h3>Cycling</h3>
                <p>Indoor cycling for cardio fitness.</p>
            </div>
        </div>
    </div>

    <div class="section" id="plans">
        <h2>Membership Plans</h2>
        <div class="cards">
            <?php if ($plansRes && mysqli_num_rows($plansRes) > 0): ?>
                <?php while ($plan = mysqli_fetch_assoc($plansRes)): ?>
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
                <p>No plans available right now.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="section" id="schedule">
        <h2>Weekly Class Schedule</h2>

        <div class="filters">
            <button class="active" onclick="filterClasses('all', this)">All</button>
            <button onclick="filterClasses('cardio', this)">Cardio</button>
            <button onclick="filterClasses('strength', this)">Strength</button>
            <button onclick="filterClasses('yoga', this)">Yoga</button>
            <button onclick="filterClasses('boxing', this)">Boxing</button>
            <button onclick="filterClasses('cycling', this)">Cycling</button>
        </div>

        <div id="filterMsg">Showing <?= count($classes) ?> classes</div>

        <div class="table-wrap">
            <table id="classTable">
                <tr>
                    <th>Class</th>
                    <th>Category</th>
                    <th>Schedule</th>
                    <th>Trainer</th>
                </tr>
                <?php foreach ($classes as $c): ?>
                    <tr data-type="<?= clean($c['category']) ?>">
                        <td><?= clean($c['title']) ?></td>
                        <td><span class="badge <?= clean($c['category']) ?>"><?= clean(ucfirst($c['category'])) ?></span></td>
                        <td><?= clean($c['schedule_time']) ?></td>
                        <td><?= clean($c['trainer_name']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <div class="section" id="trainers">
        <h2>Meet Our Trainers</h2>

        <div class="search-bar">
            <input type="text" id="searchInput" placeholder="Search by name..." oninput="filterTrainers()">
            <select id="specFilter" onchange="filterTrainers()">
                <option value="all">All Specialties</option>
                <option value="strength">Strength</option>
                <option value="cardio">Cardio</option>
                <option value="yoga">Yoga</option>
                <option value="boxing">Boxing</option>
                <option value="cycling">Cycling</option>
            </select>
            <span id="trainerCount"><?= count($trainers) ?> trainers</span>
        </div>

        <div class="trainers-grid" id="trainersGrid">
            <?php foreach ($trainers as $t): ?>
                <div class="trainer-card" data-name="<?= clean(strtolower($t['name'])) ?>" data-spec="<?= clean($t['spec']) ?>">
                    <div class="trainer-avatar"><?= clean($t['code']) ?></div>
                    <div class="trainer-info">
                        <div class="trainer-name"><?= clean($t['name']) ?></div>
                        <span class="trainer-spec"><?= clean($t['label']) ?></span>
                        <ul>
                            <li>Experience <span><?= clean($t['exp']) ?></span></li>
                            <li>Classes <span><?= clean($t['classes']) ?></span></li>
                        </ul>
                        <a href="membership.php">Join Now</a>
                    </div>
                </div>
            <?php endforeach; ?>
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

    <script src="js/main.js"></script>

</body>
</html>
<?php mysqli_close($conn); ?>
