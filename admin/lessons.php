<?php
/**
 * Admin - Ders Saatleri Yönetimi
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Ders Saatleri';
$db = getDB();

// Silme
if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM lessons WHERE id = ?")->execute([(int)$_GET['delete']]);
    setFlash('success', 'Ders saati silindi.');
    header('Location: lessons.php');
    exit;
}

$lessons = $db->query("SELECT l.*, c.name as class_name 
                        FROM lessons l 
                        JOIN classes c ON l.class_id = c.id 
                        ORDER BY l.day_of_week, l.start_time")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">schedule</span>
            Ders Saatleri (<?= count($lessons) ?>)
        </h2>
        <a href="lesson_add.php" class="btn btn-primary btn-sm">
            <span class="material-icons-round">add</span>
            Yeni Ders Saati
        </a>
    </div>
    
    <?php if (empty($lessons)): ?>
    <div class="empty-state">
        <span class="material-icons-round">schedule</span>
        <h3>Ders saati bulunamadı</h3>
        <p>Ders saatlerini tanımlayarak yoklama süreleri belirleyin.</p>
        <a href="lesson_add.php" class="btn btn-primary">
            <span class="material-icons-round">add</span>
            İlk Ders Saatini Ekle
        </a>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Gün</th>
                    <th>Ders</th>
                    <th>Sınıf</th>
                    <th>Başlangıç</th>
                    <th>Tolerans</th>
                    <th>Son Yoklama</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lessons as $lesson): 
                    $startTime = substr($lesson['start_time'], 0, 5);
                    $toleranceEnd = date('H:i', strtotime($lesson['start_time']) + ($lesson['tolerance_minutes'] * 60));
                ?>
                <tr>
                    <td><strong><?= turkishDayName($lesson['day_of_week']) ?></strong></td>
                    <td><?= e($lesson['lesson_name']) ?></td>
                    <td><span class="badge badge-active"><?= e($lesson['class_name']) ?></span></td>
                    <td><?= $startTime ?></td>
                    <td><?= $lesson['tolerance_minutes'] ?> dk</td>
                    <td style="color: var(--accent-yellow);"><?= $toleranceEnd ?></td>
                    <td>
                        <a href="lessons.php?delete=<?= $lesson['id'] ?>" class="btn-icon" title="Sil"
                           data-confirm="Bu ders saatini silmek istediğinize emin misiniz?" style="color: var(--accent-red);">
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
