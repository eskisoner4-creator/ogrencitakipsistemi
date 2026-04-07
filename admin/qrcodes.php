<?php
/**
 * Admin - QR Kodları Sayfası
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'QR Kodları';
$db = getDB();

$classFilter = $_GET['class_id'] ?? '';
$sql = "SELECT s.*, c.name as class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE 1=1";
$params = [];

if ($classFilter) {
    $sql .= " AND s.class_id = ?";
    $params[] = $classFilter;
}

$sql .= " ORDER BY c.name, s.fullname";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$classes = $db->query("SELECT * FROM classes ORDER BY name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">qr_code_2</span>
            QR Kodları
        </h2>
        <div class="btn-group">
            <button onclick="window.print()" class="btn btn-outline btn-sm">
                <span class="material-icons-round">print</span>
                Yazdır
            </button>
        </div>
    </div>
    
    <form method="GET" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap;">
        <select name="class_id" class="form-control" style="width: auto; min-width: 150px;">
            <option value="">Tüm Sınıflar</option>
            <?php foreach ($classes as $class): ?>
            <option value="<?= $class['id'] ?>" <?= $classFilter == $class['id'] ? 'selected' : '' ?>>
                <?= e($class['name']) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline btn-sm">
            <span class="material-icons-round">filter_list</span>
            Filtrele
        </button>
    </form>
    
    <?php if (empty($students)): ?>
    <div class="empty-state">
        <span class="material-icons-round">qr_code</span>
        <h3>QR kod bulunamadı</h3>
        <p>Önce öğrenci eklemeniz gerekiyor.</p>
    </div>
    <?php else: ?>
    <div class="qr-grid">
        <?php foreach ($students as $student): ?>
        <div class="qr-card">
            <img src="<?= generateQRCodeUrl($student['qr_token'], 200) ?>" 
                 alt="<?= e($student['fullname']) ?> QR">
            <div class="student-name"><?= e($student['fullname']) ?></div>
            <div class="student-no"><?= e($student['student_no']) ?> | <?= e($student['class_name'] ?? '-') ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
