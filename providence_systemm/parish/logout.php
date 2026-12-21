<?php
require '../config/session.php';
$_SESSION = [];
session_destroy();
header("Location: ../auth/login_parish.php?logout=success");
exit();
?>