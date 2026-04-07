<?php
/**
 * Öğrenci - Profilim
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$pageTitle = 'Profilim';
$db = getDB();
$studentId = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT s.*, c.name as class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (!password_verify($currentPassword, $student['password'])) {
            $errors[] = 'Mevcut şifre yanlış.';
        }
        if (strlen($newPassword) < 6) $errors[] = 'Yeni şifre en az 6 karakter olmalı.';
        if ($newPassword !== $confirmPassword) $errors[] = 'Şifreler eşleşmiyor.';
        
        if (empty($errors)) {
            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            $db->prepare("UPDATE students SET password = ? WHERE id = ?")->execute([$hashed, $studentId]);
            $success = true;
            setFlash('success', 'Şifreniz başarıyla güncellendi.');
            header('Location: profile.php');
            exit;
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 600px;">
    <!-- Profil Bilgileri -->
    <div class="card" style="margin-bottom: 20px;">
        <div class="card-header">
            <h2 class="card-title">
                <span class="material-icons-round">account_circle</span>
                Profil Bilgilerim
            </h2>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div>
                <label style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Ad Soyad</label>
                <p style="font-weight: 600; margin-top: 4px;"><?= e($student['fullname']) ?></p>
            </div>
            <div>
                <label style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Öğrenci No</label>
                <p style="font-weight: 600; margin-top: 4px;"><?= e($student['student_no']) ?></p>
            </div>
            <div>
                <label style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Sınıf</label>
                <p style="font-weight: 600; margin-top: 4px;"><?= e($student['class_name'] ?? 'Atanmamış') ?></p>
            </div>
            <div>
                <label style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Kullanıcı Adı</label>
                <p style="font-weight: 600; margin-top: 4px;"><?= e($student['username']) ?></p>
            </div>
            <div>
                <label style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Veli Adı</label>
                <p style="font-weight: 600; margin-top: 4px;"><?= e($student['parent_name'] ?: '-') ?></p>
            </div>
            <div>
                <label style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Veli E-posta</label>
                <p style="font-weight: 600; margin-top: 4px;"><?= e($student['parent_email']) ?></p>
            </div>
            <div>
                <label style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Veli Telefon</label>
                <p style="font-weight: 600; margin-top: 4px;"><?= e($student['parent_phone'] ?: '-') ?></p>
            </div>
            <div>
                <label style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Kayıt Tarihi</label>
                <p style="font-weight: 600; margin-top: 4px;"><?= date('d.m.Y', strtotime($student['created_at'])) ?></p>
            </div>
        </div>
    </div>
    
    <!-- Şifre Değiştir -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <span class="material-icons-round">lock</span>
                Şifre Değiştir
            </h2>
        </div>
        
        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <span class="material-icons-round">error</span>
            <div><?php foreach ($errors as $err) echo "<div>" . e($err) . "</div>"; ?></div>
        </div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="hidden" name="action" value="update_password">
            
            <div class="form-group">
                <label for="current_password">Mevcut Şifre</label>
                <input type="password" id="current_password" name="current_password" class="form-control" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="new_password">Yeni Şifre</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" required placeholder="En az 6 karakter">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Yeni Şifre Tekrar</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary" style="margin-top: 8px;">
                <span class="material-icons-round">save</span>
                Şifreyi Güncelle
            </button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
