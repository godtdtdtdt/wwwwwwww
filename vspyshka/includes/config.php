<?php
// Настройки базы данных
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'practice_site');

// Настройки сайта
define('SITE_URL', 'http://vspyshka');
define('SITE_NAME', 'Фотоателье "ВСПЫШКА"');

// Включение отображения ошибок (для разработки)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Установка кодировки для подключения
ini_set('default_charset', 'utf8mb4');
?>