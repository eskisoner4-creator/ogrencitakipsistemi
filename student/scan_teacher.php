<?php
/**
 * Öğrenci - Öğretmenin QR Kodunu Okutma (Yoklamaya Katılım)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$pageTitle = 'Derse Katıl (QR Okut)';
$db = getDB();
$studentId = $_SESSION['user_id'];

include __DIR__ . '/../includes/header.php';
?>

<!-- HTML5 QR Code Kütüphanesi -->
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

<div class="card" style="max-width: 600px; margin: 0 auto; text-align: center;">
    <div class="card-header" style="justify-content: center; margin-bottom: 20px;">
        <h2 class="card-title">
            <span class="material-icons-round" style="color: var(--accent-blue); font-size: 32px;">qr_code_scanner</span>
            Yoklamaya Katıl
        </h2>
    </div>
    
    <p style="color: var(--text-secondary); margin-bottom: 24px;">
        Yoklamanızı vermek için öğretmenin tahtaya/ekrana yansıttığı QR kodu kameranızla okutunuz.
    </p>

    <!-- Kamera Çerçevesi -->
    <div class="qr-camera-container" style="background: rgba(0,0,0,0.2); border-radius: 12px; overflow: hidden; margin-bottom: 20px; position: relative;">
        <div id="reader" style="width: 100%;"></div>
    </div>
    
    <div id="scanOverlay" style="display: none; padding: 20px; border-radius: 8px; margin-top: 15px;"></div>

    <button id="startScanBtn" class="btn btn-primary btn-lg" style="margin-top: 10px;">
        <span class="material-icons-round">camera_alt</span>
        Taramayı Başlat
    </button>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let html5QrcodeScanner = null;
    const startScanBtn = document.getElementById('startScanBtn');
    const qrOverlay = document.getElementById('scanOverlay');
    let isScanning = false;
    let isProcessing = false;

    startScanBtn.addEventListener('click', function() {
        if (isScanning) {
            stopScanning();
        } else {
            startScanning();
        }
    });

    function startScanning() {
        startScanBtn.innerHTML = '<span class="material-icons-round">stop</span> Taramayı Durdur';
        startScanBtn.classList.replace('btn-primary', 'btn-error');
        qrOverlay.style.display = 'none';
        
        // Yeniden başlatırken okuma kilidini aç
        isProcessing = false;

        // Html5Qrcode nesnesini oluştur ve Arka Kamerayı (environment) zorla
        html5QrcodeScanner = new Html5Qrcode("reader");
        
        const config = { fps: 10, qrbox: { width: 250, height: 250 }, aspectRatio: 1.0 };
        
        html5QrcodeScanner.start(
            { facingMode: "environment" },
            config,
            onScanSuccess,
            onScanFailure
        ).then(() => {
            isScanning = true;
        }).catch((err) => {
            console.error("Scanner başlatılamadı:", err);
            showToast("Kamera açılamadı! Lütfen tarayıcı izinlerini kontrol ediniz.", "error");
            
            // Eğer mobilde ön/arka algılayamazsa normal yolla denesin (Fallback)
            html5QrcodeScanner.start(
                { facingMode: "user" },
                config,
                onScanSuccess,
                onScanFailure
            ).then(() => { isScanning = true; }).catch(e => {
                startScanBtn.innerHTML = '<span class="material-icons-round">camera_alt</span> Taramayı Başlat';
                startScanBtn.classList.replace('btn-error', 'btn-primary');
            });
        });
    }

    function stopScanning() {
        if (html5QrcodeScanner && isScanning) {
            html5QrcodeScanner.stop().then(() => {
                isScanning = false;
                startScanBtn.innerHTML = '<span class="material-icons-round">camera_alt</span> Taramayı Başlat';
                startScanBtn.classList.replace('btn-error', 'btn-primary');
                document.getElementById('reader').innerHTML = ''; // Temizle
            }).catch(err => {
                console.error("Kamera durdurulamadı", err);
            });
        }
    }

    async function onScanSuccess(decodedText, decodedResult) {
        // Zaten işlem yapılıyorsa veya tarayıcı kapatılmışsa dur
        if (isProcessing || !isScanning) return;
        
        isProcessing = true;
        
        // Ses çal (Opsiyonel ama hoş olur)
        const audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3');
        audio.play().catch(e => {});

        qrOverlay.style.display = 'block';
        qrOverlay.className = 'alert alert-info';
        qrOverlay.innerHTML = '<span class="material-icons-round">hourglass_empty</span> Kod işleniyor... Lütfen bekleyin.';

        try {
            const response = await fetch('/site/api/student_process_qr.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ qr_token: decodedText })
            });

            const data = await response.json();

            if (data.success) {
                // Başarılı (Yeşil Kutu)
                qrOverlay.className = 'alert alert-success';
                qrOverlay.innerHTML = '<span class="material-icons-round">check_circle</span> ' + data.message;
                
                // Başarılı olunca okumayı durduralım
                setTimeout(() => {
                    stopScanning();
                }, 1000);
            } else {
                // Hata (Kırmızı Kutu) - Kötü kod vs.
                qrOverlay.className = 'alert alert-error';
                qrOverlay.innerHTML = '<span class="material-icons-round">error</span> ' + data.message;
                
                // 3 saniye sonra yeni koda izin ver
                setTimeout(() => {
                    isProcessing = false;
                    qrOverlay.style.display = 'none';
                }, 3000);
            }
        } catch (err) {
            console.error(err);
            qrOverlay.className = 'alert alert-error';
            qrOverlay.innerHTML = '<span class="material-icons-round">wifi_off</span> Bağlantı hatası oluştu.';
            
            setTimeout(() => {
                isProcessing = false;
                qrOverlay.style.display = 'none';
            }, 3000);
        }
    }

    function onScanFailure(error) {
        // Normal okuma esnasındaki frameler hata atar (kod bulamayınca). Bunu yoksayabiliriz.
    }
    
    // Güvenlik: Css Fix for html5qrcode scanner UI (which creates extra ugly elements)
    const style = document.createElement('style');
    style.innerHTML = `
        #reader { border: none !important; }
        #reader__dashboard_section_csr span { color: var(--text-primary) !important; }
        #reader__dashboard_section_csr button { background: var(--primary); color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; }
        #reader a { color: var(--accent-blue) !important; text-decoration: none; }
    `;
    document.head.appendChild(style);
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
