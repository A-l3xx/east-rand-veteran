
<?php
/**
 * RGPMS - Production Configuration
 * RG Trade and Projects
 *
 * Compatible with Hostinger and local XAMPP.
 * Store production passwords separately.
 */

// Detect local development environment.
$isLocal = in_array(
    $_SERVER['HTTP_HOST'] ?? '',
    ['localhost', '127.0.0.1', 'localhost:80', '127.0.0.1:80'],
    true
);

// Load optional production credentials.
$rgProduction = [];
$productionConfig = __DIR__ . '/production.php';

if (is_file($productionConfig)) {
    $settings = require $productionConfig;

    if (is_array($settings)) {
        $rgProduction = $settings;
    }
}

// Environment variable support.
function rg_config(string $key, string $fallback): string
{
    $value = getenv($key);

    return $value !== false ? $value : $fallback;
}

// Database configuration.
if ($isLocal) {
    $dbDefaults = [
        'host' => '127.0.0.1',
        'name' => 'rgpms',
        'user' => 'root',
        'pass' => '',
    ];
} else {
    $dbDefaults = [
        'host' => 'localhost',
        'name' => 'u227240790_RGPMS',
        'user' => 'u227240790_RGPMS',
        'pass' => 'Axel@Fon17',
    ];

    // Production credentials override defaults.
    $dbDefaults = array_merge(
        $dbDefaults,
        $rgProduction
    );
}

define('DB_HOST', rg_config(
    'RGPMS_DB_HOST',
    $dbDefaults['host']
));

define('DB_NAME', rg_config(
    'RGPMS_DB_NAME',
    $dbDefaults['name']
));

define('DB_USER', rg_config(
    'RGPMS_DB_USER',
    $dbDefaults['user']
));

define('DB_PASS', rg_config(
    'RGPMS_DB_PASS',
    $dbDefaults['pass']
));

// Automatic base URL detection.
if (!defined('BASE_URL')) {
    $docRoot = realpath(
        $_SERVER['DOCUMENT_ROOT'] ?? ''
    ) ?: '';

    $appRoot = realpath(dirname(__DIR__)) ?: '';

    $doc = str_replace('\\', '/', $docRoot);
    $app = str_replace('\\', '/', $appRoot);

    $base = '';
    $doc = rtrim($doc, '/');

    if (
        $doc !== '' &&
        $app !== '' &&
        (
            $app === $doc ||
            strncasecmp(
                $app,
                $doc . '/',
                strlen($doc) + 1
            ) === 0
        )
    ) {
        $base = substr($app, strlen($doc));
    }

    define('BASE_URL', rtrim($base, '/'));
}

// Application information.
define('APP_NAME', 'RG Trade and Projects');
define('APP_SYSTEM_NAME', 'RG PMS');
define('APP_CURRENCY', 'R');

// Company information.
define('COMPANY_PHONE', '079 706 1210');
define('COMPANY_EMAIL', 'goliathreba@gmail.com');
define(
    'COMPANY_ADDRESS',
    'Polokwane, Limpopo, South Africa'
);

// Upload configuration.
define(
    'UPLOAD_PHOTOS_DIR',
    __DIR__ . '/../uploads/photos'
);

define(
    'UPLOAD_DOCS_DIR',
    __DIR__ . '/../uploads/documents'
);

define('MAX_UPLOAD_SIZE', 8 * 1024 * 1024);

// Session configuration.
define('SESSION_NAME', 'rgpms_session');

// Timezone.
date_default_timezone_set('Africa/Johannesburg');
