<?php
/**
 * Öğretmen - Gösterge Paneli
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireTeacher();

$pageTitle = 'Gösterge Paneli';
$db = getDB();
$teacherId = $_SESSION['user_id'];

// Öğretmenin sınıfları
$myClasses = $db->prepare("SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) as student_count 
                            FROM classes c WHERE c.teacher_id = ? ORDER BY c.name");
$myClasses->execute([$teacherId]);
$classes = $myClasses->fetchAll();

// Bugünkü yoklama oturumları
$today = date('Y-m-d');
$todaySessions = $db->prepare("SELECT ats.*, c.name as class_name,
                                (SELECT COUNT(CASE WHEN a.status='present' THEN 1 END) FROM attendance a WHERE a.session_id = ats.id) as present_count,
                                (SELECT COUNT(CASE WHEN a.status='absent' THEN 1 END) FROM attendance a WHERE a.session_id = ats.id) as absent_count
                                FROM attendance_sessions ats
                                JOIN classes c ON ats.class_id = c.id
                                WHERE ats.teacher_id = ? AND ats.session_date = ?
                                ORDER BY ats.start_time DESC");
$todaySessions->execute([$teacherId, $today]);
$sessions = $todaySessions->fetchAll();

// Bugünkü dersler
$dayOfWeek = todayDayNumber();
$todayLessons = $db->prepare("SELECT l.*, c.name as class_name 
                               FROM lessons l 
                               JOIN classes c ON l.class_id = c.id 
                               WHERE c.teacher_id = ? AND l.day_of_week = ?
                               ORDER BY l.start_time");
$todayLessons->execute([$teacherId, $dayOfWeek]);
$lessonsToday = $todayLessons->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card purple">
        <div class="stat-card-header">
            <span class="stat-card-label">Sınıflarım</span>
            <div class="stat-card-icon"><span class="material-icons-round">class</span></div>
        </div>
        <div class="stat-card-value"><?= count($classes) ?></div>
    </div>
    <div class="stat-card green">
        <div class="stat-card-header">
            <span class="stat-card-label">Bugün Aldığım Yoklama</span>
            <div class="stat-card-icon"><span class="material-icons-round">fact_check</span></div>
        </div>
        <div class="stat-card-value"><?= count($sessions) ?></div>
    </div>
</div>

<!-- Hızlı Yoklama Başlat -->
<div class="card" style="margin-bottom: 20px; border-color: rgba(124, 58, 237, 0.3);">
    <div style="text-align: center; padding: 20px;">
        <span class="material-icons-round" style="font-size: 48px; background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">qr_code_scanner</span>
        <h2 style="margin: 12px 0 8px; font-size: 1.25rem;">QR Kod ile Yoklama Al</h2>
        <p style="color: var(--text-secondary); margin-bottom: 20px;">Telefonunuzun kamerasını kullanarak öğrenci QR kodlarını okutun.</p>
        <a href="scan.php" class="btn btn-primary btn-lg">
            <span class="material-icons-round">qr_code_scanner</span>
            Yoklama Başlat
        </a>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
    <!-- Bugünkü Derslerim -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <span class="material-icons-round">today</span>
                Bugünkü Derslerim
            </h2>
        </div>
        <?php if (empty($lessonsToday)): ?>
        <div class="empty-state" style="padding: 30px;">
            <span class="material-icons-round" style="font-size: 40px;">event_available</span>
            <p>Bugün dersiniz yok.</p>
        </div>
        <?php else: ?>
        <div class="table-wrapper">
            <table class="data-table">
                <thead><tr><th>Ders</th><th>Sınıf</th><th>Saat</th></tr></thead>
                <tbody>
                    <?php foreach ($lessonsToday as $lesson): ?>
                    <tr>
                        <td><?= e($lesson['lesson_name']) ?></td>
                        <td><span class="badge badge-active"><?= e($lesson['class_name']) ?></span></td>
                        <td><?= substr($lesson['start_time'], 0, 5) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Bugünkü Yoklamalar -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <span class="material-icons-round">history</span>
                Bugünkü Yoklamalar
            </h2>
        </div>
        <?php if (empty($sessions)): ?>
        <div class="empty-state" style="padding: 30px;">
            <span class="material-icons-round" style="font-size: 40px;">event_busy</span>
            <p>Bugün henüz yoklama almadınız.</p>
        </div>
        <?php else: ?>
        <div class="table-wrapper">
            <table class="data-table">
                <thead><tr><th>Sınıf</th><th>Geldi</th><th>Gelmedi</th><th>Durum</th></tr></thead>
                <tbody>
                    <?php foreach ($sessions as $s): ?>
                    <tr>
                        <td><strong><?= e($s['class_name']) ?></strong></td>
                        <td style="color: var(--accent-green);"><?= $s['present_count'] ?></td>
                        <td style="color: var(--accent-red);"><?= $s['absent_count'] ?></td>
                        <td>
                            <span class="badge <?= $s['status'] === 'active' ? 'badge-active' : 'badge-present' ?>">
                                <?= $s['status'] === 'active' ? 'Aktif' : 'Tamamlandı' ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
