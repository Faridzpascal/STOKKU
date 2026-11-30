<?php

session_start();

$_SESSION = array();

// Mengakhiri Session
session_destroy();

// Kembali ke Halaman Login
header("Location: pages/login.php");
exit();

?>