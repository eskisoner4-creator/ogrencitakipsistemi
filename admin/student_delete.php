<?php
/**
 * Admin - Öğrenci Silme
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT fullname FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if ($student) {
    $del = $db->prepare("DELETE FROM students WHERE id = ?");
    $del->execute([$id]);
    setFlash('success', "{$student['fullname']} silindi.");
} else {
    setFlash('error', 'Öğrenci bulunamadı.');
}

header('Location: students.php');
exit;
