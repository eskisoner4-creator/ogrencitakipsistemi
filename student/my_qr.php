<?php
/**
 * Öğrenci - QR Kodum
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$pageTitle = 'QR Kodum';
$db = getDB();
$studentId = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT s.*, c.name as class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

include __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 450px; margin: 0 auto;">
    <div class="card" style="text-align: center; padding: 40px;">
        <div style="margin-bottom: 24px;">
            <h2 style="font-size: 1.25rem; margin-bottom: 4px;"><?= e($student['fullname']) ?></h2>
            <p style="color: var(--text-secondary);"><?= e($student['class_name'] ?? 'Sınıf atanmamış') ?> | No: <?= e($student['student_no']) ?></p>
        </div>
        
        <div style="background: white; border-radius: var(--radius-lg); padding: 20px; display: inline-block; margin-bottom: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
            <img src="<?= generateQRCodeUrl($student['qr_token'], 280) ?>" 
                 alt="QR Kodum" style="width: 250px; height: 250px; display: block;">
        </div>
        
        <p style="color: var(--text-muted); font-size: 0.8125rem; margin-bottom: 20px;">
            Bu QR kodu öğretmeninize göstererek yoklamanızı alabilirsiniz.
        </p>
        
        <div class="btn-group" style="justify-content: center;">
            <button onclick="window.print()" class="btn btn-primary">
                <span class="material-icons-round">print</span>
                Yazdır
            </button>
            <a href="<?= generateQRCodeUrl($student['qr_token'], 500) ?>" download="qr_<?= e($student['student_no']) ?>.png" class="btn btn-outline">
                <span class="material-icons-round">download</span>
                İndir
            </a>
        </div>
    </div>
    
    <div class="alert alert-info" style="margin-top: 16px;">
        <span class="material-icons-round">info</span>
        <div>
            <strong>Bilgi:</strong> QR kodunuzu telefonunuzda açık tutun veya yazdırarak yanınızda taşıyın. 
            Dersten önce öğretmeniniz QR kodunuzu okutacaktır.
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
