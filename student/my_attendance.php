<?php
/**
 * Öğrenci - Yoklama Geçmişim
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$pageTitle = 'Yoklama Geçmişim';
$db = getDB();
$studentId = $_SESSION['user_id'];

$monthFilter = $_GET['month'] ?? date('Y-m');

$stmt = $db->prepare("SELECT a.*, ats.session_date, c.name as class_name, t.fullname as teacher_name
    FROM attendance a 
    JOIN attendance_sessions ats ON a.session_id = ats.id 
    LEFT JOIN classes c ON ats.class_id = c.id
    LEFT JOIN teachers t ON ats.teacher_id = t.id
    WHERE a.student_id = ? AND DATE_FORMAT(ats.session_date, '%Y-%m') = ?
    ORDER BY ats.session_date DESC, a.created_at DESC");
$stmt->execute([$studentId, $monthFilter]);
$attendance = $stmt->fetchAll();

// Ay istatistikleri
$presentCount = 0;
$absentCount = 0;
foreach ($attendance as $a) {
    if ($a['status'] === 'present') $presentCount++;
    else $absentCount++;
}

include __DIR__ . '/../includes/header.php';
?>

<!-- Filtre -->
<div class="card" style="margin-bottom: 20px;">
    <form method="GET" style="display: flex; gap: 12px; align-items: end; flex-wrap: wrap;">
        <div class="form-group" style="margin: 0;">
            <label>Ay Seçin</label>
            <input type="month" name="month" class="form-control" value="<?= e($monthFilter) ?>">
        </div>
        <button type="submit" class="btn btn-outline btn-sm">
            <span class="material-icons-round">filter_list</span>
            Filtrele
        </button>
    </form>
</div>

<!-- Ay İstatistikleri -->
<div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
    <div class="stat-card green">
        <div class="stat-card-header">
            <span class="stat-card-label">Geldim</span>
            <div class="stat-card-icon"><span class="material-icons-round">check_circle</span></div>
        </div>
        <div class="stat-card-value"><?= $presentCount ?></div>
    </div>
    <div class="stat-card red">
        <div class="stat-card-header">
            <span class="stat-card-label">Gelmedim</span>
            <div class="stat-card-icon"><span class="material-icons-round">cancel</span></div>
        </div>
        <div class="stat-card-value"><?= $absentCount ?></div>
    </div>
    <div class="stat-card blue">
        <div class="stat-card-header">
            <span class="stat-card-label">Devam Oranı</span>
            <div class="stat-card-icon"><span class="material-icons-round">percent</span></div>
        </div>
        <div class="stat-card-value">
            <?= ($presentCount + $absentCount) > 0 ? round(($presentCount / ($presentCount + $absentCount)) * 100) : 100 ?>%
        </div>
    </div>
</div>

<!-- Yoklama Tablosu -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">calendar_month</span>
            <?= date('F Y', strtotime($monthFilter . '-01')) ?> Yoklamaları
        </h2>
    </div>
    
    <?php if (empty($attendance)): ?>
    <div class="empty-state" style="padding: 40px;">
        <span class="material-icons-round" style="font-size: 48px;">event_available</span>
        <h3>Bu ay yoklama kaydı yok</h3>
        <p>Seçtiğiniz ayda yoklama alınmamış.</p>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tarih</th>
                    <th>Gün</th>
                    <th>Sınıf</th>
                    <th>Öğretmen</th>
                    <th>Durum</th>
                    <th>Saat</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($attendance as $att): 
                    $dayNum = (int)date('N', strtotime($att['session_date']));
                ?>
                <tr>
                    <td><?= date('d.m.Y', strtotime($att['session_date'])) ?></td>
                    <td><?= turkishDayName($dayNum) ?></td>
                    <td><span class="badge badge-active"><?= e($att['class_name'] ?? '-') ?></span></td>
                    <td><?= e($att['teacher_name'] ?? '-') ?></td>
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
