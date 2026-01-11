<?php
require_once __DIR__ . '/config.php';

session_unset();
session_destroy();
session_start();
$_SESSION['flash']['success'] = 'Ai ieșit din dbOS.';
header('Location: index.php');
