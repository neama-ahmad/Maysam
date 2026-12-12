<?php
require_once 'includes/db.php';
$currentUser = requireLogin($conn);
$activePage = 'rewards';

$stampsCount = getUserStampsCount($conn, $currentUser['id']);
$progressPct = min(100, round(($stampsCount / 3) * 100));

$rewards = [];
$res = mysqli_query($conn, "SELECT * FROM rewards ORDER BY required_stamps ASC, id ASC");
while ($row = mysqli_fetch_assoc($res)) {
    $rewards[] = $row;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>جواز المدينة | المكافآت والقسائم</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="passport-watermark">
    <div class="app-shell">
        <?php include 'includes/header.php'; ?>

        <main class="page-container">
            <section class="rewards-hero">
                <span class="rewards-kicker">تأشيرة مستكشف المدينة</span>
                <h1 class="rewards-heading">مكافآت وهدايا أهل المدينة</h1>
                <p class="rewards-balance">رصيد أختامك المؤهلة: <strong style="color: #E6C988;"><?= $stampsCount ?> / 3 أختام</strong></p>
                <div class="rewards-progress-bar">
                    <div class="rewards-progress-fill" style="width: <?= $progressPct ?>%;"></div>
                </div>
            </section>

            <section class="rewards-grid">
                <?php foreach ($rewards as $rw): ?>
                    <?php $unlocked = $stampsCount >= (int)$rw['required_stamps']; ?>
                    <article class="reward-card <?= $unlocked ? '' : 'locked' ?>">
                        <div>
                            <?php if ($unlocked): ?>
                                <span class="reward-status-badge status-unlocked">مفتوحة وجاهزة للاستخدام</span>
                            <?php else: ?>
                                <span class="reward-status-badge status-locked">تتطلب إكمال <?= (int)$rw['required_stamps'] ?> أختام</span>
                            <?php endif; ?>
                            <h2 class="reward-title"><?= e($rw['title']) ?></h2>
                            <p class="reward-partner"><?= e($rw['partner']) ?></p>
                            <p class="reward-desc"><?= e($rw['description']) ?></p>
                        </div>

                        <?php if ($unlocked): ?>
                            <div class="voucher-box">
                                <div>
                                    <span class="voucher-hint">أبرز الرمز للبائع عند الاستلام:</span>
                                    <span class="voucher-code"><?= e($rw['voucher_code']) ?>-<?= (int)$currentUser['id'] ?></span>
                                </div>
                                <div class="voucher-qr">
                                    <svg width="38" height="38" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M3 3h8v8H3V3zm2 2v4h4V5H5zm8-2h8v8h-8V3zm2 2v4h4V5h-4zM3 13h8v8H3v-8zm2 2v4h4v-4H5zm13-2h3v2h-3v-2zm-3 0h2v3h-2v-3zm3 3h3v3h-3v-3zm-3 3h2v2h-2v-2zm3 2h3v2h-3v-2z"/>
                                    </svg>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="map.php" class="btn btn-outline" style="width: 100%;">استكمل جمع الأختام (<?= $stampsCount ?> / <?= (int)$rw['required_stamps'] ?>)</a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </section>
        </main>

        <?php include 'includes/footer.php'; ?>
    </div>
    <script src="js/app.js"></script>
</body>
</html>