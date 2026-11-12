<?php 
include("template/header.php"); 

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_reservas.php");
    exit();
}

$id_reserva = intval($_GET['id']);

if (isset($_POST['procesar_aprobacion'])) {
    $monto = floatval($_POST['monto_cobro']);
    
    $qInfo = "SELECT r.*, u.id_casa FROM reservas r 
              INNER JOIN usuarios u ON r.id_user = u.id 
              WHERE r.id = $id_reserva LIMIT 1";
    $resInfo = mysqli_query($conexion, $qInfo);
    $info = mysqli_fetch_assoc($resInfo);
    
    if ($info) {
        $id_casa = intval($info['id_casa']);
        $concepto = "CUOTA POR RESERVA DE AMENIDAD (ID RESERVA: #".$id_reserva.")";
        
        mysqli_query($conexion, "SET FOREIGN_KEY_CHECKS = 0");
        mysqli_begin_transaction($conexion);

        try {
            $qInsertCobro = "INSERT INTO estados (id, id_asunto, cantidad, estado, documento, descripcion, id_casa) 
                             VALUES (NULL, NULL, $monto, 'Pendiente', 'ninguno', '$concepto', $id_casa)";
            mysqli_query($conexion, $qInsertCobro);
            $id_cobro_nuevo = mysqli_insert_id($conexion);
            
            $qUpdateReserva = "UPDATE reservas SET estado = 'Por Pagar', id_estado_cobro = $id_cobro_nuevo WHERE id = $id_reserva";
            mysqli_query($conexion, $qUpdateReserva);
            
            mysqli_commit($conexion);
            $exito = true;
        } catch (Exception $e) {
            mysqli_rollback($conexion);
            $exito = false;
        }
        mysqli_query($conexion, "SET FOREIGN_KEY_CHECKS = 1");
        
        if ($exito) {
            $_SESSION['notificacion_exito'] = " Cobro generado con exito.";
            echo "<script>window.location.href='admin_reservas.php';</script>";
            exit();
        }
    }
}

if (isset($_POST['procesar_rechazo'])) {
    
    $qRechazo = "UPDATE reservas SET estado = 'Cancelado' WHERE id = $id_reserva";
    if (mysqli_query($conexion, $qRechazo)) {
        $_SESSION['notificacion_exito'] = " Eliminado con exito.";
        echo "<script>window.location.href='admin_reservas.php';</script>";
        exit();
    }
}

$queryDetalle = "SELECT r.*, a.nombre AS lugar, u.nombre, u.apellido, c.casa AS numero_propiedad, c.eje AS eje
                 FROM reservas r
                 INNER JOIN amenidades a ON r.amenidad_id = a.id
                 INNER JOIN usuarios u ON r.id_user = u.id
                 LEFT JOIN casas c ON u.id_casa = c.id
                 WHERE r.id = $id_reserva LIMIT 1";
$resDetalle = mysqli_query($conexion, $queryDetalle);
$reserva = mysqli_fetch_assoc($resDetalle);

if (!$reserva) {
    header("Location: admin_reservas.php");
    exit();
}
?>

<style>

 </style>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_reservas.php">
                <img src="../images/regresar_cafe.png" alt="mas" />
            </a>
        <img src="../images/informacion_cafe.png" alt="informacion" />   
        <h2>Dictamen de Reserva</h2>
    </section>

    <div class="tarjeta-reserva">
        
        <h3>Detalles del Alquiler</h3>
        
        <div class="info-grupo">
            <span class="info-label">Vecino Solicitante:</span>
            <div class="info-valor"><strong><?php echo htmlspecialchars($reserva['nombre'] . ' ' . $reserva['apellido']); ?></strong> (Casa #<?php echo htmlspecialchars($reserva['numero_propiedad'] ?? 'S/N'); ?> Eje <?php echo htmlspecialchars($reserva['eje'] ?? 'S/N'); ?>)</div>
        </div>

        <div class="info-grupo">
            <span class="info-label">Área / Amenidad Común:</span>
            <div class="info-valor"><?php echo htmlspecialchars($reserva['lugar']); ?></div>
        </div>

        <div class="info-grupo">
            <span class="info-label">Fecha y Horario:</span>
            <div class="info-valor">📅 <?php echo date("d/m/Y", strtotime($reserva['fecha_reserva'])); ?> | 🕒 <?php echo substr($reserva['hora_inicio'], 0, 5) . " a " . substr($reserva['hora_fin'], 0, 5); ?></div>
        </div>

        <form method="POST">
            <label class="info-label">Fijar Costo de Alquiler (Q.):</label>
            <input type="number" step="0.01" name="monto_cobro" class="input-monto-completo" placeholder="0.00" required min="0">
            
            <button type="submit" name="procesar_aprobacion" class="btn-autorizar">
                Autorizar y Generar Cobro
            </button>
        </form>

        <!-- ACCIÓN B: FORMULARIO PARA RECHAZAR LA SOLICITUD -->
        <form method="POST">
            <button type="submit" name="procesar_rechazo" class="btn-rechazar">
                Rechazar Solicitud
            </button>
        </form>
    </div>
</div>

<?php include("template/footer.php"); ?>
