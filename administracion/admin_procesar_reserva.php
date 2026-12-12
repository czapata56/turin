<?php 
include("template/header.php"); 

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_reservas.php");
    exit();
}

$id_reserva = intval($_GET['id']);

$stmtDet = $conexion->prepare(
    "SELECT r.*, a.nombre AS lugar, u.nombre, u.apellido, u.id_casa, c.casa AS numero_propiedad, c.eje AS eje
     FROM reservas r
     INNER JOIN amenidades a ON r.amenidad_id = a.id
     INNER JOIN usuarios u ON r.id_user = u.id
     LEFT JOIN casas c ON u.id_casa = c.id
     WHERE r.id = ? LIMIT 1"
);
$stmtDet->bind_param("i", $id_reserva);
$stmtDet->execute();
$reserva = $stmtDet->get_result()->fetch_assoc();
$stmtDet->close();

if (!$reserva) {
    header("Location: admin_reservas.php");
    exit();
}

$stmtChoque = $conexion->prepare(
    "SELECT id FROM reservas 
     WHERE amenidad_id = ? 
       AND fecha_reserva = ? 
       AND id != ? 
       AND estado IN ('Por Pagar', 'Autorizada', 'En Curso', 'Aprobada', 'Confirmado')
       AND (? < hora_fin AND ? > hora_inicio)
     LIMIT 1"
);
$stmtChoque->bind_param(
    "isiss",
    $reserva['amenidad_id'],
    $reserva['fecha_reserva'],
    $id_reserva,
    $reserva['hora_inicio'],
    $reserva['hora_fin']
);
$stmtChoque->execute();
$hayConflicto = ($stmtChoque->get_result()->num_rows > 0);
$stmtChoque->close();

if (isset($_POST['procesar_aprobacion'])) {
    if (session_status() === PHP_SESSION_NONE) session_start();

    if ($hayConflicto) {
        $_SESSION['notificacion_error'] = "No se puede autorizar: ya existe otra reserva aprobada en ese horario.";
        header("Location: admin_procesar_reserva.php?id=" . $id_reserva);
        exit();
    }

    $monto = floatval($_POST['monto_cobro'] ?? 0);
    if ($monto < 0) {
        $_SESSION['notificacion_error'] = "El monto no puede ser negativo.";
        header("Location: admin_procesar_reserva.php?id=" . $id_reserva);
        exit();
    }

    if ($monto == 0) {
        $stmtGratis = $conexion->prepare("UPDATE reservas SET estado = 'Confirmado' WHERE id = ?");
        $stmtGratis->bind_param("i", $id_reserva);
        
        if ($stmtGratis->execute()) {
            $stmtGratis->close();
            $_SESSION['notificacion_exito'] = "Reserva gratuita autorizada directamente.";
            header("Location: admin_reservas.php");
            exit();
        }
        $stmtGratis->close();
        $_SESSION['notificacion_error'] = "Error al autorizar la reserva.";
        header("Location: admin_procesar_reserva.php?id=" . $id_reserva);
        exit();
    }

    $id_casa = intval($reserva['id_casa']);
    $concepto = "CUOTA POR RESERVA DE AMENIDAD (ID RESERVA: #" . $id_reserva . ")";

    mysqli_begin_transaction($conexion);

    try {
        $stmtCobro = $conexion->prepare(
            "INSERT INTO estados (id_asunto, cantidad, estado, documento, descripcion, id_casa) 
             VALUES (NULL, ?, 'Pendiente', 'ninguno', ?, ?)"
        );
        $stmtCobro->bind_param("dsi", $monto, $concepto, $id_casa);
        $stmtCobro->execute();
        $id_cobro_nuevo = $stmtCobro->insert_id;
        $stmtCobro->close();

        $stmtUpd = $conexion->prepare("UPDATE reservas SET estado = 'Por Pagar', id_estado_cobro = ? WHERE id = ?");
        $stmtUpd->bind_param("ii", $id_cobro_nuevo, $id_reserva);
        $stmtUpd->execute();
        $stmtUpd->close();

        mysqli_commit($conexion);
        $_SESSION['notificacion_exito'] = "Cobro generado con éxito.";
        header("Location: admin_reservas.php");
        exit();
    } catch (Exception $e) {
        mysqli_rollback($conexion);
        error_log("Error al aprobar reserva #$id_reserva: " . $e->getMessage());
        $_SESSION['notificacion_error'] = "Ocurrió un error al generar el cobro.";
        header("Location: admin_procesar_reserva.php?id=" . $id_reserva);
        exit();
    }
}

if (isset($_POST['procesar_rechazo'])) {
    if (session_status() === PHP_SESSION_NONE) session_start();

    $stmtRechazo = $conexion->prepare("UPDATE reservas SET estado = 'Cancelado' WHERE id = ?");
    $stmtRechazo->bind_param("i", $id_reserva);
    
    if ($stmtRechazo->execute()) {
        $stmtRechazo->close();
        $_SESSION['notificacion_exito'] = "Solicitud de reserva rechazada.";
        header("Location: admin_reservas.php");
        exit();
    }
    $stmtRechazo->close();
}
?>


<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_reservas.php">
            <img src="../images/regresar_cafe.png" alt="Regresar" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Dictamen" />   
        <h2>Dictamen de Reserva</h2>
    </section>

    <div class="tarjeta-reserva">
        <h3>Detalles del Alquiler</h3>

        <?php if ($hayConflicto): ?>
            <div style="background: var(--color-claro); color: var(--color-cafe); padding: 12px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; font-weight: bold;">
                Atención: Ya existe otra reserva aprobada o por pagar para esta amenidad en este mismo horario. Se recomienda rechazar esta solicitud.
            </div>
        <?php endif; ?>
        
        <div class="info-grupo">
            <span class="info-label">Vecino Solicitante:</span>
            <div class="info-valor">
                <strong><?php echo htmlspecialchars($reserva['nombre'] . ' ' . $reserva['apellido'], ENT_QUOTES, 'UTF-8'); ?></strong> 
                (Casa #<?php echo htmlspecialchars($reserva['numero_propiedad'] ?? 'S/N', ENT_QUOTES, 'UTF-8'); ?> Eje <?php echo htmlspecialchars($reserva['eje'] ?? 'S/N', ENT_QUOTES, 'UTF-8'); ?>)
            </div>
        </div>

        <div class="info-grupo">
            <span class="info-label">Área / Amenidad Común:</span>
            <div class="info-valor"><?php echo htmlspecialchars($reserva['lugar'], ENT_QUOTES, 'UTF-8'); ?></div>
        </div>

        <div class="info-grupo">
            <span class="info-label">Fecha y Horario:</span>
            <div class="info-valor">
                <?php echo date("d/m/Y", strtotime($reserva['fecha_reserva'])); ?> | 
                <?php echo substr($reserva['hora_inicio'], 0, 5) . " a " . substr($reserva['hora_fin'], 0, 5); ?>
            </div>
        </div>

        <?php if (!$hayConflicto): ?>
            <form method="POST">
                <label class="info-label">Fijar Costo de Alquiler (Q.):</label>
                <input type="number" step="0.01" name="monto_cobro" class="input-monto-completo" placeholder="0.00 (Gratis)" required min="0">
                <small style="display: block; color: #666; margin-top: 8px; margin-bottom: 12px;">
                    Si ingresas 0.00, la reserva se autorizará directamente sin generar cobro.
                </small>
                
                <button type="submit" name="procesar_aprobacion" class="btn-autorizar">
                    Autorizar Reserva
                </button>
            </form>
        <?php endif; ?>

        <button type="button" id="btnAbrirModalRechazo" class="btn-rechazar">
            Rechazar Solicitud
        </button>
    </div>
</div>

<div id="modalConfirmarRechazo" class="modal-confirm-overlay">
    <div class="modal-confirm-card">
        <span style="font-size: 32px; display: block; margin-bottom: 6px;">Rechazar</span>
        <h3 style="margin: 0 0 6px 0; color: var(--color-cafe); font-size: 17px;">¿Rechazar solicitud?</h3>
        <p style="margin: 0; color: #555; font-size: 13px; line-height: 1.4;">
            La reserva de <?php echo htmlspecialchars($reserva['lugar'], ENT_QUOTES, 'UTF-8'); ?> para <?php echo htmlspecialchars($reserva['nombre'] . ' ' . $reserva['apellido'], ENT_QUOTES, 'UTF-8'); ?> pasará a estado cancelado.
        </p>

        <form method="POST" id="formRechazarReserva">
            <input type="hidden" name="procesar_rechazo" value="1">
            <div class="modal-confirm-acciones">
                <button type="button" id="btnCancelarRechazo" class="btn-modal-cancelar">Cancelar</button>
                <button type="submit" class="btn-modal-confirmar-rojo">Sí, rechazar</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('modalConfirmarRechazo');
    const btnAbrir = document.getElementById('btnAbrirModalRechazo');
    const btnCancelar = document.getElementById('btnCancelarRechazo');
    const formRechazo = document.getElementById('formRechazarReserva');
    const pantallaCarga = document.getElementById('pantalla-carga');
    const toast = document.getElementById('contenedor-notificaciones');

    if (btnAbrir && modal) {
        btnAbrir.addEventListener('click', function() {
            modal.style.display = 'flex';
        });
    }

    if (btnCancelar && modal) {
        btnCancelar.addEventListener('click', function() {
            modal.style.display = 'none';
        });
    }

    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) modal.style.display = 'none';
        });
    }

    if (formRechazo && pantallaCarga) {
        formRechazo.addEventListener('submit', function() {
            modal.style.display = 'none';
            pantallaCarga.style.display = 'flex';
        });
    }

    <?php 
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (isset($_SESSION['notificacion_error'])): 
        $mErr = $_SESSION['notificacion_error'];
        unset($_SESSION['notificacion_error']); ?>
        if (toast) {
            toast.textContent = <?php echo json_encode($mErr); ?>;
            toast.className = 'notificacion-toast error mostrar';
            setTimeout(() => { toast.classList.remove('mostrar'); }, 3500);
        }
    <?php endif; ?>
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
