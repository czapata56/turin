<?php
include("template/header.php");
$mensaje_toast = ""; 

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_reclamos.php");
    exit();
}

$idQueja = intval($_GET['id']);

if (isset($_POST['actualizar_tramite'])) {
    $nuevoEstado = mysqli_real_escape_string($conexion, $_POST['nuevo_estado']);
    $comentario = mysqli_real_escape_string($conexion, $_POST['comentario']);


    $updateQueja = "UPDATE quejas SET estado = '$nuevoEstado' WHERE id = $idQueja";
    mysqli_query($conexion, $updateQueja);

    $insertComentario = "INSERT INTO comentarios (id, id_queja, id_usuario, comentario, fecha_registro) 
                         VALUES (NULL, $idQueja, $iduser, '$comentario', CURRENT_TIMESTAMP)";
    
    if(mysqli_query($conexion, $insertComentario)){
        $_SESSION['notificacion_exito'] = "Gestión actualizada correctamente.";
        
        if($nuevoEstado == 'Finalizada'){
            header("Location: admin_reclamos_gestion.php");
            exit();
        } else {
            header("Location: " . $_SERVER['PHP_SELF'] . "?id=" . $idQueja);
            exit();
        }
    } else {
        $_SESSION['notificacion_exito'] = "❌ Error de registro en el comentario";
        header("Location: " . $_SERVER['PHP_SELF'] . "?id=" . $idQueja);
        exit();
    }
}


$mensaje_toast = "";


if (isset($_SESSION['notificacion_exito'])) {
    $texto = $_SESSION['notificacion_exito'];

    $tipo_alerta = (strpos($texto, '❌') !== false) ? 'error' : 'exito';
    
    $mensaje_toast = "mostrarMensajeApp('$texto', '$tipo_alerta');";
    

    unset($_SESSION['notificacion_exito']);
}
$queryDetalle = "SELECT q.*, u.nombre, u.apellido FROM quejas q 
                 INNER JOIN usuarios u ON q.iduser = u.id 
                 WHERE q.id = $idQueja LIMIT 1";
$resultado = mysqli_query($conexion, $queryDetalle);
$queja = mysqli_fetch_assoc($resultado);

$queryComentarios = "SELECT c.*, u.nombre, u.apellido, u.rol FROM comentarios c 
                     INNER JOIN usuarios u ON c.id_usuario = u.id 
                     WHERE c.id_queja = $idQueja 
                     ORDER BY c.id DESC";
$resComentarios = mysqli_query($conexion, $queryComentarios);
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_reclamos_gestion.php">
            <img src="../images/regresar_cafe.png" alt="mas" />
        </a>
        <img src="../images/reclamos_cafe.png" alt="reclamos" />    
        <h2>Gestionar Trámite #<?php echo $queja['id']; ?></h2>
    </section>

    <div class="admin-contenedor">
        
        <div class="seccion-info">
            <h3>Datos del Solicitante y Trámite</h3>    
            <div class="campo-info"><span class="label-admin">Usuario:</span> <?php echo htmlspecialchars($queja['nombre'] . " " . $queja['apellido']); ?></div>
            <div class="campo-info"><span class="label-admin">Tipo:</span> <?php echo htmlspecialchars($queja['tipo'] ?? 'No especificado'); ?></div>
            <div class="campo-info"><span class="label-admin">Asunto:</span> <?php echo htmlspecialchars($queja['asunto']); ?></div>
            <div class="campo-info"><span class="label-admin">Descripción:</span> <?php echo nl2br(htmlspecialchars($queja['descripcion'])); ?></div>
            <div class="campo-info" style="text-align: center;">
                <span class="label-admin">Evidencia Adjunta:</span>
                <div class="detalle-grupo-foto">
                    <?php if(!empty($queja['fotografia'])): ?>
                    <img src="../imgup/<?php echo $queja['fotografia']; ?>" class="img-admin-view">
                    <?php else: ?>
                    <p>No se adjuntó imagen.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <br>
        <div class="seccion-info">
            <h3>Actualizar Estado y Agregar Comentario</h3>
            <form method="POST">
                <label class="label-admin">Cambiar Estado:</label>
                <select name="nuevo_estado" class="form-control" required>
                    <option value="Pendiente" <?php echo ($queja['estado'] == 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                    <option value="Proceso" <?php echo ($queja['estado'] == 'Proceso' || $queja['estado'] == 'Proceso') ? 'selected' : ''; ?>>Proceso</option>
                    <option value="Finalizada" <?php echo ($queja['estado'] == 'Finalizada') ? 'selected' : ''; ?>>Finalizada</option>
                </select>

                <label class="label-admin">Escribir un Comentario o Avance:</label>
                <textarea name="comentario" class="form-control" rows="4" placeholder="Escribe la respuesta que verá el usuario..." required></textarea>

                <button type="submit" name="actualizar_tramite" class="boton_comentario">
                    Guardar Avance
                </button>
            </form>
        </div>

        <div>
            <h2>Historial de Comentarios en la Gestión</h2>
            <div class="comentarios-scroll-box">
            <?php if(mysqli_num_rows($resComentarios) > 0): ?>
                <?php while($com = mysqli_fetch_assoc($resComentarios)): ?>
                    <div class="bloque-comentario" style="<?php echo ($com['rol'] == 'admin') ?>">
                        <div class="meta-comentario">
                            <span><?php echo htmlspecialchars($com['nombre'] . " " . $com['apellido']); ?> (<?php echo htmlspecialchars($com['rol']); ?>)</span>
                            <span><?php echo date("d/m/Y H:i", strtotime($com['fecha_registro'])); ?></span>
                        </div>
                        <p><?php echo nl2br(htmlspecialchars($com['comentario'])); ?></p>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color: #888; font-style: italic;">Aún no se han registrado comentarios para esta gestión.</p>
            <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const toast = document.getElementById('contenedor-notificaciones');

    function mostrarMensajeApp(texto, tipo) {
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;

        setTimeout(() => {

            toast.classList.remove('mostrar');
        }, 2000);
    }


    <?php if(!empty($mensaje_toast)) echo $mensaje_toast; ?>
});
</script>
<?php 
$conexion->close();
include("template/footer.php"); 
?>
