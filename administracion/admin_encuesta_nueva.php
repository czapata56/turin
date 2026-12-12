<?php 
include("template/header.php"); 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_encuesta'])) {
    if (session_status() === PHP_SESSION_NONE) session_start();

    $titulo = trim($_POST['titulo'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $fecha_cierre = !empty($_POST['fecha_cierre']) ? $_POST['fecha_cierre'] : null;
    $opcionesRaw = $_POST['opciones'] ?? [];

    $opcionesLimpias = array();
    foreach ($opcionesRaw as $op) {
        $txt = trim($op);
        if ($txt !== '') $opcionesLimpias[] = $txt;
    }

    if ($titulo === '' || count($opcionesLimpias) < 2) {
        $_SESSION['notificacion_error'] = "Ingresa un título y al menos 2 opciones de respuesta.";
    } else {
        $colsEnc = array();
        $resColsE = mysqli_query($conexion, "SHOW COLUMNS FROM encuestas");
        if ($resColsE) {
            while ($c = mysqli_fetch_assoc($resColsE)) {
                $colsEnc[$c['Field']] = $c;
            }
        }

        $colTextoOp = 'texto_opcion';
        $resColsO = mysqli_query($conexion, "SHOW COLUMNS FROM encuesta_opciones");
        if ($resColsO) {
            while ($c = mysqli_fetch_assoc($resColsO)) {
                if (in_array($c['Field'], ['texto_opcion', 'opcion', 'nombre', 'descripcion'], true)) {
                    $colTextoOp = $c['Field'];
                    break;
                }
            }
        }

        mysqli_begin_transaction($conexion);
        try {
            $campos = ['titulo', 'estado'];
            $placeholders = ['?', "'Activa'"];
            $tipos = 's';
            $valores = [$titulo];

            if (isset($colsEnc['descripcion'])) {
                $campos[] = 'descripcion';
                $placeholders[] = '?';
                $tipos .= 's';
                $valores[] = $descripcion;
            }

            if (isset($colsEnc['fecha_cierre'])) {
                $campos[] = 'fecha_cierre';
                if ($fecha_cierre === null && strtoupper($colsEnc['fecha_cierre']['Null'] ?? '') === 'NO') {
                    $placeholders[] = 'NULL';
                } else {
                    $placeholders[] = '?';
                    $tipos .= 's';
                    $valores[] = $fecha_cierre;
                }
            }

            foreach (['id_usuario', 'iduser', 'creado_por'] as $colUser) {
                if (isset($colsEnc[$colUser])) {
                    $campos[] = $colUser;
                    $placeholders[] = '?';
                    $tipos .= 'i';
                    $valores[] = intval($_SESSION['iduser'] ?? 1);
                    break;
                }
            }

            $sqlEnc = "INSERT INTO encuestas (" . implode(', ', $campos) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmtEnc = $conexion->prepare($sqlEnc);
            if (!$stmtEnc) {
                throw new Exception("SQL Encuesta: " . $conexion->error);
            }

            $stmtEnc->bind_param($tipos, ...$valores);
            if (!$stmtEnc->execute()) {
                throw new Exception("Exec Encuesta: " . $stmtEnc->error);
            }
            $idEncuesta = $stmtEnc->insert_id;
            $stmtEnc->close();

            $sqlOp = "INSERT INTO encuesta_opciones (id_encuesta, `$colTextoOp`) VALUES (?, ?)";
            $stmtOp = $conexion->prepare($sqlOp);
            if (!$stmtOp) {
                throw new Exception("SQL Opciones: " . $conexion->error);
            }

            foreach ($opcionesLimpias as $opTxt) {
                $stmtOp->bind_param("is", $idEncuesta, $opTxt);
                if (!$stmtOp->execute()) {
                    throw new Exception("Exec Opciones: " . $stmtOp->error);
                }
            }
            $stmtOp->close();

            mysqli_commit($conexion);
            $_SESSION['notificacion_exito'] = "Encuesta publicada correctamente.";
        } catch (Exception $e) {
            mysqli_rollback($conexion);
            $_SESSION['notificacion_error'] = "Error al guardar (" . $e->getMessage() . ")";
        }
    }
    header("Location: admin_encuestas.php");
    exit();
}
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_encuestas.php">
            <img src="../images/regresar_cafe.png" alt="Volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Encuestas" />    
        <h2>Encuestas y Votaciones</h2>
    </section>

    <div class="admin-contenedor" style="margin-bottom: 18px;">
        <h3 style="margin-top: 0; color: var(--color-cafe);">Nueva Consulta Vecinal</h3>
        <form method="POST" id="formCrearEncuesta">
            <label class="label-admin" style="">Pregunta o Título:</label>
            <input type="text" name="titulo" class="form-control" placeholder="Ej: ¿Aprueba el cambio de horario de piscina?" required>

            <label class="label-admin">Descripción o Detalles (opcional):</label>
            <textarea name="descripcion" class="form-control" rows="2" placeholder="Contexto adicional para los vecinos..."></textarea>

            <label class="label-admin">Fecha Límite (opcional):</label>
            <input type="date" name="fecha_cierre" class="form-control">

            <label class="label-admin">Opciones de Respuesta (mínimo 2):</label>
            <div id="contenedorOpcionesEncuesta">
                <div class="fila-opcion-input">
                    <input type="text" name="opciones[]" placeholder="Opción 1 (Ej: Sí, estoy de acuerdo)" required>
                </div>
                <div class="fila-opcion-input">
                    <input type="text" name="opciones[]" placeholder="Opción 2 (Ej: No estoy de acuerdo)" required>
                </div>
            </div>

            <button type="button" id="btnAgregarOpcion" class="btn-agregar-op">Agregar otra opción</button>
            <button type="submit" name="crear_encuesta" class="btn-publicar-aviso">Publicar Votación</button>
        </form>
    </div>


</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toast = document.getElementById('contenedor-notificaciones');
    const pantallaCarga = document.getElementById('pantalla-carga');

    function mostrarMensajeApp(texto, tipo) {
        if (!toast || !texto) return;
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => { toast.classList.remove('mostrar'); }, 3500);
    }

    <?php 
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (isset($_SESSION['notificacion_exito'])): 
        $mEx = $_SESSION['notificacion_exito'];
        unset($_SESSION['notificacion_exito']); ?>
        mostrarMensajeApp(<?php echo json_encode($mEx); ?>, 'exito');
    <?php endif; ?>

    <?php if (isset($_SESSION['notificacion_error'])): 
        $mEr = $_SESSION['notificacion_error'];
        unset($_SESSION['notificacion_error']); ?>
        mostrarMensajeApp(<?php echo json_encode($mEr); ?>, 'error');
    <?php endif; ?>

    const contenedorOpciones = document.getElementById('contenedorOpcionesEncuesta');
    const btnAgregar = document.getElementById('btnAgregarOpcion');

    if (btnAgregar && contenedorOpciones) {
        btnAgregar.addEventListener('click', function() {
            const total = contenedorOpciones.querySelectorAll('.fila-opcion-input').length + 1;
            const fila = document.createElement('div');
            fila.className = 'fila-opcion-input';
            fila.innerHTML = `
                <input type="text" name="opciones[]" placeholder="Opción ${total}" required>
                <button type="button" class="btn-quitar-op" title="Quitar">✖</button>
            `;
            fila.querySelector('.btn-quitar-op').addEventListener('click', () => fila.remove());
            contenedorOpciones.appendChild(fila);
        });
    }

});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>