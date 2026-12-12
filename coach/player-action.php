<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

portal_require_auth(['coach']);
$_SESSION['portal_notice'] = 'Youth/Veteran category is selected by the player during membership registration and cannot be assigned from the Coach Portal.';
header('Location: ' . BASE_URL . '/coach/players.php');
exit;
