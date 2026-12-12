<?php
include("template/header.php");

$resCasas = mysqli_query($conexion, "SELECT id, casa, eje FROM casas ORDER BY eje ASC, casa ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $telefono = intval($_POST['telefono'] ?? 0);
    $correo = trim($_POST['correo'] ?? '');
    $usuario = trim($_POST['usuario'] ?? '');
    $id_casa = intval($_POST['id_casa'] ?? 0);
    $rolNuevo = trim($_POST['rol'] ?? 'user');
    $claveInicial = trim($_POST['contrasena'] ?? '123456');

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if ($nombre === '' || $usuario === '' || $id_casa <= 0) {
        $_SESSION['notificacion_error'] = "Nombre, usuario y casa son obligatorios.";
        header("Location: crear_usuario.php");
        exit();
    }

    if (!in_array($rolNuevo, ['user', 'admin'], true)) {
        $rolNuevo = 'user';
    }

    if (strlen($claveInicial) < 6) {
        $_SESSION['notificacion_error'] = "La contraseña inicial debe tener al menos 6 caracteres.";
        header("Location: crear_usuario.php");
        exit();
    }

    $stmtCheck = $conexion->prepare("SELECT id FROM usuarios WHERE usuario = ? LIMIT 1");
    $stmtCheck->bind_param("s", $usuario);
    $stmtCheck->execute();
    $stmtCheck->store_result();

    if ($stmtCheck->num_rows > 0) {
        $stmtCheck->close();
        $_SESSION['notificacion_error'] = "El usuario '" . htmlspecialchars($usuario, ENT_QUOTES, 'UTF-8') . "' ya existe.";
        header("Location: crear_usuario.php");
        exit();
    }
    $stmtCheck->close();

    $passEncriptada = password_hash($claveInicial, PASSWORD_DEFAULT);
    $imagenDefault = "ninguna.png";
    $informacion = "0";
    $reset = "1";

    $stmtInsert = $conexion->prepare(
        "INSERT INTO usuarios (nombre, apellido, telefono, contrasena, correo, usuario, id_casa, imagen, informacion, reset, rol) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmtInsert->bind_param(
        "ssisssissss",
        $nombre,
        $apellido,
        $telefono,
        $passEncriptada,
        $correo,
        $usuario,
        $id_casa,
        $imagenDefault,
        $informacion,
        $reset,
        $rolNuevo
    );

    if ($stmtInsert->execute()) {
        $stmtInsert->close();
        $_SESSION['notificacion_exito'] = "Usuario creado correctamente.";
        header("Location: admin_usuarios.php");
        exit();
    } else {
        $stmtInsert->close();
        $_SESSION['notificacion_error'] = "Error al crear el usuario.";
        header("Location: crear_usuario.php");
        exit();
    }
}
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_usuarios.php">
            <img src="../images/regresar_cafe.png" alt="Regresar" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Nuevo usuario" />    
        <h2>Crear Nuevo Usuario</h2>
    </section>

    <div class="tabla-contenedor">
        <h4>Datos del Usuario</h4>

        <form action="crear_usuario.php" method="POST" style="display: flex; flex-direction: column; gap: 14px; margin-top: 15px;">
            
            <div>
                <label for="nombre" style="display: block; font-weight: bold; margin-bottom: 5px;">Nombre *</label>
                <input type="text" id="nombre" name="nombre" required maxlength="200" placeholder="Ej. Juan" class="input-buscar-tabla" style="width: 100%; box-sizing: border-box; margin-bottom: -5px;">
            </div>

            <div>
                <label for="apellido" style="display: block; font-weight: bold; margin-bottom: 5px;">Apellido *</label>
                <input type="text" id="apellido" name="apellido" required maxlength="200" placeholder="Ej. Pérez" class="input-buscar-tabla" style="width: 100%; box-sizing: border-box;margin-bottom: -5px;">
            </div>

            <div>
                <label for="telefono" style="display: block; font-weight: bold; margin-bottom: 5px;">Teléfono *</label>
                <input type="number" id="telefono" name="telefono" required placeholder="Ej. 55443322" class="input-buscar-tabla" style="width: 100%; box-sizing: border-box;margin-bottom: -5px;">
            </div>

            <div>
                <label for="correo" style="display: block; font-weight: bold; margin-bottom: 5px;">Correo electrónico *</label>
                <input type="email" id="correo" name="correo" required maxlength="200" placeholder="Ej. vecino@gmail.com" class="input-buscar-tabla" style="width: 100%; box-sizing: border-box;margin-bottom: -5px;">
            </div>

            <div>
                <label for="id_casa" style="display: block; font-weight: bold; margin-bottom: 5px;">Casa asignada *</label>
                <select id="id_casa" name="id_casa" required class="input-buscar-tabla" style="width: 100%; box-sizing: border-box;margin-bottom: -5px;">
                    <option value="">-- Selecciona una casa --</option>
                    <?php if ($resCasas && mysqli_num_rows($resCasas) > 0): ?>
                        <?php while ($casa = mysqli_fetch_assoc($resCasas)): ?>
                            <option value="<?php echo (int)$casa['id']; ?>">
                                Eje <?php echo (int)$casa['eje']; ?> - Casa <?php echo (int)$casa['casa']; ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div>
                <label for="usuario" style="display: block; font-weight: bold; margin-bottom: 5px;">Usuario de acceso *</label>
                <input type="text" id="usuario" name="usuario" required maxlength="25" placeholder="Ej. casa15" class="input-buscar-tabla" style="width: 100%; box-sizing: border-box;margin-bottom: -5px;" autocomplete="off">
            </div>

            <div>
                <label for="rol" style="display: block; font-weight: bold; margin-bottom: 5px;">Rol en el sistema *</label>
                <select id="rol" name="rol" required class="input-buscar-tabla" style="width: 100%; box-sizing: border-box;margin-bottom: -5px;">
                    <option value="user" selected>Usuario (Residente)</option>
                    <option value="admin">Administrador</option>
                </select>
            </div>

            <div>
                <label for="contrasena" style="display: block; font-weight: bold; margin-bottom: 5px;">Contraseña temporal *</label>
                <input type="text" id="contrasena" name="contrasena" required minlength="6" maxlength="50" value="123456" class="input-buscar-tabla" style="width: 100%; box-sizing: border-box;margin-bottom: -5px;">
                <small style="color: #6c757d; display: block; margin-top: 4px;margin-bottom: -5px;">
                    El usuario deberá cambiar esta contraseña la primera vez que inicie sesión.
                </small>
            </div>

            <button type="submit" class="btn-gestionar-pago" style="width: 100%; padding: 12px; font-size: 12px; border: none; cursor: pointer; margin-top: 10px;">
                Guardar Usuario
            </button>
        </form>
    </div>
</div>

<?php include("template/footer.php"); ?>
