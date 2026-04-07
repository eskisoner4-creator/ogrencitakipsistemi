<?php
/**
 * Admin - E-posta Logları
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'E-posta Logları';
$db = getDB();

$logs = $db->query("SELECT el.*, s.fullname as student_name 
                     FROM email_logs el 
                     JOIN students s ON el.student_id = s.id 
                     ORDER BY el.sent_at DESC 
                     LIMIT 100")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <span class="material-icons-round">email</span>
            E-posta Logları (son 100)
        </h2>
    </div>
    
    <?php if (empty($logs)): ?>
    <div class="empty-state">
        <span class="material-icons-round">mail_outline</span>
        <h3>E-posta logu bulunamadı</h3>
        <p>Henüz e-posta bildirimi gönderilmemiş.</p>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tarih</th>
                    <th>Öğrenci</th>
                    <th>Alıcı</th>
                    <th>Konu</th>
                    <th>Durum</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td style="white-space: nowrap;"><?= date('d.m.Y H:i', strtotime($log['sent_at'])) ?></td>
                    <td><?= e($log['student_name']) ?></td>
                    <td style="font-size: 0.8125rem;"><?= e($log['parent_email']) ?></td>
                    <td style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        <?= e($log['subject']) ?>
                    </td>
                    <td>
                        <span class="badge badge-<?= $log['status'] === 'sent' ? 'present' : ($log['status'] === 'demo' ? 'demo' : 'absent') ?>">
                            <?= $log['status'] === 'demo' ? 'Demo' : ($log['status'] === 'sent' ? 'Gönderildi' : 'Başarısız') ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
