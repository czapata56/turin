<?php 
include("template/header.php"); 

$fechaInicio = $_GET['desde'] ?? date('Y-m-d');
$fechaFin    = $_GET['hasta'] ?? date('Y-m-d');

$stmt = $conexion->prepare(
    "SELECT e.id, e.descripcion, e.cantidad, e.documento, e.fecha_pago, c.casa, c.eje 
     FROM estados e 
     INNER JOIN casas c ON e.id_casa = c.id 
     WHERE e.estado = 'Pagado' 
       AND DATE(e.fecha_pago) BETWEEN ? AND ?
     ORDER BY e.fecha_pago DESC, e.id DESC"
);
$stmt->bind_param("ss", $fechaInicio, $fechaFin);
$stmt->execute();
$resultado = $stmt->get_result();

$pagos = array();
$totalRecaudado = 0.0;

while ($row = $resultado->fetch_assoc()) {
    $totalRecaudado += (float)$row['cantidad'];
    $pagos[] = $row;
}
$stmt->close();
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_estados.php">
            <img src="../images/regresar_cafe.png" alt="Volver" />
        </a>
        <img src="../images/estado_cafe.png" alt="Corte" />    
        <h2>Resumen de Pagos</h2>
    </section>

    <form method="GET" class="filtro-fechas-card">
        <div class="fila-inputs-fecha">
            <div class="grupo-f">
                <label for="desde">Desde:</label>
                <input type="date" id="desde" name="desde" value="<?php echo htmlspecialchars($fechaInicio, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>
            <div class="grupo-f">
                <label for="hasta">Hasta:</label>
                <input type="date" id="hasta" name="hasta" value="<?php echo htmlspecialchars($fechaFin, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>
            <button type="submit" class="btn-filtrar-f">Filtrar</button>
        </div>
    </form>

    <div class="resumen-grid-2">
        <div class="card-tot" style="border-top: 3px solid var(--color-verde);">
            <small>Total Pagos en Línea</small>
            <strong style="color: var(--color-verde);">Q.<?php echo number_format($totalRecaudado, 2); ?></strong>
        </div>
        <div class="card-tot" style="border-top: 3px solid var(--color-cafe); background: #fdfbf7;">
            <small>Comprobantes</small>
            <strong style="color: var(--color-cafe);"><?php echo count($pagos); ?> registrado(s)</strong>
        </div>
    </div>

    <div class="tabla-contenedor">
        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Fecha Pago</th>
                        <th>Casa</th>
                        <th>Monto</th>
                        <th>PDF</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($pagos) > 0): ?>
                        <?php foreach ($pagos as $p): ?>
                            <?php 
                                $doc = trim((string)($p['documento'] ?? ''));
                                $tieneDoc = ($doc !== '' && strtolower($doc) !== 'ninguno' && file_exists("../documentos/recibos/" . $doc));
                            ?>
                            <tr>
                                <td style="font-size: 12px;">
                                    <?php echo !empty($p['fecha_pago']) ? date("d/m/Y", strtotime($p['fecha_pago'])) : 'Sin fecha'; ?>
                                </td>
                                <td>
                                    <strong>Eje <?php echo (int)$p['eje']; ?> - #<?php echo (int)$p['casa']; ?></strong>
                                    <br><small style="color: #666;"><?php echo htmlspecialchars($p['descripcion'], ENT_QUOTES, 'UTF-8'); ?></small>
                                </td>
                                <td style="color: #8D5E0B; font-weight: bold;">
                                    Q.<?php echo number_format((float)$p['cantidad'], 2); ?>
                                </td>
                                <td>
                                    <?php if ($tieneDoc): ?>
                                        <a href="../documentos/recibos/<?php echo rawurlencode($doc); ?>" target="_blank" style="color: #dc3545; font-weight: bold; text-decoration: none;">
                                            Ver
                                        </a>
                                    <?php else: ?>
                                        <span style="font-size: 11px; color: #888;">N/A</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: #888; padding: 20px;">
                                No se registraron pagos en este rango de fechas.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="modalVisorReportePagos" class="visor-comp-overlay">
    <div class="visor-comp-card" style="max-width: 820px;">
        <div class="visor-comp-header">
            <h5>Corte y Reporte de Pagos</h5>
            <div class="visor-comp-acciones">
                <button type="button" id="btnImprimirReportePagos" class="btn-visor-comp-descargar" style="background: var(--color-cafe-oscuro); color: #fff; border: none; cursor: pointer;">Imprimir/Guardar</button>
                <button type="button" id="btnCerrarReportePagos" class="btn-visor-comp-cerrar" title="Cerrar">✖</button>
            </div>
        </div>
        <div id="cuerpoReportePagos" class="visor-comp-body"></div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalRep = document.getElementById('modalVisorReportePagos');
    const cuerpoRep = document.getElementById('cuerpoReportePagos');
    const btnGuardarRep = document.getElementById('btnGuardarReportePagos');
    const btnImprimirRep = document.getElementById('btnImprimirReportePagos');
    const btnCerrarRep = document.getElementById('btnCerrarReportePagos');
    let urlReporteActual = '';

    function abrirModalReporte(url) {
        if (!modalRep || !cuerpoRep || !url) return;
        urlReporteActual = url;
        if (btnGuardarRep) btnGuardarRep.href = url;

        modalRep.style.display = 'flex';
        if (typeof renderizarDocumentoEnModal === 'function') {
            renderizarDocumentoEnModal(url, cuerpoRep);
        }
    }

    function cerrarModalReporte() {
        if (!modalRep) return;
        modalRep.style.display = 'none';
        if (cuerpoRep) cuerpoRep.innerHTML = '';
        urlReporteActual = '';
    }

    document.querySelectorAll('.btn-ver-reporte-pdf, a[href*="pdf"], a[href*="PDF"], a[href*="reporte"]').forEach(el => {
        el.addEventListener('click', function(e) {
            const url = this.getAttribute('href') || this.getAttribute('data-url');
            if (!url || url === '#' || url.includes('admin_reporte_pagos.php')) return;
            e.preventDefault();
            abrirModalReporte(url);
        });
    });

    document.querySelectorAll('form[action*="pdf"], form[action*="PDF"], form[action*="reporte"]').forEach(form => {
        form.addEventListener('submit', function(e) {
            const action = this.getAttribute('action') || '';
            if (!action || action.includes('admin_reporte_pagos.php')) return;
            e.preventDefault();
            const params = new URLSearchParams(new FormData(this)).toString();
            const separador = action.includes('?') ? '&' : '?';
            abrirModalReporte(params ? `${action}${separador}${params}` : action);
        });
    });

    if (btnImprimirRep) {
        btnImprimirRep.addEventListener('click', function() {
            if (!urlReporteActual) return;
            const win = window.open(urlReporteActual, '_blank');
            if (win) win.focus();
        });
    }

    if (btnCerrarRep) btnCerrarRep.addEventListener('click', cerrarModalReporte);
    if (modalRep) {
        modalRep.addEventListener('click', function(e) {
            if (e.target === modalRep) cerrarModalReporte();
        });
    }
});
</script>
<?php 
$conexion->close();
include("template/footer.php"); 
?>
