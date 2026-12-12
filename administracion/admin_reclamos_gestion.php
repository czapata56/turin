<?php 
include("template/header.php");

$textoToast = "";
$tipoToast = "";
if (isset($_SESSION['alerta_texto'])) {
    $textoToast = $_SESSION['alerta_texto'];
    $tipoToast = (strpos($textoToast, '❌') !== false) ? 'error' : 'exito';
    unset($_SESSION['alerta_texto']);
}

$queryAdmin = "SELECT q.id, q.tipo, q.asunto, q.estado, u.nombre, u.apellido, c.eje, c.casa 
               FROM quejas q 
               INNER JOIN usuarios u ON q.iduser = u.id 
               LEFT JOIN casas c ON u.id_casa = c.id
               WHERE q.estado IN ('Pendiente', 'Proceso')
               ORDER BY q.id DESC";
$resAdmin = mysqli_query($conexion, $queryAdmin);

$listaReclamos = array();
$listaSolicitudes = array();

if ($resAdmin && mysqli_num_rows($resAdmin) > 0) {
    while ($row = mysqli_fetch_assoc($resAdmin)) {
        $tipoLower = mb_strtolower(trim((string)($row['tipo'] ?? '')), 'UTF-8');
        if (strpos($tipoLower, 'solicitud') !== false) {
            $listaSolicitudes[] = $row;
        } else {
            $listaReclamos[] = $row;
        }
    }
}
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_reclamos.php">
            <img src="../images/regresar_cafe.png" alt="Regresar" />
        </a>
        <img src="../images/reclamos_cafe.png" alt="Reclamos" />
        <h2>Pendientes y en proceso</h2>
    </section>

    <div class="contenedor-historial">

        <div class="tabs-gestion-rec">
            <button type="button" class="btn-tab-rec activo" data-panel="reclamos">
                Reclamos (<?php echo count($listaReclamos); ?>)
            </button>
            <button type="button" class="btn-tab-rec" data-panel="solicitudes">
                Solicitudes (<?php echo count($listaSolicitudes); ?>)
            </button>
        </div>

        <div class="admin-tabla-container">
            <div class="contenedor-buscador-tabla" style="margin-bottom: 10px;">
                <input type="text" id="buscarGestion" class="input-buscar-tabla" placeholder="Buscar por vecino, casa, asunto o estado...">
            </div>

            <div id="panel-reclamos" class="panel-tabla-rec visible">
                <div class="tabla-scroll-contenedor-gestion">
                    <table class="tabla-responsiva">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Vecino / Casa</th>
                                <th>Asunto</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody id="tablaReclamos">
                            <?php if (count($listaReclamos) > 0): ?>
                                <?php foreach ($listaReclamos as $row): ?>
                                    <tr class="fila-dato-rec">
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
                                            <span class="badge <?php echo strtolower(str_replace(' ', '-', $row['estado'])); ?>">
                                                <?php echo htmlspecialchars($row['estado'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="admin_reclamos_detalle.php?id=<?php echo (int)$row['id']; ?>" class="btn-gestionar">
                                                ...
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="fila-vacia-rec" style="display: none;">
                                    <td colspan="5" style="padding: 15px; text-align: center; color: #666;">No se encontraron reclamos con esa búsqueda.</td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="padding: 20px; text-align: center; background: #fff;">No hay reclamos pendientes ni en proceso.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="panel-solicitudes" class="panel-tabla-rec">
                <div class="tabla-scroll-contenedor">
                    <table class="tabla-responsiva">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Vecino / Casa</th>
                                <th>Asunto</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody id="tablaSolicitudes">
                            <?php if (count($listaSolicitudes) > 0): ?>
                                <?php foreach ($listaSolicitudes as $row): ?>
                                    <tr class="fila-dato-rec">
                                        <td><?php echo (int)$row['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars(trim($row['nombre']), ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <?php if (!empty($row['casa'])): ?>
                                                <br><small style="color: #666;">Eje <?php echo (int)$row['eje']; ?>-Casa <?php echo (int)$row['casa']; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small style="color: #8c5a2b; font-weight: bold; display: block;"><?php echo htmlspecialchars($row['tipo'] ?? 'Solicitud', ENT_QUOTES, 'UTF-8'); ?></small>
                                            <div style="max-width: 160px; white-space: normal; line-height: 1.2; font-size: 8px;">
                                            <?php echo htmlspecialchars($row['asunto'], ENT_QUOTES, 'UTF-8'); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo strtolower(str_replace(' ', '-', $row['estado'])); ?>">
                                                <?php echo htmlspecialchars($row['estado'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="admin_reclamos_detalle.php?id=<?php echo (int)$row['id']; ?>" class="btn-gestionar">
                                                ...
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="fila-vacia-rec" style="display: none;">
                                    <td colspan="5" style="padding: 15px; text-align: center; color: #666;">No se encontraron solicitudes con esa búsqueda.</td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="padding: 20px; text-align: center; background: #fff;">No hay solicitudes pendientes ni en proceso.</td>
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
    const indicador = document.querySelector('.indicador-movil');
    if (indicador && window.innerWidth <= 768) {
        indicador.style.display = 'block';
    }

    const toast = document.getElementById('contenedor-notificaciones');
    function mostrarMensajeApp(texto, tipo) {
        if (!toast || !texto) return;
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => {
            toast.classList.remove('mostrar');
        }, 3000);
    }

    <?php if ($textoToast !== ""): ?>
        mostrarMensajeApp(<?php echo json_encode($textoToast); ?>, <?php echo json_encode($tipoToast); ?>);
    <?php endif; ?>

    const botonesTab = document.querySelectorAll('.btn-tab-rec');
    const paneles = document.querySelectorAll('.panel-tabla-rec');
    const inputBuscar = document.getElementById('buscarGestion');

    function filtrarTablaActiva() {
        const panelActivo = document.querySelector('.panel-tabla-rec.visible');
        if (!panelActivo || !inputBuscar) return;

        const filtro = inputBuscar.value.toLowerCase().trim();
        const filas = panelActivo.querySelectorAll('tr.fila-dato-rec');
        const filaVacia = panelActivo.querySelector('.fila-vacia-rec');
        let visibles = 0;

        filas.forEach(fila => {
            const coincide = fila.textContent.toLowerCase().includes(filtro);
            fila.style.display = coincide ? '' : 'none';
            if (coincide) visibles++;
        });

        if (filaVacia) {
            filaVacia.style.display = (visibles === 0 && filas.length > 0 && filtro !== '') ? '' : 'none';
        }
    }

    botonesTab.forEach(btn => {
        btn.addEventListener('click', function() {
            botonesTab.forEach(b => b.classList.remove('activo'));
            paneles.forEach(p => p.classList.remove('visible'));

            this.classList.add('activo');
            const objetivo = document.getElementById('panel-' + this.getAttribute('data-panel'));
            if (objetivo) objetivo.classList.add('visible');

            filtrarTablaActiva();
        });
    });

    if (inputBuscar) {
        inputBuscar.addEventListener('keyup', filtrarTablaActiva);
    }
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
