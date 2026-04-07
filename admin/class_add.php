<?php
/**
 * Admin - Sınıf Ekleme
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Yeni Sınıf Ekle';
$db = getDB();

$teachers = $db->query("SELECT * FROM teachers ORDER BY fullname")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $teacherId = $_POST['teacher_id'] ?? null;
    
    if (empty($name)) $errors[] = 'Sınıf adı gerekli.';
    
    if (empty($errors)) {
        $stmt = $db->prepare("INSERT INTO classes (name, teacher_id) VALUES (?, ?)");
        $stmt->execute([$name, $teacherId ?: null]);
        
        setFlash('success', "$name sınıfı oluşturuldu.");
        header('Location: classes.php');
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width: 500px;">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">add</span>
            Yeni Sınıf Ekle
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
                   value="<?= e($_POST['name'] ?? '') ?>" required placeholder="Örn: 9-A, 10-B">
        </div>
        
        <div class="form-group">
            <label for="teacher_id">Sınıf Öğretmeni</label>
            <select id="teacher_id" name="teacher_id" class="form-control">
                <option value="">Seçiniz...</option>
                <?php foreach ($teachers as $t): ?>
                <option value="<?= $t['id'] ?>"><?= e($t['fullname']) ?> (<?= e($t['branch'] ?? '-') ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="btn-group" style="margin-top: 24px;">
            <button type="submit" class="btn btn-primary">
                <span class="material-icons-round">save</span>
                Kaydet
            </button>
            <a href="classes.php" class="btn btn-outline">İptal</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
