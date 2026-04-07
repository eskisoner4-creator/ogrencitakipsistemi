<?php
/**
 * API - Öğrencinin Öğretmen QR kodunu okutup yoklamaya katılması
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek.']);
    exit;
}

// Sadece öğrenciler yetkili
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Sadece öğrenciler yoklamaya katılabilir.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$sessionToken = $input['qr_token'] ?? '';
$studentId = $_SESSION['user_id'];

if (empty($sessionToken)) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz QR Kod.']);
    exit;
}

try {
    $db = getDB();
    
    // Öğrencinin hangi sınıfta olduğunu bulalım
    $stuStmt = $db->prepare("SELECT class_id, fullname FROM students WHERE id = ?");
    $stuStmt->execute([$studentId]);
    $student = $stuStmt->fetch();
    
    // Aktif oturumu bul
    $sessionStmt = $db->prepare("SELECT * FROM attendance_sessions WHERE session_token = ? AND status = 'active'");
    $sessionStmt->execute([$sessionToken]);
    $session = $sessionStmt->fetch();
    
    if (!$session) {
        echo json_encode(['success' => false, 'message' => 'Hata: Süresi dolmuş veya geçersiz bir QR kod okuttunuz.']);
        exit;
    }
    
    // Öğrenci başkasının sınıfının QR kodunu okutuyorsa reddet
    if ($session['class_id'] !== $student['class_id']) {
        echo json_encode(['success' => false, 'message' => 'Hata: Bu oturum sizin sınıfınıza ait değil!']);
        exit;
    }
    
    // Zaten daha önce okutmuş mu?
    $checkStmt = $db->prepare("SELECT id FROM attendance WHERE session_id = ? AND student_id = ?");
    $checkStmt->execute([$session['id'], $studentId]);
    
    if ($checkStmt->fetch()) {
        echo json_encode([
            'success' => true, 
            'already_scanned' => true,
            'message' => 'Yoklamanız daha önce alınmış! Derse dâhilsiniz.'
        ]);
        exit;
    }
    
    // Yeni yoklama kaydı (Başarılı)
    $insert = $db->prepare("INSERT INTO attendance (session_id, student_id, status, scanned_at) VALUES (?, ?, 'present', NOW())");
    $insert->execute([$session['id'], $studentId]);
    
    // Opsiyonel: Veliye GELDİ bildirimi e-postası at (Açmak istersen yorumm satırını kaldır)
    // notifyParent($studentId, 'present');
    
    echo json_encode([
        'success' => true,
        'message' => "Hoş geldin {$student['fullname']}! Yoklaman başarıyla kaydedildi.",
        'student_name' => $student['fullname']
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Sistem hatası: ' . $e->getMessage()]);
}
