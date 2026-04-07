/**
 * QR Kod Tarayıcı JavaScript
 * html5-qrcode kütüphanesi ile kamera tabanlı QR okuma
 */

let html5QrCode = null;
let currentSessionId = null;
let scannedStudents = [];

document.addEventListener('DOMContentLoaded', function() {
    const classSelect = document.getElementById('classSelect');
    const lessonSelect = document.getElementById('lessonSelect');
    const startBtn = document.getElementById('startScanBtn');
    const finalizeBtn = document.getElementById('finalizeScanBtn');
    
    // Sınıf seçildiğinde butonu aktifleştir
    classSelect.addEventListener('change', function() {
        startBtn.disabled = !this.value;
        
        // İlgili dersleri filtrele
        if (lessonSelect) {
            const options = lessonSelect.querySelectorAll('option[data-class]');
            options.forEach(opt => {
                opt.style.display = (opt.dataset.class === this.value || !this.value) ? '' : 'none';
            });
        }
    });
    
    // Yoklamayı başlat
    startBtn.addEventListener('click', startAttendance);
    
    // Yoklamayı tamamla
    finalizeBtn.addEventListener('click', finalizeAttendance);
});

/**
 * Yoklama oturumu başlat
 */
async function startAttendance() {
    const classId = document.getElementById('classSelect').value;
    const lessonId = document.getElementById('lessonSelect').value;
    
    if (!classId) {
        showToast('Lütfen bir sınıf seçin.', 'error');
        return;
    }
    
    try {
        const response = await fetch('/site/api/attendance_session.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'start', class_id: classId, lesson_id: lessonId })
        });
        
        const data = await response.json();
        
        if (!data.success) {
            showToast(data.message, 'error');
            return;
        }
        
        currentSessionId = data.session_id;
        
        // UI güncelle
        document.getElementById('sessionSetup').style.display = 'none';
        document.getElementById('scannerArea').style.display = 'block';
        document.getElementById('totalCount').textContent = data.total_students;
        document.getElementById('presentCount').textContent = data.scanned_count;
        document.getElementById('absentCount').textContent = data.total_students - data.scanned_count;
        
        showToast(data.message, 'success');
        
        // QR okuyucuyu başlat
        startQRScanner();
        
    } catch (error) {
        showToast('Bağlantı hatası: ' + error.message, 'error');
    }
}

/**
 * QR Okuyucuyu başlat
 */
function startQRScanner() {
    html5QrCode = new Html5Qrcode("reader");
    
    const config = {
        fps: 10,
        qrbox: { width: 250, height: 250 },
        aspectRatio: 1.0
    };
    
    html5QrCode.start(
        { facingMode: "environment" }, // Arka kamera
        config,
        onQRCodeSuccess,
        onQRCodeError
    ).catch(err => {
        console.error('Kamera başlatılamadı:', err);
        // Ön kamera ile dene
        html5QrCode.start(
            { facingMode: "user" },
            config,
            onQRCodeSuccess,
            onQRCodeError
        ).catch(err2 => {
            setStatus('error', 'Kamera erişimi sağlanamadı. Lütfen kamera izni verin.');
        });
    });
}

/**
 * QR kod başarıyla okunduğunda
 */
let lastScanTime = 0;

async function onQRCodeSuccess(decodedText) {
    // Aynı kodu tekrar tekrar okumayı engelle (2 saniye aralık)
    const now = Date.now();
    if (now - lastScanTime < 2000) return;
    lastScanTime = now;
    
    // Zaten taranan öğrenci mi?
    if (scannedStudents.includes(decodedText)) {
        setStatus('error', 'Bu öğrenci zaten okutuldu!');
        setTimeout(() => setStatus('waiting', 'QR kodu kameraya gösterin...'), 2000);
        return;
    }
    
    setStatus('waiting', 'İşleniyor...');
    
    try {
        const response = await fetch('/site/api/process_qr.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ qr_token: decodedText, session_id: currentSessionId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            scannedStudents.push(decodedText);
            setStatus('success', data.message);
            addToScanList(data.student);
            updateCounters(1);
            
            // Kısa titreşim (mobilde)
            if (navigator.vibrate) navigator.vibrate(200);
            
        } else {
            setStatus('error', data.message);
            if (data.already_scanned) {
                scannedStudents.push(decodedText);
            }
        }
        
        // 2 saniye sonra bekleme durumuna dön
        setTimeout(() => setStatus('waiting', 'QR kodu kameraya gösterin...'), 2500);
        
    } catch (error) {
        setStatus('error', 'Bağlantı hatası!');
        setTimeout(() => setStatus('waiting', 'QR kodu kameraya gösterin...'), 2000);
    }
}

function onQRCodeError(error) {
    // Normal tarama hataları (QR bulunamadı) - sessizce yoksay
}

/**
 * Durum mesajını güncelle
 */
function setStatus(type, message) {
    const statusEl = document.getElementById('scannerStatus');
    const statusText = document.getElementById('statusText');
    
    statusEl.className = 'scanner-status ' + type;
    statusText.textContent = message;
    
    const icons = { waiting: 'qr_code_scanner', success: 'check_circle', error: 'error' };
    statusEl.querySelector('.material-icons-round').textContent = icons[type] || 'info';
}

/**
 * Tarama listesine öğrenci ekle
 */
function addToScanList(student) {
    const list = document.getElementById('scanList');
    const emptyState = document.getElementById('scanListEmpty');
    if (emptyState) emptyState.remove();
    
    const item = document.createElement('li');
    item.className = 'scan-item';
    item.innerHTML = `
        <div class="scan-item-icon present">
            <span class="material-icons-round" style="font-size: 18px;">check</span>
        </div>
        <div class="scan-item-info">
            <div class="scan-item-name">${student.fullname}</div>
            <div class="scan-item-time">${student.student_no} | ${student.time}</div>
        </div>
        <span class="badge badge-present">Geldi</span>
    `;
    
    // Listenin başına ekle
    list.insertBefore(item, list.firstChild);
}

/**
 * Sayaçları güncelle
 */
function updateCounters(presentAdd) {
    const presentEl = document.getElementById('presentCount');
    const absentEl = document.getElementById('absentCount');
    const totalEl = document.getElementById('totalCount');
    
    const total = parseInt(totalEl.textContent);
    const present = parseInt(presentEl.textContent) + presentAdd;
    const absent = total - present;
    
    presentEl.textContent = present;
    absentEl.textContent = Math.max(0, absent);
}

/**
 * Yoklamayı tamamla
 */
async function finalizeAttendance() {
    if (!confirm('Yoklamayı tamamlamak istediğinize emin misiniz?\n\nQR okutmayan öğrenciler DEVAMSIZ sayılacak ve velilerine bildirim gönderilecektir.')) {
        return;
    }
    
    try {
        // QR okuyucuyu durdur
        if (html5QrCode) {
            try {
                await html5QrCode.stop();
            } catch (e) {}
        }
        
        const response = await fetch('/site/api/attendance_session.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'finalize', session_id: currentSessionId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(data.message, 'success');
            
            // Sonuç göster
            document.getElementById('presentCount').textContent = data.present_count;
            document.getElementById('absentCount').textContent = data.absent_count;
            
            // Butonu devre dışı bırak
            document.getElementById('finalizeScanBtn').disabled = true;
            document.getElementById('finalizeScanBtn').innerHTML = `
                <span class="material-icons-round">check</span>
                Yoklama Tamamlandı
            `;
            document.getElementById('finalizeScanBtn').classList.remove('btn-danger');
            document.getElementById('finalizeScanBtn').classList.add('btn-success');
            
            setStatus('success', `Yoklama tamamlandı! Geldi: ${data.present_count}, Gelmedi: ${data.absent_count}`);
            
        } else {
            showToast(data.message, 'error');
        }
        
    } catch (error) {
        showToast('Bağlantı hatası: ' + error.message, 'error');
    }
}
