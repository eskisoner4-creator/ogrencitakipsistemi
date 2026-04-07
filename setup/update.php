<?php
/**
 * Veritabanı güncelleme scripti
 * Öğrenci tablosuna username ve password sütunlarını ekler
 */
require_once __DIR__ . '/../config/database.php';

echo "<html><head><meta charset='utf-8'><title>DB Güncelleme</title>";
echo "<style>body{font-family:'Segoe UI',sans-serif;background:#0f0f23;color:#e0e0e0;padding:40px;}
.ok{color:#4ade80;}.err{color:#f87171;}.info{color:#60a5fa;}
a{color:#a78bfa;text-decoration:none;display:inline-block;margin-top:20px;padding:12px 24px;background:linear-gradient(135deg,#7c3aed,#2563eb);border-radius:8px;color:white;}</style></head><body>";

echo "<h1>🔧 Veritabanı Güncelleme</h1>";

try {
    $db = getDB();
    
    // students tablosunu kontrol et
    $columns = $db->query("SHOW COLUMNS FROM students")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('username', $columns)) {
        $db->exec("ALTER TABLE students ADD COLUMN username VARCHAR(50) UNIQUE AFTER student_no");
        echo "<p class='ok'>✅ 'username' sütunu eklendi</p>";
    } else {
        echo "<p class='info'>ℹ️ 'username' sütunu zaten mevcut</p>";
    }
    
    if (!in_array('password', $columns)) {
        $db->exec("ALTER TABLE students ADD COLUMN password VARCHAR(255) NOT NULL DEFAULT '' AFTER username");
        echo "<p class='ok'>✅ 'password' sütunu eklendi</p>";
    } else {
        echo "<p class='info'>ℹ️ 'password' sütunu zaten mevcut</p>";
    }
    
    // Mevcut öğrenciler için username yoksa student_no'yu ata 
    $db->exec("UPDATE students SET username = student_no WHERE username IS NULL OR username = ''");
    echo "<p class='ok'>✅ Mevcut öğrencilere kullanıcı adı atandı (öğrenci no)</p>";
    
    echo "<hr style='border-color:rgba(255,255,255,0.1);margin:20px 0;'>";
    echo "<p class='ok'><strong>🎉 Güncelleme tamamlandı!</strong></p>";
    echo "<a href='/site/auth/login.php'>Giriş Sayfasına Git →</a>";
    
} catch (PDOException $e) {
    echo "<p class='err'>❌ Hata: " . $e->getMessage() . "</p>";
}

echo "</body></html>";
