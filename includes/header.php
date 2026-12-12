<?php
$activePage = $activePage ?? '';
$avatarSrc = !empty($currentUser['avatar_path']) && file_exists($currentUser['avatar_path'])
    ? $currentUser['avatar_path']
    : 'images/user.jpg';
?>
<header class="main-header">
    <div class="header-inner">
        <a href="cover.php" class="brand-box">
            <div class="brand-logo-wrap">
                <img src="images/logo.png" alt="شعار ميسَم - جواز المدينة" class="brand-logo-img">
            </div>
            <div>
                <span class="brand-title">ميسم</span>
            </div>
        </a>

        <nav class="desktop-nav">
            <a href="cover.php" class="<?= $activePage === 'cover' ? 'active' : '' ?>">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                <span>جوازي</span>
            </a>
            <a href="map.php" class="<?= $activePage === 'map' ? 'active' : '' ?>">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span>استكشف</span>
            </a>
            <a href="rewards.php" id="myRewardsBtn" class=" btn-reward <?= $activePage === 'rewards' ? 'active' : '' ?>">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/></svg>
                <span>مكافأتي</span>
             </a>
        </nav>

        <div class="user-menu-wrapper" id="userMenuWrapper">
            <button type="button" class="user-menu-trigger" id="userMenuTrigger" aria-expanded="false">
                <img src="<?= e($avatarSrc) ?>" alt="صورة المستخدم" class="user-avatar-img">
                <div class="user-greeting-text">
                    <span class="user-welcome-line">مرحبا بزائر طيبة الطيبة</span>
                    <span class="user-name-line"><?= e($currentUser['full_name']) ?> ▾</span>
                </div>
            </button>
            <div class="user-dropdown-menu" id="userDropdownMenu">
                <a href="profile.php"><span>بياناتي</span></a>
                <a href="logout.php" class="logout-link"><span>تسجيل الخروج</span></a>
            </div>
        </div>
    </div>
</header>