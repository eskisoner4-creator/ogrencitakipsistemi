<?php
/**
 * API - QR Kod İşleme
 * Öğretmen QR okutunca bu endpoint'e AJAX isteği gelir
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Sadece POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek.']);
    exit;
}

// Oturum kontrolü
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$qrToken = $input['qr_token'] ?? '';
$sessionId = (int)($input['session_id'] ?? 0);

if (empty($qrToken) || !$sessionId) {
    echo json_encode(['success' => false, 'message' => 'Eksik veri.']);
    exit;
}

$db = getDB();

// QR token'dan öğrenciyi bul
$stmt = $db->prepare("SELECT s.*, c.name as class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.qr_token = ?");
$stmt->execute([$qrToken]);
$student = $stmt->fetch();

if (!$student) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz QR kod! Bu öğrenci bulunamadı.']);
    exit;
}

// Yoklama oturumunu kontrol et
$sessionStmt = $db->prepare("SELECT * FROM attendance_sessions WHERE id = ? AND status = 'active'");
$sessionStmt->execute([$sessionId]);
$session = $sessionStmt->fetch();

if (!$session) {
    echo json_encode(['success' => false, 'message' => 'Yoklama oturumu aktif değil veya bulunamadı.']);
    exit;
}

// Sınıf kontrolü - öğrenci bu sınıfta mı?
if ($student['class_id'] != $session['class_id']) {
    echo json_encode([
        'success' => false, 
        'message' => "{$student['fullname']} bu sınıfın öğrencisi değil!"
    ]);
    exit;
}

// Daha önce okutulmuş mu?
$existCheck = $db->prepare("SELECT id, status FROM attendance WHERE session_id = ? AND student_id = ? AND status = 'present'");
$existCheck->execute([$sessionId, $student['id']]);
$existing = $existCheck->fetch();

if ($existing) {
    echo json_encode([
        'success' => false, 
        'message' => "{$student['fullname']} zaten yoklamada mevcut!",
        'already_scanned' => true
    ]);
    exit;
}

// Yoklama kaydını oluştur veya güncelle (absent ise present yap)
$updateStmt = $db->prepare("INSERT INTO attendance (session_id, student_id, status, scanned_at) 
                             VALUES (?, ?, 'present', NOW()) 
                             ON DUPLICATE KEY UPDATE status = 'present', scanned_at = NOW()");
$updateStmt->execute([$sessionId, $student['id']]);

// Veliye bildirim gönder (geldi)
notifyParent($student['id'], 'present');

echo json_encode([
    'success' => true,
    'message' => "{$student['fullname']} - Yoklama alındı!",
    'student' => [
        'id' => $student['id'],
        'fullname' => $student['fullname'],
        'student_no' => $student['student_no'],
        'class_name' => $student['class_name'],
        'time' => date('H:i:s')
    ]
]);
