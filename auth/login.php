<?php
/**
 * Giriş Sayfası (3 Rol: Admin, Öğretmen, Öğrenci)
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Zaten giriş yapmışsa yönlendir
if (isset($_SESSION['user_id'])) {
    $redirects = [
        'admin' => '/site/admin/dashboard.php',
        'teacher' => '/site/teacher/dashboard.php',
        'student' => '/site/student/dashboard.php'
    ];
    header('Location: ' . ($redirects[$_SESSION['user_role']] ?? '/site/auth/login.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Kullanıcı adı ve şifre gereklidir.';
    } else {
        $db = getDB();
        
        // 1. Admin tablosunda ara
        $stmt = $db->prepare("SELECT id, username, password, fullname FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['user_role'] = 'admin';
            header('Location: /site/admin/dashboard.php');
            exit;
        }
        
        // 2. Öğretmen tablosunda ara
        $stmt = $db->prepare("SELECT id, username, password, fullname FROM teachers WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['user_role'] = 'teacher';
            header('Location: /site/teacher/dashboard.php');
            exit;
        }
        
        // 3. Öğrenci tablosunda ara
        $stmt = $db->prepare("SELECT id, username, password, fullname FROM students WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['user_role'] = 'student';
            header('Location: /site/student/dashboard.php');
            exit;
        }
        
        $error = 'Kullanıcı adı veya şifre hatalı.';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş - <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    <link rel="stylesheet" href="/site/assets/css/style.css">
</head>
<body>
    <div class="login-page">
        <div class="login-container">
            <div class="login-card">
                <div class="login-logo">
                    <span class="material-icons-round">school</span>
                    <h2><?= APP_NAME ?></h2>
                    <p>QR Kod ile Yoklama Takip</p>
                </div>
                
                <?php if ($error): ?>
                <div class="alert alert-error" style="animation: slideDown 0.3s ease-out;">
                    <span class="material-icons-round">error</span>
                    <span><?= e($error) ?></span>
                </div>
                <?php endif; ?>
                
                <!-- Rol Seçim Tabları -->
                <div class="role-tabs">
                    <button class="role-tab active" data-role="all" onclick="setRole(this)">
                        <span class="material-icons-round">apps</span>
                        Tümü
                    </button>
                    <button class="role-tab" data-role="admin" onclick="setRole(this)">
                        <span class="material-icons-round">admin_panel_settings</span>
                        Admin
                    </button>
                    <button class="role-tab" data-role="teacher" onclick="setRole(this)">
                        <span class="material-icons-round">person</span>
                        Öğretmen
                    </button>
                    <button class="role-tab" data-role="student" onclick="setRole(this)">
                        <span class="material-icons-round">school</span>
                        Öğrenci
                    </button>
                </div>
                
                <form method="POST" action="" id="loginForm">
                    <div class="form-group">
                        <label for="username">Kullanıcı Adı</label>
                        <input type="text" id="username" name="username" class="form-control" 
                               placeholder="Kullanıcı adınızı girin" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Şifre</label>
                        <input type="password" id="password" name="password" class="form-control" 
                               placeholder="Şifrenizi girin" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        <span class="material-icons-round">login</span>
                        Giriş Yap
                    </button>
                </form>
                
                <div class="login-footer">
                    <p>Hesabınız yok mu? <a href="/site/auth/register.php">Kayıt Ol</a></p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    function setRole(el) {
        document.querySelectorAll('.role-tab').forEach(t => t.classList.remove('active'));
        el.classList.add('active');
    }
    </script>
</body>
</html>
