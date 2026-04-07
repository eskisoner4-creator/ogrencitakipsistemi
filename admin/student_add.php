<?php
/**
 * Admin - Öğrenci Ekleme (username/password destekli)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Yeni Öğrenci Ekle';
$db = getDB();

$classes = $db->query("SELECT * FROM classes ORDER BY name")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentNo = trim($_POST['student_no'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $fullname = trim($_POST['fullname'] ?? '');
    $classId = $_POST['class_id'] ?? null;
    $parentName = trim($_POST['parent_name'] ?? '');
    $parentEmail = trim($_POST['parent_email'] ?? '');
    $parentPhone = trim($_POST['parent_phone'] ?? '');
    
    // Doğrulama
    if (empty($studentNo)) $errors[] = 'Öğrenci numarası gerekli.';
    if (empty($username)) $errors[] = 'Kullanıcı adı gerekli.';
    if (empty($password)) $errors[] = 'Şifre gerekli.';
    if (strlen($password) < 6 && !empty($password)) $errors[] = 'Şifre en az 6 karakter olmalı.';
    if (empty($fullname)) $errors[] = 'Ad soyad gerekli.';
    if (empty($parentEmail)) $errors[] = 'Veli e-posta adresi gerekli.';
    if (!filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Geçerli bir e-posta adresi girin.';
    
    // Benzersizlik kontrolleri
    $check = $db->prepare("SELECT id FROM students WHERE student_no = ?");
    $check->execute([$studentNo]);
    if ($check->fetch()) $errors[] = 'Bu öğrenci numarası zaten kayıtlı.';
    
    $check2 = $db->prepare("SELECT id FROM students WHERE username = ?");
    $check2->execute([$username]);
    if ($check2->fetch()) $errors[] = 'Bu kullanıcı adı zaten kullanılıyor.';
    
    $check3 = $db->prepare("SELECT id FROM teachers WHERE username = ?");
    $check3->execute([$username]);
    if ($check3->fetch()) $errors[] = 'Bu kullanıcı adı zaten kullanılıyor.';
    
    $check4 = $db->prepare("SELECT id FROM admins WHERE username = ?");
    $check4->execute([$username]);
    if ($check4->fetch()) $errors[] = 'Bu kullanıcı adı zaten kullanılıyor.';
    
    if (empty($errors)) {
        $qrToken = generateQRToken();
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $db->prepare("INSERT INTO students (student_no, username, password, fullname, class_id, parent_name, parent_email, parent_phone, qr_token) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$studentNo, $username, $hashedPassword, $fullname, $classId ?: null, $parentName, $parentEmail, $parentPhone, $qrToken]);
        
        setFlash('success', "$fullname başarıyla eklendi. QR kodu otomatik oluşturuldu.");
        header('Location: students.php');
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width: 700px;">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">person_add</span>
            Yeni Öğrenci Ekle
        </h2>
        <a href="students.php" class="btn btn-outline btn-sm">
            <span class="material-icons-round">arrow_back</span>
            Geri
        </a>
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
                       value="<?= e($_POST['student_no'] ?? '') ?>" required placeholder="Örn: 2024001">
            </div>
            <div class="form-group">
                <label for="fullname">Ad Soyad *</label>
                <input type="text" id="fullname" name="fullname" class="form-control" 
                       value="<?= e($_POST['fullname'] ?? '') ?>" required placeholder="Öğrenci adı soyadı">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="username">Kullanıcı Adı *</label>
                <input type="text" id="username" name="username" class="form-control" 
                       value="<?= e($_POST['username'] ?? '') ?>" required placeholder="Giriş için kullanıcı adı">
            </div>
            <div class="form-group">
                <label for="password">Şifre *</label>
                <input type="password" id="password" name="password" class="form-control" 
                       required placeholder="En az 6 karakter">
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
                       value="<?= e($_POST['parent_name'] ?? '') ?>" placeholder="Veli ad soyadı">
            </div>
            <div class="form-group">
                <label for="parent_phone">Veli Telefonu</label>
                <input type="text" id="parent_phone" name="parent_phone" class="form-control" 
                       value="<?= e($_POST['parent_phone'] ?? '') ?>" placeholder="05XX XXX XXXX">
            </div>
        </div>
        
        <div class="form-group">
            <label for="parent_email">Veli E-posta *</label>
            <input type="email" id="parent_email" name="parent_email" class="form-control" 
                   value="<?= e($_POST['parent_email'] ?? '') ?>" required placeholder="veli@email.com">
        </div>
        
        <div class="btn-group" style="margin-top: 24px;">
            <button type="submit" class="btn btn-primary">
                <span class="material-icons-round">save</span>
                Kaydet
            </button>
            <a href="students.php" class="btn btn-outline">İptal</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
