<?php
/**
 * Admin - Öğretmen Düzenleme
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM teachers WHERE id = ?");
$stmt->execute([$id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    setFlash('error', 'Öğretmen bulunamadı.');
    header('Location: teachers.php');
    exit;
}

$pageTitle = 'Öğretmen Düzenle';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $branch = trim($_POST['branch'] ?? '');
    $newPassword = $_POST['password'] ?? '';
    
    if (empty($fullname)) $errors[] = 'Ad soyad gerekli.';
    
    if (empty($errors)) {
        if (!empty($newPassword)) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE teachers SET fullname = ?, email = ?, phone = ?, branch = ?, password = ? WHERE id = ?");
            $stmt->execute([$fullname, $email, $phone, $branch, $hashedPassword, $id]);
        } else {
            $stmt = $db->prepare("UPDATE teachers SET fullname = ?, email = ?, phone = ?, branch = ? WHERE id = ?");
            $stmt->execute([$fullname, $email, $phone, $branch, $id]);
        }
        
        setFlash('success', "$fullname başarıyla güncellendi.");
        header('Location: teachers.php');
        exit;
    }
} else {
    $_POST = $teacher;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width: 700px;">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">edit</span>
            Öğretmen Düzenle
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
                       value="<?= e($_POST['branch'] ?? '') ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label for="password">Yeni Şifre <small style="color: var(--text-muted);">(boş bırakılırsa değişmez)</small></label>
            <input type="password" id="password" name="password" class="form-control" placeholder="Yeni şifre">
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
                Güncelle
            </button>
            <a href="teachers.php" class="btn btn-outline">İptal</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
