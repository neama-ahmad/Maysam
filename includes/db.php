<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'maysam_passport';

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if (!$conn) {
    die('<div style="font-family:Cairo,sans-serif;direction:rtl;padding:2rem;background:#F0E7C2;color:#3B0014;border:2px solid #7D3425;border-radius:16px;max-width:600px;margin:3rem auto;">
        <h2>تعذر الاتصال بقاعدة البيانات</h2>
        <p>يرجى استيراد ملف <strong>database.sql</strong> في phpMyAdmin والتأكد من إعدادات الاتصال في <code>includes/db.php</code>.</p>
    </div>');
}

mysqli_set_charset($conn, 'utf8mb4');

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function getCurrentUser($conn) {
    if (empty($_SESSION['user_id'])) return null;
    $uid = (int)$_SESSION['user_id'];
    $res = mysqli_query($conn, "SELECT * FROM users WHERE id = $uid LIMIT 1");
    if ($res && mysqli_num_rows($res) > 0) return mysqli_fetch_assoc($res);
    unset($_SESSION['user_id']);
    return null;
}

function requireLogin($conn) {
    $user = getCurrentUser($conn);
    if (!$user) {
        header('Location: index.php');
        exit;
    }
    return $user;
}

function getUserStampsCount($conn, $userId) {
    $uid = (int)$userId;
    $res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM user_stamps WHERE user_id = $uid");
    return $res ? (int)mysqli_fetch_assoc($res)['cnt'] : 0;
}

function calculateDistanceMeters($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);
    return $earthRadius * (2 * atan2(sqrt($a), sqrt(1 - $a)));
}