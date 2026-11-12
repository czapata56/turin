<?php include ("db/db.php");
session_start();
if($_POST){

    $result= $conexion->query("SELECT * FROM usuarios WHERE usuario = '".$_POST["usuario"]."' AND contraseña = '".$_POST["contrasenia"]."' ");
    $nombre = "";
    $id_user = "";
    $imagen = "";
    $rol = "";
    $reset = "";
    foreach($result as $row){
        $nombre = $row['nombre'];
        $id_user = $row['id'];
        $imagen = $row['imagen'];
        $rol = $row['rol'];
        $reset = $row['reset'];
    }
    
    if($nombre == ""){
        $mensaje = "Usuario o contraseña invalidos";
    }else{
        $_SESSION['usuario']="ok";
        $_SESSION['nombreUsuario']= $nombre;
        $_SESSION['iduser']= $id_user;
        $_SESSION['imagenuser']= $imagen;
        $_SESSION['rol']= $rol;
        if($reset == 1){
            header('Location:../usuario/nueva_pass.php');
        }else{ 
            header('Location:../usuario/menu.php');
        }
    }
}
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/index.css">
    <title>VILLAS TURIN</title>
    <link rel="icon" href="images/logo.ico">
    <link rel="manifest" href="manifest.json">
</head>
<body>

    <div id="bloqueo-dispositivo" class="bloqueo-pantalla-global">
        <div class="bloqueo-tarjeta-central">
            <img src="images/telefono.png" alt="Celular obligatorio">
            <h2>Aplicación No Disponible</h2>
            <p>
                Por motivos de seguridad, comodidad y diseño adaptativo, este sistema está optimizado para su uso exclusivo en <strong>dispositivos móviles (Smartphones)</strong>.
            </p>
            <span class="bloqueo-badge-restriccion">
                Acceso Restringido
            </span>
        </div>
    </div>

    <div class="logo">
            <img src="images/icono_logo.png" alt="">
    </div>
    
    <div class="login-card">
        <h3>Ingresa tus credenciales</h3>

        <form class="login-form" action="" method="post">
            <input type="text" required name="usuario" maxlength="50" placeholder="Nombre de usuario" class="input">
            <input type="password"  required name="contrasenia" maxlength="50" placeholder="Contraseña" class="input">
            <button type="submit" value="Ingresar" name="submit">Iniciar sesion</button>
            <h4><?php echo $mensaje; ?></h4>
        </form>
    </div>

<script>
    //function verificarDispositivoMovil() {
    //const userAgent = navigator.userAgent || navigator.vendor || window.opera;
    //const pantallaBloqueo = document.getElementById('bloqueo-dispositivo');

    //const esMovilPorAgente = /android|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino/i.test(userAgent);
    
    //const anchoPantalla = window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth;
    //const esPantallaPequena = anchoPantalla <= 768; 

    //if (!esMovilPorAgente || !esPantallaPequena) {
        //pantallaBloqueo.style.display = 'flex';
        //document.body.classList.add('body-bloqueado');
        //} else {
            //pantallaBloqueo.style.display = 'none';
            //document.body.classList.remove('body-bloqueado');
        //}
    //}

    //document.addEventListener("DOMContentLoaded", verificarDispositivoMovil);
    //window.addEventListener("resize", verificarDispositivoMovil);

</script>

</body>
</html>