<?php
require_once __DIR__ . '/../config/database.php';

try {
    $db = getDB();
    
    // Oturum tablosuna yeni oluşturulacak ders QR tokenlarını tutmak için sütun ekliyoruz
    $columns = $db->query("SHOW COLUMNS FROM attendance_sessions")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('session_token', $columns)) {
        $db->exec("ALTER TABLE attendance_sessions ADD COLUMN session_token VARCHAR(64) UNIQUE AFTER id");
        echo "✅ 'session_token' sütunu eklendi.\n";
    } else {
        echo "ℹ️ 'session_token' sütunu zaten var.\n";
    }
} catch (Exception $e) {
    echo "Hata: " . $e->getMessage();
}
