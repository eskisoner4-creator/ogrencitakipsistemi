<?php
/**
 * Öğretmen - Manuel Yoklama Alma Sayfası
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireTeacher();

$pageTitle = 'Manuel Yoklama Alma';
$db = getDB();
$teacherId = $_SESSION['user_id'];

// Sınıfları getir (Öğretmenin ya da tamamı)
$stmtClasses = $db->prepare("SELECT * FROM classes ORDER BY name");
$stmtClasses->execute();
$allClasses = $stmtClasses->fetchAll();

// Dersleri getir
$stmtLessons = $db->prepare("SELECT * FROM lessons ORDER BY start_time");
$stmtLessons->execute();
$allLessons = $stmtLessons->fetchAll();

$classIdFilter = $_GET['class_id'] ?? null;
$students = [];

if ($classIdFilter) {
    // Sınıfın öğrencilerini getir
    $stmtStudents = $db->prepare("SELECT * FROM students WHERE class_id = ? ORDER BY fullname");
    $stmtStudents->execute([$classIdFilter]);
    $students = $stmtStudents->fetchAll();
}

$success = false;

// Yoklamayı kaydetme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_manual') {
    $classId = $_POST['class_id'] ?? null;
    $lessonId = $_POST['lesson_id'] ?? null;
    $attendanceData = $_POST['attendance'] ?? []; // student_id => 'on' (eğer switch açıksa)
    if (!$classId) {
        $error = "Lütfen bir sınıf seçin.";
    } else {
        try {
            // Sınıfın atalı öğretmenini bul (Özellikle Adminler için gerekli)
            $classTeacherStmt = $db->prepare("SELECT teacher_id FROM classes WHERE id = ?");
            $classTeacherStmt->execute([$classId]);
            $assignedTeacherId = $classTeacherStmt->fetchColumn();
            
            if (!$assignedTeacherId) {
                // Sınıfa henüz öğretmen atanmamış!
                $error = "Bu sınıfın henüz bir öğretmeni yok! Lütfen 'Sınıflar' menüsünden bu sınıfa bir öğretmen atayın, ardından yoklamayı alabilirsiniz.";
            } else {
                $db->beginTransaction();
                
                // Yeni oturum oluştur (Sınıfa atanan öğretmenin id'si ile)
                $stmt = $db->prepare("INSERT INTO attendance_sessions (teacher_id, class_id, lesson_id, session_date, status, end_time) 
                                      VALUES (?, ?, ?, ?, 'completed', NOW())");
                // PDO null value fix
                $lessonVal = empty($lessonId) ? null : $lessonId;
                $stmt->execute([$assignedTeacherId, $classId, $lessonVal, date('Y-m-d')]);
                $sessionId = $db->lastInsertId();
                
                // Sınıftaki tüm öğrencileri yeniden çek (veri güvenliği)
                $allClassStudents = $db->prepare("SELECT id FROM students WHERE class_id = ?");
                $allClassStudents->execute([$classId]);
                
                foreach ($allClassStudents->fetchAll() as $stu) {
                    // Eğer post datada varsa 'present', yoksa 'absent'
                    $status = isset($attendanceData[$stu['id']]) ? 'present' : 'absent';
                    
                    $insertStmt = $db->prepare("INSERT INTO attendance (session_id, student_id, status, scanned_at) 
                                                 VALUES (?, ?, ?, NOW())");
                    $insertStmt->execute([$sessionId, $stu['id'], $status]);
                    
                    // Veliye bildirim
                    notifyParent($stu['id'], $status);
                }
                
                $db->commit();
                setFlash('success', 'Manuel yoklama başarıyla kaydedildi ve velilere e-posta iletildi!');
                header("Location: attendance.php");
                exit;
            }
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Hata oluştu: " . $e->getMessage();
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card" style="margin-bottom: 20px;">
    <!-- Sınıf Seçim Formu -->
    <form method="GET" style="display: flex; gap: 16px; align-items: end; flex-wrap: wrap;">
        <div class="form-group" style="margin: 0; min-width: 250px;">
            <label for="classSelect">Yoklama Alınacak Sınıf</label>
            <select id="classSelect" name="class_id" class="form-control" onchange="this.form.submit()">
                <option value="">Sınıf Seçiniz...</option>
                <?php foreach ($allClasses as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $classIdFilter == $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>

<?php if (isset($error)): ?>
<div class="alert alert-error">
    <span class="material-icons-round">error</span>
    <span><?= e($error) ?></span>
</div>
<?php endif; ?>

<?php if ($classIdFilter): ?>
    <?php if (empty($students)): ?>
    <div class="empty-state card">
        <span class="material-icons-round">sentiment_dissatisfied</span>
        <h3>Bu sınıfta öğrenci yok</h3>
        <p>Lütfen önce bu sınıfa öğrenci ekleyin.</p>
    </div>
    <?php else: ?>
    
    <div class="alert alert-info">
        <span class="material-icons-round">lightbulb</span>
        <div>Gelmesi gereken öğrencilerin yanındaki düğmeyi açıp <strong>Yeşil (Geldi)</strong> konumuna getirin. Ardından en alttaki kaydet butonuna basın.</div>
    </div>
    
    <form method="POST" action="">
        <input type="hidden" name="action" value="save_manual">
        <input type="hidden" name="class_id" value="<?= e($classIdFilter) ?>">
        
        <!-- Ders Seçimi (Opsiyonel) -->
        <div class="card" style="margin-bottom: 20px; border-color: rgba(96, 165, 250, 0.3);">
            <div class="form-group" style="margin: 0;">
                <label for="lessonSelect">Hangi Ders? (Opsiyonel)</label>
                <select id="lessonSelect" name="lesson_id" class="form-control">
                    <option value="">Bağımsız Yoklama</option>
                    <?php foreach ($allLessons as $l): 
                        if($l['class_id'] == $classIdFilter): ?>
                    <option value="<?= $l['id'] ?>">
                        <?= e($l['lesson_name']) ?> (<?= substr($l['start_time'], 0, 5) ?>)
                    </option>
                    <?php endif; endforeach; ?>
                </select>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <span class="material-icons-round">list</span>
                    Öğrenci Listesi
                </h2>
                
                <button type="button" class="btn btn-outline btn-sm" onclick="toggleAll()">
                    Tümünü Seç/Bırak
                </button>
            </div>
            
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Öğrenci No</th>
                            <th>Ad Soyad</th>
                            <th style="width: 150px; text-align: center;">Durum</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $stu): ?>
                        <tr>
                            <td><?= e($stu['student_no']) ?></td>
                            <td><strong><?= e($stu['fullname']) ?></strong></td>
                            <td style="text-align: center;">
                                <label class="toggle-switch">
                                    <input type="checkbox" name="attendance[<?= $stu['id'] ?>]" class="student-checkbox">
                                    <span class="toggle-slider"></span>
                                    <span class="toggle-label text-status">KAYIP</span>
                                </label>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div style="margin-top: 24px;">
                <button type="submit" class="btn btn-success btn-block btn-lg" 
                        onclick="return confirm('Bu işlem sonrasında gelmeyen öğrencilerin velilerine otomatik devamsızlık maili atılacaktır. Onaylıyor musunuz?')">
                    <span class="material-icons-round">save</span>
                    Yoklamayı Veritabanına Kaydet
                </button>
            </div>
        </div>
    </form>
    
    <script>
    // Toggle switch text güncelleme
    document.querySelectorAll('.student-checkbox').forEach(cb => {
        const updateText = (checkbox) => {
            const label = checkbox.parentElement.querySelector('.text-status');
            label.textContent = checkbox.checked ? 'GELDİ' : 'GELMEDİ';
        };
        
        // İlk yükleme
        updateText(cb);
        
        // Değişiklik
        cb.addEventListener('change', function() { updateText(this); });
    });
    
    let allChecked = false;
    function toggleAll() {
        allChecked = !allChecked;
        document.querySelectorAll('.student-checkbox').forEach(cb => {
            cb.checked = allChecked;
            // Olayı tetikle ki metinler güncellensin
            const event = new Event('change');
            cb.dispatchEvent(event);
        });
    }
    </script>
    
    <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
