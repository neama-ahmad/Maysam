<?php
require_once 'includes/db.php';

if (getCurrentUser($conn)) {
    header('Location: cover.php');
    exit;
}

$error = '';
$activeTab = 'login';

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
    $action = $_POST['action'] ?? 'login';

    if ($action === 'register') {
        $activeTab = 'register';
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $nationality = trim($_POST['nationality'] ?? 'المملكة العربية السعودية');
        $issuancePoint = 'فندق دار الإيمان إنتركونتيننتال';

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            $error = 'يرجى إدخال الاسم الكامل وبريد إلكتروني صحيح وكلمة مرور لا تقل عن 6 أحرف.';
        } else {
            $emailEsc = mysqli_real_escape_string($conn, $email);
            $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$emailEsc' LIMIT 1");
            if ($check && mysqli_num_rows($check) > 0) {
                $error = 'هذا البريد الإلكتروني مسجل مسبقاً. اختر "لدي جواز" لتسجيل الدخول.';
            } else {
                $nameEsc = mysqli_real_escape_string($conn, $fullName);
                $natEsc = mysqli_real_escape_string($conn, $nationality);
                $pointEsc = mysqli_real_escape_string($conn, $issuancePoint);
                $passHash = mysqli_real_escape_string($conn, password_hash($password, PASSWORD_DEFAULT));
                $serial = 'MDN-' . date('Y') . '-' . random_int(1000, 9999);

                $sql = "INSERT INTO users (full_name, email, password_hash, nationality, issuance_point, passport_serial)
                        VALUES ('$nameEsc', '$emailEsc', '$passHash', '$natEsc', '$pointEsc', '$serial')";
                if (mysqli_query($conn, $sql)) {
                    $_SESSION['user_id'] = mysqli_insert_id($conn);
                    header('Location: cover.php');
                    exit;
                } else {
                    $error = 'حدث خطأ أثناء إصدار الجواز، يرجى المحاولة مرة أخرى.';
                }
            }
        }
    } elseif ($action === 'login') {
        $activeTab = 'login';
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'يرجى إدخال البريد الإلكتروني وكلمة المرور.';
        } else {
            $emailEsc = mysqli_real_escape_string($conn, $email);
            $res = mysqli_query($conn, "SELECT * FROM users WHERE email = '$emailEsc' LIMIT 1");
            if ($res && mysqli_num_rows($res) === 1) {
                $user = mysqli_fetch_assoc($res);
                if (password_verify($password, $user['password_hash'])) {
                    $_SESSION['user_id'] = (int)$user['id'];
                    header('Location: cover.php');
                    exit;
                }
            }
            $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>جواز المدينة | تسجيل الدخول وإصدار الجواز الرقمي</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="onboarding-body">
    <main class="onboarding-wrapper">
        <section class="qr-showcase">
            <div class="hotel-badge">
                <span class="pulse-dot"></span>
                <span>تم مسح رمز السكن: فندق دار الإيمان إنتركونتيننتال</span>
            </div>

            <div class="qr-scanner-box">
                <img src="images/logo.png" alt="شعار ميسَم - جواز المدينة" class="brand-logo-img">
            </div>

            <h1 class="hero-heading gold-foil-text">أهلاً بك في طيبة الطيبة</h1>
            <p class="hero-desc">أصدر جوازك الثقافي الرقمي الآن، واجمع أختام المعالم التاريخية والنبوية في المدينة المنورة لتحصل على هدايا تذكارية وقسائم من أهل المدينة.</p>
        </section>

        <section class="issuance-card">
            <div class="auth-tabs">
                <button type="button" class="auth-tab-btn <?= $activeTab === 'login' ? 'active' : '' ?>" onclick="switchAuthTab('login')">لدي جواز (تسجيل الدخول)</button>
                <button type="button" class="auth-tab-btn <?= $activeTab === 'register' ? 'active' : '' ?>" onclick="switchAuthTab('register')">إصدار جواز جديد</button>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert-box alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <!-- نموذج تسجيل الدخول: لدي جواز -->
            <div id="login-panel" style="display: <?= $activeTab === 'login' ? 'block' : 'none' ?>;">
                <h2 class="card-title">لدي جواز رقمي</h2>
                <p class="card-subtitle">سجّل الدخول ببريدك الإلكتروني وكلمة المرور للوصول إلى جوازك وأختامك</p>

                <form method="post" action="index.php">
                    <input type="hidden" name="action" value="login">
                    <div class="form-group">
                        <label class="form-label" for="login-email">البريد الإلكتروني</label>
                        <input class="form-control" type="email" id="login-email" name="email" placeholder="example@domain.com" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="login-password">كلمة المرور</label>
                        <input class="form-control" type="password" id="login-password" name="password" placeholder="••••••••" required>
                    </div>

                    <button type="submit" class="btn btn-gold submit-full">
                        <span>فتح جوازي الآن</span>
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" style="transform: rotate(180deg);">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </form>
            </div>

            <!-- نموذج إنشاء حساب: إصدار جواز -->
            <div id="register-panel" style="display: <?= $activeTab === 'register' ? 'block' : 'none' ?>;">
                <h2 class="card-title">بيانات إصدار الجواز</h2>
                <p class="card-subtitle">أدخل بياناتك لإصدار نسختك الرقمية برقم تسلسلي خاص</p>

                <form method="post" action="index.php">
                    <input type="hidden" name="action" value="register">
                    <div class="form-group">
                        <label class="form-label" for="visitor-name">اسم حامل الجواز</label>
                        <input class="form-control" type="text" id="visitor-name" name="full_name" placeholder="اكتب اسمك الكامل..." required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="visitor-email">البريد الإلكتروني</label>
                        <input class="form-control" type="email" id="visitor-email" name="email" placeholder="name@example.com" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="visitor-password">كلمة المرور</label>
                        <input class="form-control" type="password" id="visitor-password" name="password" placeholder="6 أحرف على الأقل" minlength="6" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="visitor-nat">البلد / الجنسية</label>
                        <select class="form-control" id="visitor-nat" name="nationality">
                            <?php foreach ($nationalities as $nat): ?>
                                <option value="<?= e($nat) ?>"><?= e($nat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="hotel-info-strip">
                        <span>نقطة الإصدار المعتمدة:</span>
                        <strong>فندق دار الإيمان إنتركونتيننتال</strong>
                    </div>

                    <button type="submit" class="btn btn-gold submit-full">
                        <span>إصدار جواز المدينة الآن</span>
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" style="transform: rotate(180deg);">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </form>
            </div>
        </section>
    </main>
    <script>
        function switchAuthTab(tab) {
            document.getElementById('login-panel').style.display = tab === 'login' ? 'block' : 'none';
            document.getElementById('register-panel').style.display = tab === 'register' ? 'block' : 'none';
            const btns = document.querySelectorAll('.auth-tab-btn');
            btns[0].classList.toggle('active', tab === 'login');
            btns[1].classList.toggle('active', tab === 'register');
        }
    </script>
</body>
</html>