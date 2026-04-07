<?php
/**
 * Admin - Sınıf Düzenleme (Öğretmen Atama)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Sınıf Düzenle';
$db = getDB();

$classId = (int)($_GET['id'] ?? 0);

// Sınıfı getir
$stmt = $db->prepare("SELECT * FROM classes WHERE id = ?");
$stmt->execute([$classId]);
$class = $stmt->fetch();

if (!$class) {
    setFlash('error', 'Sınıf bulunamadı.');
    header('Location: classes.php');
    exit;
}

$teachers = $db->query("SELECT * FROM teachers ORDER BY fullname")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $teacherId = $_POST['teacher_id'] ?? null;
    
    if (empty($name)) $errors[] = 'Sınıf adı gerekli.';
    
    if (empty($errors)) {
        $updateStmt = $db->prepare("UPDATE classes SET name = ?, teacher_id = ? WHERE id = ?");
        $updateStmt->execute([$name, $teacherId ?: null, $classId]);
        
        setFlash('success', "Sınıf bilgileri güncellendi, öğretmen ataması yapıldı.");
        header('Location: classes.php');
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width: 500px;">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">edit</span>
            Sınıf Düzenle / Öğretmen Ata
        </h2>
        <a href="classes.php" class="btn btn-outline btn-sm">
            <span class="material-icons-round">arrow_back</span>
            Geri
        </a>
    </div>
    
    <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <span class="material-icons-round">error</span>
        <div><?php foreach ($errors as $err) echo "<div>" . e($err) . "</div>"; ?></div>
    </div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label for="name">Sınıf Adı *</label>
            <input type="text" id="name" name="name" class="form-control" 
                   value="<?= e($_POST['name'] ?? $class['name']) ?>" required placeholder="Örn: 9-A">
        </div>
        
        <div class="form-group">
            <label for="teacher_id">Sınıf Öğretmeni (Atama)</label>
            <select id="teacher_id" name="teacher_id" class="form-control">
                <option value="">Öğretmen Yok / Atanmadı</option>
                <?php foreach ($teachers as $t): ?>
                <option value="<?= $t['id'] ?>" <?= ($_POST['teacher_id'] ?? $class['teacher_id']) == $t['id'] ? 'selected' : '' ?>>
                    <?= e($t['fullname']) ?> (<?= e($t['branch'] ?? '-') ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="btn-group" style="margin-top: 24px;">
            <button type="submit" class="btn btn-primary">
                <span class="material-icons-round">save</span>
                Değişiklikleri Kaydet
            </button>
            <a href="classes.php" class="btn btn-outline">İptal</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
