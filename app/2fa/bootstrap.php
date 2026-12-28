<?php
declare(strict_types=1);

use App\TwoFactor\TwoFactorService;

$autoload = __DIR__ . '/../../vendor/autoload.php';
if (!file_exists($autoload)) {
    throw new RuntimeException(
        '2FA dependencies are not installed. Run "composer install" in the project root.'
    );
}
require_once $autoload;
require_once __DIR__ . '/../../config/database.php';

function tfa_service(): TwoFactorService
{
    static $svc = null;
    if ($svc instanceof TwoFactorService) {
        return $svc;
    }
    $config = require __DIR__ . '/../../config/2fa.php';
    $svc = new TwoFactorService(tfa_pdo(), $config);
    return $svc;
}

function tfa_configured(): bool
{
    $config = require __DIR__ . '/../../config/2fa.php';
    $key = (string)($config['encryption_key'] ?? '');
    if ($key === '') {
        return false;
    }
    $raw = base64_decode($key, true);
    return $raw !== false && strlen($raw) === 32;
}
