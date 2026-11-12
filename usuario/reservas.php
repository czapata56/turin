<?php include("template/header.php"); 

$queryPendientes = "SELECT r.*, a.nombre AS lugar FROM reservas r
                    INNER JOIN amenidades a ON r.amenidad_id = a.id
                    WHERE r.id_user = $iduser AND r.estado = 'Pendiente de Autorizacion'
                    ORDER BY r.id DESC";
$resPendientes = mysqli_query($conexion, $queryPendientes);

$queryPorPagar = "SELECT r.*, a.nombre AS lugar, e.cantidad AS cuota 
                  FROM reservas r
                  INNER JOIN amenidades a ON r.amenidad_id = a.id
                  INNER JOIN estados e ON r.id_estado_cobro = e.id
                  WHERE r.id_user = $iduser AND r.estado = 'Por Pagar'
                  ORDER BY r.id DESC";
$resPorPagar = mysqli_query($conexion, $queryPorPagar);

$queryAutorizadas = "SELECT r.*, a.nombre AS lugar FROM reservas r
                     INNER JOIN amenidades a ON r.amenidad_id = a.id
                     WHERE r.id_user = $iduser AND r.estado = 'Confirmado'
                     ORDER BY r.id DESC";
$resAutorizadas = mysqli_query($conexion, $queryAutorizadas);
?> 

<div class="contenido_sub">
        <section class="titulo">
            <a class="regresar" href="menu.php">
                <img src="../images/regresar.png" alt="mas" />
            </a>
            <img src="../images/amenidades_verde.png" alt="reclamos" />    
            <h2>Reserva de amenidades</h2>
        </section>
            
        <section class="opciones_sub">          
            <a class="opcion_sub" href="nueva_reserva.php">
                    <img src="../images/mas.png" alt="mas" />Nueva reserva
            </a>
        </section>

    <div class="contenedor-historial-reservas">
        
        <div class="bloque-seccion-reserva">
            <h3><img src="../images/reloj.png" alt=""> Esperando Autorización</h3>
            <div class="reservas-scroll-box">
                <?php if(mysqli_num_rows($resPendientes) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($resPendientes)): ?>
                        <div class="card-reserva-usuario border-pendiente">
                            <div class="detalles-item">
                                <span class="lugar-txt"><?php echo htmlspecialchars($row['lugar']); ?></span>
                                <span class="fecha-txt"><img src="../images/calendario.png" alt=""> <?php echo date("d/m/Y", strtotime($row['fecha_reserva'])); ?> | 🕒 <?php echo substr($row['hora_inicio'],0,5)." a ".substr($row['hora_fin'],0,5); ?></span>
                                <span class="badge-estado bg-pendiente">Revisando disponibilidad</span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <span class="sin-datos-reservas">No tienes solicitudes pendientes en revisión.</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="bloque-seccion-reserva">
            <h3><img src="../images/pago.png" alt=""> Listas Por Pagar</h3>
            <div class="reservas-scroll-box">
                <?php if(mysqli_num_rows($resPorPagar) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($resPorPagar)): ?>
                        <div class="card-reserva-usuario border-por-pagar">
                            <div class="detalles-item">
                                <span class="lugar-txt"><?php echo htmlspecialchars($row['lugar']); ?></span>
                                <span class="fecha-txt"><img src="../images/calendario.png" alt=""> <?php echo date("d/m/Y", strtotime($row['fecha_reserva'])); ?> | 🕒 <?php echo substr($row['hora_inicio'],0,5)." a ".substr($row['hora_fin'],0,5); ?></span>
                                <span class="badge-estado bg-por-pagar">Requiere liquidar saldo</span>
                            </div>
                            <div class="monto-cuota-txt">
                                <span>Costo: Q<?php echo number_format($row['cuota'], 2); ?></span>
                                <br>
                                <a href="mis_pagos.php" class="btn-ir-pagar">Pagar Cuota</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <span class="sin-datos-reservas">No tienes cuotas pendientes por alquiler de áreas comunes.</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="bloque-seccion-reserva">
            <h3><img src="../images/confirmar.png" alt=""> Reservas Confirmadas</h3>
            <div class="reservas-scroll-box">
                <?php if(mysqli_num_rows($resAutorizadas) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($resAutorizadas)): ?>
                        <div class="card-reserva-usuario border-autorizada">
                            <div class="detalles-item">
                                <span class="lugar-txt"><?php echo htmlspecialchars($row['lugar']); ?></span>
                                <span class="fecha-txt"><img src="../images/calendario.png" alt=""> <?php echo date("d/m/Y", strtotime($row['fecha_reserva'])); ?> | 🕒 <?php echo substr($row['hora_inicio'],0,5)." a ".substr($row['hora_fin'],0,5); ?></span>
                                <span class="badge-estado bg-autorizada">Horario bloqueado y asegurado</span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <span class="sin-datos-reservas">Aún no tienes ninguna reserva confirmada en el historial.</span>
                <?php endif; ?>
            </div>
        </div>

    </div>
    
</div>
<?php include("template/footer.php"); ?>
