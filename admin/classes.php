<?php
/**
 * Admin - Sınıf Yönetimi
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Sınıflar';
$db = getDB();

// Sınıf silme
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $db->prepare("DELETE FROM classes WHERE id = ?")->execute([$delId]);
    setFlash('success', 'Sınıf silindi.');
    header('Location: classes.php');
    exit;
}

$classes = $db->query("SELECT c.*, t.fullname as teacher_name, 
                        (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) as student_count
                        FROM classes c 
                        LEFT JOIN teachers t ON c.teacher_id = t.id 
                        ORDER BY c.name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">class</span>
            Sınıf Listesi (<?= count($classes) ?>)
        </h2>
        <a href="class_add.php" class="btn btn-primary btn-sm">
            <span class="material-icons-round">add</span>
            Yeni Sınıf
        </a>
    </div>
    
    <?php if (empty($classes)): ?>
    <div class="empty-state">
        <span class="material-icons-round">class</span>
        <h3>Sınıf bulunamadı</h3>
        <p>Henüz sınıf eklenmemiş.</p>
        <a href="class_add.php" class="btn btn-primary">
            <span class="material-icons-round">add</span>
            İlk Sınıfı Ekle
        </a>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Sınıf Adı</th>
                    <th>Sınıf Öğretmeni</th>
                    <th>Öğrenci Sayısı</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($classes as $class): ?>
                <tr>
                    <td><strong><?= e($class['name']) ?></strong></td>
                    <td><?= e($class['teacher_name'] ?? 'Atanmadı') ?></td>
                    <td><span class="badge badge-active"><?= $class['student_count'] ?></span></td>
                    <td>
                        <a href="class_edit.php?id=<?= $class['id'] ?>" class="btn-icon" title="Düzenle / Öğretmen Ata" style="color: var(--accent-blue);">
                            <span class="material-icons-round" style="font-size: 18px;">edit</span>
                        </a>
                        <a href="classes.php?delete=<?= $class['id'] ?>" class="btn-icon" title="Sil"
                           data-confirm="Bu sınıfı silmek istediğinize emin misiniz?" style="color: var(--accent-red);">
                            <span class="material-icons-round" style="font-size: 18px;">delete</span>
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
