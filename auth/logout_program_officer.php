<?php
require '../config/session.php';
$_SESSION = [];
session_destroy();
header("Location: login_program_officer.php");
exit();
?>
