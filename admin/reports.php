<?php
/**
 * Admin - Raporlar
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Raporlar';
$db = getDB();

$dateFrom = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$classFilter = $_GET['class_id'] ?? '';

// Genel istatistikler
$sql = "SELECT 
            COUNT(CASE WHEN a.status = 'present' THEN 1 END) as total_present,
            COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as total_absent,
            COUNT(*) as total_records
        FROM attendance a 
        JOIN attendance_sessions s ON a.session_id = s.id 
        WHERE s.session_date BETWEEN ? AND ?";
$params = [$dateFrom, $dateTo];

if ($classFilter) {
    $sql .= " AND s.class_id = ?";
    $params[] = $classFilter;
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$stats = $stmt->fetch();

// En çok devamsızlık yapan öğrenciler
$absentSql = "SELECT s.fullname, s.student_no, c.name as class_name, 
                     COUNT(*) as absent_count 
              FROM attendance a 
              JOIN students s ON a.student_id = s.id 
              LEFT JOIN classes c ON s.class_id = c.id
              JOIN attendance_sessions ats ON a.session_id = ats.id
              WHERE a.status = 'absent' AND ats.session_date BETWEEN ? AND ?";
$absentParams = [$dateFrom, $dateTo];

if ($classFilter) {
    $absentSql .= " AND s.class_id = ?";
    $absentParams[] = $classFilter;
}

$absentSql .= " GROUP BY s.id ORDER BY absent_count DESC LIMIT 10";
$absentStmt = $db->prepare($absentSql);
$absentStmt->execute($absentParams);
$topAbsent = $absentStmt->fetchAll();

$classes = $db->query("SELECT * FROM classes ORDER BY name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- Filtreler -->
<div class="card" style="margin-bottom: 20px;">
    <form method="GET" style="display: flex; gap: 12px; align-items: end; flex-wrap: wrap;">
        <div class="form-group" style="margin: 0;">
            <label>Başlangıç</label>
            <input type="date" name="date_from" class="form-control" value="<?= e($dateFrom) ?>">
        </div>
        <div class="form-group" style="margin: 0;">
            <label>Bitiş</label>
            <input type="date" name="date_to" class="form-control" value="<?= e($dateTo) ?>">
        </div>
        <div class="form-group" style="margin: 0;">
            <label>Sınıf</label>
            <select name="class_id" class="form-control">
                <option value="">Tümü</option>
                <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $classFilter == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">
            <span class="material-icons-round">search</span>
            Rapor Oluştur
        </button>
    </form>
</div>

<!-- İstatistik Kartları -->
<div class="stats-grid">
    <div class="stat-card green">
        <div class="stat-card-header">
            <span class="stat-card-label">Toplam Geldi</span>
            <div class="stat-card-icon"><span class="material-icons-round">check_circle</span></div>
        </div>
        <div class="stat-card-value"><?= $stats['total_present'] ?? 0 ?></div>
    </div>
    <div class="stat-card red">
        <div class="stat-card-header">
            <span class="stat-card-label">Toplam Gelmedi</span>
            <div class="stat-card-icon"><span class="material-icons-round">cancel</span></div>
        </div>
        <div class="stat-card-value"><?= $stats['total_absent'] ?? 0 ?></div>
    </div>
    <div class="stat-card blue">
        <div class="stat-card-header">
            <span class="stat-card-label">Devam Oranı</span>
            <div class="stat-card-icon"><span class="material-icons-round">percent</span></div>
        </div>
        <div class="stat-card-value">
            <?= $stats['total_records'] > 0 ? round(($stats['total_present'] / $stats['total_records']) * 100) : 0 ?>%
        </div>
    </div>
</div>

<!-- En Çok Devamsızlık -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">warning</span>
            En Çok Devamsızlık Yapan Öğrenciler
        </h2>
    </div>
    <?php if (empty($topAbsent)): ?>
    <div class="empty-state" style="padding: 30px;">
        <span class="material-icons-round" style="font-size: 40px;">thumb_up</span>
        <p>Bu dönemde devamsızlık kaydı yok.</p>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Öğrenci</th>
                    <th>Numara</th>
                    <th>Sınıf</th>
                    <th>Devamsızlık</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topAbsent as $i => $student): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><strong><?= e($student['fullname']) ?></strong></td>
                    <td><?= e($student['student_no']) ?></td>
                    <td><span class="badge badge-active"><?= e($student['class_name'] ?? '-') ?></span></td>
                    <td><span class="badge badge-absent"><?= $student['absent_count'] ?> gün</span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
