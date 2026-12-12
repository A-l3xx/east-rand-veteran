<?php
require_once __DIR__ . '/../includes/auth.php';
portal_require_auth(['member']);
header('Location: ' . BASE_URL . '/portal/member/announcements.php');
exit;
