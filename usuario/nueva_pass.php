<?php
session_start();
require_once "../db/db.php";

if (!isset($_SESSION['usuario']) || $_SESSION['usuario'] !== "ok" || !isset($_SESSION['iduser'])) {
    header('Location: ../index.php');
    exit;
}

$iduser = (int)$_SESSION["iduser"];
$mensaje = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nuevaPass = $_POST["contrasenia"] ?? '';

    if (strlen($nuevaPass) < 6) {
        $mensaje = "La contraseña debe tener al menos 6 caracteres.";
    } else {
        $passEncriptada = password_hash($nuevaPass, PASSWORD_DEFAULT);

        $stmt = $conexion->prepare("UPDATE usuarios SET contrasena = ?, reset = 0 WHERE id = ?");
        $stmt->bind_param("si", $passEncriptada, $iduser);
        
        if ($stmt->execute()) {
            $stmt->close();
            $conexion->close();
            header('Location: menu.php');
            exit;
        } else {
            $mensaje = "Error al guardar la contraseña. Intenta de nuevo.";
            $stmt->close();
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
        <img src="../images/icono_logo.png" alt="Logo Villas Turin">
    </div>
    
    <div class="login-card">
        <h3>Ingresa tu nueva contraseña</h3>

        <form class="login-form" action="" method="post">
            <input type="password" required minlength="6" name="contrasenia" maxlength="50" placeholder="Nueva contraseña (mín. 6 caracteres)" class="input" autocomplete="new-password">
            <button type="submit" value="Ingresar" name="submit">Guardar contraseña</button>
            <?php if ($mensaje !== ""): ?>
                <h4><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></h4>
            <?php endif; ?>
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
