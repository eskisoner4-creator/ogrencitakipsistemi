<?php
/**
 * Admin - Öğrenci Düzenleme
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    setFlash('error', 'Öğrenci bulunamadı.');
    header('Location: students.php');
    exit;
}

$pageTitle = 'Öğrenci Düzenle';
$classes = $db->query("SELECT * FROM classes ORDER BY name")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentNo = trim($_POST['student_no'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $classId = $_POST['class_id'] ?? null;
    $parentName = trim($_POST['parent_name'] ?? '');
    $parentEmail = trim($_POST['parent_email'] ?? '');
    $parentPhone = trim($_POST['parent_phone'] ?? '');
    
    if (empty($studentNo)) $errors[] = 'Öğrenci numarası gerekli.';
    if (empty($fullname)) $errors[] = 'Ad soyad gerekli.';
    if (empty($parentEmail)) $errors[] = 'Veli e-posta adresi gerekli.';
    
    // Öğrenci no benzersiz mi (kendi hariç)?
    $check = $db->prepare("SELECT id FROM students WHERE student_no = ? AND id != ?");
    $check->execute([$studentNo, $id]);
    if ($check->fetch()) $errors[] = 'Bu öğrenci numarası başka bir öğrencide kayıtlı.';
    
    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE students SET student_no = ?, fullname = ?, class_id = ?, parent_name = ?, parent_email = ?, parent_phone = ? WHERE id = ?");
        $stmt->execute([$studentNo, $fullname, $classId ?: null, $parentName, $parentEmail, $parentPhone, $id]);
        
        setFlash('success', "$fullname başarıyla güncellendi.");
        header('Location: students.php');
        exit;
    }
} else {
    $_POST = $student;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width: 700px;">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">edit</span>
            Öğrenci Düzenle
        </h2>
        <a href="students.php" class="btn btn-outline btn-sm">
            <span class="material-icons-round">arrow_back</span>
            Geri
        </a>
    </div>
    
    <!-- QR Kod Gösterimi -->
    <div style="text-align: center; margin-bottom: 24px; padding: 20px; background: rgba(255,255,255,0.03); border-radius: var(--radius-md);">
        <img src="<?= generateQRCodeUrl($student['qr_token'], 200) ?>" alt="QR Kod" 
             style="width: 150px; height: 150px; border-radius: 8px; background: white; padding: 8px;">
        <div style="margin-top: 8px; font-size: 0.75rem; color: var(--text-muted);">
            Token: <?= e(substr($student['qr_token'], 0, 12)) ?>...
        </div>
    </div>
    
    <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <span class="material-icons-round">error</span>
        <div>
            <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label for="student_no">Öğrenci Numarası *</label>
                <input type="text" id="student_no" name="student_no" class="form-control" 
                       value="<?= e($_POST['student_no'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="fullname">Ad Soyad *</label>
                <input type="text" id="fullname" name="fullname" class="form-control" 
                       value="<?= e($_POST['fullname'] ?? '') ?>" required>
            </div>
        </div>
        
        <div class="form-group">
            <label for="class_id">Sınıf</label>
            <select id="class_id" name="class_id" class="form-control">
                <option value="">Seçiniz...</option>
                <?php foreach ($classes as $class): ?>
                <option value="<?= $class['id'] ?>" <?= ($_POST['class_id'] ?? '') == $class['id'] ? 'selected' : '' ?>>
                    <?= e($class['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="parent_name">Veli Adı</label>
                <input type="text" id="parent_name" name="parent_name" class="form-control" 
                       value="<?= e($_POST['parent_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="parent_phone">Veli Telefonu</label>
                <input type="text" id="parent_phone" name="parent_phone" class="form-control" 
                       value="<?= e($_POST['parent_phone'] ?? '') ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label for="parent_email">Veli E-posta *</label>
            <input type="email" id="parent_email" name="parent_email" class="form-control" 
                   value="<?= e($_POST['parent_email'] ?? '') ?>" required>
        </div>
        
        <div class="btn-group" style="margin-top: 24px;">
            <button type="submit" class="btn btn-primary">
                <span class="material-icons-round">save</span>
                Güncelle
            </button>
            <a href="students.php" class="btn btn-outline">İptal</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
