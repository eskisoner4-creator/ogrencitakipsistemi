<?php
/**
 * Öğretmen - QR Yoklama (Sistemi Tersine Çevirme)
 * Öğretmen oturum başlatır, ekranda QR çıkar. Öğrenciler okutur.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireTeacher();

$pageTitle = 'QR Kod Yansıtma';
$db = getDB();
$teacherId = $_SESSION['user_id'];

// Sınıfları getir
$classes = $db->query("SELECT * FROM classes ORDER BY name")->fetchAll();

// Dersleri getir
$lessons = $db->query("SELECT * FROM lessons ORDER BY start_time")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- html5-qrcode'a burada ihtiyacımız yok çünkü kamerayı öğretmen açmıyor -->

<div class="card" id="setupCard" style="margin-bottom: 20px;">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">settings</span>
            Yoklama Ayarları
        </h2>
    </div>
    
    <div class="form-group">
        <label for="classSelect">Sınıf Seçin *</label>
        <select id="classSelect" class="form-control">
            <option value="">Sınıf seçiniz...</option>
            <?php foreach ($classes as $class): ?>
            <option value="<?= $class['id'] ?>"><?= e($class['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <div class="form-group">
        <label for="lessonSelect">Ders (opsiyonel)</label>
        <select id="lessonSelect" class="form-control">
            <option value="">Ders seçiniz...</option>
        </select>
    </div>
    
    <button id="startSessionBtn" class="btn btn-primary btn-block btn-lg" style="margin-top: 15px;">
        <span class="material-icons-round">qr_code</span>
        Yoklamayı Başlat & QR Kodu Yansıt
    </button>
</div>

<!-- Aktif Oturum Paneli (Başlangıçta Gizli) -->
<div id="activeSessionPanel" style="display: none;">
    <div class="alert alert-info" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <div>
            <span class="material-icons-round">sensors</span>
            <strong id="liveClassName">9-A</strong> Sınıfı - Yoklama Oturumu Aktif
        </div>
        <button id="endSessionBtn" class="btn btn-error btn-sm">
            <span class="material-icons-round">stop_circle</span>
            Yoklamayı Tamamla
        </button>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
        <!-- Sol Taraf: YANSITILAN QR KOD -->
        <div class="card" style="text-align: center; padding: 40px;">
            <h3 style="margin-bottom: 20px;">Öğrenciler Lütfen Bu Kodu Okutun:</h3>
            <div id="qrCodeContainer" style="background: white; padding: 20px; border-radius: 12px; display: inline-block;">
                <img id="sessionQrImg" src="" alt="Session QR" style="width: 300px; height: 300px; object-fit: contain;">
            </div>
            <p style="margin-top: 20px; color: var(--text-secondary); font-size: 14px;">
                * Kamera ile "Öğrenci Takip Sistemi -> Derse Katıl" menüsünden okutunuz. 
            </p>
        </div>
        
        <!-- Sağ Taraf: Canlı Akış -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <span class="material-icons-round">history</span>
                    Canlı Katılım Listesi
                </h2>
                <div>
                     <span class="badge badge-success" id="liveCountBadge">0 / 0</span>
                </div>
            </div>
            
            <div class="table-wrapper" style="max-height: 400px; overflow-y: auto;">
                <table class="data-table" id="liveStatsTable">
                    <thead>
                        <tr>
                            <th>Öğrenci Adı Soyadı</th>
                            <th style="width: 100px;">Saat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="2" style="text-align: center;">Bekleniyor...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// PHP'den dersleri JS'e aktar
const allLessons = <?= json_encode($lessons) ?>;
let activeSessionId = null;
let liveInterval = null;

document.addEventListener('DOMContentLoaded', function() {
    const classSelect = document.getElementById('classSelect');
    const lessonSelect = document.getElementById('lessonSelect');
    const startBtn = document.getElementById('startSessionBtn');
    const endBtn = document.getElementById('endSessionBtn');
    
    // Sınıf seçilince dersleri filtrele
    classSelect.addEventListener('change', function() {
        const classId = this.value;
        
        // Dersi temizle
        lessonSelect.innerHTML = '<option value="">Ders seçiniz...</option>';
        
        if (!classId) return;
        
        // Sadece bu sınıfa ait dersleri ekle
        const classLessons = allLessons.filter(l => l.class_id == classId);
        
        classLessons.forEach(lesson => {
            const option = document.createElement('option');
            option.value = lesson.id;
            // Saat ve ders adı
            option.textContent = `${lesson.lesson_name} (${lesson.start_time.substring(0, 5)})`;
            lessonSelect.appendChild(option);
        });
    });
    
    // Yoklama Başlat
    startBtn.addEventListener('click', async function() {
        const classId = classSelect.value;
        const lessonId = lessonSelect.value;
        
        if (!classId) {
            showToast('Lütfen bir sınıf seçin', 'error');
            return;
        }
        
        startBtn.disabled = true;
        startBtn.innerHTML = '<span class="material-icons-round">hourglass_empty</span> Başlatılıyor...';
        
        try {
            const response = await fetch('/site/api/attendance_session.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'start',
                    class_id: classId,
                    lesson_id: lessonId
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                // UI Değişimi
                document.getElementById('setupCard').style.display = 'none';
                document.getElementById('activeSessionPanel').style.display = 'block';
                
                document.getElementById('liveClassName').textContent = data.class_name;
                document.getElementById('liveCountBadge').textContent = `${data.scanned_count} / ${data.total_students}`;
                
                // QR Kod oluştur
                document.getElementById('sessionQrImg').src = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' + encodeURIComponent(data.session_token);
                
                activeSessionId = data.session_id;
                
                // Canlı Veri Akışını Başlat (Her 3 saniyede bir tetikle)
                liveInterval = setInterval(fetchLiveStats, 3000);
                showToast(data.message, 'success');
            } else {
                showToast(data.message, 'error');
                startBtn.disabled = false;
                startBtn.innerHTML = '<span class="material-icons-round">qr_code</span> Yoklamayı Başlat & QR Kodu Yansıt';
            }
        } catch (err) {
            showToast('Bağlantı hatası', 'error');
            startBtn.disabled = false;
            startBtn.innerHTML = '<span class="material-icons-round">qr_code</span> Yoklamayı Başlat';
        }
    });
    
    // Yoklamayı Bitir
    endBtn.addEventListener('click', async function() {
        if (!confirm('Yoklamayı tamamlamak istediğinize emin misiniz? Okutmayan öğrenciler devamsız (Gelmedi) sayılacak ve velilerine otomatik e-posta gönderilecektir.')) {
            return;
        }
        
        endBtn.disabled = true;
        endBtn.innerHTML = 'Tamamlanıyor...';
        
        try {
            const response = await fetch('/site/api/attendance_session.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'finalize',
                    session_id: activeSessionId
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                clearInterval(liveInterval); // durdur
                showToast(data.message, 'success');
                
                // Sayfayı sıfırla
                setTimeout(() => window.location.reload(), 3000);
            } else {
                showToast(data.message, 'error');
                endBtn.disabled = false;
                endBtn.innerHTML = '<span class="material-icons-round">stop_circle</span> Yoklamayı Tamamla';
            }
        } catch (err) {
            showToast('Bağlantı hatası', 'error');
            endBtn.disabled = false;
        }
    });
    
    // Canlı İstatistik Görevi
    async function fetchLiveStats() {
        if (!activeSessionId) return;
        
        try {
            const response = await fetch('/site/api/attendance_session.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'live_stats',
                    session_id: activeSessionId
                })
            });
            
            const data = await response.json();
            
            if (data.success && data.recent_students) {
                // Sayıyı güncelle
                const countBadge = document.getElementById('liveCountBadge');
                const total = countBadge.textContent.split('/')[1].trim();
                countBadge.textContent = `${data.scanned_count} / ${total}`;
                
                const tbody = document.querySelector('#liveStatsTable tbody');
                
                if (data.recent_students.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="2" style="text-align: center;">Henüz kimse okutmadı...</td></tr>';
                } else {
                    tbody.innerHTML = '';
                    data.recent_students.forEach(stu => {
                        const tr = document.createElement('tr');
                        // Saat formatını al (HH:MM:SS)
                        const timeStr = stu.scanned_at ? stu.scanned_at.substring(11, 16) : '-';
                        
                        tr.innerHTML = `
                            <td><strong style="color: var(--accent-green);"><span class="material-icons-round" style="font-size: 14px; vertical-align: middle;">check_circle</span> ${stu.fullname}</strong></td>
                            <td>${timeStr}</td>
                        `;
                        tbody.appendChild(tr);
                    });
                }
            }
        } catch(e) {
            console.error('Live stats error', e);
        }
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
