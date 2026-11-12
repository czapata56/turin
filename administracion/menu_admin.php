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
                if($rol != 'admin'){
                    header('Location:../usuario/menu.php');
                }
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
    <link rel="stylesheet" href="css/style_admin.css">
    <title>VILLAS TURIN</title>
    <link rel="icon" href="../images/logo.ico">
    <link rel="manifest" href="../manifest.json">
</head>
</head>
<body>

    <header class="header">

        <section class="flex">

            <div id="menu-btn" class="fa-solid fa-bars"></div>

            <a href="#" class="logo">
                <img src="../img_user/<?php echo $imagenuser; ?>" alt="">
            </a>

            <nav class="navbar">
                <a href="../usuario/menu.php"><img src="../images/perfil.png"/>Usuario</a> 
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
            
            <a class="opcion" href="admin_reclamos.php">
                    <img src="../images/reclamos.png" alt="reclamos" />Administrar reclamos
            </a>
            <a class="opcion" href="admin_reservas_menu.php">
                    <img src="../images/reserva.png" alt="reserva" />Administrar reservas
            </a>
            <a class="opcion" href="admin_estados.php">
                    <img src="../images/estado.png" alt="estado de cuenta" />Administrar estado de cuenta
            </a>
            <a class="opcion" href="admin_documentos.php">
                    <img src="../images/informacion.png" alt="estado de resultados" />Documentos y avisos
            </a>
            <a class="opcion" href="admin_usuarios.php">
                    <img src="../images/perfil.png" alt="usuarios" />Usuarios
            </a>
        </section>

    </div>

    <footer class="footer">

        <div class="credit"><span>Junta directiva</span>
            | 2026-2027
        </div>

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