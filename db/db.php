<?php
date_default_timezone_set('America/Guatemala');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$server_name = isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : '';

if ($server_name == 'localhost' || $server_name == '192.168.0.101' || $server_name == '') {

    $host = "127.0.0.1"; 
} else {

    $host = "192.168.0.8"; 
}


$conexion = mysqli_connect($host, "root", "", "turin", 3306);
?>
