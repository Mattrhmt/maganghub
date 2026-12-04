<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/inc/config.php';

$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
