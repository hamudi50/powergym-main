<?php
require_once 'db.php';
require_once 'functions.php';

$trainers = [];
$trainersRes = mysqli_query(
    $conn,
    "SELECT id, name, code, specialty, specialty_label, experience, classes_per_week, certification, organization, cert_year
     FROM trainers ORDER BY id ASC"
);
if ($trainersRes) {
    while ($row = mysqli_fetch_assoc($trainersRes)) {
        $trainers[] = $row;
    }
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>PowerGym - Trainers</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php renderNav('trainers'); ?>

    <div class="page-header">
        <h1>Meet Our <span>Trainers</span></h1>
        <p>Certified trainers available daily.</p>
    </div>

    <div class="section">
        <h2>Our Team</h2>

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
                <div class="trainer-card"
                     data-name="<?= clean(strtolower($t['name'])) ?>"
                     data-spec="<?= clean($t['specialty']) ?>">
                    <div class="trainer-avatar"><?= clean($t['code']) ?></div>
                    <div class="trainer-info">
                        <div class="trainer-name"><?= clean($t['name']) ?></div>
                        <span class="trainer-spec"><?= clean($t['specialty_label']) ?></span>
                        <ul>
                            <li>Experience <span><?= clean($t['experience']) ?></span></li>
                            <li>Classes <span><?= clean($t['classes_per_week']) ?></span></li>
                        </ul>
                        <a href="membership.php?trainer=<?= urlencode($t['name']) ?>">Book a Session</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div id="noResults" class="<?= count($trainers) === 0 ? 'show-block' : '' ?>">No trainers found.</div>

        <h2 class="cert-heading">Certifications</h2>
        <div class="table-wrap">
            <table>
                <tr>
                    <th>Trainer</th>
                    <th>Certification</th>
                    <th>Organization</th>
                    <th>Year</th>
                </tr>
                <?php foreach ($trainers as $t): ?>
                    <?php if (!empty($t['certification'])): ?>
                        <tr>
                            <td><?= clean($t['name']) ?></td>
                            <td><?= clean($t['certification']) ?></td>
                            <td><?= clean($t['organization'] ?? '-') ?></td>
                            <td><?= $t['cert_year'] ? (int) $t['cert_year'] : '-' ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <?php renderFooter(); ?>

    <script src="js/main.js"></script>

</body>
</html>
