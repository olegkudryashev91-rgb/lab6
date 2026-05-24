<?php
session_start();

require_once __DIR__ . '/error_handler.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = 'localhost';
$user = 'root';
$password = 'root';          // для MAMP
$database = 'techstore_db';

try {
    $conn = new mysqli($host, $user, $password);
    $conn->query("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db($database);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    lab5_log_error('Ошибка подключения к БД', $exception->getMessage(), __FILE__, __LINE__);
    lab5_show_error_page('Ошибка подключения к базе данных', 'Не удалось подключиться к MySQL. Проверьте настройки в includes/config.php.');
    exit;
}

require_once __DIR__ . '/init_db.php';
?>
