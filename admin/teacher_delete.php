<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT fullname FROM teachers WHERE id = ?");
$stmt->execute([$id]);
$teacher = $stmt->fetch();

if ($teacher) {
    $db->prepare("DELETE FROM teachers WHERE id = ?")->execute([$id]);
    setFlash('success', "{$teacher['fullname']} silindi.");
} else {
    setFlash('error', 'Öğretmen bulunamadı.');
}

header('Location: teachers.php');
exit;
