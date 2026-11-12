<?php 
include("template/header.php"); 

$queryUsuarioCasa = "SELECT u.nombre AS user_nombre, u.apellido AS user_apellido, u.id_casa, c.* 
                     FROM usuarios u 
                     INNER JOIN casas c ON u.id_casa = c.id 
                     WHERE u.id = $iduser LIMIT 1";
$resUsuarioCasa = mysqli_query($conexion, $queryUsuarioCasa);
$datosCasa = mysqli_fetch_assoc($resUsuarioCasa);

$id_casa_usuario = isset($datosCasa['id_casa']) ? intval($datosCasa['id_casa']) : 0;

$resCobros = false;
$resHistorial = false;

if ($id_casa_usuario > 0) {
    $queryCobros = "SELECT * FROM estados 
                    WHERE id_casa = $id_casa_usuario AND estado = 'Pendiente' 
                    ORDER BY id DESC";
    $resCobros = mysqli_query($conexion, $queryCobros);

    $queryHistorial = "SELECT * FROM estados 
                       WHERE id_casa = $id_casa_usuario AND estado = 'Pagado' 
                       ORDER BY id DESC";
    $resHistorial = mysqli_query($conexion, $queryHistorial);
}
?> 

<div class="contenido_sub">
    <section class="titulo">
            <a class="regresar" href="menu.php">
                <img src="../images/regresar.png" alt="mas" />
            </a>
        <img src="../images/estado_verde.png" alt="pagos" />
        <h2>Estado de Cuenta</h2>    
    </section>

    <div class="bloque-pagos">
        
        <?php if ($id_casa_usuario > 0 && $datosCasa): ?>
            <div class="info-propiedad">
                Propiedad: <strong>CASA #<?php echo htmlspecialchars($datosCasa['casa'] ?? $datosCasa['numero_casa'] ?? $datosCasa['num_casa'] ?? 'N/A'); ?>
                <?php if(!empty($datosCasa['eje'])): ?>
                    | EJE:<?php echo htmlspecialchars($datosCasa['eje']); ?></strong>
                <?php endif; ?>
                <br>Residente: <strong><?php echo htmlspecialchars($datosCasa['user_nombre'] . " " . $datosCasa['user_apellido']); ?></strong>
            </div>
        <?php endif; ?>

        <h2><img src="../images/saldo_verde.png" alt="icono" /> Saldos Pendientes</h2>
        <div class="pagos-scroll-contenedor">
            <?php if ($id_casa_usuario === 0): ?>
                <span class="sin-pagos" style="color: #6c757d;">Tu usuario no tiene ninguna casa asignada en el sistema. Comunícate con administración.</span>
            <?php elseif ($resCobros && mysqli_num_rows($resCobros) > 0): ?>
                
                <?php while($row = mysqli_fetch_assoc($resCobros)): ?>
                    <div class="card-pago">
                        <div class="detalles-pago">
                            <span class="concepto"><?php echo htmlspecialchars($row['descripcion']); ?></span>
                            <span class="estado-badge-pendiente">⏳ <?php echo htmlspecialchars($row['estado']); ?></span>
                        </div>
                        <div class="monto-pago-pendiente">
                            Q.<?php echo number_format($row['cantidad'], 2); ?>
                        </div>
                    </div>
                <?php endwhile; ?>

            <?php else: ?>
                <div class="sin-pagos">
                    ¡Excelente! Te encuentras totalmente al día.
                </div>
            <?php endif; ?>
        </div>

        <h2><img src="../images/calendario.png" alt="icono" /> Historial de Pagos</h2>
        <div class="pagos-scroll-contenedor">
            <?php if ($id_casa_usuario > 0 && $resHistorial && mysqli_num_rows($resHistorial) > 0): ?>
                
                <?php while($rowH = mysqli_fetch_assoc($resHistorial)): ?>
                    <div class="card-historial">
                        <div class="detalles-pago">
                            <span class="concepto"><?php echo htmlspecialchars($rowH['descripcion']); ?></span>
                            <span class="estado-badge-pagado">✅ Realizado</span>
                            
                            <?php if (!empty($rowH['documento']) && $rowH['documento'] !== 'ninguno'): ?>
                                <a href="../documentos/recibos/<?php echo $rowH['documento']; ?>" target="_blank" class="btn-recibo-pdf">
                                    📄 Ver Recibo PDF
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="monto-pago-pagado">
                            Q.<?php echo number_format($rowH['cantidad'], 2); ?>
                        </div>
                    </div>
                <?php endwhile; ?>

            <?php else: ?>
                <span class="sin-pagos">No se registran transacciones cobradas en el historial de esta casa.</span>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php include("template/footer.php"); ?>
