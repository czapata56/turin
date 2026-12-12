<?php 
include("template/header.php"); 

$resConteoPagos = mysqli_query($conexion, "SELECT COUNT(*) AS total FROM estados WHERE estado = 'Pendiente'");
$pagosPorRevisar = ($resConteoPagos && $rowP = mysqli_fetch_assoc($resConteoPagos)) ? (int)$rowP['total'] : 0;

$queryPagados = "SELECT e.id AS id_cobro, e.descripcion, e.cantidad, e.documento, e.recibo_amenidad, e.fecha_pago, c.casa, c.eje
                 FROM estados e 
                 INNER JOIN casas c ON e.id_casa = c.id 
                 WHERE e.estado = 'Pagado' 
                 ORDER BY e.id DESC";
$resPagados = mysqli_query($conexion, $queryPagados);
?> 

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu_admin.php">
            <img src="../images/regresar_cafe.png" alt="Volver" />
        </a>
        <img src="../images/estado_cafe.png" alt="Estados" />    
        <h2>Cobros de estados</h2>
    </section>

    <section class="opciones_sub">          
        <a class="opcion_sub" href="admin_crear_cobro.php">
            <img src="../images/estado.png" alt="Generar" />Generar cobro
        </a>
        <br>
        <a class="opcion_sub" href="admin_solvencia.php">
            <img src="../images/estado.png" alt="Solvencia" />Semáforo de solvencia
        </a>
        <br>
        <a class="opcion_sub" href="admin_control_pagos.php" style="position: relative;">
            <img src="../images/estado.png" alt="Control" />Control de pagos
            <?php if ($pagosPorRevisar > 0): ?>
                <span style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%); background: var(--color-rojo); color: #ffffff !important; font-size: 12px; font-weight: bold; padding: 3px 9px; border: 2px solid var(--color-beige); border-radius: 12px; ">
                    <?php echo $pagosPorRevisar; ?>
                </span>
            <?php endif; ?>
        </a>
        <br>
        <a class="opcion_sub" href="admin_reporte_pagos.php">
            <img src="../images/estado.png" alt="Reporte" />Corte y resumen por fecha
        </a>
    </section>
    <br>

    <div class="tabla-contenedor">
        <div class="contenedor-buscador-tabla" style="margin-bottom: 10px;">
            <input type="text" id="buscarEstados" class="input-buscar-tabla" placeholder="Buscar por casa, eje, concepto o monto...">
        </div>

        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Casa</th>
                        <th>Eje</th>
                        <th>Concepto</th>
                        <th>Monto</th>
                        <th>Documentos</th>
                    </tr>
                </thead>
                <tbody id="tablaCuentas">
                    <?php if ($resPagados && mysqli_num_rows($resPagados) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($resPagados)): ?>
                            <?php 
                                $doc = trim((string)($row['documento'] ?? ''));
                                $tieneDoc = ($doc !== '' && strtolower($doc) !== 'ninguno' && file_exists("../documentos/recibos/" . $doc));

                                $reciboAm = trim((string)($row['recibo_amenidad'] ?? ''));
                                $tieneReciboSubido = ($reciboAm !== '' && file_exists("../documentos/recibos/" . $reciboAm));
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['casa'] ?? 'S/E', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['eje'] ?? 'S/N', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($row['descripcion'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if (!empty($row['fecha_pago'])): ?>
                                        <br><small style="color: #666;"><?php echo date("d/m/Y H:i", strtotime($row['fecha_pago'])); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td style="color: var(--color-cafe); font-weight: bold;">Q.<?php echo number_format((float)$row['cantidad'], 2); ?></td>
                                <td>
                                    <div style="display: flex; flex-direction: column; gap: 6px; align-items: flex-start;">
                                        <?php if ($tieneDoc): ?>
                                            <button type="button" 
                                                    class="btn-ver-doc-modal abrir-visor-doc" 
                                                    data-url="../documentos/recibos/<?php echo rawurlencode($doc); ?>"
                                                    data-titulo="Comprobante de Pago • Casa #<?php echo htmlspecialchars($row['casa'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    style="color: var(--color-rojo); font-weight: bold; font-size: 10px; white-space: nowrap;">
                                                Comprobante
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($tieneReciboSubido): ?>
                                            <button type="button" 
                                                    class="btn-ver-doc-modal abrir-visor-doc" 
                                                    data-url="../documentos/recibos/<?php echo rawurlencode($reciboAm); ?>"
                                                    data-titulo="Recibo Oficial de Amenidad • Casa #<?php echo htmlspecialchars($row['casa'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    style="background: var(--color-verde); color: var(--color-claro); padding: 3px 8px; border-radius: 6px; font-weight: bold; font-size: 8px; white-space: nowrap;">
                                                Recibo Oficial
                                            </button>
                                        <?php elseif (!$tieneDoc): ?>
                                            <span style="font-size: 10px; color: #888;">Sin recibo</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        <tr id="sinResultados" style="display: none;">
                            <td colspan="5" style="text-align: center; color: #6c757d; font-style: italic; padding: 20px;">
                                No se encontraron cuentas.
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #888; padding: 20px;">No hay pagos aprobados registrados todavía.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="modalVisorDocumento" class="visor-doc-overlay">
    <div class="visor-doc-card">
        <div class="visor-doc-header">
            <h5 id="tituloVisorDoc">Documento</h5>
            <div class="visor-doc-acciones">
                <a id="btnDescargarVisorDoc" href="#" download target="_blank" class="btn-visor-descargar">Descargar</a>
                <button type="button" id="btnCerrarVisorDoc" class="btn-visor-cerrar" title="Cerrar">✖</button>
            </div>
        </div>
        <div id="cuerpoVisorDoc" class="visor-doc-body"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toast = document.getElementById('contenedor-notificaciones');

    function mostrarMensajeApp(texto, tipo) {
        if (!toast || !texto) return;
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => { toast.classList.remove('mostrar'); }, 4000);
    }

    <?php 
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (isset($_SESSION['notificacion_exito'])): 
        $msgExito = $_SESSION['notificacion_exito'];
        unset($_SESSION['notificacion_exito']);
    ?>
        mostrarMensajeApp(<?php echo json_encode($msgExito); ?>, "exito");
    <?php endif; ?>

    const inputBuscar = document.getElementById('buscarEstados');
    const filas = document.querySelectorAll('#tablaCuentas tr:not(#sinResultados)');
    const filaVacia = document.getElementById('sinResultados');

    if (inputBuscar && filas.length > 0) {
        inputBuscar.addEventListener('keyup', function() {
            const filtro = this.value.toLowerCase().trim();
            let visibles = 0;

            filas.forEach(fila => {
                if (fila.cells.length < 5) return;
                const coincide = fila.textContent.toLowerCase().includes(filtro);
                fila.style.display = coincide ? '' : 'none';
                if (coincide) visibles++;
            });

            if (filaVacia) {
                filaVacia.style.display = (visibles === 0 && filtro !== '') ? '' : 'none';
            }
        });
    }

    const modalVisor = document.getElementById('modalVisorDocumento');
    const tituloVisor = document.getElementById('tituloVisorDoc');
    const cuerpoVisor = document.getElementById('cuerpoVisorDoc');
    const btnDescargar = document.getElementById('btnDescargarVisorDoc');
    const btnCerrarVisor = document.getElementById('btnCerrarVisorDoc');

    function cerrarModalVisor() {
        if (!modalVisor) return;
        modalVisor.style.display = 'none';
        if (cuerpoVisor) cuerpoVisor.innerHTML = '';
    }

        document.querySelectorAll('.abrir-visor-doc').forEach(btn => {
        btn.addEventListener('click', function() {
            const url = this.getAttribute('data-url') || '';
            const titulo = this.getAttribute('data-titulo') || 'Documento';
            if (!url || !modalVisor) return;

            tituloVisor.textContent = titulo;
            btnDescargar.href = url;
            modalVisor.style.display = 'flex';
            renderizarDocumentoEnModal(url, cuerpoVisor);
        });
    });


    if (btnCerrarVisor) btnCerrarVisor.addEventListener('click', cerrarModalVisor);
    if (modalVisor) {
        modalVisor.addEventListener('click', function(e) {
            if (e.target === modalVisor) cerrarModalVisor();
        });
    }
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
