<?php
require_once 'includes/db.php';
$currentUser = requireLogin($conn);
$activePage = 'map';

$uid = (int)$currentUser['id'];
$stampsCount = getUserStampsCount($conn, $uid);

$landmarks = [];
$sql = "SELECT l.*,
        (SELECT COUNT(*) FROM user_stamps us WHERE us.user_id = $uid AND us.landmark_id = l.id) AS is_stamped,
        (SELECT COUNT(*) FROM user_planned up WHERE up.user_id = $uid AND up.landmark_id = l.id) AS is_planned
        FROM landmarks l ORDER BY l.id ASC";
$res = mysqli_query($conn, $sql);
while ($row = mysqli_fetch_assoc($res)) {
    $landmarks[] = $row;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>جواز المدينة | الخريطة والمعالم القريبة</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
</head>
<body class="passport-watermark">
    <div class="app-shell">
        <?php include 'includes/header.php'; ?>

        <main class="page-container">
            <div class="map-header-bar">
                <div>
                    <h1 class="page-heading">استكشف معالم المدينة</h1>
                    <p class="location-status" id="geo-status-bar">
                        <span class="status-dot"></span>
                        <span id="geo-status-text">جاري تحديد موقعك الجغرافي الفعلي...</span>
                    </p>
                </div>
                <a href="passport.php" class="btn btn-terracotta">
                    <span>سجل أختامي</span>
                    <span class="badge-pill"><?= $stampsCount ?> / 3</span>
                </a>
            </div>

            <div class="map-grid-layout">
                <section class="map-canvas-card">
                    <div class="map-legend">خريطة المدينة التفاعلية</div>
                    <div id="real-map"></div>
                </section>

                <section class="landmarks-list">
                    <?php foreach ($landmarks as $index => $lm): ?>
                        <?php
                            $isStamped = (int)$lm['is_stamped'] > 0;
                            $isPlanned = (int)$lm['is_planned'] > 0;
                            $isDemo = (int)$lm['is_demo'] === 1;
                        ?>
                        <a href="landmark.php?id=<?= (int)$lm['id'] ?>" class="landmark-card <?= $isStamped ? 'is-stamped' : '' ?>" data-lm-id="<?= (int)$lm['id'] ?>" data-lat="<?= e($lm['latitude']) ?>" data-lng="<?= e($lm['longitude']) ?>" data-demo="<?= $isDemo ? '1' : '0' ?>">
                            <div class="lm-left">
                                <div class="lm-dist-box lm-dist-val"><?= $isStamped ? '✓' : e($lm['distance_label']) ?></div>
                                <div>
                                    <div class="lm-title-row">
                                        <h2 class="lm-name"><?= e($lm['name']) ?></h2>
                                        <?php if ($isStamped): ?>
                                            <span class="status-chip chip-stamped">مختوم</span>
                                        <?php elseif ($isPlanned): ?>
                                            <span class="status-chip chip-planned">في خطتك</span>
                                        <?php endif; ?>
                                        <?php if ($isDemo): ?>
                                            <span class="demo-badge">معلم تجريبي</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="lm-meta"><?= e($lm['short_meta']) ?></p>
                                </div>
                            </div>
                            <div class="lm-arrow">←</div>
                        </a>
                    <?php endforeach; ?>
                </section>
            </div>
        </main>

        <?php include 'includes/footer.php'; ?>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        const landmarksData = <?= json_encode(array_map(function($lm) {
            return [
                'id' => (int)$lm['id'],
                'name' => $lm['name'],
                'category' => $lm['category'],
                'lat' => (float)$lm['latitude'],
                'lng' => (float)$lm['longitude'],
                'is_stamped' => (int)$lm['is_stamped'] > 0,
                'is_demo' => (int)$lm['is_demo'] === 1
            ];
        }, $landmarks), JSON_UNESCAPED_UNICODE) ?>;

        // تهيئة الخريطة الحقيقية متمركزة على المدينة المنورة
        const map = L.map('real-map').setView([24.4672, 39.6111], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        landmarksData.forEach((lm, idx) => {
            const markerHtml = `
                <div style="display:flex;flex-direction:column;align-items:center;transform:translate(-50%,-50%);">
                    <span style="background:${lm.is_stamped ? '#7D3425' : '#F7F1D8'};color:${lm.is_stamped ? '#F0E7C2' : '#3B0014'};border:1.5px solid #3B0014;padding:2px 8px;border-radius:999px;font-family:Cairo,sans-serif;font-size:11px;font-weight:800;white-space:nowrap;margin-bottom:3px;box-shadow:0 2px 6px rgba(0,0,0,0.2);">
                        ${lm.name} ${lm.is_stamped ? '✓' : ''}
                    </span>
                    <span style="width:28px;height:28px;border-radius:50%;background:${lm.is_stamped ? '#7D3425' : '#687451'};color:#fff;border:2px solid #fff;display:flex;align-items:center;justify-content:center;font-family:Cairo,sans-serif;font-size:12px;font-weight:800;box-shadow:0 3px 8px rgba(0,0,0,0.3);">
                        ${idx + 1}
                    </span>
                </div>`;
            const icon = L.divIcon({
                html: markerHtml,
                className: '',
                iconSize: [0, 0]
            });
            L.marker([lm.lat, lm.lng], { icon })
                .addTo(map)
                .bindPopup(`<div style="font-family:Cairo,sans-serif;text-align:right;direction:rtl;">
                    <strong>${lm.name}</strong><br>
                    <small>${lm.category}</small><br>
                    <a href="landmark.php?id=${lm.id}" style="display:inline-block;margin-top:6px;color:#7D3425;font-weight:700;">عرض التفاصيل والختم ←</a>
                </div>`);
        });

        // تحديد الموقع الفعلي للمستخدم وتحديث المسافات
        function haversineKm(lat1, lon1, lat2, lon2) {
            const R = 6371;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat/2)**2 + Math.cos(lat1*Math.PI/180)*Math.cos(lat2*Math.PI/180)*Math.sin(dLon/2)**2;
            return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const uLat = pos.coords.latitude;
                    const uLng = pos.coords.longitude;
                    document.getElementById('geo-status-text').textContent =
                        `تم تحديد موقعك الفعلي (${uLat.toFixed(4)}, ${uLng.toFixed(4)})`;

                    const userIcon = L.divIcon({
                        html: `<div style="display:flex;flex-direction:column;align-items:center;transform:translate(-50%,-50%);">
                                <span style="width:16px;height:16px;border-radius:50%;background:#3B0014;border:3px solid #fff;box-shadow:0 0 0 6px rgba(59,0,20,0.25);"></span>
                                <span style="margin-top:4px;background:#3B0014;color:#F0E7C2;font-family:Cairo,sans-serif;font-size:10px;font-weight:700;padding:1px 6px;border-radius:6px;white-space:nowrap;">أنت هنا</span>
                               </div>`,
                        className: '',
                        iconSize: [0, 0]
                    });
                    L.marker([uLat, uLng], { icon: userIcon }).addTo(map);

                    document.querySelectorAll('.landmark-card').forEach(card => {
                        if (card.dataset.demo === '1' || card.classList.contains('is-stamped')) return;
                        const dist = haversineKm(uLat, uLng, parseFloat(card.dataset.lat), parseFloat(card.dataset.lng));
                        const box = card.querySelector('.lm-dist-val');
                        if (box) box.textContent = dist < 1 ? `${Math.round(dist*1000)} م` : `${dist.toFixed(1)} كم`;
                    });
                },
                () => {
                    document.getElementById('geo-status-text').textContent = 'موقعك الحالي: المنطقة المركزية (يرجى تفعيل GPS للتحقق الجغرافي الدقيق)';
                },
                { enableHighAccuracy: true, timeout: 8000 }
            );
        }
    </script>
</body>
</html>