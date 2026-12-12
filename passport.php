<?php
require_once 'includes/db.php';
$currentUser = requireLogin($conn);
$activePage = 'cover';

$uid = (int)$currentUser['id'];
$stamps = [];
$res = mysqli_query($conn, "SELECT us.*, l.name AS landmark_name, l.stamp_hijri_date, l.id AS landmark_id
                            FROM user_stamps us
                            JOIN landmarks l ON l.id = us.landmark_id
                            WHERE us.user_id = $uid
                            ORDER BY us.stamped_at ASC");
while ($row = mysqli_fetch_assoc($res)) {
    $stamps[] = $row;
}

$stampsCount = count($stamps);
$totalSlots = max(6, $stampsCount);
$remaining = max(0, 3 - $stampsCount);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>جواز المدينة | صفحات الأختام والتأشيرات</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="passport-watermark">
    <div class="app-shell">
        <?php include 'includes/header.php'; ?>

        <main class="page-container">
            <?php if (isset($_GET['stamped'])): ?>
                <div class="alert-box alert-success">مبارك! تم توثيق زيارتك وإضافة الختم الرسمي إلى جوازك بنجاح.</div>
            <?php endif; ?>

            <div class="passport-page-header">
                <div>
                    <span class="visa-subtitle">صفحة التأشيرات والأختام الرسمية</span>
                    <h1 class="visa-title">سجل زيارات <?= e($currentUser['full_name']) ?></h1>
                </div>
                <div class="passport-serial-badge">
                    <span class="serial-code"><?= e($currentUser['passport_serial']) ?></span>
                    <span class="stamps-count-text"><?= $stampsCount ?> ختم موثق من أصل <?= $totalSlots ?></span>
                </div>
            </div>

            <div class="reward-alert-banner">
                <div>
                    <?php if ($remaining > 0): ?>
                        <span class="banner-highlight">اجمع <?= $remaining ?> أختام إضافية لفتح مكافأتك التذكارية</span>
                    <?php else: ?>
                        <span class="banner-highlight">مبارك! أكملت الأختام المطلوبة وفتحت مكافآتك التذكارية</span>
                    <?php endif; ?>
                    <span class="banner-sub">هدية تمر عجوة المدينة الفاخرة أو خصم 25% من منتجات الأسر المنتجة</span>
                </div>
                <a href="rewards.php" class="btn btn-gold" style="padding: 0.55rem 1.15rem; font-size: 0.85rem;">عرض المكافآت</a>
            </div>

            <section class="stamps-grid">
                <?php foreach ($stamps as $st): ?>
                    <a href="landmark.php?id=<?= (int)$st['landmark_id'] ?>" class="stamp-slot">
                        <div class="stamp-graphic">
                            <svg viewBox="0 0 100 100" width="115" height="115">
                                <polygon points="35,6 65,6 94,35 94,65 65,94 35,94 6,65 6,35" fill="none" stroke="#0D4A3A" stroke-width="3.5" stroke-dasharray="4 1.5"/>
                                <polygon points="37,11 63,11 89,37 89,63 63,89 37,89 11,63 11,37" fill="none" stroke="#0D4A3A" stroke-width="1.2"/>
                                <text x="50" y="27" text-anchor="middle" font-size="6.8" font-weight="800" fill="#0D4A3A" font-family="Cairo">جواز المدينة • معتمد</text>
                                <path d="M34,54 L34,46 Q50,32 66,46 L66,54 Z M28,54 L72,54 M31,38 L31,54 M69,38 L69,54" fill="none" stroke="#0D4A3A" stroke-width="2" stroke-linecap="round"/>
                                <text x="50" y="67" text-anchor="middle" font-size="7.4" font-weight="800" fill="#0D4A3A" font-family="Cairo"><?= e(mb_substr($st['landmark_name'], 0, 15)) ?></text>
                                <text x="50" y="78" text-anchor="middle" font-size="6.2" font-weight="700" fill="#0D4A3A" font-family="Cairo"><?= e($st['stamp_hijri_date']) ?></text>
                            </svg>
                        </div>
                        <span class="stamp-place-name"><?= e($st['landmark_name']) ?></span>
                        <span class="stamp-timestamp"><?= e(date('H:i', strtotime($st['stamped_at']))) ?> • <?= $st['verification_type'] === 'demo' ? 'ختم تجريبي' : 'موثق جغرافياً' ?></span>
                    </a>
                <?php endforeach; ?>

                <?php for ($i = $stampsCount + 1; $i <= $totalSlots; $i++): ?>
                    <a href="map.php" class="stamp-slot empty">
                        <div class="empty-plus">+</div>
                        <span class="empty-label">تأشيرة زيارة #<?= $i ?></span>
                        <span class="empty-hint">زر معلماً لختم الصفحة</span>
                    </a>
                <?php endfor; ?>
            </section>
        </main>

        <?php include 'includes/footer.php'; ?>
    </div>
</body>
</html>