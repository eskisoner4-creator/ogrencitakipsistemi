<?php
require_once __DIR__ . '/config/app.php';

if (isset($_SESSION['user_id'])) {
    $redirects = [
        'admin' => '/site/admin/dashboard.php',
        'teacher' => '/site/teacher/dashboard.php',
        'student' => '/site/student/dashboard.php'
    ];
    header('Location: ' . ($redirects[$_SESSION['user_role']] ?? '/site/auth/login.php'));
} else {
    header('Location: /site/auth/login.php');
}
exit;
