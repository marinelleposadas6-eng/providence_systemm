<?php
// Shared favicon (browser-tab logo). Include once inside <head>.
if (!function_exists('systemLogoPath')) {
    $fv_settings = __DIR__ . '/../config/settings_functions.php';
    if (is_file($fv_settings)) {
        require_once $fv_settings;
    }
}

$fv_logo = 'images/logo.png';
if (function_exists('systemLogoPath')) {
    try {
        $fv_maybe = systemLogoPath();
    } catch (\Throwable $e) {
        $fv_maybe = '';
    }
    if (is_string($fv_maybe) && trim($fv_maybe) !== '') {
        $fv_logo = trim($fv_maybe);
    }
}

$fv_dir = basename(dirname($_SERVER['PHP_SELF']));
$fv_prefix = in_array($fv_dir, array('auth', 'parish', 'program_officer'), true) ? '../' : '';
$fv_is_abs = (strpos($fv_logo, '//') !== false)
    || (isset($fv_logo[0]) && ($fv_logo[0] === '/' || $fv_logo[0] === '\\'));

$fv_file = __DIR__ . '/../' . ltrim(str_replace('\\', '/', $fv_logo), '/');
$fv_ver = is_file($fv_file) ? filemtime($fv_file) : time();
$fv_href = ($fv_is_abs ? '' : $fv_prefix) . $fv_logo . '?v=' . $fv_ver;
?>
    <link rel="icon" type="image/png" href="<?php echo htmlspecialchars($fv_href); ?>">
    <link rel="shortcut icon" href="<?php echo htmlspecialchars($fv_href); ?>">
    <link rel="apple-touch-icon" href="<?php echo htmlspecialchars($fv_href); ?>">
