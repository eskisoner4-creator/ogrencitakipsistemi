<?php
require_once __DIR__ . '/../config/database.php';

$db = getDB();
$grades = [9, 10, 11, 12];
$sections = ['A', 'B', 'C', 'D', 'E', 'F'];
$addedCount = 0;

foreach ($grades as $grade) {
    foreach ($sections as $section) {
        $className = $grade . '-' . $section;
        
        // Zaten var mı kontrol et
        $check = $db->prepare("SELECT id FROM classes WHERE name = ?");
        $check->execute([$className]);
        
        if (!$check->fetch()) {
            $db->prepare("INSERT INTO classes (name) VALUES (?)")->execute([$className]);
            $addedCount++;
        }
    }
}

echo "✅ Toplam $addedCount adet sınıf başarıyla eklendi!\n";
