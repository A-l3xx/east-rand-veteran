<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
portal_require_auth(['coach']);
$_SESSION['portal_notice'] = 'This module is no longer part of the Coach Portal.';
header('Location: ' . BASE_URL . '/coach/dashboard.php');
exit;
