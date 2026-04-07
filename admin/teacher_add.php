<?php
/**
 * Admin - Öğretmen Ekleme
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Yeni Öğretmen Ekle';
$db = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $branch = trim($_POST['branch'] ?? '');
    
    if (empty($username)) $errors[] = 'Kullanıcı adı gerekli.';
    if (empty($password)) $errors[] = 'Şifre gerekli.';
    if (strlen($password) < 6 && !empty($password)) $errors[] = 'Şifre en az 6 karakter olmalı.';
    if (empty($fullname)) $errors[] = 'Ad soyad gerekli.';
    
    $check = $db->prepare("SELECT id FROM teachers WHERE username = ?");
    $check->execute([$username]);
    if ($check->fetch()) $errors[] = 'Bu kullanıcı adı zaten kullanımda.';
    
    // Admin tablosunda da kontrol et
    $check2 = $db->prepare("SELECT id FROM admins WHERE username = ?");
    $check2->execute([$username]);
    if ($check2->fetch()) $errors[] = 'Bu kullanıcı adı zaten kullanımda.';
    
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO teachers (username, password, fullname, email, phone, branch) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$username, $hashedPassword, $fullname, $email, $phone, $branch]);
        
        setFlash('success', "$fullname başarıyla eklendi.");
        header('Location: teachers.php');
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width: 700px;">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">person_add</span>
            Yeni Öğretmen Ekle
        </h2>
        <a href="teachers.php" class="btn btn-outline btn-sm">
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
        <div class="form-row">
            <div class="form-group">
                <label for="fullname">Ad Soyad *</label>
                <input type="text" id="fullname" name="fullname" class="form-control" 
                       value="<?= e($_POST['fullname'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="branch">Branş</label>
                <input type="text" id="branch" name="branch" class="form-control" 
                       value="<?= e($_POST['branch'] ?? '') ?>" placeholder="Örn: Matematik">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="username">Kullanıcı Adı *</label>
                <input type="text" id="username" name="username" class="form-control" 
                       value="<?= e($_POST['username'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Şifre *</label>
                <input type="password" id="password" name="password" class="form-control" required 
                       placeholder="En az 6 karakter">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="email">E-posta</label>
                <input type="email" id="email" name="email" class="form-control" 
                       value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="phone">Telefon</label>
                <input type="text" id="phone" name="phone" class="form-control" 
                       value="<?= e($_POST['phone'] ?? '') ?>">
            </div>
        </div>
        
        <div class="btn-group" style="margin-top: 24px;">
            <button type="submit" class="btn btn-primary">
                <span class="material-icons-round">save</span>
                Kaydet
            </button>
            <a href="teachers.php" class="btn btn-outline">İptal</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
