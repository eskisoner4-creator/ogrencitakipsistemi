<?php
/**
 * E-posta Ayarları (Demo Mod)
 * 
 * Demo modda e-postalar gönderilmez, sadece veritabanına loglanır.
 * Gerçek gönderim için MAIL_DEMO_MODE = false yapın ve Gmail SMTP ayarlarını girin.
 */

define('MAIL_DEMO_MODE', true);

// Gmail SMTP Ayarları (gerçek mod için)
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');
define('MAIL_FROM_NAME', 'Öğrenci Takip Sistemi');
define('MAIL_FROM_EMAIL', 'your-email@gmail.com');
