<?php
/**
 * Admin - Gösterge Paneli
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Gösterge Paneli';
$db = getDB();

// İstatistikler
$totalStudents = $db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalTeachers = $db->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
$totalClasses = $db->query("SELECT COUNT(*) FROM classes")->fetchColumn();

// Bugünkü yoklama
$today = date('Y-m-d');
$todayPresent = $db->prepare("SELECT COUNT(*) FROM attendance a JOIN attendance_sessions s ON a.session_id = s.id WHERE s.session_date = ? AND a.status = 'present'");
$todayPresent->execute([$today]);
$todayPresentCount = $todayPresent->fetchColumn();

$todayAbsent = $db->prepare("SELECT COUNT(*) FROM attendance a JOIN attendance_sessions s ON a.session_id = s.id WHERE s.session_date = ? AND a.status = 'absent'");
$todayAbsent->execute([$today]);
$todayAbsentCount = $todayAbsent->fetchColumn();

// Son e-posta logları
$recentEmails = $db->query("SELECT el.*, s.fullname as student_name FROM email_logs el JOIN students s ON el.student_id = s.id ORDER BY el.sent_at DESC LIMIT 5")->fetchAll();

// Son yoklama oturumları
$recentSessions = $db->query("SELECT ats.*, t.fullname as teacher_name, c.name as class_name 
                               FROM attendance_sessions ats 
                               JOIN teachers t ON ats.teacher_id = t.id 
                               JOIN classes c ON ats.class_id = c.id 
                               ORDER BY ats.start_time DESC LIMIT 5")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card purple">
        <div class="stat-card-header">
            <span class="stat-card-label">Toplam Öğrenci</span>
            <div class="stat-card-icon">
                <span class="material-icons-round">people</span>
            </div>
        </div>
        <div class="stat-card-value"><?= $totalStudents ?></div>
    </div>
    
    <div class="stat-card blue">
        <div class="stat-card-header">
            <span class="stat-card-label">Toplam Öğretmen</span>
            <div class="stat-card-icon">
                <span class="material-icons-round">person</span>
            </div>
        </div>
        <div class="stat-card-value"><?= $totalTeachers ?></div>
    </div>
    
    <div class="stat-card green">
        <div class="stat-card-header">
            <span class="stat-card-label">Bugün Gelen</span>
            <div class="stat-card-icon">
                <span class="material-icons-round">check_circle</span>
            </div>
        </div>
        <div class="stat-card-value"><?= $todayPresentCount ?></div>
    </div>
    
    <div class="stat-card red">
        <div class="stat-card-header">
            <span class="stat-card-label">Bugün Gelmeyen</span>
            <div class="stat-card-icon">
                <span class="material-icons-round">cancel</span>
            </div>
        </div>
        <div class="stat-card-value"><?= $todayAbsentCount ?></div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
    <!-- Son Yoklama Oturumları -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <span class="material-icons-round">history</span>
                Son Yoklamalar
            </h2>
        </div>
        <?php if (empty($recentSessions)): ?>
        <div class="empty-state" style="padding: 30px;">
            <span class="material-icons-round" style="font-size: 40px;">event_busy</span>
            <p>Henüz yoklama alınmamış</p>
        </div>
        <?php else: ?>
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Öğretmen</th>
                        <th>Sınıf</th>
                        <th>Tarih</th>
                        <th>Durum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentSessions as $session): ?>
                    <tr>
                        <td><?= e($session['teacher_name']) ?></td>
                        <td><?= e($session['class_name']) ?></td>
                        <td><?= date('d.m.Y', strtotime($session['session_date'])) ?></td>
                        <td>
                            <span class="badge <?= $session['status'] === 'active' ? 'badge-active' : 'badge-present' ?>">
                                <?= $session['status'] === 'active' ? 'Devam Ediyor' : 'Tamamlandı' ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Son E-posta Logları -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <span class="material-icons-round">email</span>
                Son E-posta Bildirimleri
            </h2>
        </div>
        <?php if (empty($recentEmails)): ?>
        <div class="empty-state" style="padding: 30px;">
            <span class="material-icons-round" style="font-size: 40px;">mail_outline</span>
            <p>Henüz e-posta gönderilmemiş</p>
        </div>
        <?php else: ?>
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Öğrenci</th>
                        <th>Konu</th>
                        <th>Durum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentEmails as $email): ?>
                    <tr>
                        <td><?= e($email['student_name']) ?></td>
                        <td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($email['subject']) ?></td>
                        <td><span class="badge badge-demo"><?= e($email['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
