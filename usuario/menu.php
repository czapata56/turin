<?php
    session_start();
    
    if(!isset($_SESSION['usuario'])){
        header('Location:../index.php');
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
    <link rel="stylesheet" href="css/style_user.css">
    <title>VILLAS TURIN</title>
    <link rel="icon" href="../images/logo.ico">
    <link rel="manifest" href="../manifest.json">
</head>
</head>
<body>

    <header class="header">
        <section class="flex">
            <div id="menu-btn" class="fa-solid fa-bars"></div>

            <a class="logo">
                <img src="../img_user/<?php echo $imagenuser; ?>" alt="">
            </a>
            <nav class="navbar">

                <a href="perfil.php"><img src="../images/perfil.png"/>Configuracion</a>
                <?php if($rol == 'admin'): ?>
                    <a href="../administracion/menu_admin.php"><img src="../images/administracion.png"/>Administracion</a> 
                <?php endif; ?>
                <a href="cerrar.php"><img src="../images/cerrar.png"/>Cerrar</a>

            </nav>

        </section>

        
        <div id="pantalla-carga" class="pantalla-carga-global">
            <div class="spinner-contenedor-global">
                <div class="spinner-global"></div>
                <p id="texto-carga-global">Cargando...</p>
            </div>
        </div>

    </header>


    <div class="contenido">
        <span class="message-count">Hola, <?php echo $nombreUsuario; ?></span>
        <section class="imagen_titulo">
            <img src="../images/icono_logo.png" alt="">
        </section>
        
        <section class="opciones">          
            
            <a class="opcion" href="reclamos.php">
                    <img src="../images/reclamos.png" alt="reclamos" />Reclamos y solicitudes
            </a>
            <a class="opcion" href="reservas.php">
                    <img src="../images/reserva.png" alt="reserva" />Reserva de amenidades
            </a>
            <a class="opcion" href="mis_pagos.php">
                    <img src="../images/estado.png" alt="estado de cuenta" />Estado de cuenta
            </a>
            <a class="opcion" href="informacion.php">
                    <img src="../images/informacion.png" alt="estado de resultados" />Informacion
            </a>
        </section>
    </div>

    <footer class="footer">
        <div class="credit"><span>Junta directiva</span>
            | 2026-2027</div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
        const pantallaCarga = document.getElementById("pantalla-carga");
        const textoCarga = document.getElementById("texto-carga-global");

        if (pantallaCarga) {
            pantallaCarga.classList.add("ocultar-global");
        }

        document.addEventListener("submit", function() {
            if (pantallaCarga && textoCarga) {
                textoCarga.textContent = "Procesando y subiendo... Por favor espera.";
                pantallaCarga.classList.remove("ocultar-global");
            }
        });

        document.addEventListener("click", function(e) {
            const enlace = e.target.closest("a");
            if (enlace && enlace.href && !enlace.href.startsWith("javascript") && !enlace.hash && enlace.target !== "_blank") {
                if (pantallaCarga && textoCarga) {
                    textoCarga.textContent = "Cargando...";
                    pantallaCarga.classList.remove("ocultar-global");
                }
            }
        });
    });
    </script>
    <script src="../js/script.js"></script>

</body>
</html>