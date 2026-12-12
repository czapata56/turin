<?php 
include("template/header.php"); 

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_reservas_finalizadas.php");
    exit();
}

$id_reserva = intval($_GET['id']);

$stmtInfo = $conexion->prepare(
    "SELECT r.*, a.nombre AS lugar, u.nombre, u.apellido, c.casa, c.eje 
     FROM reservas r 
     INNER JOIN amenidades a ON r.amenidad_id = a.id
     INNER JOIN usuarios u ON r.id_user = u.id 
     LEFT JOIN casas c ON u.id_casa = c.id
     WHERE r.id = ? LIMIT 1"
);
$stmtInfo->bind_param("i", $id_reserva);
$stmtInfo->execute();
$info = $stmtInfo->get_result()->fetch_assoc();
$stmtInfo->close();

$stmtCheck = $conexion->prepare("SELECT * FROM inspecciones_reserva WHERE id_reserva = ? ORDER BY id ASC");
$stmtCheck->bind_param("i", $id_reserva);
$stmtCheck->execute();
$resChecklists = $stmtCheck->get_result();

$checklist_pre = null;
$checklist_post = null;

while ($chk = $resChecklists->fetch_assoc()) {
    if ($chk['tipo_evento'] === 'PRE') $checklist_pre = $chk;
    if ($chk['tipo_evento'] === 'POST') $checklist_post = $chk;
}
$stmtCheck->close();

$firmaPreFile  = ($checklist_pre && !empty($checklist_pre['firma'])) ? basename($checklist_pre['firma']) : '';
$firmaPostFile = ($checklist_post && !empty($checklist_post['firma'])) ? basename($checklist_post['firma']) : '';

$tieneFirmaPre  = ($firmaPreFile !== '' && file_exists("../images/firmas/" . $firmaPreFile));
$tieneFirmaPost = ($firmaPostFile !== '' && file_exists("../images/firmas/" . $firmaPostFile));

$items_evaluar = [
    'b_damas_limpio' => 'Baños damas limpio?',
    'b_damas_papel' => 'Papel higiénico? (Damas)',
    'b_damas_funciona' => 'Funciona baño damas?',
    'b_caballeros_limpio' => 'Baño caballeros limpio?',
    'b_caballeros_papel' => 'Papel higiénico? (Caballeros)',
    'b_caballeros_funciona' => 'Funciona baño de caballeros?',
    'lavamanos_limpios' => 'Lavamanos limpios?',
    'lavamanos_funcionando' => 'Lavamanos funcionando?',
    'lavamanos_buen_estado' => 'Lavamanos en buen estado?',
    'dispensadores_jabon' => 'Dispensadores jabón en buen estado?',
    'hay_jabon' => 'Hay jabón para manos?',
    'dispensadores_papel' => 'Dispensadores papel en buen estado?'
];
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_reservas_menu.php">
            <img src="../images/regresar_cafe.png" alt="volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="resumen" />    
        <h2>Resumen de Inspección</h2>
    </section>

    <div class="box-container" style="max-width: 700px; margin: 0 auto; padding: 15px;">
        
        <div class="titulo_inspeccion">
            <p style="margin: 4px 0;"><strong>Vecino:</strong> <?php echo htmlspecialchars(($info['nombre'] ?? '') . ' ' . ($info['apellido'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
            <p style="margin: 4px 0;"><strong>Propiedad:</strong> Casa #<?php echo htmlspecialchars($info['casa'] ?? 'S/N', ENT_QUOTES, 'UTF-8'); ?> | Eje <?php echo htmlspecialchars($info['eje'] ?? 'S/N', ENT_QUOTES, 'UTF-8'); ?></p>
            <p style="margin: 4px 0;"><strong>Amenidad Usada:</strong> <?php echo htmlspecialchars($info['lugar'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
            <hr style="border: 0; border-top: 1px solid #e2dacb; margin: 5px 0;">
            <p style="margin: 4px 0; color: var(--color-verde);"><strong>Entrega (PRE):</strong> <?php echo !empty($checklist_pre['creado_el']) ? date("d/m/Y H:i", strtotime($checklist_pre['creado_el'])) : 'No registrada'; ?></p>
            <p style="margin: 4px 0; color: var(--color-cafe);"><strong>Devolución (POST):</strong> <?php echo !empty($checklist_post['creado_el']) ? date("d/m/Y H:i", strtotime($checklist_post['creado_el'])) : 'No registrada'; ?></p>
        </div>

        <div class="tabla-scroll-inspeccion">
            <table>
                <thead>
                    <tr>
                        <th style="padding: 10px;">Característica Evaluada</th>
                        <th style="padding: 10px; text-align: center;">Pre-Evento (Entrega)</th>
                        <th style="padding: 10px; text-align: center;">Post-Evento (Cierre)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items_evaluar as $campo => $label): ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 10px; font-weight: 500;"><?php echo $label; ?></td>
                            
                            <td style="padding: 10px; text-align: center;">
                                <?php if ($checklist_pre): ?>
                                    <?php echo $checklist_pre[$campo] == 1 ? '<span style="color: var(--color-verde); font-weight: bold;">SÍ</span>' : '<span style="color: var(--color-rojo); font-weight: bold;">NO</span>'; ?>
                                <?php else: ?> - <?php endif; ?>
                            </td>

                            <td style="padding: 10px; text-align: center;">
                                <?php if ($checklist_post): ?>
                                    <?php echo $checklist_post[$campo] == 1 ? '<span style="color: var(--color-verde); font-weight: bold;">SÍ</span>' : '<span style="color: var(--color-rojo); font-weight: bold;">NO</span>'; ?>
                                <?php else: ?> - <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="firmas-resumen-grid">
            <div class="firma-resumen-card">
                <div class="firma-resumen-lienzo">
                    <?php if ($tieneFirmaPre): ?>
                        <img src="../images/firmas/<?php echo rawurlencode($firmaPreFile); ?>" alt="Firma Entrega">
                    <?php else: ?>
                        <span style="color: #999; font-size: 12px; font-style: italic;">Sin firma registrada</span>
                    <?php endif; ?>
                </div>
                <strong style="display: block; color: var(--color-cafe); font-size: 13px;">Firma Entrega (Pre-Evento)</strong>
                <small style="color: #666; font-size: 11px;"><?php echo htmlspecialchars(($info['nombre'] ?? '') . ' ' . ($info['apellido'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></small>
            </div>

            <div class="firma-resumen-card">
                <div class="firma-resumen-lienzo">
                    <?php if ($tieneFirmaPost): ?>
                        <img src="../images/firmas/<?php echo rawurlencode($firmaPostFile); ?>" alt="Firma Devolución">
                    <?php else: ?>
                        <span style="color: #999; font-size: 12px; font-style: italic;">Pendiente de firma</span>
                    <?php endif; ?>
                </div>
                <strong style="display: block; color: var(--color-cafe-oscuro); font-size: 13px;">Firma Devolución (Post-Evento)</strong>
                <small style="color: #666; font-size: 11px;"><?php echo htmlspecialchars(($info['nombre'] ?? '') . ' ' . ($info['apellido'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></small>
            </div>
        </div>

    </div>
        <div style="text-align: center;">
            <a href="generar_pdf_reserva.php?id=<?php echo $id_reserva; ?>" target="_blank" style="background-color: var(--color-cafe); color: white; padding: 10px 16px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 13px; display: inline-flex; align-items: center; gap: 8px;">
                Descargar documento PDF
            </a>
        </div>
</div>

<div id="modalVisorPdfReservas" class="visor-pdf-res-overlay">
    <div class="visor-pdf-res-card">
        <div class="visor-pdf-res-header">
            Resumen de Reservas (PDF)
            <div class="visor-pdf-res-acciones">
                <button type="button" id="btnImprimirPdfReservas" class="btn-pdf-res-top btn-pdf-res-imprimir">
                    Guardar/ Imprimir
                </button>
                <button type="button" id="btnCerrarPdfReservas" class="btn-pdf-res-cerrar" title="Cerrar">
                    ✖
                </button>
            </div>
        </div>
        <div class="visor-pdf-res-body">
            <iframe id="iframePdfReservas" src=""></iframe>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalPdf = document.getElementById('modalVisorPdfReservas');
    const iframePdf = document.getElementById('iframePdfReservas');
    const btnGuardar = document.getElementById('btnGuardarPdfReservas');
    const btnImprimir = document.getElementById('btnImprimirPdfReservas');
    const btnCerrar = document.getElementById('btnCerrarPdfReservas');

    function abrirModalPdf(urlPdf) {
        if (!modalPdf || !iframePdf || !urlPdf) return;
        iframePdf.src = urlPdf;
        if (btnGuardar) btnGuardar.href = urlPdf;
        modalPdf.style.display = 'flex';
    }

    function cerrarModalPdf() {
        if (!modalPdf) return;
        modalPdf.style.display = 'none';
        if (iframePdf) iframePdf.src = '';
    }

    document.querySelectorAll('.btn-abrir-modal-pdf, a[href*="pdf"], a[href*="PDF"]').forEach(el => {
        el.addEventListener('click', function(e) {
            const url = this.getAttribute('href') || this.getAttribute('data-url');
            if (!url || url === '#') return;
            e.preventDefault();
            abrirModalPdf(url);
        });
    });

    if (btnImprimir && iframePdf) {
        btnImprimir.addEventListener('click', function() {
            try {
                iframePdf.contentWindow.focus();
                iframePdf.contentWindow.print();
            } catch (err) {
                window.open(iframePdf.src, '_blank');
            }
        });
    }

    if (btnCerrar) btnCerrar.addEventListener('click', cerrarModalPdf);
    if (modalPdf) {
        modalPdf.addEventListener('click', function(e) {
            if (e.target === modalPdf) cerrarModalPdf();
        });
    }
});
</script>




<?php 
$conexion->close();
include("template/footer.php"); 
?>
