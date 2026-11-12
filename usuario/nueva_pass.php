<?php include ("../db/db.php");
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

    if($_POST){
    $consulta= $conexion->query("UPDATE usuarios SET contraseña = '".$_POST["contrasenia"]."', reset=0 WHERE id = '".$iduser."' ");
    header('Location:../usuario/menu.php');
    }

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/index.css">
    <title>VILLAS TURIN</title>
    <link rel="icon" href="../images/logo.ico">
    <link rel="manifest" href="../manifest.json">
</head>
<body>

<div id="pantalla-carga" class="pantalla-carga-global">
        <div class="spinner-contenedor-global">
                <div class="spinner-global"></div>
                <p id="texto-carga-global">Cargando...</p>
            </div>
        </div>

    <div class="logo">
            <img src="../images/icono_logo.png" alt="">
    </div>
    
    <div class="login-card">
        <h3>Ingresa tu nueva contraseña</h3>

        <form class="login-form" action="" method="post">
            <input type="password"  required name="contrasenia" maxlength="50" placeholder="Contraseña" class="input">
            <button type="submit" value="Ingresar" name="submit">Guardar contraseña</button>
        </form>
    </div>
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
</body>
</html>