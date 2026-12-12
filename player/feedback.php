<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
portal_require_auth(['player']);
$_SESSION['portal_notice'] = 'Coach Feedback is no longer part of the Player Portal.';
header('Location: ' . BASE_URL . '/player/dashboard.php');
exit;
