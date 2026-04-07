<?php
/**
 * Admin - Ders Saati Ekleme
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Yeni Ders Saati Ekle';
$db = getDB();

$classes = $db->query("SELECT * FROM classes ORDER BY name")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $classId = (int)($_POST['class_id'] ?? 0);
    $lessonName = trim($_POST['lesson_name'] ?? '');
    $dayOfWeek = (int)($_POST['day_of_week'] ?? 0);
    $startTime = $_POST['start_time'] ?? '';
    $toleranceMinutes = (int)($_POST['tolerance_minutes'] ?? 5);
    
    if (!$classId) $errors[] = 'Sınıf seçiniz.';
    if (empty($lessonName)) $errors[] = 'Ders adı gerekli.';
    if ($dayOfWeek < 1 || $dayOfWeek > 7) $errors[] = 'Gün seçiniz.';
    if (empty($startTime)) $errors[] = 'Başlangıç saati gerekli.';
    if ($toleranceMinutes < 1) $toleranceMinutes = 5;
    
    if (empty($errors)) {
        $stmt = $db->prepare("INSERT INTO lessons (class_id, lesson_name, day_of_week, start_time, tolerance_minutes) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$classId, $lessonName, $dayOfWeek, $startTime, $toleranceMinutes]);
        
        setFlash('success', 'Ders saati eklendi.');
        header('Location: lessons.php');
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width: 600px;">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">add</span>
            Yeni Ders Saati
        </h2>
        <a href="lessons.php" class="btn btn-outline btn-sm">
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
            <label for="class_id">Sınıf *</label>
            <select id="class_id" name="class_id" class="form-control" required>
                <option value="">Seçiniz...</option>
                <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= ($_POST['class_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="lesson_name">Ders Adı *</label>
            <input type="text" id="lesson_name" name="lesson_name" class="form-control" 
                   value="<?= e($_POST['lesson_name'] ?? '') ?>" required placeholder="Örn: Matematik, Fen Bilgisi">
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="day_of_week">Gün *</label>
                <select id="day_of_week" name="day_of_week" class="form-control" required>
                    <option value="">Seçiniz...</option>
                    <?php for ($d = 1; $d <= 5; $d++): ?>
                    <option value="<?= $d ?>" <?= ($_POST['day_of_week'] ?? '') == $d ? 'selected' : '' ?>>
                        <?= turkishDayName($d) ?>
                    </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="start_time">Başlangıç Saati *</label>
                <input type="time" id="start_time" name="start_time" class="form-control" 
                       value="<?= e($_POST['start_time'] ?? '09:00') ?>" required>
            </div>
        </div>
        
        <div class="form-group">
            <label for="tolerance_minutes">Tolerans Süresi (dakika)</label>
            <input type="number" id="tolerance_minutes" name="tolerance_minutes" class="form-control" 
                   value="<?= e($_POST['tolerance_minutes'] ?? '5') ?>" min="1" max="30">
            <small style="color: var(--text-muted); font-size: 0.75rem;">
                Bu süre içinde QR okutulmayan öğrenciler devamsız sayılır.
            </small>
        </div>
        
        <div class="btn-group" style="margin-top: 24px;">
            <button type="submit" class="btn btn-primary">
                <span class="material-icons-round">save</span>
                Kaydet
            </button>
            <a href="lessons.php" class="btn btn-outline">İptal</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
