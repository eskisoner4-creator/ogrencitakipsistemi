<?php
/**
 * Kayıt Sayfası - Öğrenci Kaydı
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['user_id'])) {
    header('Location: /site/');
    exit;
}

$db = getDB();
$classes = $db->query("SELECT * FROM classes ORDER BY name")->fetchAll();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $studentNo = trim($_POST['student_no'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $classId = $_POST['class_id'] ?? null;
    $parentName = trim($_POST['parent_name'] ?? '');
    $parentEmail = trim($_POST['parent_email'] ?? '');
    $parentPhone = trim($_POST['parent_phone'] ?? '');
    
    // Doğrulama
    if (empty($fullname)) $errors[] = 'Ad soyad gereklidir.';
    if (empty($studentNo)) $errors[] = 'Öğrenci numarası gereklidir.';
    if (empty($username)) $errors[] = 'Kullanıcı adı gereklidir.';
    if (strlen($username) < 3) $errors[] = 'Kullanıcı adı en az 3 karakter olmalı.';
    if (empty($password)) $errors[] = 'Şifre gereklidir.';
    if (strlen($password) < 6) $errors[] = 'Şifre en az 6 karakter olmalı.';
    if ($password !== $passwordConfirm) $errors[] = 'Şifreler eşleşmiyor.';
    if (empty($parentEmail)) $errors[] = 'Veli e-posta adresi gereklidir.';
    if (!empty($parentEmail) && !filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Geçerli bir e-posta adresi girin.';
    
    // Benzersizlik kontrolü
    if (empty($errors)) {
        // Kullanıcı adı kontrolü (tüm tablolarda)
        $check = $db->prepare("SELECT id FROM students WHERE username = ?");
        $check->execute([$username]);
        if ($check->fetch()) $errors[] = 'Bu kullanıcı adı zaten kullanılıyor.';
        
        $check2 = $db->prepare("SELECT id FROM teachers WHERE username = ?");
        $check2->execute([$username]);
        if ($check2->fetch()) $errors[] = 'Bu kullanıcı adı zaten kullanılıyor.';
        
        $check3 = $db->prepare("SELECT id FROM admins WHERE username = ?");
        $check3->execute([$username]);
        if ($check3->fetch()) $errors[] = 'Bu kullanıcı adı zaten kullanılıyor.';
        
        // Öğrenci no kontrolü
        $check4 = $db->prepare("SELECT id FROM students WHERE student_no = ?");
        $check4->execute([$studentNo]);
        if ($check4->fetch()) $errors[] = 'Bu öğrenci numarası zaten kayıtlı.';
    }
    
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $qrToken = generateQRToken();
        
        $stmt = $db->prepare("INSERT INTO students (student_no, username, password, fullname, class_id, parent_name, parent_email, parent_phone, qr_token) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$studentNo, $username, $hashedPassword, $fullname, $classId ?: null, $parentName, $parentEmail, $parentPhone, $qrToken]);
        
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol - <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    <link rel="stylesheet" href="/site/assets/css/style.css">
</head>
<body>
    <div class="login-page">
        <div class="login-container" style="max-width: 520px;">
            <div class="login-card" style="padding: 36px;">
                <div class="login-logo">
                    <span class="material-icons-round">person_add</span>
                    <h2>Öğrenci Kaydı</h2>
                    <p>Sisteme kayıt olarak yoklama takibinizi görüntüleyin</p>
                </div>
                
                <?php if ($success): ?>
                <div class="alert alert-success" style="animation: slideDown 0.3s ease-out;">
                    <span class="material-icons-round">check_circle</span>
                    <div>
                        <strong>Kayıt başarılı!</strong> QR kodunuz otomatik oluşturuldu.<br>
                        <a href="/site/auth/login.php" style="color: var(--accent-green); font-weight: 600;">Giriş yapmak için tıklayın →</a>
                    </div>
                </div>
                <?php else: ?>
                
                <?php if (!empty($errors)): ?>
                <div class="alert alert-error" style="animation: slideDown 0.3s ease-out;">
                    <span class="material-icons-round">error</span>
                    <div>
                        <?php foreach ($errors as $err): ?>
                        <div><?= e($err) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <!-- Kişisel Bilgiler -->
                    <div class="register-section">
                        <div class="register-section-title">
                            <span class="material-icons-round">badge</span>
                            Kişisel Bilgiler
                        </div>
                        
                        <div class="form-group">
                            <label for="fullname">Ad Soyad *</label>
                            <input type="text" id="fullname" name="fullname" class="form-control" 
                                   value="<?= e($_POST['fullname'] ?? '') ?>" required placeholder="Adınız ve soyadınız">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="student_no">Öğrenci No *</label>
                                <input type="text" id="student_no" name="student_no" class="form-control" 
                                       value="<?= e($_POST['student_no'] ?? '') ?>" required placeholder="Örn: 2024001">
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
                        </div>
                    </div>
                    
                    <!-- Hesap Bilgileri -->
                    <div class="register-section">
                        <div class="register-section-title">
                            <span class="material-icons-round">lock</span>
                            Hesap Bilgileri
                        </div>
                        
                        <div class="form-group">
                            <label for="username">Kullanıcı Adı *</label>
                            <input type="text" id="username" name="username" class="form-control" 
                                   value="<?= e($_POST['username'] ?? '') ?>" required placeholder="En az 3 karakter">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="password">Şifre *</label>
                                <input type="password" id="password" name="password" class="form-control" 
                                       required placeholder="En az 6 karakter">
                            </div>
                            <div class="form-group">
                                <label for="password_confirm">Şifre Tekrar *</label>
                                <input type="password" id="password_confirm" name="password_confirm" class="form-control" 
                                       required placeholder="Şifrenizi tekrar girin">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Veli Bilgileri -->
                    <div class="register-section">
                        <div class="register-section-title">
                            <span class="material-icons-round">family_restroom</span>
                            Veli Bilgileri
                        </div>
                        
                        <div class="form-group">
                            <label for="parent_name">Veli Adı</label>
                            <input type="text" id="parent_name" name="parent_name" class="form-control" 
                                   value="<?= e($_POST['parent_name'] ?? '') ?>" placeholder="Veli ad soyadı">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="parent_email">Veli E-posta *</label>
                                <input type="email" id="parent_email" name="parent_email" class="form-control" 
                                       value="<?= e($_POST['parent_email'] ?? '') ?>" required placeholder="veli@email.com">
                            </div>
                            <div class="form-group">
                                <label for="parent_phone">Veli Telefon</label>
                                <input type="text" id="parent_phone" name="parent_phone" class="form-control" 
                                       value="<?= e($_POST['parent_phone'] ?? '') ?>" placeholder="05XX XXX XX XX">
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 8px;">
                        <span class="material-icons-round">how_to_reg</span>
                        Kayıt Ol
                    </button>
                </form>
                
                <?php endif; ?>
                
                <div class="login-footer">
                    <p>Zaten hesabınız var mı? <a href="/site/auth/login.php">Giriş Yap</a></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
