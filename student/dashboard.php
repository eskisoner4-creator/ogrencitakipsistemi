<?php
/**
 * Öğrenci - Gösterge Paneli
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$pageTitle = 'Gösterge Paneli';
$db = getDB();
$studentId = $_SESSION['user_id'];

// Öğrenci bilgileri
$stmt = $db->prepare("SELECT s.*, c.name as class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

// Toplam yoklama istatistikleri
$statsStmt = $db->prepare("SELECT 
    COUNT(CASE WHEN a.status = 'present' THEN 1 END) as total_present,
    COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as total_absent,
    COUNT(*) as total
    FROM attendance a WHERE a.student_id = ?");
$statsStmt->execute([$studentId]);
$stats = $statsStmt->fetch();

// Son yoklamalar
$recentStmt = $db->prepare("SELECT a.*, ats.session_date, c.name as class_name
    FROM attendance a 
    JOIN attendance_sessions ats ON a.session_id = ats.id 
    LEFT JOIN classes c ON ats.class_id = c.id
    WHERE a.student_id = ? 
    ORDER BY ats.session_date DESC, a.created_at DESC LIMIT 10");
$recentStmt->execute([$studentId]);
$recentAttendance = $recentStmt->fetchAll();

$attendanceRate = $stats['total'] > 0 ? round(($stats['total_present'] / $stats['total']) * 100) : 100;

include __DIR__ . '/../includes/header.php';
?>

<!-- Hoş geldin kartı -->
<div class="card" style="margin-bottom: 20px; background: linear-gradient(135deg, rgba(124, 58, 237, 0.15), rgba(37, 99, 235, 0.1)); border-color: rgba(124, 58, 237, 0.25);">
    <div style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">
        <div style="width: 64px; height: 64px; border-radius: 50%; background: var(--gradient-primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <span class="material-icons-round" style="font-size: 32px; color: white;">person</span>
        </div>
        <div style="flex: 1;">
            <h2 style="font-size: 1.25rem; margin-bottom: 4px;">Hoş Geldin, <?= e($student['fullname']) ?>! 👋</h2>
            <p style="color: var(--text-secondary); font-size: 0.875rem;">
                <?= e($student['class_name'] ?? 'Sınıf atanmamış') ?> | No: <?= e($student['student_no']) ?>
            </p>
        </div>
        <a href="/site/student/my_qr.php" class="btn btn-primary">
            <span class="material-icons-round">qr_code_2</span>
            QR Kodum
        </a>
    </div>
</div>

<!-- İstatistik Kartları -->
<div class="stats-grid">
    <div class="stat-card green">
        <div class="stat-card-header">
            <span class="stat-card-label">Toplam Geldim</span>
            <div class="stat-card-icon"><span class="material-icons-round">check_circle</span></div>
        </div>
        <div class="stat-card-value"><?= $stats['total_present'] ?? 0 ?></div>
    </div>
    <div class="stat-card red">
        <div class="stat-card-header">
            <span class="stat-card-label">Toplam Gelmedim</span>
            <div class="stat-card-icon"><span class="material-icons-round">cancel</span></div>
        </div>
        <div class="stat-card-value"><?= $stats['total_absent'] ?? 0 ?></div>
    </div>
    <div class="stat-card blue">
        <div class="stat-card-header">
            <span class="stat-card-label">Devam Oranım</span>
            <div class="stat-card-icon"><span class="material-icons-round">percent</span></div>
        </div>
        <div class="stat-card-value"><?= $attendanceRate ?>%</div>
    </div>
</div>

<!-- Son Yoklamalar -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">history</span>
            Son Yoklamalarım
        </h2>
        <a href="/site/student/my_attendance.php" class="btn btn-outline btn-sm">Tümünü Gör</a>
    </div>
    
    <?php if (empty($recentAttendance)): ?>
    <div class="empty-state" style="padding: 30px;">
        <span class="material-icons-round" style="font-size: 48px;">event_busy</span>
        <h3>Henüz yoklama kaydınız yok</h3>
        <p>QR kodunuzu öğretmeninize okuttuğunuzda burada görünecek.</p>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tarih</th>
                    <th>Sınıf</th>
                    <th>Durum</th>
                    <th>Saat</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentAttendance as $att): ?>
                <tr>
                    <td><?= date('d.m.Y', strtotime($att['session_date'])) ?></td>
                    <td><span class="badge badge-active"><?= e($att['class_name'] ?? '-') ?></span></td>
                    <td>
                        <span class="badge <?= $att['status'] === 'present' ? 'badge-present' : 'badge-absent' ?>">
                            <?= $att['status'] === 'present' ? '✅ Geldim' : '❌ Gelmedim' ?>
                        </span>
                    </td>
                    <td><?= $att['scanned_at'] ? date('H:i', strtotime($att['scanned_at'])) : '-' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
