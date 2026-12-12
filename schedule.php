<?php
require_once 'db.php';
require_once 'functions.php';

$classes = [];
$classesRes = mysqli_query(
    $conn,
    "SELECT id, class_name, class_type, day_name, class_time, trainer_name, spots
     FROM classes ORDER BY id ASC"
);
if ($classesRes) {
    while ($row = mysqli_fetch_assoc($classesRes)) {
        $classes[] = $row;
    }
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>PowerGym - Schedule</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php renderNav('schedule'); ?>

    <div class="page-header">
        <h1>Weekly Class <span>Schedule</span></h1>
        <p>Find the right class for your workout.</p>
    </div>

    <div class="section">
        <h2>All Classes</h2>

        <div class="filters">
            <button class="active" onclick="filterClasses('all', this)">All</button>
            <button onclick="filterClasses('cardio', this)">Cardio</button>
            <button onclick="filterClasses('strength', this)">Strength</button>
            <button onclick="filterClasses('yoga', this)">Yoga</button>
            <button onclick="filterClasses('boxing', this)">Boxing</button>
            <button onclick="filterClasses('cycling', this)">Cycling</button>
        </div>

        <div id="filterMsg">Showing all <?= count($classes) ?> classes</div>

        <div class="table-wrap">
            <table id="classTable">
                <tr>
                    <th>Class</th>
                    <th>Type</th>
                    <th>Day</th>
                    <th>Time</th>
                    <th>Trainer</th>
                    <th>Spots</th>
                </tr>
                <?php foreach ($classes as $c): ?>
                    <tr data-type="<?= clean($c['class_type']) ?>">
                        <td><?= clean($c['class_name']) ?></td>
                        <td><span class="badge <?= clean($c['class_type']) ?>"><?= clean(ucfirst($c['class_type'])) ?></span></td>
                        <td><?= clean($c['day_name']) ?></td>
                        <td><?= clean($c['class_time']) ?></td>
                        <td><?= clean($c['trainer_name']) ?></td>
                        <td class="<?= (int) $c['spots'] <= 4 ? 'few' : '' ?>"><?= (int) $c['spots'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <div class="info-row">
            <div class="info-box">
                <h3>How to Book</h3>
                <ol>
                    <li>Choose a class from the table.</li>
                    <li>Register on the <a href="membership.php" class="inline-link">membership page</a>.</li>
                    <li>Visit reception to confirm booking.</li>
                    <li>Arrive 10 minutes early.</li>
                </ol>
            </div>

            <div class="info-box">
                <h3>Opening Hours</h3>
                <ul>
                    <li>Sun - Thu: 6AM - 11PM</li>
                    <li>Friday: 8AM - 10PM</li>
                    <li>Saturday: 8AM - 10PM</li>
                    <li>Holidays: 9AM - 8PM</li>
                </ul>
            </div>
        </div>
    </div>

    <?php renderFooter(); ?>

    <script src="js/main.js"></script>

</body>
</html>
