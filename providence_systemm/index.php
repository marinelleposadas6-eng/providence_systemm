<?php
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
header('Location: ' . ($base === '' ? '/auth/login.php' : $base . '/auth/login.php'));
exit();
