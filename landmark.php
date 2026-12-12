<?php
require_once 'includes/db.php';
$currentUser = requireLogin($conn);
$activePage = 'map';

$uid = (int)$currentUser['id'];
$lmId = isset($_GET['id']) ? (int)$_GET['id'] : 1;

$res = mysqli_query($conn, "SELECT * FROM landmarks WHERE id = $lmId LIMIT 1");
if (!$res || mysqli_num_rows($res) === 0) {
    header('Location: map.php');
    exit;
}
$landmark = mysqli_fetch_assoc($res);
$isDemo = (int)$landmark['is_demo'] === 1;

$flashMsg = '';
$flashType = '';

// معالجة الطلبات (إصدار الختم / إضافة للخطة / إضافة مراجعة)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';

    if ($postAction === 'checkin') {
        $alreadyRes = mysqli_query($conn, "SELECT id FROM user_stamps WHERE user_id = $uid AND landmark_id = $lmId LIMIT 1");
        if ($alreadyRes && mysqli_num_rows($alreadyRes) > 0) {
            $flashType = 'success';
            $flashMsg = 'تم توثيق زيارتك لهذا المعلم مسبقاً في جوازك.';
        } elseif ($isDemo) {
            // المعالم التجريبية الثلاثة غير مرتبطة بالموقع الجغرافي لتجربة الأختام مباشرة
            mysqli_query($conn, "INSERT INTO user_stamps (user_id, landmark_id, verification_type, stamped_at) VALUES ($uid, $lmId, 'demo', NOW())");
            header('Location: passport.php?stamped=1');
            exit;
        } else {
            // التحقق الجغرافي الحقيقي للمعالم الفعلية
            $userLat = isset($_POST['user_lat']) && $_POST['user_lat'] !== '' ? (float)$_POST['user_lat'] : null;
            $userLng = isset($_POST['user_lng']) && $_POST['user_lng'] !== '' ? (float)$_POST['user_lng'] : null;

            if ($userLat === null || $userLng === null) {
                $flashType = 'error';
                $flashMsg = 'تعذر الحصول على إحداثيات موقعك الجغرافي. يرجى السماح للمتصفح بالوصول إلى الموقع (GPS) للتحقق من تواجدك في المعلم.';
            } else {
                $distance = calculateDistanceMeters($userLat, $userLng, (float)$landmark['latitude'], (float)$landmark['longitude']);
                $allowedRadius = (int)$landmark['radius_meters'];
                if ($distance <= $allowedRadius) {
                    mysqli_query($conn, "INSERT INTO user_stamps (user_id, landmark_id, verified_lat, verified_lng, verification_type, stamped_at)
                                         VALUES ($uid, $lmId, $userLat, $userLng, 'gps', NOW())");
                    header('Location: passport.php?stamped=1');
                    exit;
                } else {
                    $distFormatted = $distance >= 1000 ? round($distance / 1000, 2) . ' كم' : round($distance) . ' متر';
                    $flashType = 'error';
                    $flashMsg = "عذراً، أنت خارج النطاق الجغرافي المعتمد للمعلم (المسافة الحالية: $distFormatted، والنطاق المسموح: {$allowedRadius} متر). يمكنك تجربة الأختام فوراً عبر أحد المعالم التجريبية الثلاثة في صفحة الخريطة.";
                }
            }
        }
    } elseif ($postAction === 'plan') {
        mysqli_query($conn, "INSERT IGNORE INTO user_planned (user_id, landmark_id) VALUES ($uid, $lmId)");
        $flashType = 'success';
        $flashMsg = 'تمت إضافة المعلم إلى قائمة خطتك للزيارة بنجاح.';
    } elseif ($postAction === 'review') {
        $comment = trim($_POST['comment'] ?? '');
        if ($comment !== '') {
            $revName = mysqli_real_escape_string($conn, $currentUser['full_name']);
            $commentEsc = mysqli_real_escape_string($conn, $comment);
            mysqli_query($conn, "INSERT INTO landmark_reviews (landmark_id, user_id, reviewer_name, rating, comment)
                                 VALUES ($lmId, $uid, '$revName', 5, '$commentEsc')");
            $flashType = 'success';
            $flashMsg = 'شكراً لك! تم نشر تجربتك للزوار القادمين.';
        }
    }
}

$isStampedRes = mysqli_query($conn, "SELECT * FROM user_stamps WHERE user_id = $uid AND landmark_id = $lmId LIMIT 1");
$userStamp = ($isStampedRes && mysqli_num_rows($isStampedRes) > 0) ? mysqli_fetch_assoc($isStampedRes) : null;

$isPlannedRes = mysqli_query($conn, "SELECT id FROM user_planned WHERE user_id = $uid AND landmark_id = $lmId LIMIT 1");
$isPlanned = ($isPlannedRes && mysqli_num_rows($isPlannedRes) > 0);

// جلب صور المعلم
$photos = [];
$photosRes = mysqli_query($conn, "SELECT * FROM landmark_photos WHERE landmark_id = $lmId ORDER BY id ASC");
while ($p = mysqli_fetch_assoc($photosRes)) {
    $photos[] = $p;
}

// جلب المراجعات
$reviews = [];
$revRes = mysqli_query($conn, "SELECT * FROM landmark_reviews WHERE landmark_id = $lmId ORDER BY id DESC");
while ($r = mysqli_fetch_assoc($revRes)) {
    $reviews[] = $r;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>جواز المدينة | <?= e($landmark['name']) ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="passport-watermark">
    <div class="app-shell">
        <?php include 'includes/header.php'; ?>

        <main class="page-container">
            <section class="landmark-hero">
                <a href="map.php" class="back-link">→ العودة إلى الخريطة</a>
                <div class="hero-flex">
                    <div>
                        <span class="category-badge"><?= e($landmark['category']) ?></span>
                        <h1 class="landmark-title"><?= e($landmark['name']) ?></h1>
                        <p class="landmark-distance"><?= e($landmark['walk_drive_note']) ?></p>
                    </div>
                    <div class="stamp-preview-card" title="معاينة الختم">
                        <svg viewBox="0 0 100 100" width="80" height="80">
                            <polygon points="35,6 65,6 94,35 94,65 65,94 35,94 6,65 6,35" fill="none" stroke="#0D4A3A" stroke-width="3.5" stroke-dasharray="4 1.5"/>
                            <text x="50" y="28" text-anchor="middle" font-size="7" font-weight="800" fill="#0D4A3A" font-family="Cairo">جواز المدينة</text>
                            <path d="M34,54 L34,46 Q50,32 66,46 L66,54 Z M28,54 L72,54" fill="none" stroke="#0D4A3A" stroke-width="2.2"/>
                            <text x="50" y="68" text-anchor="middle" font-size="7.5" font-weight="800" fill="#0D4A3A" font-family="Cairo"><?= e(mb_substr($landmark['name'], 0, 14)) ?></text>
                            <text x="50" y="79" text-anchor="middle" font-size="6.5" font-weight="700" fill="#0D4A3A" font-family="Cairo"><?= e($landmark['stamp_hijri_date']) ?></text>
                        </svg>
                    </div>
                </div>
            </section>

            <?php if ($flashMsg !== ''): ?>
                <div class="alert-box <?= $flashType === 'error' ? 'alert-error' : 'alert-success' ?>">
                    <?= e($flashMsg) ?>
                </div>
            <?php endif; ?>

            <div class="detail-grid">
                <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                    <!-- صور المعلم -->
                    <?php if (!empty($photos)): ?>
                    <section class="content-card">
                        <h2 class="section-heading">صور المعلم</h2>
                        <div class="landmark-gallery">
                            <?php foreach ($photos as $photo): ?>
                                <div class="landmark-photo-card" onclick="openPhotoModal('<?= e($photo['photo_url']) ?>', '<?= e($photo['caption']) ?>')">
                                    <img src="<?= e($photo['photo_url']) ?>" alt="<?= e($photo['caption']) ?>" loading="lazy">
                                    <div class="landmark-photo-caption"><?= e($photo['caption']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                    <?php endif; ?>

                    <article class="content-card">
                        <h2 class="section-heading">نبذة تاريخية وثقافية</h2>
                        <p class="story-paragraph"><?= e($landmark['description']) ?></p>
                    </article>

                    <div class="landmark-actions">
  <button type="button" id="hakawatiBtn" class="btn btn-hakawati">
    <i class="fa-solid fa-microphone-lines"></i>
    <span>حكواتي</span>
  </button>
  <button type="button" id="hakawatiStopBtn" class="btn btn-outline" hidden>
    <i class="fa-solid fa-stop"></i>
    <span>إيقاف السرد</span>
  </button>
</div>

<div id="hakawatiPanel" class="hakawati-box" hidden>
  <div class="hakawati-head">
    <span class="hakawati-badge">
      <i class="fa-solid fa-book-open-reader"></i>
      حكواتي طيبة — صوت راوٍ حجازي
    </span>
    <span id="hakawatiStatus" class="hakawati-status">جاهز للحكاية</span>
  </div>
  <p id="hakawatiScript" class="hakawati-script"></p>
</div>

                    <section class="content-card">
                        <h2 class="section-heading">تجارب الزوار السابقين</h2>
                        <div class="reviews-stack">
                            <?php foreach ($reviews as $rev): ?>
                                <div class="review-item">
                                    <div class="review-header">
                                        <span class="reviewer-name"><?= e($rev['reviewer_name']) ?></span>
                                        <span class="review-stars"><?= str_repeat('★', (int)$rev['rating']) ?></span>
                                    </div>
                                    <p class="review-body"><?= e($rev['comment']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <form method="post" action="landmark.php?id=<?= $lmId ?>" class="add-review-box">
                            <input type="hidden" name="action" value="review">
                            <label class="form-label" for="visitor-note" style="font-size: 0.82rem; font-weight: 700; color: var(--emerald-deep);">شارك تجربتك أو ملاحظتك للزوار القادمين:</label>
                            <div class="review-form-row">
                                <input class="review-input" type="text" id="visitor-note" name="comment" placeholder="اكتب انطباعك عن المعلم..." required>
                                <button type="submit" class="btn btn-primary" style="padding: 0.6rem 1.1rem;">نشر</button>
                            </div>
                        </form>
                    </section>
                </div>

                <!-- صندوق التحقق الجغرافي وإصدار الختم -->
                <aside class="content-card checkin-box">
                    <h2 class="section-heading" style="margin-bottom: 0;">توثيق الزيارة والختم</h2>

                    <?php if ($userStamp): ?>
                        <div class="alert-box alert-success" style="margin-bottom:0;">
                            ✓ تم ختم هذا المعلم في جوازك بتاريخ <?= e(date('Y/m/d H:i', strtotime($userStamp['stamped_at']))) ?>
                        </div>
                        <a href="passport.php" class="btn btn-terracotta" style="width: 100%;">عرض الختم في جوازي</a>
                    <?php else: ?>
                        <?php if ($isDemo): ?>
                            <p class="checkin-hint">هذا معلم تجريبي غير مرتبط بالموقع الجغرافي، يمكنك إصدار الختم فوراً لتجربة النظام.</p>
                            <form method="post" action="landmark.php?id=<?= $lmId ?>">
                                <input type="hidden" name="action" value="checkin">
                                <button type="submit" class="btn btn-primary" style="width: 100%;">
                                    <span>إصدار الختم التجريبي الآن</span>
                                </button>
                            </form>
                        <?php else: ?>
                            <p class="checkin-hint">عند وصولك إلى نطاق المعلم (ضمن <?= (int)$landmark['radius_meters'] ?> متر)، اضغط أدناه للتحقق من موقعك الجغرافي وإضافة الختم الرسمي.</p>
                            <div class="geo-status-pill" id="live-geo-check">جاري التحقق من إحداثيات موقعك...</div>
                            <form method="post" action="landmark.php?id=<?= $lmId ?>" id="checkin-form">
                                <input type="hidden" name="action" value="checkin">
                                <input type="hidden" name="user_lat" id="user_lat">
                                <input type="hidden" name="user_lng" id="user_lng">
                                <button type="submit" class="btn btn-primary" id="checkin-btn" style="width: 100%;">
                                    <span>أنا في الموقع الآن — احصل على الختم</span>
                                </button>
                            </form>
                        <?php endif; ?>

                        <form method="post" action="landmark.php?id=<?= $lmId ?>">
                            <input type="hidden" name="action" value="plan">
                            <button type="submit" class="btn btn-outline" style="width: 100%;" <?= $isPlanned ? 'disabled' : '' ?>>
                                <span><?= $isPlanned ? '✓ مضاف إلى خطتك للزيارة' : '+ سجل للذهاب (أخطط للزيارة)' ?></span>
                            </button>
                        </form>
                    <?php endif; ?>
                </aside>
            </div>
        </main>

        <!-- نافذة تكبير صور المعلم -->
        <div class="photo-modal" id="photoModal" onclick="closePhotoModal()">
            <div class="photo-modal-inner" onclick="event.stopPropagation()">
                <button type="button" class="photo-modal-close" onclick="closePhotoModal()">✕</button>
                <img id="modalImg" src="" alt="">
                <p id="modalCaption" style="text-align:center;font-weight:700;margin-top:0.5rem;color:#3B0014;"></p>
            </div>
        </div>

        <?php include 'includes/footer.php'; ?>
    </div>

    <script src="js/landmark-hakawati.js"></script>
    <script>
        function openPhotoModal(src, caption) {
            document.getElementById('modalImg').src = src;
            document.getElementById('modalCaption').textContent = caption;
            document.getElementById('photoModal').classList.add('open');
        }
        function closePhotoModal() {
            document.getElementById('photoModal').classList.remove('open');
        }

        <?php if (!$isDemo && !$userStamp): ?>
        (function() {
            const targetLat = <?= (float)$landmark['latitude'] ?>;
            const targetLng = <?= (float)$landmark['longitude'] ?>;
            const radiusM = <?= (int)$landmark['radius_meters'] ?>;
            const statusEl = document.getElementById('live-geo-check');

            function distMeters(lat1, lon1, lat2, lon2) {
                const R = 6371000;
                const dLat = (lat2 - lat1) * Math.PI / 180;
                const dLon = (lon2 - lon1) * Math.PI / 180;
                const a = Math.sin(dLat/2)**2 + Math.cos(lat1*Math.PI/180)*Math.cos(lat2*Math.PI/180)*Math.sin(dLon/2)**2;
                return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            }

            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        const lat = pos.coords.latitude;
                        const lng = pos.coords.longitude;
                        document.getElementById('user_lat').value = lat;
                        document.getElementById('user_lng').value = lng;
                        const d = Math.round(distMeters(lat, lng, targetLat, targetLng));
                        if (d <= radiusM) {
                            statusEl.textContent = `✓ أنت داخل نطاق المعلم (${d} متر) — جاهز لإصدار الختم`;
                        } else {
                            const txt = d >= 1000 ? (d / 1000).toFixed(2) + ' كم' : d + ' متر';
                            statusEl.textContent = `المسافة الحالية عن المعلم: ${txt} (المطلوب ≤ ${radiusM} م)`;
                        }
                    },
                    () => {
                        statusEl.textContent = 'يرجى تفعيل صلاحية الموقع (GPS) في المتصفح للتحقق قبل إصدار الختم.';
                    },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            }
        })();
        <?php endif; ?>
    </script> 
</body>
</html>