<?php
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vistas/pagina.php';
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
try {
    $cfg = require __DIR__ . '/../config/' . (is_file(__DIR__ . '/../config/config.php') ? 'config.php' : 'ejemplo.php');
    $pdo = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    (new App\Controlador(new App\ServicioRegalia(new App\RepositorioPDO($pdo))))->despachar((string)($_GET['r'] ?? 'inicio'));
} catch (DomainException $e) { http_response_code($e->getCode()); vista('error', ['m' => $e->getCode() . ' · ' . $e->getMessage()]); }
catch (Throwable $e) { error_log($e->getMessage()); http_response_code(500); vista('error', ['m' => '500 · No se realizaron cambios']); }
