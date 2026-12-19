<?php
require 'lang.php';

$savedLang = $_SESSION['lang'] ?? 'en';
$_SESSION = [];
session_destroy();

session_start();
$_SESSION['lang'] = $savedLang;

header("Location: login.php");
exit;