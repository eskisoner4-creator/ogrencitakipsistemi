<?php
/**
 * Oturum ve yetki kontrolü (3 Rol: admin, teacher, student)
 */

require_once __DIR__ . '/../config/app.php';

function requireLogin() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
        header('Location: /site/auth/login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['user_role'] !== 'admin') {
        header('Location: /site/auth/login.php');
        exit;
    }
}

function requireTeacher() {
    requireLogin();
    if ($_SESSION['user_role'] !== 'teacher' && $_SESSION['user_role'] !== 'admin') {
        header('Location: /site/auth/login.php');
        exit;
    }
}

function requireStudent() {
    requireLogin();
    if ($_SESSION['user_role'] !== 'student' && $_SESSION['user_role'] !== 'admin') {
        header('Location: /site/auth/login.php');
        exit;
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

function currentUser() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'fullname' => $_SESSION['fullname'] ?? null,
        'role' => $_SESSION['user_role'] ?? null
    ];
}

function getRoleName($role) {
    $roles = ['admin' => 'Admin', 'teacher' => 'Öğretmen', 'student' => 'Öğrenci'];
    return $roles[$role] ?? $role;
}
