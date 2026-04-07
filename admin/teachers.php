<?php
/**
 * Admin - Öğretmen Listesi
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Öğretmenler';
$db = getDB();

$teachers = $db->query("SELECT t.*, (SELECT COUNT(*) FROM classes c WHERE c.teacher_id = t.id) as class_count 
                         FROM teachers t ORDER BY t.fullname")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">person</span>
            Öğretmen Listesi (<?= count($teachers) ?>)
        </h2>
        <a href="teacher_add.php" class="btn btn-primary btn-sm">
            <span class="material-icons-round">add</span>
            Yeni Öğretmen
        </a>
    </div>
    
    <?php if (empty($teachers)): ?>
    <div class="empty-state">
        <span class="material-icons-round">person_off</span>
        <h3>Öğretmen bulunamadı</h3>
        <p>Henüz öğretmen eklenmemiş.</p>
        <a href="teacher_add.php" class="btn btn-primary">
            <span class="material-icons-round">add</span>
            İlk Öğretmeni Ekle
        </a>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Ad Soyad</th>
                    <th>Kullanıcı Adı</th>
                    <th>Branş</th>
                    <th>E-posta</th>
                    <th>Telefon</th>
                    <th>Sınıf Sayısı</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($teachers as $teacher): ?>
                <tr>
                    <td><strong><?= e($teacher['fullname']) ?></strong></td>
                    <td><?= e($teacher['username']) ?></td>
                    <td><?= e($teacher['branch'] ?? '-') ?></td>
                    <td style="font-size: 0.8125rem;"><?= e($teacher['email'] ?? '-') ?></td>
                    <td><?= e($teacher['phone'] ?? '-') ?></td>
                    <td><span class="badge badge-active"><?= $teacher['class_count'] ?></span></td>
                    <td>
                        <div class="btn-group">
                            <a href="teacher_edit.php?id=<?= $teacher['id'] ?>" class="btn-icon" title="Düzenle">
                                <span class="material-icons-round" style="font-size: 18px;">edit</span>
                            </a>
                            <a href="teacher_delete.php?id=<?= $teacher['id'] ?>" class="btn-icon" title="Sil"
                               data-confirm="Bu öğretmeni silmek istediğinize emin misiniz?" style="color: var(--accent-red);">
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
