<?php
// Корректно останавливает портативный MySQL.
$port = $argv[1] ?? '3307';

try {
    $pdo = new PDO("mysql:host=127.0.0.1;port={$port}", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('SHUTDOWN');
} catch (Throwable $e) {
    // сервер уже остановлен или завершает работу
}
