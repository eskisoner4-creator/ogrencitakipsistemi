<?php
require_once __DIR__ . '/../config/app.php';
session_destroy();
header('Location: /site/auth/login.php');
exit;
