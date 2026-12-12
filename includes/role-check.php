<?php
require_once __DIR__ . '/auth.php';
$allowedRoles = $allowedRoles ?? [];
portal_require_auth($allowedRoles ?: null);
