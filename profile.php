<?php
require_once 'includes/db.php';
$currentUser = requireLogin($conn);
$activePage = '';

$uid = (int)$currentUser['id'];
$msg = '';
$msgType = '';

$nationalities = [
    'المملكة العربية السعودية',
    'الإمارات العربية المتحدة',
    'دولة الكويت',
    'جمهورية مصر العربية',
    'المملكة الأردنية الهاشمية',
    'إندونيسيا',
    'ماليزيا'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $nationality = trim($_POST['nationality'] ?? $currentUser['nationality']);
    $newPassword = $_POST['new_password'] ?? '';

    if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msgType = 'error';
        $msg = 'يرجى إدخال الاسم الكامل وبريد إلكتروني صحيح.';
    } else {
        $emailEsc = mysqli_real_escape_string($conn, $email);
        $dupCheck = mysqli_query($conn, "SELECT id FROM users WHERE email = '$emailEsc' AND id != $uid LIMIT 1");
        if ($dupCheck && mysqli_num_rows($dupCheck) > 0) {
            $msgType = 'error';
            $msg = 'البريد الإلكتروني مستخدم في حساب آخر.';
        } else {
            $avatarPath = $currentUser['avatar_path'];

            // معالجة رفع صورة العرض الجديدة
            if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, $allowedExts, true) && $_FILES['avatar']['size'] <= 3 * 1024 * 1024) {
                    if (!is_dir('uploads/avatars')) {
                        mkdir('uploads/avatars', 0755, true);
                    }
                    $newFileName = 'uploads/avatars/user_' . $uid . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $newFileName)) {
                        $avatarPath = $newFileName;
                    }
                } else {
                    $msgType = 'error';
                    $msg = 'صيغة الصورة غير مدعومة أو حجمها يتجاوز 3 ميجابايت.';
                }
            }

            if ($msgType !== 'error') {
                $nameEsc = mysqli_real_escape_string($conn, $fullName);
                $natEsc = mysqli_real_escape_string($conn, $nationality);
                $avatarEsc = mysqli_real_escape_string($conn, $avatarPath);

                $passSql = '';
                if ($newPassword !== '') {
                    if (strlen($newPassword) < 6) {
                        $msgType = 'error';
                        $msg = 'كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل.';
                    } else {
                        $hash = mysqli_real_escape_string($conn, password_hash($newPassword, PASSWORD_DEFAULT));
                        $passSql = ", password_hash = '$hash'";
                    }
                }

                if ($msgType !== 'error') {
                    $updateSql = "UPDATE users SET full_name = '$nameEsc', email = '$emailEsc', nationality = '$natEsc', avatar_path = '$avatarEsc' $passSql WHERE id = $uid";
                    if (mysqli_query($conn, $updateSql)) {
                        $currentUser = getCurrentUser($conn);
                        $msgType = 'success';
                        $msg = 'تم تحديث بياناتك وصورة العرض بنجاح.';
                    }
                }
            }
        }
    }
}

$avatarPreview = !empty($currentUser['avatar_path']) && file_exists($currentUser['avatar_path'])
    ? $currentUser['avatar_path']
    : 'images/default-avatar.svg';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ميسم | بياناتي</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="passport-watermark">
    <div class="app-shell">
        <?php include 'includes/header.php'; ?>

        <main class="page-container">
            <div class="passport-page-header">
                <div>
                    <span class="visa-subtitle">الملف الشخصي لحامل الجواز</span>
                    <h1 class="visa-title">بياناتي</h1>
                </div>
                <div class="passport-serial-badge">
                    <span class="serial-code"><?= e($currentUser['passport_serial']) ?></span>
                    <span class="stamps-count-text">نقطة الإصدار: <?= e($currentUser['issuance_point']) ?></span>
                </div>
            </div>

            <?php if ($msg !== ''): ?>
                <div class="alert-box <?= $msgType === 'error' ? 'alert-error' : 'alert-success' ?>"><?= e($msg) ?></div>
            <?php endif; ?>

            <form method="post" action="profile.php" enctype="multipart/form-data" class="profile-grid">
                <section class="content-card" style="text-align: center;">
                    <img src="<?= e($avatarPreview) ?>" alt="صورة العرض" class="avatar-preview-lg" id="avatarPreview">
                    <h2 class="section-heading" style="margin-bottom: 0.25rem;"><?= e($currentUser['full_name']) ?></h2>
                    <p class="lm-meta" style="margin-bottom: 1rem;"><?= e($currentUser['email']) ?></p>

                    <label for="avatar-input" class="btn btn-outline" style="width: 100%; cursor: pointer;">
                        <span>تغيير صورة العرض</span>
                    </label>
                    <input type="file" id="avatar-input" name="avatar" accept="image/*" style="display: none;" onchange="previewAvatar(this)">
                    <p style="font-size: 0.75rem; color: var(--olive-sage); margin-top: 0.5rem;">JPG, PNG, WEBP (بحد أقصى 3 ميجابايت)</p>
                </section>

                <section class="content-card">
                    <h2 class="section-heading">تعديل البيانات الشخصية</h2>

                    <div class="form-group">
                        <label class="form-label" for="prof-name">اسم حامل الجواز</label>
                        <input class="form-control" type="text" id="prof-name" name="full_name" value="<?= e($currentUser['full_name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="prof-email">البريد الإلكتروني</label>
                        <input class="form-control" type="email" id="prof-email" name="email" value="<?= e($currentUser['email']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="prof-nat">البلد / الجنسية</label>
                        <select class="form-control" id="prof-nat" name="nationality">
                            <?php foreach ($nationalities as $nat): ?>
                                <option value="<?= e($nat) ?>" <?= $currentUser['nationality'] === $nat ? 'selected' : '' ?>><?= e($nat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="prof-pass">كلمة مرور جديدة (اتركها فارغة للإبقاء على الحالية)</label>
                        <input class="form-control" type="password" id="prof-pass" name="new_password" placeholder="••••••" minlength="6">
                    </div>

                    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; margin-top: 1.25rem;">
                        <button type="submit" class="btn btn-primary">حفظ التعديلات</button>
                        <a href="cover.php" class="btn btn-outline">العودة إلى جوازي</a>
                    </div>
                </section>
            </form>
        </main>

        <?php include 'includes/footer.php'; ?>
    </div>

    <script>
        function previewAvatar(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('avatarPreview').src = e.target.result;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>