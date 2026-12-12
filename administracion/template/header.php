<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../db/db.php";

if (!isset($_SESSION['usuario']) || $_SESSION['usuario'] !== "ok") {
    header('Location: ../index.php');
    exit;
}

$nombreUsuario = $_SESSION["nombreUsuario"] ?? '';
$iduser = $_SESSION["iduser"] ?? 0;
$imagenuser = !empty($_SESSION["imagenuser"]) ? $_SESSION["imagenuser"] : 'default.png';
$rol = $_SESSION["rol"] ?? '';


if (strtolower(trim((string)$rol)) !== 'admin') {
    header('Location: ../usuario/menu.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/admin.css">
    <title>VILLAS TURIN</title>
    <link rel="icon" href="../images/logo.ico">
    <link rel="manifest" href="../manifest.json">
        <meta name="theme-color" content="#5a3c07">
</head>
<body>

    <header class="header">
        <section class="flex">
            <a class="home" href="menu_admin.php">
                <img src="../images/inicio.png" alt="Inicio" />
            </a>

            <a href="#" class="logo">
                <img src="../img_user/<?php echo htmlspecialchars($imagenuser, ENT_QUOTES, 'UTF-8'); ?>" alt="Perfil">
            </a>
        </section>
        
        <div id="pantalla-carga" class="pantalla-carga-global">
            <div class="spinner-contenedor-global">
                <div class="spinner-global"></div>
                <p id="texto-carga-global">Cargando...</p>
            </div>
        </div>
    </header>
    
    <div id="contenedor-notificaciones" class="notificacion-toast"></div>
