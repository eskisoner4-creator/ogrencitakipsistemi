<?php
/**
 * Admin - Öğrenci Listesi
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Öğrenciler';
$db = getDB();

// Arama
$search = $_GET['search'] ?? '';
$classFilter = $_GET['class_id'] ?? '';

$sql = "SELECT s.*, c.name as class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (s.fullname LIKE ? OR s.student_no LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($classFilter) {
    $sql .= " AND s.class_id = ?";
    $params[] = $classFilter;
}

$sql .= " ORDER BY s.fullname ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$classes = $db->query("SELECT * FROM classes ORDER BY name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">people</span>
            Öğrenci Listesi (<?= count($students) ?>)
        </h2>
        <a href="student_add.php" class="btn btn-primary btn-sm">
            <span class="material-icons-round">add</span>
            Yeni Öğrenci
        </a>
    </div>
    
    <!-- Filtreler -->
    <form method="GET" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap;">
        <input type="text" name="search" class="form-control" placeholder="İsim veya numara ara..." 
               value="<?= e($search) ?>" style="flex: 1; min-width: 200px;">
        <select name="class_id" class="form-control" style="width: auto; min-width: 150px;">
            <option value="">Tüm Sınıflar</option>
            <?php foreach ($classes as $class): ?>
            <option value="<?= $class['id'] ?>" <?= $classFilter == $class['id'] ? 'selected' : '' ?>>
                <?= e($class['name']) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline btn-sm">
            <span class="material-icons-round">search</span>
            Ara
        </button>
    </form>
    
    <?php if (empty($students)): ?>
    <div class="empty-state">
        <span class="material-icons-round">person_off</span>
        <h3>Öğrenci bulunamadı</h3>
        <p>Henüz öğrenci eklenmemiş veya aramanız sonuç vermedi.</p>
        <a href="student_add.php" class="btn btn-primary">
            <span class="material-icons-round">add</span>
            İlk Öğrenciyi Ekle
        </a>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Öğrenci No</th>
                    <th>Ad Soyad</th>
                    <th>Sınıf</th>
                    <th>Veli</th>
                    <th>Veli E-posta</th>
                    <th>QR</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $student): ?>
                <tr>
                    <td><strong><?= e($student['student_no']) ?></strong></td>
                    <td><?= e($student['fullname']) ?></td>
                    <td><span class="badge badge-active"><?= e($student['class_name'] ?? '-') ?></span></td>
                    <td><?= e($student['parent_name']) ?></td>
                    <td style="font-size: 0.8125rem;"><?= e($student['parent_email']) ?></td>
                    <td>
                        <img src="<?= generateQRCodeUrl($student['qr_token'], 40) ?>" 
                             alt="QR" width="32" height="32" style="border-radius: 4px; background: white; padding: 2px;">
                    </td>
                    <td>
                        <div class="btn-group">
                            <a href="student_edit.php?id=<?= $student['id'] ?>" class="btn-icon" title="Düzenle">
                                <span class="material-icons-round" style="font-size: 18px;">edit</span>
                            </a>
                            <a href="student_delete.php?id=<?= $student['id'] ?>" class="btn-icon" title="Sil" 
                               data-confirm="Bu öğrenciyi silmek istediğinize emin misiniz?" style="color: var(--accent-red);">
                                <span class="material-icons-round" style="font-size: 18px;">delete</span>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
