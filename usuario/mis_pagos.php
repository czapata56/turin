<?php 
include("template/header.php"); 

$iduser = intval($iduser);

$stmtUser = $conexion->prepare(
    "SELECT u.nombre AS user_nombre, u.apellido AS user_apellido, u.id_casa, c.casa, c.eje 
     FROM usuarios u 
     INNER JOIN casas c ON u.id_casa = c.id 
     WHERE u.id = ? LIMIT 1"
);
$stmtUser->bind_param("i", $iduser);
$stmtUser->execute();
$datosCasa = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

$id_casa_usuario = isset($datosCasa['id_casa']) ? intval($datosCasa['id_casa']) : 0;

function guardarComprobanteVecino($file, $carpeta) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > 15 * 1024 * 1024) return false;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeReal = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $mimesPermitidos = array(
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp'
    );

    if (!isset($mimesPermitidos[$mimeReal])) return false;

    if (!file_exists($carpeta)) {
        mkdir($carpeta, 0755, true);
    }

    $ext = $mimesPermitidos[$mimeReal];
    $nuevoNombre = uniqid("comp_user_", true) . "." . $ext;
    return move_uploaded_file($file['tmp_name'], $carpeta . $nuevoNombre) ? $nuevoNombre : false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subir_comprobante_vecino']) && $id_casa_usuario > 0) {
    $idCobro = intval($_POST['id_cobro'] ?? 0);
    $fechaInput = trim($_POST['fecha_pago_vecino'] ?? '');

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInput)) {
        $fechaPagoFinal = date('Y-m-d H:i:s');
    } else {
        $fechaPagoFinal = $fechaInput . ' ' . date('H:i:s');
    }

    $stmtVer = $conexion->prepare("SELECT id, documento FROM estados WHERE id = ? AND id_casa = ? AND estado = 'Pendiente' LIMIT 1");
    $stmtVer->bind_param("ii", $idCobro, $id_casa_usuario);
    $stmtVer->execute();
    $cobroActual = $stmtVer->get_result()->fetch_assoc();
    $stmtVer->close();

    if (session_status() === PHP_SESSION_NONE) session_start();

    if ($cobroActual) {
        $carpeta = "../documentos/recibos/";
        $archivoGuardado = guardarComprobanteVecino($_FILES['archivo_comprobante'] ?? null, $carpeta);

        if ($archivoGuardado) {
            $docAnterior = trim((string)($cobroActual['documento'] ?? ''));
            if ($docAnterior !== '' && strtolower($docAnterior) !== 'ninguno' && file_exists($carpeta . $docAnterior)) {
                @unlink($carpeta . $docAnterior);
            }

            $metodo = 'En Linea';
            $stmtUpd = $conexion->prepare("UPDATE estados SET documento = ?, fecha_pago = ?, metodo_pago = ? WHERE id = ?");
            $stmtUpd->bind_param("sssi", $archivoGuardado, $fechaPagoFinal, $metodo, $idCobro);
            $stmtUpd->execute();
            $stmtUpd->close();

            $_SESSION['notificacion_exito'] = "Comprobante enviado. Queda pendiente de revisión.";
        } else {
            $_SESSION['notificacion_error'] = "El archivo debe ser PDF o imagen (JPG/PNG) menor a 15 MB.";
        }
    } else {
        $_SESSION['notificacion_error'] = "No se pudo procesar este cobro.";
    }

    header("Location: mis_pagos.php");
    exit();
}

$cobrosPendientes = array();
$historialPagos = array();
$totalPendiente = 0.0;

if ($id_casa_usuario > 0) {
        $stmtEstados = $conexion->prepare(
        "SELECT e.id, e.descripcion, e.cantidad, e.estado, e.documento, e.recibo_amenidad, e.fecha_pago, e.metodo_pago
         FROM estados e 
         WHERE e.id_casa = ? 
         ORDER BY e.id DESC"
    );

    $stmtEstados->bind_param("i", $id_casa_usuario);
    $stmtEstados->execute();
    $resEstados = $stmtEstados->get_result();

    while ($fila = $resEstados->fetch_assoc()) {
        if ($fila['estado'] === 'Pendiente') {
            $cobrosPendientes[] = $fila;
            $totalPendiente += (float)$fila['cantidad'];
        } elseif ($fila['estado'] === 'Pagado') {
            $historialPagos[] = $fila;
        }
    }
    $stmtEstados->close();
}
?>
<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu.php">
            <img src="../images/regresar.png" alt="Regresar" />
        </a>
        <img src="../images/estado_verde.png" alt="Pagos" />
        <h2>Estado de Cuenta</h2>    
    </section>

    <div class="bloque-pagos">
        <?php if ($id_casa_usuario > 0 && $datosCasa): ?>
            <div class="info-propiedad">
                Propiedad: <strong>CASA <?php echo htmlspecialchars($datosCasa['casa'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?>
                <?php if (!empty($datosCasa['eje'])): ?>
                    | EJE: <?php echo htmlspecialchars($datosCasa['eje'], ENT_QUOTES, 'UTF-8'); ?></strong>
                <?php endif; ?>
                <br>Residente: <strong><?php echo htmlspecialchars($datosCasa['user_nombre'] . " " . $datosCasa['user_apellido'], ENT_QUOTES, 'UTF-8'); ?></strong>
            </div>
        <?php endif; ?>

        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h2><img src="../images/saldo_verde.png" alt="Saldo" /> Saldos Pendientes</h2>
            <?php if ($totalPendiente > 0): ?>
                <span class="total-pendiente">
                    Total: Q.<?php echo number_format($totalPendiente, 2); ?>
                </span>
            <?php endif; ?>
        </div>

        <div class="pagos-scroll-contenedor">
            <?php if ($id_casa_usuario === 0): ?>
                <span class="sin-pagos" style="color: #6c757d;">Tu usuario no tiene ninguna casa asignada en el sistema. Comunícate con administración.</span>
            <?php elseif (count($cobrosPendientes) > 0): ?>
                <?php foreach ($cobrosPendientes as $row): ?>
                    <?php 
                        $docPend = trim((string)($row['documento'] ?? ''));
                        $yaSubio = ($docPend !== '' && strtolower($docPend) !== 'ninguno' && file_exists("../documentos/recibos/" . $docPend));
                    ?>
                    <div class="card-pago">
                        <div class="detalles-pago">
                            <span class="concepto"><?php echo htmlspecialchars($row['descripcion'], ENT_QUOTES, 'UTF-8'); ?></span>
                            
                            <?php if ($yaSubio): ?>
                                <span class="badge-en-revision">
                                    En revisión <?php echo !empty($row['fecha_pago']) ? '(' . date("d/m/Y", strtotime($row['fecha_pago'])) . ')' : ''; ?>
                                </span>
                                <div style="display: flex; gap: 8px; align-items: center; margin-top: 5px; flex-wrap: wrap;">
                                    <button type="button" 
                                            class="abrir-visor-doc-user" 
                                            data-url="../documentos/recibos/<?php echo rawurlencode($docPend); ?>"
                                            data-titulo="Comprobante Enviado"
                                            style="background: none; border: none; padding: 0; font-size: 12px; color: var(--color-cafe); font-weight: bold; cursor: pointer;">
                                        Ver enviado
                                    </button>
                                    <button type="button" 
                                            class="btn-reportar-pago btn-abrir-modal-pago"
                                            style="margin-top: 0; background: var(--color-cafe); padding: 4px 9px; font-size: 11px;"
                                            data-id="<?php echo (int)$row['id']; ?>"
                                            data-concepto="<?php echo htmlspecialchars($row['descripcion'], ENT_QUOTES, 'UTF-8'); ?>"
                                            data-monto="Q.<?php echo number_format((float)$row['cantidad'], 2); ?>">
                                        Cambiar archivo
                                    </button>
                                </div>
                            <?php else: ?>
                                <span class="estado-badge-pendiente">Pendiente de pago</span>
                                <button type="button" 
                                        class="btn-reportar-pago btn-abrir-modal-pago"
                                        data-id="<?php echo (int)$row['id']; ?>"
                                        data-concepto="<?php echo htmlspecialchars($row['descripcion'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-monto="Q.<?php echo number_format((float)$row['cantidad'], 2); ?>">
                                    Subir comprobante de pago
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="monto-pago-pendiente">
                            Q.<?php echo number_format((float)$row['cantidad'], 2); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="sin-pagos">
                    ¡Excelente! Te encuentras totalmente al día.
                </div>
            <?php endif; ?>
        </div>
        <h2><img src="../images/calendario.png" alt="Historial" /> Historial de Pagos</h2>
        <div class="pagos-scroll-contenedor">
            <?php if ($id_casa_usuario > 0 && count($historialPagos) > 0): ?>
                                <?php foreach ($historialPagos as $rowH): ?>
                    <?php 
                        $doc = trim((string)($rowH['documento'] ?? ''));
                        $existeDoc = ($doc !== '' && strtolower($doc) !== 'ninguno' && file_exists("../documentos/recibos/" . $doc));

                        $reciboAm = trim((string)($rowH['recibo_amenidad'] ?? ''));
                        $existeReciboSubido = ($reciboAm !== '' && file_exists("../documentos/recibos/" . $reciboAm));

                        $metodo = $rowH['metodo_pago'] ?? '';
                        if ($metodo === '' && $doc !== '') {
                            $metodo = (strpos($doc, 'efectivo_') === 0) ? 'Efectivo' : 'En Línea';
                        }
                    ?>
                    <div class="card-historial">
                        <div class="detalles-pago">
                            <span class="concepto"><?php echo htmlspecialchars($rowH['descripcion'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="estado-badge-pagado">
                                Realizado<?php echo !empty($rowH['fecha_pago']) ? ' • ' . date("d/m/Y", strtotime($rowH['fecha_pago'])) : ''; ?>
                            </span>
                            
                            <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-top: 6px; align-items: center;">
                                <?php if ($existeDoc): ?>
                                    <button type="button" 
                                            class="btn-recibo-pdf abrir-visor-doc-user" 
                                            data-url="../documentos/recibos/<?php echo rawurlencode($doc); ?>"
                                            data-titulo="Comprobante de Pago"
                                            style="margin-top: 0; border: none; cursor: pointer;">
                                        Comprobante <?php echo $metodo !== '' ? '(' . htmlspecialchars($metodo, ENT_QUOTES, 'UTF-8') . ')' : ''; ?>
                                    </button>
                                <?php endif; ?>

                                <?php if ($existeReciboSubido): ?>
                                    <button type="button" 
                                            class="btn-recibo-pdf abrir-visor-doc-user" 
                                            data-url="../documentos/recibos/<?php echo rawurlencode($reciboAm); ?>"
                                            data-titulo="Recibo Oficial"
                                            style="margin-top: 0; border: none; cursor: pointer; background: var(--color-verde); color: #fff !important;">
                                        Recibo
                                    </button>
                                <?php endif; ?>

                                <?php if (!$existeDoc && !$existeReciboSubido): ?>
                                    <span style="font-size: 12px; color: #888; font-style: italic;">Sin documento</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="monto-pago-pagado">
                            Q.<?php echo number_format((float)$rowH['cantidad'], 2); ?>
                        </div>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>
                <span class="sin-pagos">No se registran transacciones cobradas en el historial de esta casa.</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="modalVisorDocUser" class="visor-doc-user-overlay">
    <div class="visor-doc-user-card">
        <div class="visor-doc-user-header">
            <h5 id="tituloVisorDocUser">Documento</h5>
            <div class="visor-doc-user-acciones">
                <a id="btnDescargarDocUser" href="#" download class="btn-visor-user-descargar">Guardar</a>
                <button type="button" id="btnCerrarDocUser" class="btn-visor-user-cerrar" title="Cerrar">✖</button>
            </div>
        </div>
        <div id="cuerpoVisorDocUser" class="visor-doc-user-body"></div>
    </div>
</div>

<div id="modalSubirPagoVecino" class="modal-pago-overlay">
    <div class="modal-pago-card">
        <h3>Reportar Pago en Línea</h3>
        <p id="modalPagoDetalle" class="modal-pago-sub">Concepto • Monto</p>

        <form method="POST" enctype="multipart/form-data" id="formSubirPagoVecino">
            <input type="hidden" name="id_cobro" id="modalIdCobro" value="">
            <input type="hidden" name="subir_comprobante_vecino" value="1">

            <div class="campo-modal-pago">
                <label for="fecha_pago_vecino">Fecha en que realizaste el pago:</label>
                <input type="date" name="fecha_pago_vecino" id="fecha_pago_vecino" value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>" required>
            </div>

            <div class="campo-modal-pago">
                <label>📎 Comprobante (PDF o Foto):</label>
                <label for="archivo_comprobante_vecino" class="label-file-vecino" id="boxFileVecino">
                    <span id="textoFileVecino">Seleccionar archivo...</span>
                </label>
                <input type="file" name="archivo_comprobante" id="archivo_comprobante_vecino" accept="application/pdf,image/*" required style="display: none;">
            </div>

            <div class="modal-pago-botones">
                <button type="button" id="btnCancelarPagoVecino" class="btn-mp-cancelar">Cancelar</button>
                <button type="submit" class="btn-mp-enviar">Enviar a revisión</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('modalSubirPagoVecino');
    const modalDetalle = document.getElementById('modalPagoDetalle');
    const inputIdCobro = document.getElementById('modalIdCobro');
    const btnCancelar = document.getElementById('btnCancelarPagoVecino');
    const fileInput = document.getElementById('archivo_comprobante_vecino');
    const textoFile = document.getElementById('textoFileVecino');
    const boxFile = document.getElementById('boxFileVecino');
    const formPago = document.getElementById('formSubirPagoVecino');
    const pantallaCarga = document.getElementById('pantalla-carga');
    const toast = document.getElementById('contenedor-notificaciones');

    document.querySelectorAll('.btn-abrir-modal-pago').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const concepto = this.getAttribute('data-concepto');
            const monto = this.getAttribute('data-monto');

            inputIdCobro.value = id;
            modalDetalle.textContent = `${concepto} — ${monto}`;
            if (fileInput) fileInput.value = '';
            if (textoFile) textoFile.textContent = 'Seleccionar archivo...';
            if (boxFile) {
                boxFile.style.borderColor = '#253022';
                boxFile.style.background = '#f6f8f5';
            }
            modal.style.display = 'flex';
        });
    });

    if (btnCancelar) {
        btnCancelar.addEventListener('click', () => { modal.style.display = 'none'; });
    }
    if (modal) {
        modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });
    }

    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const f = this.files ? this.files.item(0) : null;
            if (f) {
                textoFile.textContent = '' + f.name;
                boxFile.style.borderColor = 'var(--color-verde)';
                boxFile.style.background = 'var(--color-beige)';
            }
        });
    }

    if (formPago && pantallaCarga) {
        formPago.addEventListener('submit', function() {
            modal.style.display = 'none';
            pantallaCarga.style.display = 'flex';
        });
    }

    function mostrarToast(msg, tipo) {
        if (!toast || !msg) return;
        toast.textContent = msg;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => { toast.classList.remove('mostrar'); }, 4000);
    }

    <?php 
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (isset($_SESSION['notificacion_exito'])): 
        $mEx = $_SESSION['notificacion_exito'];
        unset($_SESSION['notificacion_exito']);
    ?>
        mostrarToast(<?php echo json_encode($mEx); ?>, 'exito');
    <?php endif; ?>

    <?php 
    if (isset($_SESSION['notificacion_error'])): 
        $mEr = $_SESSION['notificacion_error'];
        unset($_SESSION['notificacion_error']);
    ?>
        mostrarToast(<?php echo json_encode($mEr); ?>, 'error');
    <?php endif; ?>
    const modalVisor = document.getElementById('modalVisorDocUser');
    const tituloVisor = document.getElementById('tituloVisorDocUser');
    const cuerpoVisor = document.getElementById('cuerpoVisorDocUser');
    const btnDescargar = document.getElementById('btnDescargarDocUser');
    const btnCerrar = document.getElementById('btnCerrarDocUser');

    function cerrarVisorUser() {
        if (!modalVisor) return;
        modalVisor.style.display = 'none';
        if (cuerpoVisor) cuerpoVisor.innerHTML = '';
    }

    document.querySelectorAll('.abrir-visor-doc-user').forEach(btn => {
        btn.addEventListener('click', function() {
            const url = this.getAttribute('data-url') || '';
            const titulo = this.getAttribute('data-titulo') || 'Documento';
            if (!url || !modalVisor) return;

            if (tituloVisor) tituloVisor.textContent = titulo;
            if (btnDescargar) btnDescargar.href = url;
            
            modalVisor.style.display = 'flex';
            if (typeof renderizarDocumentoEnModal === 'function') {
                renderizarDocumentoEnModal(url, cuerpoVisor);
            }
        });
    });

    if (btnCerrar) btnCerrar.addEventListener('click', cerrarVisorUser);
    if (modalVisor) {
        modalVisor.addEventListener('click', function(e) {
            if (e.target === modalVisor) cerrarVisorUser();
        });
    }
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
