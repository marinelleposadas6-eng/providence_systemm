<?php
require '../config/session.php';
$_SESSION = [];
session_destroy();
header("Location: login.php?logout=success");
exit();
?>