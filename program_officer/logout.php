<?php
require '../config/session.php';
$_SESSION = [];
session_destroy();
header("Location: ../auth/login_program_officer.php");
exit();
?>
