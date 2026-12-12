<?php
date_default_timezone_set('America/Guatemala');

ini_set('display_errors', 0);
error_reporting(E_ALL);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$server_name = $_SERVER['SERVER_NAME'] ?? '';

if ($server_name === 'localhost' || $server_name === '192.168.0.101' || $server_name === '') {
    $host = "127.0.0.1";
    $user = "root";
    $pass = "";
} else {
    $host = "192.168.0.101";
    $user = "root";
    $pass = "";
}

$dbname = "turin";
$port   = 3306;

try {
    $conexion = mysqli_connect($host, $user, $pass, $dbname, $port);
    mysqli_set_charset($conexion, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    error_log("Error de conexión BD: " . $e->getMessage());
    http_response_code(500);
    exit("Error interno del servidor. Intente más tarde.");
}
