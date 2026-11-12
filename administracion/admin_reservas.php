<?php 
include("template/header.php"); 

$queryAdminRes = "SELECT r.*, a.nombre AS lugar, u.nombre, u.apellido, c.casa AS numero_propiedad ,c.eje AS eje
                  FROM reservas r
                  INNER JOIN amenidades a ON r.amenidad_id = a.id
                  INNER JOIN usuarios u ON r.id_user = u.id
                  LEFT JOIN casas c ON u.id_casa = c.id
                  WHERE r.estado = 'Pendiente de Autorizacion' ORDER BY r.id DESC";
$resAdminRes = mysqli_query($conexion, $queryAdminRes);

$reservas_activas = [];
$reservas_expiradas = [];

while ($row = mysqli_fetch_assoc($resAdminRes)) {
    // 1. Verificamos qué datos vienen de la base de datos
    $texto_fecha_hora = $row['fecha_reserva'] . ' ' . $row['hora_inicio'];
    
    $timestamp_reserva = strtotime($texto_fecha_hora);
    $timestamp_actual = time();
    $diferencia_segundos = $timestamp_reserva - $timestamp_actual;
    
    if ($diferencia_segundos < -3600) { 
        $reservas_expiradas[] = $row;
    } else {
        $reservas_activas[] = $row;
    }
}

?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_reservas_menu.php">
            <img src="../images/regresar_cafe.png" alt="volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="reservas" />    
        <h2>Pendientes y expiradas</h2>
    </section>

    <div class="box-container">
        
        <div class="contenedor-botones-alternar">
            <button id="tab-activas" class="btn-alternar activo-azul">⏳ Pendientes (<?php echo count($reservas_activas); ?>)</button>
            <button id="tab-expiradas" class="btn-alternar">🚫 Expiradas (<?php echo count($reservas_expiradas); ?>)</button>
        </div>

        <div id="panel-activas" class="seccion-tabla-panel visible">
            <div class="tabla-scrolls">
                <table class="tabla-movil-tarjeta">
                    <thead>
                        <tr>
                            <th>Vecino</th>
                            <th>N° Casa</th>
                            <th>Amenidad</th>
                            <th>Fecha de Reserva</th>
                            <th>Horario Solicitado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($reservas_activas) > 0): ?>
                            <?php foreach($reservas_activas as $row): ?>
                            <tr>
                                <td data-label="Vecino"><strong><?php echo htmlspecialchars($row['nombre']." ".$row['apellido']); ?></strong></td>
                                <td data-label="N° Casa">Casa #<?php echo htmlspecialchars($row['numero_propiedad'] ?? 'S/N'); ?> Eje <?php echo htmlspecialchars($row['eje'] ?? 'S/N'); ?></td>
                                <td data-label="Amenidad"><?php echo htmlspecialchars($row['lugar']); ?></td>
                                <td data-label="Fecha de Reserva">📅 <?php echo date("d/m/Y", strtotime($row['fecha_reserva'])); ?></td>
                                <td data-label="Horario Solicitado">🕒 <?php echo substr($row['hora_inicio'], 0, 5) . " a " . substr($row['hora_fin'], 0, 5); ?></td>
                                <td data-label="Acción">
                                    <a href="admin_procesar_reserva.php?id=<?php echo $row['id']; ?>" class="btn-gestionar-reserva">
                                        🔎 Gestionar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align: center; color: #28a745; font-weight: bold; padding: 20px;">🟢 No hay solicitudes pendientes de autorización.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>


                <div id="panel-expiradas" class="seccion-tabla-panel">
                    <div class="tabla-scrolls">
                        <table class="tabla-movil-tarjeta">
                            <thead>
                                <tr>
                                    <th>Vecino</th>
                                    <th>N° Casa</th>
                                    <th>Amenidad</th>
                                    <th>Fecha de Reserva</th>
                                    <th>Horario Solicitado</th>
                                    <th>Estado / Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($reservas_expiradas) > 0): ?>
                                <?php foreach($reservas_expiradas as $rowE): ?>
                        <tr ">
                        <td data-label="Vecino"><strong><?php echo htmlspecialchars($rowE['nombre']." ".$rowE['apellido']); ?></strong></td>
                        <td data-label="N° Casa">Casa #<?php echo htmlspecialchars($rowE['numero_propiedad'] ?? 'S/N'); ?> Eje <?php echo htmlspecialchars($rowE['eje'] ?? 'S/N'); ?></td>
                        <td data-label="Amenidad"><?php echo htmlspecialchars($rowE['lugar']); ?></td>
                        <td data-label="Fecha de Reserva">📅 <?php echo date("d/m/Y", strtotime($rowE['fecha_reserva'])); ?></td>
                        <td data-label="Horario Solicitado">🕒 <?php echo substr($rowE['hora_inicio'], 0, 5) . " a " . substr($rowE['hora_fin'], 0, 5); ?></td>
                        <td data-label="Estado / Acción">
                            <div style="display: flex; flex-direction: column; align-items: center; gap: 6px;">
                                <form method="POST" action="admin_anular_reserva.php">
                                    <input type="hidden" name="id_reserva" value="<?php echo $rowE['id']; ?>">
                                    <button type="submit" class="btn-anular-reserva">
                                        ❌ Anular Reserva
                                    </button>
                                </form>
                                <span class="badge-bloqueado">Expirado (-1h)</span>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align: center; color: #6c757d; font-style: italic; padding: 20px;">No se registran solicitudes vencidas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnActivas = document.getElementById('tab-activas');
    const btnExpiradas = document.getElementById('tab-expiradas');
    const panelActivas = document.getElementById('panel-activas');
    const panelExpiradas = document.getElementById('panel-expiradas');

    btnActivas.addEventListener('click', function() {
        btnActivas.classList.add('activo-azul');
        btnExpiradas.classList.remove('activo-gris');
        
        panelActivas.classList.add('visible');
        panelExpiradas.classList.remove('visible');
    });

    btnExpiradas.addEventListener('click', function() {
        btnExpiradas.classList.add('activo-gris');
        btnActivas.classList.remove('activo-azul');
        
        panelExpiradas.classList.add('visible');
        panelActivas.classList.remove('visible');
    });
});
</script>
<?php include("template/footer.php"); ?>