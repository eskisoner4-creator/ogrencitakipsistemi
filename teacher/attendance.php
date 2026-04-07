<?php
/**
 * Öğretmen - Yoklama Geçmişi
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireTeacher();

$pageTitle = 'Yoklama Geçmişi';
$db = getDB();
$teacherId = $_SESSION['user_id'];

$dateFilter = $_GET['date'] ?? '';

$sql = "SELECT ats.*, c.name as class_name,
            (SELECT COUNT(CASE WHEN a.status='present' THEN 1 END) FROM attendance a WHERE a.session_id = ats.id) as present_count,
            (SELECT COUNT(CASE WHEN a.status='absent' THEN 1 END) FROM attendance a WHERE a.session_id = ats.id) as absent_count
        FROM attendance_sessions ats
        JOIN classes c ON ats.class_id = c.id
        WHERE ats.teacher_id = ?";
$params = [$teacherId];

if ($dateFilter) {
    $sql .= " AND ats.session_date = ?";
    $params[] = $dateFilter;
}

$sql .= " ORDER BY ats.session_date DESC, ats.start_time DESC LIMIT 50";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$sessions = $stmt->fetchAll();

// Detay görüntüleme
$detailSessionId = $_GET['session_id'] ?? null;
$sessionDetails = [];
if ($detailSessionId) {
    $detailStmt = $db->prepare("SELECT a.*, s.fullname, s.student_no 
                                 FROM attendance a 
                                 JOIN students s ON a.student_id = s.id 
                                 WHERE a.session_id = ? 
                                 ORDER BY a.status ASC, s.fullname ASC");
    $detailStmt->execute([$detailSessionId]);
    $sessionDetails = $detailStmt->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>

<!-- Filtre -->
<div class="card" style="margin-bottom: 20px;">
    <form method="GET" style="display: flex; gap: 12px; align-items: end; flex-wrap: wrap;">
        <div class="form-group" style="margin: 0;">
            <label>Tarih</label>
            <input type="date" name="date" class="form-control" value="<?= e($dateFilter) ?>">
        </div>
        <button type="submit" class="btn btn-outline btn-sm">
            <span class="material-icons-round">search</span>
            Filtrele
        </button>
        <?php if ($dateFilter): ?>
        <a href="attendance.php" class="btn btn-outline btn-sm">
            <span class="material-icons-round">clear</span>
            Temizle
        </a>
        <?php endif; ?>
    </form>
</div>

<?php if ($detailSessionId && !empty($sessionDetails)): ?>
<!-- Yoklama Detayı -->
<div class="card" style="margin-bottom: 20px;">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">list_alt</span>
            Yoklama Detayı
        </h2>
        <a href="attendance.php<?= $dateFilter ? '?date=' . $dateFilter : '' ?>" class="btn btn-outline btn-sm">
            <span class="material-icons-round">arrow_back</span>
            Geri
        </a>
    </div>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Öğrenci No</th>
                    <th>Ad Soyad</th>
                    <th>Durum</th>
                    <th>Okutulma Saati</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sessionDetails as $detail): ?>
                <tr>
                    <td><?= e($detail['student_no']) ?></td>
                    <td><strong><?= e($detail['fullname']) ?></strong></td>
                    <td>
                        <span class="badge <?= $detail['status'] === 'present' ? 'badge-present' : 'badge-absent' ?>">
                            <?= $detail['status'] === 'present' ? '✅ Geldi' : '❌ Gelmedi' ?>
                        </span>
                    </td>
                    <td><?= $detail['scanned_at'] ? date('H:i', strtotime($detail['scanned_at'])) : '-' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Yoklama Oturumları -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">history</span>
            Yoklama Oturumları
        </h2>
    </div>
    
    <?php if (empty($sessions)): ?>
    <div class="empty-state">
        <span class="material-icons-round">event_busy</span>
        <h3>Yoklama bulunamadı</h3>
        <p>Henüz yoklama almadınız.</p>
        <a href="scan.php" class="btn btn-primary">
            <span class="material-icons-round">qr_code_scanner</span>
            Yoklama Al
        </a>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tarih</th>
                    <th>Sınıf</th>
                    <th>Geldi</th>
                    <th>Gelmedi</th>
                    <th>Durum</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sessions as $s): ?>
                <tr>
                    <td><?= date('d.m.Y', strtotime($s['session_date'])) ?></td>
                    <td><strong><?= e($s['class_name']) ?></strong></td>
                    <td style="color: var(--accent-green);"><strong><?= $s['present_count'] ?></strong></td>
                    <td style="color: var(--accent-red);"><strong><?= $s['absent_count'] ?></strong></td>
                    <td>
                        <span class="badge <?= $s['status'] === 'active' ? 'badge-active' : 'badge-present' ?>">
                            <?= $s['status'] === 'active' ? 'Aktif' : 'Tamamlandı' ?>
                        </span>
                    </td>
                    <td>
                        <a href="attendance.php?session_id=<?= $s['id'] ?><?= $dateFilter ? '&date=' . $dateFilter : '' ?>" class="btn-icon" title="Detay">
                            <span class="material-icons-round" style="font-size: 18px;">visibility</span>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
