<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
$currentUser = currentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?><?= APP_NAME ?></title>
    <meta name="description" content="QR kod tabanlı öğrenci yoklama takip sistemi">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    <link rel="stylesheet" href="/site/assets/css/style.css">
</head>
<body>
    <div class="app-layout">
        <?php include __DIR__ . '/sidebar.php'; ?>
        <main class="main-content">
            <header class="top-bar">
                <button class="menu-toggle" id="menuToggle" aria-label="Menü">
                    <span class="material-icons-round">menu</span>
                </button>
                <h1 class="page-title"><?= isset($pageTitle) ? e($pageTitle) : APP_NAME ?></h1>
                <div class="top-bar-right">
                    <div class="user-info">
                        <span class="material-icons-round">person</span>
                        <span class="user-name"><?= e($currentUser['fullname']) ?></span>
                        <span class="user-role-badge"><?= getRoleName($currentUser['role']) ?></span>
                    </div>
                    <a href="/site/auth/logout.php" class="logout-btn" title="Çıkış">
                        <span class="material-icons-round">logout</span>
                    </a>
                </div>
            </header>
            <div class="content-area">
                <?php 
                $flash = getFlash();
                if ($flash): 
                ?>
                <div class="alert alert-<?= e($flash['type']) ?>" id="flashAlert">
                    <span class="material-icons-round"><?= $flash['type'] === 'success' ? 'check_circle' : ($flash['type'] === 'error' ? 'error' : 'info') ?></span>
                    <span><?= e($flash['message']) ?></span>
                    <button class="alert-close" onclick="this.parentElement.remove()">×</button>
                </div>
                <?php endif; ?>
