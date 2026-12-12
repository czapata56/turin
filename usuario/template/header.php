<?php
include ("../db/db.php");
    session_start();
    if(!isset($_SESSION['usuario'])){
        header('Location:../../index.php');
    }else{
        if($_SESSION['usuario']=="ok"){
            $nombreUsuario=$_SESSION["nombreUsuario"];
            $iduser=$_SESSION["iduser"];
            $imagenuser=$_SESSION["imagenuser"];
            $rol=$_SESSION["rol"];
        }
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/usuarios.css">
    <title>VILLAS TURIN</title>
    <link rel="icon" href="../images/logo.ico">
    <link rel="manifest" href="../../manifest.json">
    <meta name="theme-color" content="#253022">
</head>
</head>
<body>

    <header class="header">

        <section class="flex">
            <a class="home" href="menu.php">
                    <img src="../images/inicio.png" alt="mas" />
            </a>
            <a class="logo">
                <img src="../img_user/<?php echo $imagenuser; ?>" alt="">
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