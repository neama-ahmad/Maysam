<?php
require_once 'includes/db.php';
$currentUser = requireLogin($conn);
$activePage = 'cover';

$stampsCount = getUserStampsCount($conn, $currentUser['id']);
$totalLandmarksRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM landmarks");
$totalLandmarks = $totalLandmarksRes ? (int)mysqli_fetch_assoc($totalLandmarksRes)['cnt'] : 8;
$remainingForReward = max(0, 3 - $stampsCount);
$progressPercent = min(100, round(($stampsCount / 3) * 100));
$firstName = explode(' ', trim($currentUser['full_name']))[0];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ميسم | جوازي</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="passport-watermark">
    <div class="app-shell">
        <?php include 'includes/header.php'; ?>

        <main class="page-container">
            <div class="cover-layout">
                <article class="passport-book">
                    <div class="cover-top">
                        <p class="country-label">المملكة العربية السعودية • المدينة المنورة</p>
                        <h1 class="cover-title gold-foil-text">ميسم</h1>
                        <p class="cover-en-sub">جواز طيبة الرقمي</p>
                    </div>

                    <div class="emblem-ring">
                        <div class="emblem-inner">
                            <img src="images/logo.png" alt="شعار ميسَم - جواز المدينة" class="brand-logo-img">
                        </div>
                    </div>

                    <div class="holder-box">
                        <div class="holder-row-top">
                            <div>
                                <span class="meta-label">حامل الجواز</span>
                                <span class="meta-val"><?= e($currentUser['full_name']) ?></span>
                            </div>
                            <div style="text-align: left;">
                                <span class="meta-label">الرقم التسلسلي</span>
                                <span class="meta-serial"><?= e($currentUser['passport_serial']) ?></span>
                            </div>
                        </div>
                        <div class="holder-row-bottom">
                            <span>الجنسية: <strong><?= e($currentUser['nationality']) ?></strong></span>
                            <span>الأختام: <strong style="color: #E6C988;"><?= $stampsCount ?> / 3 للمكافأة</strong></span>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill" style="width: <?= $progressPercent ?>%;"></div>
                        </div>
                    </div>
                </article>

                <section class="cover-summary-panel">
                    <h2 class="summary-title">مرحباً بك يا <?= e($firstName) ?> في رحلتك الثقافية</h2>
                    <p class="summary-text">جوازك الرقمي جاهز للاستخدام في جميع المواقع التاريخية والمتاحف والأسواق التراثية بالمدينة المنورة. زر 3 معالم على الأقل لفتح مكافأتك التذكارية.</p>

                    <div class="stats-grid">
                        <div class="stat-tile">
                            <span class="stat-num"><?= $stampsCount ?></span>
                            <span class="stat-lbl">أختام مجموعة</span>
                        </div>
                        <div class="stat-tile">
                            <span class="stat-num"><?= $totalLandmarks ?></span>
                            <span class="stat-lbl">معالم متاحة</span>
                        </div>
                        <div class="stat-tile">
                            <span class="stat-num"><?= $remainingForReward ?></span>
                            <span class="stat-lbl">أختام للمكافأة</span>
                        </div>
                    </div>

                    <div class="cta-group">
                        <a href="map.php" class="btn btn-primary">
                            <span>استكشاف المعالم على الخريطة</span>
                        </a>
                        <a href="passport.php" class="btn btn-outline">
                            <span>تصفح صفحات الأختام</span>
                        </a>
                    </div>
                </section>
            </div>
        </main>

        <?php include 'includes/footer.php'; ?>
    </div>
</body>
</html>