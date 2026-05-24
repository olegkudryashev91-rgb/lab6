<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
unset($_SESSION['user_id']);
session_regenerate_id(true);
flash_set('Вы вышли из аккаунта.');
header('Location: ../index.php');
exit;
?>
