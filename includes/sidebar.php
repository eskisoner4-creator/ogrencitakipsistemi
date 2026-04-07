<?php
$role = $currentUser['role'] ?? 'admin';
$basePath = '/site/' . $role;
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <span class="material-icons-round logo-icon">school</span>
            <span class="logo-text">ÖTS</span>
        </div>
        <button class="sidebar-close" id="sidebarClose" aria-label="Kapat">
            <span class="material-icons-round">close</span>
        </button>
    </div>
    
    <nav class="sidebar-nav">
        <?php if ($role === 'admin'): ?>
        <!-- ========== ADMIN MENÜSÜ ========== -->
        <div class="nav-section">
            <span class="nav-section-title">Ana Menü</span>
            <a href="/site/admin/dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <span class="material-icons-round">dashboard</span>
                <span>Gösterge Paneli</span>
            </a>
        </div>
        <div class="nav-section">
            <span class="nav-section-title">Yönetim</span>
            <a href="/site/admin/students.php" class="nav-link <?= in_array($currentPage, ['students','student_add','student_edit']) ? 'active' : '' ?>">
                <span class="material-icons-round">people</span>
                <span>Öğrenciler</span>
            </a>
            <a href="/site/admin/teachers.php" class="nav-link <?= in_array($currentPage, ['teachers','teacher_add','teacher_edit']) ? 'active' : '' ?>">
                <span class="material-icons-round">person</span>
                <span>Öğretmenler</span>
            </a>
            <a href="/site/admin/classes.php" class="nav-link <?= in_array($currentPage, ['classes','class_add']) ? 'active' : '' ?>">
                <span class="material-icons-round">class</span>
                <span>Sınıflar</span>
            </a>
            <a href="/site/admin/lessons.php" class="nav-link <?= in_array($currentPage, ['lessons','lesson_add']) ? 'active' : '' ?>">
                <span class="material-icons-round">schedule</span>
                <span>Ders Saatleri</span>
            </a>
        </div>
        <div class="nav-section">
            <span class="nav-section-title">Öğretmen İşlevleri</span>
            <a href="/site/teacher/scan.php" class="nav-link <?= $currentPage === 'scan' ? 'active' : '' ?>">
                <span class="material-icons-round">qr_code_scanner</span>
                <span>QR Okut</span>
            </a>
            <a href="/site/teacher/manual.php" class="nav-link <?= $currentPage === 'manual' ? 'active' : '' ?>">
                <span class="material-icons-round">checklist</span>
                <span>Manuel Yoklama</span>
            </a>
            <a href="/site/teacher/attendance.php" class="nav-link <?= $currentPage === 'attendance' ? 'active' : '' ?>">
                <span class="material-icons-round">fact_check</span>
                <span>Yoklama Geçmişi</span>
            </a>
        </div>
        <div class="nav-section">
            <span class="nav-section-title">QR & Raporlar</span>
            <a href="/site/admin/qrcodes.php" class="nav-link <?= $currentPage === 'qrcodes' ? 'active' : '' ?>">
                <span class="material-icons-round">qr_code_2</span>
                <span>QR Kodları</span>
            </a>
            <a href="/site/admin/reports.php" class="nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>">
                <span class="material-icons-round">assessment</span>
                <span>Raporlar</span>
            </a>
            <a href="/site/admin/email_logs.php" class="nav-link <?= $currentPage === 'email_logs' ? 'active' : '' ?>">
                <span class="material-icons-round">email</span>
                <span>E-posta Logları</span>
            </a>
        </div>
        
        <?php elseif ($role === 'teacher'): ?>
        <!-- ========== ÖĞRETMEN MENÜSÜ ========== -->
        <div class="nav-section">
            <span class="nav-section-title">Ana Menü</span>
            <a href="/site/teacher/dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <span class="material-icons-round">dashboard</span>
                <span>Gösterge Paneli</span>
            </a>
        </div>
        <div class="nav-section">
            <span class="nav-section-title">Yoklama</span>
            <a href="/site/teacher/scan.php" class="nav-link <?= $currentPage === 'scan' ? 'active' : '' ?>">
                <span class="material-icons-round">qr_code_scanner</span>
                <span>QR Okut</span>
            </a>
            <a href="/site/teacher/manual.php" class="nav-link <?= $currentPage === 'manual' ? 'active' : '' ?>">
                <span class="material-icons-round">checklist</span>
                <span>Manuel Yoklama</span>
            </a>
            <a href="/site/teacher/attendance.php" class="nav-link <?= $currentPage === 'attendance' ? 'active' : '' ?>">
                <span class="material-icons-round">fact_check</span>
                <span>Yoklama Geçmişi</span>
            </a>
        </div>
        
        <?php elseif ($role === 'student'): ?>
        <!-- ========== ÖĞRENCİ MENÜSÜ ========== -->
        <div class="nav-section">
            <span class="nav-section-title">Ana Menü</span>
            <a href="/site/student/dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <span class="material-icons-round">dashboard</span>
                <span>Gösterge Paneli</span>
            </a>
            
            <a href="/site/student/scan_teacher.php" class="nav-link <?= $currentPage === 'scan_teacher' ? 'active' : '' ?>" style="color: var(--accent-green);">
                <span class="material-icons-round">qr_code_scanner</span>
                <span style="font-weight: 600;">Derse Katıl (QR)</span>
            </a>
        </div>
        <div class="nav-section">
            <span class="nav-section-title">Bilgilerim</span>
            <a href="/site/student/my_qr.php" class="nav-link <?= $currentPage === 'my_qr' ? 'active' : '' ?>">
                <span class="material-icons-round">qr_code_2</span>
                <span>QR Kodum</span>
            </a>
            <a href="/site/student/my_attendance.php" class="nav-link <?= $currentPage === 'my_attendance' ? 'active' : '' ?>">
                <span class="material-icons-round">fact_check</span>
                <span>Yoklama Geçmişim</span>
            </a>
            <a href="/site/student/profile.php" class="nav-link <?= $currentPage === 'profile' ? 'active' : '' ?>">
                <span class="material-icons-round">account_circle</span>
                <span>Profilim</span>
            </a>
        </div>
        <?php endif; ?>
    </nav>
    
    <div class="sidebar-footer">
        <div class="sidebar-footer-info">
            <span class="material-icons-round">info</span>
            <span>v<?= APP_VERSION ?></span>
        </div>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
