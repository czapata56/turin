<?php
session_start();
require_once "db/db.php";

$mensaje = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $contrasenia = $_POST['contrasenia'] ?? '';

    if ($usuario !== '' && $contrasenia !== '') {

        $stmt = $conexion->prepare("SELECT id, nombre, imagen, rol, reset, contrasena FROM usuarios WHERE usuario = ? LIMIT 1");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $passGuardada = $row['contrasena'];
            $loginValido = false;

            if (password_verify($contrasenia, $passGuardada)) {
                $loginValido = true;
            } elseif ($contrasenia === $passGuardada) {
                $loginValido = true;
                $nuevoHash = password_hash($contrasenia, PASSWORD_DEFAULT);
                $upd = $conexion->prepare("UPDATE usuarios SET contrasena = ? WHERE id = ?");
                $upd->bind_param("si", $nuevoHash, $row['id']);
                $upd->execute();
                $upd->close();
            }

            if ($loginValido) {
                session_regenerate_id(true);

                $_SESSION['usuario'] = "ok";
                $_SESSION['nombreUsuario'] = $row['nombre'];
                $_SESSION['iduser'] = $row['id'];
                $_SESSION['imagenuser'] = $row['imagen'];
                $_SESSION['rol'] = $row['rol'];

                $stmt->close();
                $conexion->close();

                if ((int)$row['reset'] === 1) {
                    header('Location: usuario/nueva_pass.php');
                } else {
                    header('Location: usuario/menu.php');
                }
                exit;
            }
        }
        $stmt->close();
    }
    $mensaje = "Usuario o contraseña inválidos";
}
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#253022">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="images/icono_logo.png">
    <link rel="stylesheet" href="css/index.css">
    <title>VILLAS TURIN</title>
    <link rel="icon" href="images/logo.ico">
    <link rel="manifest" href="manifest.json">
</head>
<body>

    <div class="logo">
        <img src="images/icono_logo.png" alt="Logo Villas Turin">
    </div>
    
    <div class="login-card">
        <h3>Ingresa tus credenciales</h3>

        <form class="login-form" action="" method="post">
            <input type="text" required name="usuario" maxlength="50" placeholder="Nombre de usuario" class="input" autocomplete="username">
            <input type="password" required name="contrasenia" maxlength="50" placeholder="Contraseña" class="input" autocomplete="current-password">
            <button type="submit" value="Ingresar" name="submit">Iniciar sesión</button>
            <?php if ($mensaje !== ""): ?>
                <h4><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></h4>
            <?php endif; ?>
        </form>
    </div>

    <div id="modalInstalarPWA" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.58); z-index: 10000; align-items: flex-end; justify-content: center; padding: 15px;">
        <div style="background: #ffffff; border: 2px solid #253022; border-radius: 16px; width: 100%; max-width: 380px; padding: 18px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); text-align: center; margin-bottom: 10px;">
            <img src="images/icono_logo.png" alt="Villas Turín" style="width: 68px; height: auto; margin-bottom: 6px;">
            <h3 style="margin: 0 0 6px 0; color: #253022; font-size: 17px;">Instalar App Villas Turín</h3>
            <p id="textoInstalarPWA" style="margin: 0 0 14px 0; color: #555; font-size: 13px; line-height: 1.4;">
                Agrégala a tu pantalla de inicio para entrar más rápido, recibir avisos y consultar tus pagos como una app nativa.
            </p>

            <div id="instruccionesIOS" style="display: none; background: #f6f8f5; border: 1px dashed #253022; border-radius: 10px; padding: 10px; margin-bottom: 14px; font-size: 12px; color: #253022; text-align: left; line-height: 1.5;">
                <strong>Para instalar en iPhone / iPad:</strong><br>
                1- Toca el ícono <strong>Compartir</strong> (cuadro con flecha hacia arriba) en la barra de Safari.<br>
                2- Desliza y selecciona <strong>"Agregar a pantalla de inicio"</strong>.
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="button" id="btnCerrarPWA" style="flex: 1; background: #e9e4da; color: #333; border: none; padding: 11px; border-radius: 10px; font-weight: bold; font-size: 13px; cursor: pointer;">
                    Ahora no
                </button>
                <button type="button" id="btnConfirmarInstalarPWA" style="flex: 1.3; background: #253022; color: #fff; border: none; padding: 11px; border-radius: 10px; font-weight: bold; font-size: 13px; cursor: pointer;">
                    Instalar ahora
                </button>
            </div>
        </div>
    </div>

    <script src="js/pwa_install.js"></script>
</body>
</html>
