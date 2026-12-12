<?php 
include("template/header.php"); 

if (isset($_GET['eliminar']) && !empty($_GET['eliminar'])) {
    $idEliminar = intval($_GET['eliminar']);

    $stmtSel = $conexion->prepare("SELECT archivo_pdf FROM actas_asamblea WHERE id = ? LIMIT 1");
    $stmtSel->bind_param("i", $idEliminar);
    $stmtSel->execute();
    $resSel = $stmtSel->get_result()->fetch_assoc();
    $stmtSel->close();

    if ($resSel) {
        $archivoBorrar = trim((string)($resSel['archivo_pdf'] ?? ''));
        if ($archivoBorrar !== '') {
            $rutaBorrar = "../documentos/actas/asamblea/" . basename($archivoBorrar);
            if (file_exists($rutaBorrar)) {
                @unlink($rutaBorrar);
            }
        }

        $stmtDel = $conexion->prepare("DELETE FROM actas_asamblea WHERE id = ?");
        $stmtDel->bind_param("i", $idEliminar);
        $stmtDel->execute();
        $stmtDel->close();

        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $_SESSION['notificacion_exito'] = "Acta eliminada correctamente.";
    }
    header("Location: admin_actas_asamblea.php");
    exit();
}

$queryListado = "SELECT id, nombre, archivo_pdf, fecha_registro FROM actas_asamblea ORDER BY id DESC";
$resListado = mysqli_query($conexion, $queryListado);
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_documentos.php">
            <img src="../images/regresar_cafe.png" alt="Regresar" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Actas" />    
        <h2>Actas de Asamblea</h2>
    </section>

    <section class="opciones_sub">          
        <a class="opcion_sub" href="admin_nueva_acta_asamblea.php">
            <img src="../images/info.png" alt="Nueva" />Nueva acta de asamblea
        </a>
    </section>

    <div class="contenedor-historial">
        <div class="admin-tabla-container">
            <h4>Actas Publicadas</h4>
            <div class="tabla-scroll-contenedor">
                <table class="tabla-responsiva">
                    <thead>
                        <tr>
                            <th>Título del Acta</th>
                            <th>Fecha</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resListado && mysqli_num_rows($resListado) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($resListado)): ?>
                                <?php 
                                    $archivo = trim((string)($row['archivo_pdf'] ?? ''));
                                    $existePdf = ($archivo !== '' && file_exists("../documentos/actas/asamblea/" . $archivo));
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo date("d/m/Y", strtotime($row['fecha_registro'])); ?></td>
                                    <td style="white-space: nowrap;">
                                        <?php if ($existePdf): ?>
                                            <a href="../documentos/actas/asamblea/<?php echo rawurlencode($archivo); ?>" target="_blank" rel="noopener noreferrer" style="color: var(--color-verde); font-weight: bold; text-decoration: none; margin-right: 10px;">
                                                Ver
                                            </a>
                                        <?php endif; ?>
                                        <button type="button" 
                                                class="btn-abrir-modal-eliminar"
                                                data-id="<?php echo (int)$row['id']; ?>"
                                                data-nombre="<?php echo htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                                                style="background: none; border: none; color: var(--color-cafe); font-weight: bold; font-size: 12px; cursor: pointer; padding: 0;">
                                            Eliminar
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="3" style="text-align: center; color: #888;">No hay actas registradas.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div id="modalConfirmarEliminar" class="modal-confirm-overlay">
    <div class="modal-confirm-card">
        <span class="modal-confirm-icono">Eliminar</span>
        <h3 class="modal-confirm-titulo">¿Eliminar acta?</h3>
        <p id="textoModalEliminar" class="modal-confirm-texto">Esta acción eliminará el documento permanentemente.</p>
        <div class="modal-confirm-acciones">
            <button type="button" id="btnCancelarEliminar" class="btn-modal-cancelar">Cancelar</button>
            <a id="btnConfirmarEliminar" href="#" class="btn-modal-eliminar">Sí, eliminar</a>
        </div>
    </div>
</div>
<div id="modalVisorActaAsamblea" class="visor-comp-overlay">
    <div class="visor-comp-card" style="max-width: 820px;">
        <div class="visor-comp-header">
            <h5 id="tituloVisorActa">Acta de Asamblea</h5>
            <div class="visor-comp-acciones">
                <button type="button" id="btnImprimirActaAsamblea" class="btn-visor-comp-descargar" style="background: var(--color-cafe-oscuro); color: #fff; border: none; cursor: pointer;">Imprimir/Guardar</button>
                <button type="button" id="btnCerrarActaAsamblea" class="btn-visor-comp-cerrar" title="Cerrar">✖</button>
            </div>
        </div>
        <div id="cuerpoActaAsamblea" class="visor-comp-body"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toast = document.getElementById('contenedor-notificaciones');
    const modal = document.getElementById('modalConfirmarEliminar');
    const textoModal = document.getElementById('textoModalEliminar');
    const btnCancelar = document.getElementById('btnCancelarEliminar');
    const btnConfirmar = document.getElementById('btnConfirmarEliminar');

    const modalActa = document.getElementById('modalVisorActaAsamblea');
    const tituloActa = document.getElementById('tituloVisorActa');
    const cuerpoActa = document.getElementById('cuerpoActaAsamblea');
    const btnGuardarActa = document.getElementById('btnGuardarActaAsamblea');
    const btnImprimirActa = document.getElementById('btnImprimirActaAsamblea');
    const btnCerrarActa = document.getElementById('btnCerrarActaAsamblea');
    let urlActaActual = '';

    document.querySelectorAll('.btn-abrir-modal-eliminar').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const nombre = this.getAttribute('data-nombre');
            textoModal.textContent = `¿Seguro que deseas eliminar "${nombre}"? Esta acción no se puede deshacer.`;
            btnConfirmar.href = `admin_actas_asamblea.php?eliminar=${id}`;
            modal.style.display = 'flex';
        });
    });

    btnCancelar.addEventListener('click', () => { modal.style.display = 'none'; });
    modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });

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

        function abrirModalActa(url, titulo) {
        if (!modalActa || !cuerpoActa || !url) return;
        urlActaActual = url;
        if (tituloActa) tituloActa.textContent = titulo || 'Acta de Asamblea';
        if (btnGuardarActa) btnGuardarActa.href = url;

        modalActa.style.display = 'flex';
        if (typeof renderizarDocumentoEnModal === 'function') {
            renderizarDocumentoEnModal(url, cuerpoActa);
        }
    }

    function cerrarModalActa() {
        if (!modalActa) return;
        modalActa.style.display = 'none';
        if (cuerpoActa) cuerpoActa.innerHTML = '';
        urlActaActual = '';
    }

    // Intercepta botones (.btn-ver-acta-pdf) o enlaces hacia archivos PDF / carpetas de actas
    document.querySelectorAll('.btn-ver-acta-pdf, a[href*=".pdf"], a[href*=".PDF"], a[href*="actas/"]').forEach(el => {
        el.addEventListener('click', function(e) {
            const url = this.getAttribute('href') || this.getAttribute('data-url');
            if (!url || url === '#') return;
            e.preventDefault();
            const titulo = this.getAttribute('data-titulo') || 'Acta de Asamblea';
            abrirModalActa(url, titulo);
        });
    });

    if (btnImprimirActa) {
        btnImprimirActa.addEventListener('click', function() {
            if (!urlActaActual) return;
            const win = window.open(urlActaActual, '_blank');
            if (win) win.focus();
        });
    }

    if (btnCerrarActa) btnCerrarActa.addEventListener('click', cerrarModalActa);
    if (modalActa) {
        modalActa.addEventListener('click', function(e) {
            if (e.target === modalActa) cerrarModalActa();
        });
    }
});
</script>

<?php include("template/footer.php"); ?>
