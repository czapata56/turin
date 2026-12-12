<?php 
include("template/header.php"); 

$iduser = intval($iduser);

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
                     WHERE r.id_user = $iduser AND r.estado IN ('Confirmado', 'En curso')
                     ORDER BY CASE WHEN r.estado = 'En curso' THEN 0 ELSE 1 END, r.id DESC";
$resAutorizadas = mysqli_query($conexion, $queryAutorizadas);

$queryFinalizadas = "SELECT r.*, a.nombre AS lugar FROM reservas r
                     INNER JOIN amenidades a ON r.amenidad_id = a.id
                     WHERE r.id_user = $iduser AND r.estado = 'Finalizado'
                     ORDER BY r.id DESC";
$resFinalizadas = mysqli_query($conexion, $queryFinalizadas);

$totalActivas = ($resPendientes ? mysqli_num_rows($resPendientes) : 0) 
              + ($resPorPagar ? mysqli_num_rows($resPorPagar) : 0) 
              + ($resAutorizadas ? mysqli_num_rows($resAutorizadas) : 0);
$totalFinalizadas = $resFinalizadas ? mysqli_num_rows($resFinalizadas) : 0;
?> 

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu.php">
            <img src="../images/regresar.png" alt="Regresar" />
        </a>
        <img src="../images/amenidades_verde.png" alt="Amenidades" />    
        <h2>Reserva de amenidades</h2>
    </section>
            
    <section class="opciones_sub">          
        <a class="opcion_sub" href="nueva_reserva.php">
            <img src="../images/mas.png" alt="Nueva" />Nueva reserva
        </a>
    </section>

    <div class="tabs-reservas-user">
        <button type="button" class="btn-tab-res-user activa" data-panel="activas">
            Activas (<?php echo $totalActivas; ?>)
        </button>
        <button type="button" class="btn-tab-res-user" data-panel="finalizadas">
            Finalizadas (<?php echo $totalFinalizadas; ?>)
        </button>
    </div>

    <div id="panel-res-activas" class="panel-res-user visible">
        <div class="contenedor-historial-reservas">
            
            <div class="bloque-seccion-reserva">
                <h3><img src="../images/reloj.png" alt=""> Esperando Autorización</h3>
                <div class="reservas-scroll-box">
                    <?php if ($resPendientes && mysqli_num_rows($resPendientes) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($resPendientes)): ?>
                            <div class="card-reserva-usuario border-pendiente">
                                <div class="detalles-item">
                                    <span class="lugar-txt"><?php echo htmlspecialchars($row['lugar'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="fecha-txt"><img src="../images/calendario.png" alt=""> <?php echo date("d/m/Y", strtotime($row['fecha_reserva'])); ?> | 🕒 <?php echo substr($row['hora_inicio'], 0, 5) . " a " . substr($row['hora_fin'], 0, 5); ?></span>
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
                    <?php if ($resPorPagar && mysqli_num_rows($resPorPagar) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($resPorPagar)): ?>
                            <div class="card-reserva-usuario border-por-pagar">
                                <div class="detalles-item">
                                    <span class="lugar-txt"><?php echo htmlspecialchars($row['lugar'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="fecha-txt"><img src="../images/calendario.png" alt=""> <?php echo date("d/m/Y", strtotime($row['fecha_reserva'])); ?> | 🕒 <?php echo substr($row['hora_inicio'], 0, 5) . " a " . substr($row['hora_fin'], 0, 5); ?></span>
                                    <span class="badge-estado bg-por-pagar">Requiere liquidar saldo</span>
                                </div>
                                <div class="monto-cuota-txt">
                                    <span>Costo: Q<?php echo number_format((float)$row['cuota'], 2); ?></span>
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
                    <?php if ($resAutorizadas && mysqli_num_rows($resAutorizadas) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($resAutorizadas)): ?>
                            <?php $estaEnCurso = ($row['estado'] === 'En curso'); ?>
                            <div class="card-reserva-usuario <?php echo $estaEnCurso ? 'border-en-curso' : 'border-autorizada'; ?>">
                                <div class="detalles-item">
                                    <span class="lugar-txt"><?php echo htmlspecialchars($row['lugar'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="fecha-txt"><img src="../images/calendario.png" alt=""> <?php echo date("d/m/Y", strtotime($row['fecha_reserva'])); ?> | 🕒 <?php echo substr($row['hora_inicio'], 0, 5) . " a " . substr($row['hora_fin'], 0, 5); ?></span>
                                    <?php if ($estaEnCurso): ?>
                                        <span class="badge-estado badge-en-curso-res">🟢 Evento en curso</span>
                                    <?php else: ?>
                                        <span class="badge-estado bg-autorizada">Horario bloqueado y asegurado</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <span class="sin-datos-reservas">Aún no tienes ninguna reserva confirmada activa.</span>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>

    <div id="panel-res-finalizadas" class="panel-res-user">
        <div class="contenedor-historial-reservas">
            <div class="bloque-seccion-reserva">
                <h3><img src="../images/calendario.png" alt=""> Historial de Eventos Finalizados</h3>
                <div class="reservas-scroll-box" style="max-height: 445px;">
                    <?php if ($resFinalizadas && mysqli_num_rows($resFinalizadas) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($resFinalizadas)): ?>
                            <div class="card-reserva-usuario border-finalizada">
                                <div class="detalles-item">
                                    <span class="lugar-txt"><?php echo htmlspecialchars($row['lugar'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="fecha-txt"><img src="../images/calendario.png" alt=""> <?php echo date("d/m/Y", strtotime($row['fecha_reserva'])); ?> | 🕒 <?php echo substr($row['hora_inicio'], 0, 5) . " a " . substr($row['hora_fin'], 0, 5); ?></span>
                                    <span class="badge-estado badge-finalizada-res">🏁 Evento finalizado</span>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <span class="sin-datos-reservas">Aún no tienes reservas finalizadas en tu historial.</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const botonesTab = document.querySelectorAll('.btn-tab-res-user');
    const paneles = document.querySelectorAll('.panel-res-user');

    botonesTab.forEach(btn => {
        btn.addEventListener('click', function() {
            botonesTab.forEach(b => b.classList.remove('activa'));
            paneles.forEach(p => p.classList.remove('visible'));

            this.classList.add('activa');
            const objetivo = document.getElementById('panel-res-' + this.getAttribute('data-panel'));
            if (objetivo) objetivo.classList.add('visible');
        });
    });
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
