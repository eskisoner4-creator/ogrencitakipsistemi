<?php
/**
 * Yardımcı fonksiyonlar
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/mail.php';

/**
 * Benzersiz QR token oluştur
 */
function generateQRToken() {
    return bin2hex(random_bytes(16));
}

/**
 * QR kod görselini oluştur (Google Charts API kullanarak)
 */
function generateQRCodeUrl($data, $size = 300) {
    return "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&data=" . urlencode($data);
}

/**
 * Veliye e-posta gönder (demo modda logla)
 */
function sendParentEmail($studentId, $parentEmail, $subject, $message) {
    $db = getDB();
    
    if (MAIL_DEMO_MODE) {
        // Demo mod: sadece veritabanına logla
        $stmt = $db->prepare("INSERT INTO email_logs (student_id, parent_email, subject, message, status) VALUES (?, ?, ?, ?, 'demo')");
        $stmt->execute([$studentId, $parentEmail, $subject, $message]);
        return true;
    }
    
    // Gerçek e-posta gönderimi (PHPMailer ile)
    // TODO: PHPMailer entegrasyonu
    return false;
}

/**
 * Yoklama durumuna göre veliye bildirim gönder
 */
function notifyParent($studentId, $status) {
    $db = getDB();
    $stmt = $db->prepare("SELECT s.fullname as student_name, s.parent_email, s.parent_name, c.name as class_name 
                          FROM students s 
                          LEFT JOIN classes c ON s.class_id = c.id 
                          WHERE s.id = ?");
    $stmt->execute([$studentId]);
    $student = $stmt->fetch();
    
    if (!$student || empty($student['parent_email'])) {
        return false;
    }
    
    $date = date('d.m.Y');
    $time = date('H:i');
    
    if ($status === 'present') {
        $subject = "✅ {$student['student_name']} - Okula Geldi";
        $message = "Sayın {$student['parent_name']},\n\n"
                 . "Çocuğunuz {$student['student_name']} ({$student['class_name']} sınıfı) "
                 . "bugün {$date} tarihinde saat {$time}'de okula gelmiştir.\n\n"
                 . "Bilginize sunarız.\n\n"
                 . "Öğrenci Takip Sistemi";
    } else {
        $subject = "❌ {$student['student_name']} - Okula Gelmedi";
        $message = "Sayın {$student['parent_name']},\n\n"
                 . "Çocuğunuz {$student['student_name']} ({$student['class_name']} sınıfı) "
                 . "bugün {$date} tarihinde yoklama süresinde okula gelmemiştir.\n\n"
                 . "Lütfen bilgi ediniz.\n\n"
                 . "Öğrenci Takip Sistemi";
    }
    
    return sendParentEmail($studentId, $student['parent_email'], $subject, $message);
}

/**
 * Flash mesaj ayarla
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Flash mesajı al ve temizle
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * CSRF token oluştur
 */
function csrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF token doğrula
 */
function verifyCsrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Güvenli çıktı
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Günün Türkçe adı
 */
function turkishDayName($dayNumber) {
    $days = [1 => 'Pazartesi', 2 => 'Salı', 3 => 'Çarşamba', 4 => 'Perşembe', 5 => 'Cuma', 6 => 'Cumartesi', 7 => 'Pazar'];
    return $days[$dayNumber] ?? '';
}

/**
 * Bugünün gün numarası (1=Pazartesi ... 7=Pazar)
 */
function todayDayNumber() {
    return (int) date('N');
}
