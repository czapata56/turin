<?php 
include("template/header.php"); 

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_control_pagos.php");
    exit();
}

$id_estado = intval($_GET['id']);
$errorPago = "";

function validarYGuardarReciboSubido($file, $carpeta) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > 15 * 1024 * 1024) return false;
    if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'pdf') return false;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeReal = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if ($mimeReal !== 'application/pdf') return false;

    if (!file_exists($carpeta)) mkdir($carpeta, 0755, true);
    $nuevoNombre = uniqid("recibo_", true) . ".pdf";
    return move_uploaded_file($file['tmp_name'], $carpeta . $nuevoNombre) ? $nuevoNombre : false;
}

function guardarReciboAmenidadSubido($file, $carpeta) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > 15 * 1024 * 1024) return false;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeReal = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $permitidos = array(
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp'
    );
    if (!isset($permitidos[$mimeReal])) return false;

    if (!file_exists($carpeta)) mkdir($carpeta, 0755, true);
    $nuevoNombre = uniqid("recibo_am_", true) . "." . $permitidos[$mimeReal];
    return move_uploaded_file($file['tmp_name'], $carpeta . $nuevoNombre) ? $nuevoNombre : false;
}

function esCobroDeAmenidad($conexion, $id_estado, $descripcion) {
    $stmtAm = $conexion->prepare("SELECT id FROM reservas WHERE id_estado_cobro = ? LIMIT 1");
    $stmtAm->bind_param("i", $id_estado);
    $stmtAm->execute();
    $resAm = $stmtAm->get_result();
    $tieneReserva = ($resAm && $resAm->num_rows > 0);
    $stmtAm->close();

    if ($tieneReserva) return true;
    if (stripos((string)$descripcion, 'amenidad') !== false) return true;
    if (stripos((string)$descripcion, 'reserva') !== false) return true;
    return false;
}

$stmtDet = $conexion->prepare(
    "SELECT e.id AS id_cobro, e.descripcion, e.cantidad, e.estado, e.documento, e.recibo_amenidad, e.fecha_pago, e.id_casa,
            c.casa, c.eje
     FROM estados e 
     INNER JOIN casas c ON e.id_casa = c.id 
     WHERE e.id = ? LIMIT 1"
);
$stmtDet->bind_param("i", $id_estado);
$stmtDet->execute();
$cobro = $stmtDet->get_result()->fetch_assoc();
$stmtDet->close();

if (!$cobro) {
    header("Location: admin_control_pagos.php");
    exit();
}

$esAmenidad = esCobroDeAmenidad($conexion, $id_estado, $cobro['descripcion']);


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aprobar_comprobante_vecino'])) {
    $carpeta = "../documentos/recibos/";
    $archivoReciboAm = null;

    if ($esAmenidad) {
        if (!isset($_FILES['recibo_amenidad_vecino']) || $_FILES['recibo_amenidad_vecino']['error'] !== UPLOAD_ERR_OK) {
            $errorPago = "Debes adjuntar el Recibo Oficial de Amenidad antes de aprobar el pago.";
        } else {
            $resRec = guardarReciboAmenidadSubido($_FILES['recibo_amenidad_vecino'], $carpeta);
            if ($resRec === false) {
                $errorPago = "El recibo de amenidad debe ser PDF o imagen (JPG/PNG) menor a 15 MB.";
            } else {
                $archivoReciboAm = $resRec;
            }
        }
    }

    if ($errorPago === "") {
        mysqli_begin_transaction($conexion);
        try {
            $metodo = 'En Linea';
            $fechaGuardar = !empty($cobro['fecha_pago']) ? $cobro['fecha_pago'] : date('Y-m-d H:i:s');

            if ($archivoReciboAm !== null) {
                $stmtUpdEst = $conexion->prepare("UPDATE estados SET estado = 'Pagado', recibo_amenidad = ?, fecha_pago = ?, metodo_pago = ? WHERE id = ?");
                $stmtUpdEst->bind_param("sssi", $archivoReciboAm, $fechaGuardar, $metodo, $id_estado);
            } else {
                $stmtUpdEst = $conexion->prepare("UPDATE estados SET estado = 'Pagado', fecha_pago = ?, metodo_pago = ? WHERE id = ?");
                $stmtUpdEst->bind_param("ssi", $fechaGuardar, $metodo, $id_estado);
            }
            $stmtUpdEst->execute();
            $stmtUpdEst->close();

            $stmtUpdRes = $conexion->prepare("UPDATE reservas SET estado = 'Confirmado' WHERE id_estado_cobro = ?");
            $stmtUpdRes->bind_param("i", $id_estado);
            $stmtUpdRes->execute();
            $stmtUpdRes->close();

            mysqli_commit($conexion);
            if (session_status() === PHP_SESSION_NONE) session_start();
            $_SESSION['notificacion_exito'] = "Comprobante del residente aprobado y liquidado.";
            header("Location: admin_control_pagos.php");
            exit();
        } catch (Exception $e) {
            mysqli_rollback($conexion);
            if ($archivoReciboAm) @unlink($carpeta . $archivoReciboAm);
            $errorPago = "Error al aprobar el comprobante.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rechazar_comprobante_vecino'])) {
    $docViejo = trim((string)($cobro['documento'] ?? ''));
    if ($docViejo !== '' && strtolower($docViejo) !== 'ninguno') {
        @unlink("../documentos/recibos/" . basename($docViejo));
    }
    $stmtRech = $conexion->prepare("UPDATE estados SET documento = 'ninguno', fecha_pago = NULL, metodo_pago = NULL WHERE id = ?");
    $stmtRech->bind_param("i", $id_estado);
    $stmtRech->execute();
    $stmtRech->close();

    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['notificacion_exito'] = "Comprobante rechazado. El vecino podrá subir uno nuevo.";
    header("Location: admin_control_pagos.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_pago_final'])) {
    $fechaPagoInput = trim($_POST['fecha_pago_manual'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaPagoInput)) {
        $fechaPagoFinal = date('Y-m-d H:i:s');
    } else {
        $fechaPagoFinal = $fechaPagoInput . ' ' . date('H:i:s');
    }

    $carpeta = "../documentos/recibos/";
    $nuevoNombrePDF = validarYGuardarReciboSubido($_FILES['comprobante_pdf'] ?? null, $carpeta);
    $archivoReciboAmManual = null;

    if ($esAmenidad) {
        if (!isset($_FILES['recibo_amenidad_manual']) || $_FILES['recibo_amenidad_manual']['error'] !== UPLOAD_ERR_OK) {
            $errorPago = "Debes adjuntar el Recibo Oficial de Amenidad antes de confirmar el pago.";
        } else {
            $resRecM = guardarReciboAmenidadSubido($_FILES['recibo_amenidad_manual'], $carpeta);
            if ($resRecM === false) {
                $errorPago = "El recibo de amenidad debe ser PDF o imagen (JPG/PNG) menor a 15 MB.";
            } else {
                $archivoReciboAmManual = $resRecM;
            }
        }
    }

    if ($errorPago === "") {
        if ($nuevoNombrePDF) {
            mysqli_begin_transaction($conexion);
            try {
                $metodo = 'En Linea';
                $stmtUpdEst = $conexion->prepare("UPDATE estados SET estado = 'Pagado', documento = ?, recibo_amenidad = ?, fecha_pago = ?, metodo_pago = ? WHERE id = ?");
                $stmtUpdEst->bind_param("ssssi", $nuevoNombrePDF, $archivoReciboAmManual, $fechaPagoFinal, $metodo, $id_estado);
                $stmtUpdEst->execute();
                $stmtUpdEst->close();

                $stmtUpdRes = $conexion->prepare("UPDATE reservas SET estado = 'Confirmado' WHERE id_estado_cobro = ?");
                $stmtUpdRes->bind_param("i", $id_estado);
                $stmtUpdRes->execute();
                $stmtUpdRes->close();

                mysqli_commit($conexion);
                if (session_status() === PHP_SESSION_NONE) session_start();
                $_SESSION['notificacion_exito'] = "Pago registrado con fecha " . date('d/m/Y', strtotime($fechaPagoFinal)) . ".";
                header("Location: admin_estados.php");
                exit();
            } catch (Exception $e) {
                mysqli_rollback($conexion);
                @unlink($carpeta . $nuevoNombrePDF);
                if ($archivoReciboAmManual) @unlink($carpeta . $archivoReciboAmManual);
                $errorPago = "Error crítico al actualizar el registro en la base de datos.";
            }
        } else {
            $errorPago = "El comprobante debe ser un archivo PDF válido y pesar menos de 15 MB.";
        }
    }
}
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_control_pagos.php">
            <img src="../images/regresar_cafe.png" alt="Volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Pago" />    
        <h2>Procesar Pago en Línea</h2>
    </section>

    <div class="tarjeta-detalle-pago">
        <h3>Resumen de la Cuenta</h3>

        <?php if ($errorPago !== ""): ?>
            <div style="background: var(--color-cafe); color: var(--color-claro); padding: 10px 14px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; font-weight: bold;">
                <?php echo htmlspecialchars($errorPago, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        
        <div class="info-grupo">
            <span class="info-label">Propiedad:</span>
            <div class="info-valor">
                <strong>CASA #<?php echo htmlspecialchars($cobro['casa'] ?? 'S/N', ENT_QUOTES, 'UTF-8'); ?> EJE <?php echo htmlspecialchars($cobro['eje'] ?? 'S/E', ENT_QUOTES, 'UTF-8'); ?></strong>
            </div>
        </div>

        <div class="info-grupo">
            <span class="info-label">Concepto / Descripción:</span>
            <div class="info-valor"><?php echo htmlspecialchars($cobro['descripcion'], ENT_QUOTES, 'UTF-8'); ?></div>
        </div>

        <div class="info-grupo">
            <span class="info-label">Monto Total:</span>
            <div class="info-valor" style="font-size: 18px; font-weight: bold; color: var(--color-cafe);">
                Q.<?php echo number_format((float)$cobro['cantidad'], 2); ?>
            </div>
        </div>

        <?php 
            $docVecino = trim((string)($cobro['documento'] ?? ''));
            $hayDocVecino = ($docVecino !== '' && strtolower($docVecino) !== 'ninguno' && file_exists("../documentos/recibos/" . $docVecino));
        ?>

        <?php if ($hayDocVecino): ?>
            <div style="background: var(--color-claro); border-radius: 10px; padding: 14px; margin-top: 15px; text-align: center;">
                <strong style="color: var(--color-cafe); font-size: 14px; display: block; margin-bottom: 4px;">
                    Comprobante enviado por el residente
                </strong>
                <?php if (!empty($cobro['fecha_pago'])): ?>
                    <span style="font-size: 12px; color: var(--color-cafe); display: block; margin-bottom: 10px;">
                        Fecha reportada de pago: <strong style="color: var(--color-cafe-oscuro);"><?php echo date("d/m/Y", strtotime($cobro['fecha_pago'])); ?></strong>
                    </span>
                <?php endif; ?>

                <button type="button" 
                        id="btnVerComprobanteVecino"
                        data-url="../documentos/recibos/<?php echo rawurlencode($docVecino); ?>"
                        style="width: 100%; display: block; background: var(--color-cafe); color: #fff; border: none; padding: 10px; border-radius: 8px; font-weight: bold; font-size: 11px; margin-bottom: 10px; cursor: pointer;">
                    Revisar Comprobante Adjunto
                </button>


                <form method="POST" enctype="multipart/form-data">
                    <?php if ($esAmenidad): ?>
                        <div class="caja-recibo-amenidad" id="boxReciboAmVecino">
                            <label for="inp_recibo_am_vecino" class="lbl-recibo-am">
                                <span id="txtReciboAmVecino">Adjuntar Recibo Oficial de Amenidad (Obligatorio)</span>
                                <span style="background: var(--color-cafe); color: #fff; padding: 3px 8px; border-radius: 6px; font-size: 11px;">Elegir</span>
                            </label>
                            <input type="file" name="recibo_amenidad_vecino" id="inp_recibo_am_vecino" accept="application/pdf,image/*" style="display: none;">
                        </div>
                    <?php endif; ?>

                    <div style="display: flex; gap: 8px; margin-top: 8px;">
                        <button type="submit" name="rechazar_comprobante_vecino" style="flex: 1; background: var(--color-gris); color: #fff; border: none; padding: 10px; border-radius: 8px; font-weight: bold; font-size: 13px; cursor: pointer;">
                            Rechazar
                        </button>
                        <button type="submit" name="aprobar_comprobante_vecino" style="flex: 1; background: var(--color-verde); color: #fff; border: none; padding: 10px; border-radius: 8px; font-weight: bold; font-size: 13px; cursor: pointer;">
                            Aprobar Pago
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <form method="POST" enctype="multipart/form-data" id="form-pago-recibo" style="margin-top: 18px;">
                <label class="info-label" style="margin-bottom: 8px; display: block;">
                    Adjuntar comprobante bancario en PDF:
                </label>
                <label class="upload-label-pdf" for="archivo_pdf">
                    <img src="../images/archivo.png" alt="PDF icon" id="icono-pdf">
                    <span id="texto-archivo">Seleccionar comprobante PDF</span>
                </label>
                <input type="file" name="comprobante_pdf" id="archivo_pdf" accept="application/pdf,.pdf" required style="display: none;">

                <?php if ($esAmenidad): ?>
                    <div class="caja-recibo-amenidad" id="boxReciboAmManual" style="margin-top: 12px;">
                        <label for="inp_recibo_am_manual" class="lbl-recibo-am">
                            <span id="txtReciboAmManual">Adjuntar Recibo Oficial de Amenidad (Obligatorio)</span>
                            <span style="background: var(--color-cafe); color: #fff; padding: 3px 8px; border-radius: 6px; font-size: 11px;">Elegir</span>
                        </label>
                        <input type="file" name="recibo_amenidad_manual" id="inp_recibo_am_manual" accept="application/pdf,image/*" style="display: none;">
                    </div>
                <?php endif; ?>

                <input type="hidden" name="fecha_pago_manual" id="fecha_pago_manual" value="<?php echo date('Y-m-d'); ?>">
                <input type="hidden" name="confirmar_pago_final" value="1">

                <button type="button" id="btn-abrir-modal-fecha" class="btn-confirmar-final">
                    Confirmar Pago en Línea
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>
<div id="modalFechaPago" class="modal-fecha-overlay">
    <div class="modal-fecha-card">
        <span class="modal-fecha-icono"></span>
        <h3 class="modal-fecha-titulo">Fecha del Pago</h3>
        <p class="modal-fecha-texto">Indica la fecha exacta en que se realizó la transferencia o depósito bancario:</p>
        <input type="date" id="input-fecha-modal" class="modal-fecha-input" value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>">
        <div class="modal-fecha-acciones">
            <button type="button" id="btnCancelarFecha" class="btn-modal-f-cancelar">Cancelar</button>
            <button type="button" id="btnGuardarConFecha" class="btn-modal-f-confirmar">Confirmar y Guardar</button>
        </div>
    </div>
</div>
<div id="modalVisorCompVecino" class="visor-comp-overlay">
    <div class="visor-comp-card">
        <div class="visor-comp-header">
            <h5>Comprobante del Residente</h5>
            <div class="visor-comp-acciones">
                <a id="btnDescargarCompVecino" href="#" download class="btn-visor-comp-descargar">Descargar</a>
                <button type="button" id="btnCerrarCompVecino" class="btn-visor-comp-cerrar" title="Cerrar">✖</button>
            </div>
        </div>
        <div id="cuerpoCompVecino" class="visor-comp-body"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const esAmenidad = <?php echo $esAmenidad ? 'true' : 'false'; ?>;
    const fileInput = document.getElementById('archivo_pdf');
    const textoArchivo = document.getElementById('texto-archivo');
    const labelPdf = document.querySelector('.upload-label-pdf');
    const formulario = document.getElementById('form-pago-recibo');
    const pantallaCarga = document.getElementById('pantalla-carga');
    const toast = document.getElementById('contenedor-notificaciones');

    const inpReciboVecino = document.getElementById('inp_recibo_am_vecino');
    const inpReciboManual = document.getElementById('inp_recibo_am_manual');
    const btnAprobarVecino = document.querySelector('button[name="aprobar_comprobante_vecino"]');

    const btnAbrirModalFecha = document.getElementById('btn-abrir-modal-fecha');
    const modalFecha = document.getElementById('modalFechaPago');
    const inputFechaModal = document.getElementById('input-fecha-modal');
    const hiddenFechaManual = document.getElementById('fecha_pago_manual');
    const btnCancelarFecha = document.getElementById('btnCancelarFecha');
    const btnGuardarConFecha = document.getElementById('btnGuardarConFecha');

    const btnVerComp = document.getElementById('btnVerComprobanteVecino');
    const modalComp = document.getElementById('modalVisorCompVecino');
    const cuerpoComp = document.getElementById('cuerpoCompVecino');
    const btnDescComp = document.getElementById('btnDescargarCompVecino');
    const btnCerrarComp = document.getElementById('btnCerrarCompVecino');

    function mostrarAvisoRapido(msg) {
        if (!toast) { alert(msg); return; }
        toast.textContent = msg;
        toast.className = 'notificacion-toast error mostrar';
        setTimeout(() => { toast.classList.remove('mostrar'); }, 3500);
    }

    function vincularSelectorRecibo(inp, idBox, idTexto) {
        const box = document.getElementById(idBox);
        const txt = document.getElementById(idTexto);
        if (!inp || !box || !txt) return;

        inp.addEventListener('change', function() {
            const f = this.files ? this.files.item(0) : null;
            if (f) {
                box.classList.add('cargada');
                txt.textContent = 'Recibo: ' + f.name;
            }
        });
    }

    vincularSelectorRecibo(inpReciboVecino, 'boxReciboAmVecino', 'txtReciboAmVecino');
    vincularSelectorRecibo(inpReciboManual, 'boxReciboAmManual', 'txtReciboAmManual');


    if (btnAprobarVecino && esAmenidad) {
        btnAprobarVecino.addEventListener('click', function(e) {
            if (!inpReciboVecino || !inpReciboVecino.files || inpReciboVecino.files.length === 0) {
                e.preventDefault();
                mostrarAvisoRapido("Adjunta el Recibo Oficial de Amenidad antes de aprobar.");
            }
        });
    }

    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const archivo = this.files ? this.files.item(0) : null;
            if (archivo) {
                textoArchivo.textContent = " " + archivo.name;
                textoArchivo.style.color = "var(--color-verde)";
                if (labelPdf) {
                    labelPdf.style.borderColor = "var(--color-verde)";
                    labelPdf.style.backgroundColor = "#f4fdf6";
                }
            } else {
                textoArchivo.textContent = "Seleccionar comprobante PDF";
                textoArchivo.style.color = "var(--color-cafe)";
                if (labelPdf) {
                    labelPdf.style.borderColor = "var(--color-cafe)";
                    labelPdf.style.backgroundColor = "#fff5f5";
                }
            }
        });
    }

    if (btnAbrirModalFecha && modalFecha) {
        btnAbrirModalFecha.addEventListener('click', function() {
            if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                mostrarAvisoRapido("Primero selecciona el comprobante bancario en formato PDF.");
                return;
            }
            if (esAmenidad && (!inpReciboManual || !inpReciboManual.files || inpReciboManual.files.length === 0)) {
                mostrarAvisoRapido("También debes adjuntar el Recibo Oficial de Amenidad.");
                return;
            }
            modalFecha.style.display = 'flex';
        });

        btnCancelarFecha.addEventListener('click', function() {
            modalFecha.style.display = 'none';
        });

        modalFecha.addEventListener('click', function(e) {
            if (e.target === modalFecha) modalFecha.style.display = 'none';
        });

        btnGuardarConFecha.addEventListener('click', function() {
            if (!inputFechaModal.value) {
                mostrarAvisoRapido("Selecciona una fecha válida.");
                return;
            }
            hiddenFechaManual.value = inputFechaModal.value;
            modalFecha.style.display = 'none';
            if (pantallaCarga) pantallaCarga.style.display = 'flex';
            formulario.submit();
        });
    }
    function cerrarVisorComp() {
        if (!modalComp) return;
        modalComp.style.display = 'none';
        if (cuerpoComp) cuerpoComp.innerHTML = '';
    }

    if (btnVerComp && modalComp && cuerpoComp) {
        btnVerComp.addEventListener('click', function() {
            const url = this.getAttribute('data-url') || '';
            if (!url) return;

            if (btnDescComp) btnDescComp.href = url;
            modalComp.style.display = 'flex';

            if (typeof renderizarDocumentoEnModal === 'function') {
                renderizarDocumentoEnModal(url, cuerpoComp);
            }
        });
    }

    if (btnCerrarComp) btnCerrarComp.addEventListener('click', cerrarVisorComp);
    if (modalComp) {
        modalComp.addEventListener('click', function(e) {
            if (e.target === modalComp) cerrarVisorComp();
        });
    }
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
