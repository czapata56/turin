<?php 
include("template/header.php"); 

$resConteo = mysqli_query($conexion, "SELECT COUNT(*) AS total FROM quejas WHERE estado IN ('Pendiente', 'Proceso')");
$totalActivos = ($resConteo && $rowC = mysqli_fetch_assoc($resConteo)) ? (int)$rowC['total'] : 0;

$colFechaQueja = null;
$resColsQ = mysqli_query($conexion, "SHOW COLUMNS FROM quejas");
if ($resColsQ) {
    while ($col = mysqli_fetch_assoc($resColsQ)) {
        if (in_array($col['Field'], ['fecha_registro', 'fecha', 'creado_el', 'fecha_creacion'], true)) {
            $colFechaQueja = $col['Field'];
            break;
        }
    }
}

$campoInicioSQL = $colFechaQueja ? "q.`$colFechaQueja`" : "NULL";

$queryAdmin = "SELECT q.id, q.tipo, q.asunto, q.estado, $campoInicioSQL AS fecha_inicio,
                      (SELECT MAX(fecha_registro) FROM comentarios WHERE id_queja = q.id) AS fecha_cierre,
                      u.nombre, u.apellido, c.eje, c.casa 
               FROM quejas q 
               INNER JOIN usuarios u ON q.iduser = u.id 
               LEFT JOIN casas c ON u.id_casa = c.id
               WHERE q.estado = 'Finalizada'
               ORDER BY q.id DESC";
$resAdmin = mysqli_query($conexion, $queryAdmin);

function formatearTiempoSolucion($inicio, $cierre) {
    if (empty($inicio) || empty($cierre)) return 'Sin dato';
    $t1 = strtotime($inicio);
    $t2 = strtotime($cierre);
    if (!$t1 || !$t2 || $t2 < $t1) return 'Mismo día';

    $seg = $t2 - $t1;
    $dias = floor($seg / 86400);
    $horas = floor(($seg % 86400) / 3600);
    $minutos = floor(($seg % 3600) / 60);

    if ($dias >= 1) return $dias . ($dias == 1 ? ' día ' : ' días ') . $horas . ' h';
    if ($horas >= 1) return $horas . ' h ' . $minutos . ' min';
    return max(1, $minutos) . ' min';
}

$listaReclamosFin = array();
$listaSolicitudesFin = array();

if ($resAdmin && mysqli_num_rows($resAdmin) > 0) {
    while ($row = mysqli_fetch_assoc($resAdmin)) {
        $row['tiempo_solucion'] = formatearTiempoSolucion($row['fecha_inicio'] ?? null, $row['fecha_cierre'] ?? null);
        $tipoLower = mb_strtolower(trim((string)($row['tipo'] ?? '')), 'UTF-8');
        if (strpos($tipoLower, 'solicitud') !== false) {
            $listaSolicitudesFin[] = $row;
        } else {
            $listaReclamosFin[] = $row;
        }
    }
}
?> 

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu_admin.php">
            <img src="../images/regresar_cafe.png" alt="Regresar" />
        </a>
        <img src="../images/reclamos_cafe.png" alt="Reclamos" />
        <h2>Solicitudes y reclamos</h2>
    </section>
            
    <section class="opciones_sub">          
        <a class="opcion_sub" href="admin_reclamos_gestion.php" style="position: relative;">
            <img src="../images/info.png" alt="Pendientes" />Pendientes y en proceso.
            <?php if ($totalActivos > 0): ?>
                <span style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%); background: var(--color-rojo); color: #ffffff !important; font-size: 12px; font-weight: bold; padding: 3px 9px; border: 2px solid var(--color-beige); border-radius: 12px; ">
                    <?php echo $totalActivos; ?>
                </span>
            <?php endif; ?>
        </a>
    </section>

    <div class="admin-tabla-container">
        <h4>Gestiones finalizadas</h4>

        <div class="tabs-fin-rec">
            <button type="button" class="btn-tab-fin activo" data-panel="reclamos-fin">
                Reclamos (<?php echo count($listaReclamosFin); ?>)
            </button>
            <button type="button" class="btn-tab-fin" data-panel="solicitudes-fin">
                Solicitudes (<?php echo count($listaSolicitudesFin); ?>)
            </button>
        </div>

        <div class="contenedor-buscador-tabla" style="margin-bottom: 12px;">
            <input type="text" id="buscarFinalizados" class="input-buscar-tabla" placeholder="Buscar por asunto, vecino, casa o tiempo...">
        </div>

        <div class="grid-doble-escritorio">
            <div id="panel-reclamos-fin" class="panel-tabla-fin visible">
                <h5 class="titulo-columna-pc">Reclamos Finalizados (<?php echo count($listaReclamosFin); ?>)</h5>
                <div class="tabla-scroll-contenedor">
                    <table class="tabla-responsiva">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Vecino / Casa</th>
                                <th>Asunto</th>
                                <th>Tiempo</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody id="tablaReclamosFin">
                            <?php if (count($listaReclamosFin) > 0): ?>
                                <?php foreach ($listaReclamosFin as $row): ?>
                                    <tr class="fila-dato-fin">
                                        <td><?php echo (int)$row['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars(trim($row['nombre']), ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <?php if (!empty($row['casa'])): ?>
                                                <br><small style="color: #666;">Eje <?php echo (int)$row['eje']; ?>-Casa <?php echo (int)$row['casa']; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small style="color: #8c5a2b; font-weight: bold; display: block;"><?php echo htmlspecialchars($row['tipo'] ?? 'Reclamo', ENT_QUOTES, 'UTF-8'); ?></small>
                                            <?php echo htmlspecialchars($row['asunto'], ENT_QUOTES, 'UTF-8'); ?>
                                        </td>
                                        <td>
                                            <span class="badge-tiempo-sol"><?php echo htmlspecialchars($row['tiempo_solucion'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </td>
                                        <td>
                                            <a href="admin_reclamo_detalle_fin.php?id=<?php echo (int)$row['id']; ?>" class="btn-gestionar">
                                                Ver
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="fila-vacia-fin" style="display: none;">
                                    <td colspan="5" style="padding: 15px; text-align: center; color: #666;">No se encontraron reclamos con esa búsqueda.</td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="padding: 20px; text-align: center; background: #fff;">No hay reclamos finalizados.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div id="panel-solicitudes-fin" class="panel-tabla-fin">
                <h5 class="titulo-columna-pc">Solicitudes Finalizadas (<?php echo count($listaSolicitudesFin); ?>)</h5>
                <div class="tabla-scroll-contenedor">
                    <table class="tabla-responsiva">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Vecino / Casa</th>
                                <th>Asunto</th>
                                <th>Tiempo</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody id="tablaSolicitudesFin">
                            <?php if (count($listaSolicitudesFin) > 0): ?>
                                <?php foreach ($listaSolicitudesFin as $row): ?>
                                    <tr class="fila-dato-fin">
                                        <td><?php echo (int)$row['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars(trim($row['nombre']), ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <?php if (!empty($row['casa'])): ?>
                                                <br><small style="color: #666;">Eje <?php echo (int)$row['eje']; ?>-Casa <?php echo (int)$row['casa']; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small style="color: #8c5a2b; font-weight: bold; display: block;"><?php echo htmlspecialchars($row['tipo'] ?? 'Solicitud', ENT_QUOTES, 'UTF-8'); ?></small>
                                            <?php echo htmlspecialchars($row['asunto'], ENT_QUOTES, 'UTF-8'); ?>
                                        </td>
                                        <td>
                                            <span class="badge-tiempo-sol"><?php echo htmlspecialchars($row['tiempo_solucion'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </td>
                                        <td>
                                            <a href="admin_reclamo_detalle_fin.php?id=<?php echo (int)$row['id']; ?>" class="btn-gestionar">
                                                Ver
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="fila-vacia-fin" style="display: none;">
                                    <td colspan="5" style="padding: 15px; text-align: center; color: #666;">No se encontraron solicitudes con esa búsqueda.</td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="padding: 20px; text-align: center; background: #fff;">No hay solicitudes finalizadas.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const botonesTab = document.querySelectorAll('.btn-tab-fin');
    const paneles = document.querySelectorAll('.panel-tabla-fin');
    const inputBuscar = document.getElementById('buscarFinalizados');

    function filtrarTablasFinalizadas() {
        if (!inputBuscar) return;
        const filtro = inputBuscar.value.toLowerCase().trim();
        const esEscritorio = window.innerWidth >= 992;

        paneles.forEach(panel => {
            if (!esEscritorio && !panel.classList.contains('visible')) return;

            const filas = panel.querySelectorAll('tr.fila-dato-fin');
            const filaVacia = panel.querySelector('.fila-vacia-fin');
            let visibles = 0;

            filas.forEach(fila => {
                const coincide = fila.textContent.toLowerCase().includes(filtro);
                fila.style.display = coincide ? '' : 'none';
                if (coincide) visibles++;
            });

            if (filaVacia) {
                filaVacia.style.display = (visibles === 0 && filas.length > 0 && filtro !== '') ? '' : 'none';
            }
        });
    }

    botonesTab.forEach(btn => {
        btn.addEventListener('click', function() {
            botonesTab.forEach(b => b.classList.remove('activo'));
            paneles.forEach(p => p.classList.remove('visible'));

            this.classList.add('activo');
            const objetivo = document.getElementById('panel-' + this.getAttribute('data-panel'));
            if (objetivo) objetivo.classList.add('visible');

            filtrarTablasFinalizadas();
        });
    });

    if (inputBuscar) {
        inputBuscar.addEventListener('keyup', filtrarTablasFinalizadas);
    }
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
