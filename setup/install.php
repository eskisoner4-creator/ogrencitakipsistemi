<?php
/**
 * Veritabanı Kurulum Scripti
 * Bu dosyayı tarayıcıdan bir kez çalıştırın: http://localhost/site/setup/install.php
 */

$host = 'localhost';
$user = 'root';
$pass = '';

echo "<html><head><meta charset='utf-8'><title>Kurulum</title>";
echo "<style>
body { font-family: 'Segoe UI', sans-serif; background: #0f0f23; color: #e0e0e0; padding: 40px; }
.container { max-width: 600px; margin: 0 auto; background: rgba(255,255,255,0.05); border-radius: 16px; padding: 30px; border: 1px solid rgba(255,255,255,0.1); }
h1 { color: #a78bfa; }
.success { color: #4ade80; margin: 8px 0; }
.error { color: #f87171; margin: 8px 0; }
.info { color: #60a5fa; margin: 8px 0; }
a { color: #a78bfa; text-decoration: none; display: inline-block; margin-top: 20px; padding: 12px 24px; background: linear-gradient(135deg, #7c3aed, #2563eb); border-radius: 8px; color: white; }
a:hover { opacity: 0.9; }
</style></head><body><div class='container'>";

echo "<h1>🎓 Öğrenci Takip Sistemi - Kurulum</h1>";

try {
    // MySQL bağlantısı (veritabanı olmadan)
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // Veritabanını oluştur
    $pdo->exec("CREATE DATABASE IF NOT EXISTS ogrenci_takip CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci");
    echo "<p class='success'>✅ Veritabanı oluşturuldu: ogrenci_takip</p>";
    
    // Veritabanını seç
    $pdo->exec("USE ogrenci_takip");
    
    // SQL dosyasını oku ve çalıştır
    $sqlFile = __DIR__ . '/../sql/database.sql';
    if (file_exists($sqlFile)) {
        $sql = file_get_contents($sqlFile);
        
        // USE ifadesini ve CREATE DATABASE ifadesini kaldır (zaten yaptık)
        $sql = preg_replace('/CREATE DATABASE.*?;/s', '', $sql);
        $sql = preg_replace('/USE\s+\w+;/', '', $sql);
        
        // Her SQL ifadesini ayrı ayrı çalıştır
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                try {
                    $pdo->exec($statement);
                    // Tablo adını çıkar
                    if (preg_match('/CREATE TABLE.*?`?(\w+)`?/i', $statement, $matches)) {
                        echo "<p class='success'>✅ Tablo oluşturuldu: {$matches[1]}</p>";
                    } elseif (preg_match('/INSERT/i', $statement)) {
                        echo "<p class='success'>✅ Varsayılan veriler eklendi</p>";
                    }
                } catch (PDOException $e) {
                    if ($e->getCode() == '42S01') {
                        // Tablo zaten var
                        if (preg_match('/CREATE TABLE.*?`?(\w+)`?/i', $statement, $matches)) {
                            echo "<p class='info'>ℹ️ Tablo zaten mevcut: {$matches[1]}</p>";
                        }
                    } elseif (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                        echo "<p class='info'>ℹ️ Varsayılan admin zaten mevcut</p>";
                    } else {
                        echo "<p class='error'>❌ Hata: " . $e->getMessage() . "</p>";
                    }
                }
            }
        }
    } else {
        echo "<p class='error'>❌ SQL dosyası bulunamadı: $sqlFile</p>";
    }
    
    // QR kodları klasörünü oluştur
    $qrDir = __DIR__ . '/../qrcodes';
    if (!is_dir($qrDir)) {
        mkdir($qrDir, 0777, true);
        echo "<p class='success'>✅ QR kodları klasörü oluşturuldu</p>";
    } else {
        echo "<p class='info'>ℹ️ QR kodları klasörü zaten mevcut</p>";
    }
    
    echo "<hr style='border-color: rgba(255,255,255,0.1); margin: 20px 0;'>";
    echo "<p class='success'><strong>🎉 Kurulum tamamlandı!</strong></p>";
    echo "<p class='info'>Varsayılan giriş bilgileri:<br>Kullanıcı: <strong>admin</strong><br>Şifre: <strong>admin123</strong></p>";
    echo "<a href='" . '/site/auth/login.php' . "'>Giriş Sayfasına Git →</a>";
    
} catch (PDOException $e) {
    echo "<p class='error'>❌ Veritabanı hatası: " . $e->getMessage() . "</p>";
    echo "<p class='info'>XAMPP'de MySQL'in çalıştığından emin olun.</p>";
}

echo "</div></body></html>";
