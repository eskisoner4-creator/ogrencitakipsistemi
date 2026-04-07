<?php
/**
 * Genel Uygulama Ayarları
 */

define('APP_NAME', 'Öğrenci Takip Sistemi');
define('APP_VERSION', '1.0.0');
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('APP_URL', 'http://' . $host . '/site');

// Varsayılan tolerans süresi (dakika)
define('DEFAULT_TOLERANCE_MINUTES', 5);

// Zaman dilimi
date_default_timezone_set('Europe/Istanbul');

// Session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hata raporlama (geliştirme modunda)
error_reporting(E_ALL);
ini_set('display_errors', 1);
