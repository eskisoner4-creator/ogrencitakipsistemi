<?php
/**
 * API - Yoklama Oturumu Yönetimi
 * Yoklama başlatma ve tamamlama işlemleri
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek.']);
    exit;
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$db = getDB();

switch ($action) {
    case 'start':
        // Yoklama oturumu başlat
        $classId = (int)($input['class_id'] ?? 0);
        $lessonId = $input['lesson_id'] ?? null;
        $teacherId = $_SESSION['user_id'];
        
        if (!$classId) {
            echo json_encode(['success' => false, 'message' => 'Sınıf seçiniz.']);
            exit;
        }
        
        // Sınıf var mı?
        $classCheck = $db->prepare("SELECT * FROM classes WHERE id = ?");
        $classCheck->execute([$classId]);
        $class = $classCheck->fetch();
        
        if (!$class) {
            echo json_encode(['success' => false, 'message' => 'Sınıf bulunamadı.']);
            exit;
        }
        
        // Zaten admin panelinde yapılan değişiklikle class_id üzerinden öğretmeni teyit ediyorduk, 
        // Ama standart öğretmen rolü oturum başlatıyorsa bunu onun ID'sine yazalım.
        
        $sessionToken = bin2hex(random_bytes(16)); // Güvenli, rastgele 32 karakterlik QR tokenı
        
        // Aynı gün aynı sınıf için aktif oturum var mı?
        $activeCheck = $db->prepare("SELECT id, session_token FROM attendance_sessions WHERE teacher_id = ? AND class_id = ? AND session_date = ? AND status = 'active'");
        $activeCheck->execute([$teacherId, $classId, date('Y-m-d')]);
        $existingSession = $activeCheck->fetch();
        
        if ($existingSession) {
            // Mevcut oturumu kullan ama token'ını da al
            $sessionId = $existingSession['id'];
            $sessionToken = $existingSession['session_token'];
            
            // Eğer eskiyse ve token yoksa (migration öncesi), güncelle:
            if (empty($sessionToken)) {
                $sessionToken = bin2hex(random_bytes(16));
                $db->prepare("UPDATE attendance_sessions SET session_token = ? WHERE id = ?")->execute([$sessionToken, $sessionId]);
            }
        } else {
            // Yeni oturum oluştur
            $stmt = $db->prepare("INSERT INTO attendance_sessions (teacher_id, class_id, lesson_id, session_date, session_token) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$teacherId, $classId, empty($lessonId) ? null : $lessonId, date('Y-m-d'), $sessionToken]);
            $sessionId = $db->lastInsertId();
        }
        
        // Sınıftaki öğrenci sayısını getir
        $studentCount = $db->prepare("SELECT COUNT(*) FROM students WHERE class_id = ?");
        $studentCount->execute([$classId]);
        $totalStudents = $studentCount->fetchColumn();
        
        // Zaten okutulan öğrenci sayısı
        $scannedCount = $db->prepare("SELECT COUNT(*) FROM attendance WHERE session_id = ? AND status = 'present'");
        $scannedCount->execute([$sessionId]);
        $scanned = $scannedCount->fetchColumn();
        
        echo json_encode([
            'success' => true,
            'session_id' => $sessionId,
            'session_token' => $sessionToken, // QR codeda kullanılacak
            'class_name' => $class['name'],
            'total_students' => (int)$totalStudents,
            'scanned_count' => (int)$scanned,
            'message' => "Yoklama başlatıldı: {$class['name']}"
        ]);
        break;
        
    case 'live_stats':
        // Öğretmenin ekranını canlı güncellemek için
        $sessionId = (int)($input['session_id'] ?? 0);
        
        $scannedCount = $db->prepare("SELECT COUNT(*) FROM attendance WHERE session_id = ? AND status = 'present'");
        $scannedCount->execute([$sessionId]);
        $totalPresent = $scannedCount->fetchColumn();
        
        // Son eklenen 15 öğrenciyi getir
        $recentStmt = $db->prepare("SELECT s.fullname, a.scanned_at 
                                    FROM attendance a 
                                    JOIN students s ON a.student_id = s.id 
                                    WHERE a.session_id = ? AND a.status = 'present' 
                                    ORDER BY a.scanned_at DESC LIMIT 15");
        $recentStmt->execute([$sessionId]);
        $recentStudents = $recentStmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'scanned_count' => (int)$totalPresent,
            'recent_students' => $recentStudents
        ]);
        break;
        
    case 'finalize':
        // Yoklamayı tamamla - gelmeyenleri devamsız yap
        $sessionId = (int)($input['session_id'] ?? 0);
        
        if (!$sessionId) {
            echo json_encode(['success' => false, 'message' => 'Oturum ID gerekli.']);
            exit;
        }
        
        // Oturumu getir
        $sessionStmt = $db->prepare("SELECT * FROM attendance_sessions WHERE id = ? AND status = 'active'");
        $sessionStmt->execute([$sessionId]);
        $session = $sessionStmt->fetch();
        
        if (!$session) {
            echo json_encode(['success' => false, 'message' => 'Aktif oturum bulunamadı.']);
            exit;
        }
        
        // Sınıftaki tüm öğrencileri getir
        $allStudents = $db->prepare("SELECT id FROM students WHERE class_id = ?");
        $allStudents->execute([$session['class_id']]);
        $students = $allStudents->fetchAll();
        
        $absentCount = 0;
        
        foreach ($students as $student) {
            // Bu öğrenci yoklamada var mı?
            $checkStmt = $db->prepare("SELECT id FROM attendance WHERE session_id = ? AND student_id = ?");
            $checkStmt->execute([$sessionId, $student['id']]);
            
            if (!$checkStmt->fetch()) {
                // Yoksa devamsız olarak ekle
                $insertAbsent = $db->prepare("INSERT INTO attendance (session_id, student_id, status) VALUES (?, ?, 'absent')");
                $insertAbsent->execute([$sessionId, $student['id']]);
                
                // Veliye bildirim gönder (gelmedi)
                notifyParent($student['id'], 'absent');
                $absentCount++;
            }
        }
        
        // Oturumu tamamla (session_token'ı null yapabiliriz ama geçmiş logu için tutuyoruz, sadece statuyu kapattık)
        $db->prepare("UPDATE attendance_sessions SET status = 'completed', end_time = NOW() WHERE id = ?")->execute([$sessionId]);
        
        // Sonuçları getir
        $presentCount = $db->prepare("SELECT COUNT(*) FROM attendance WHERE session_id = ? AND status = 'present'");
        $presentCount->execute([$sessionId]);
        $present = $presentCount->fetchColumn();
        
        echo json_encode([
            'success' => true,
            'message' => "Yoklama tamamlandı! Geldi: $present, Gelmedi: $absentCount",
            'present_count' => (int)$present,
            'absent_count' => $absentCount
        ]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Geçersiz işlem.']);
}
