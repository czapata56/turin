<?php 
include("template/header.php"); 

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_control_pagos.php");
    exit();
}

$id_estado = intval($_GET['id']);

// 1. Procesar la subida del comprobante y actualizar estados
if (isset($_POST['confirmar_pago_final'])) {
    $file = $_FILES['comprobante_pdf'];

    if (isset($file) && $file['error'] == 0) {
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if ($extension === 'pdf') {
            $carpeta = "../documentos/recibos/";
            if (!file_exists($carpeta)) {
                mkdir($carpeta, 0755, true);
            }
            
            $nuevoNombrePDF = uniqid("recibo_", true) . ".pdf";
            
            if (move_uploaded_file($file['tmp_name'], $carpeta . $nuevoNombrePDF)) {
                
                // Forzamos el procesamiento aislado desactivando restricciones de FK transitorias
                mysqli_query($conexion, "SET FOREIGN_KEY_CHECKS = 0");
                mysqli_begin_transaction($conexion);

                try {
                    // A. Actualizar el cobro a Pagado inyectando el PDF
                    $queryUpdate = "UPDATE estados SET estado = 'Pagado', documento = '$nuevoNombrePDF' WHERE id = $id_estado";
                    mysqli_query($conexion, $queryUpdate);
                    
                    // B. Enlace automático: Autoriza y confirma la reserva vinculada a este cobro
                    $qActualizarReserva = "UPDATE reservas SET estado = 'Confirmado' WHERE id_estado_cobro = $id_estado";
                    mysqli_query($conexion, $qActualizarReserva);

                    mysqli_commit($conexion);
                    $ejecucion_correcta = true;

                } catch (Exception $e) {
                    mysqli_rollback($conexion);
                    $ejecucion_correcta = false;
                }

                mysqli_query($conexion, "SET FOREIGN_KEY_CHECKS = 1");

                if ($ejecucion_correcta) {
                    if (session_status() === PHP_SESSION_NONE) { session_start(); }
                    $_SESSION['notificacion_exito'] = "guardado con éxito. Ya puedes verla en tu historial.";
                    echo "<script>window.location.href='admin_control_pagos.php';</script>";
                    exit();
                } else {
                    echo "<script>alert('❌ Error crítico al actualizar el registro en la base de datos.');</script>";
                }

            } else {
                echo "<script>alert('❌ Error al mover el archivo de recibo al servidor.');</script>";
            }
        } else {
            echo "<script>alert('❌ Error: El documento debe ser estrictamente un archivo .PDF');</script>";
        }
    } else {
        echo "<script>alert('❌ Error: Por favor selecciona un archivo PDF de comprobante válido.');</script>";
    }
}

// 2. Consultar toda la información usando el alias específico id_cobro para que la coincidencia sea exacta
$queryDetalleCobro = "SELECT e.*, e.id AS id_cobro, c.* FROM estados e 
                      INNER JOIN casas c ON e.id_casa = c.id 
                      WHERE e.id = $id_estado LIMIT 1";
$resDetalle = mysqli_query($conexion, $queryDetalleCobro);
$cobro = mysqli_fetch_assoc($resDetalle);

if (!$cobro) {
    echo "<script>alert('El cobro no existe o ya fue procesado.'); window.location.href='admin_control_pagos.php';</script>";
    exit();
}
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_control_pagos.php">
            <img src="../images/regresar_cafe.png" alt="mas" />
        </a>
        <img src="../images/informacion_cafe.png" alt="reclamos" />    
        <h2>Procesar Recibo de Pago</h2>
    </section>

    <div class="tarjeta-detalle-pago">
        
        <h3>Resumen de la Cuenta</h3>
        
        <div class="info-grupo">
            <span class="info-label">Propiedad:</span>
            <div class="info-valor"><strong>CASA #<?php echo htmlspecialchars($cobro['casa'] ?? $cobro['numero_casa'] ?? 'S/N'); ?> EJE <?php echo htmlspecialchars($cobro['eje'])?></strong></div>
        </div>

        <div class="info-grupo">
            <span class="info-label">Concepto / Descripción:</span>
            <div class="info-valor"><?php echo htmlspecialchars($cobro['descripcion']); ?></div>
        </div>

        <div class="info-grupo">
            <span class="info-label">Monto Total a Cancelar:</span>
            <div class="info-valor" style="font-size: px; font-weight: bold; color: #5a3c07;">Q.<?php echo number_format($cobro['cantidad'], 2); ?></div>
        </div>

        <form method="POST" enctype="multipart/form-data" style="margin-top: 20px;">
            <label class="upload-label-pdf" for="archivo_pdf">
                <img src="../images/archivo.png" alt="PDF icon" id="icono-pdf">
                <span id="texto-archivo">Seleccionar comprobante PDF</span>
            </label>
            <input type="file" name="comprobante_pdf" id="archivo_pdf" accept=".pdf" required style="display: none;">

            <button type="submit" name="confirmar_pago_final" class="btn-confirmar-final">
                Confirmar y Liquidar Pago
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('archivo_pdf');
    const textoArchivo = document.getElementById('texto-archivo');
    const formulario = document.getElementById('form-actas');
    const pantallaCarga = document.getElementById('pantalla-carga');

    fileInput.addEventListener('change', function() {
        if (this.files && this.files.length > 0) {
            const nombreRealArchivo = this.files[0].name;
            
            textoArchivo.textContent = "📄 " + nombreRealArchivo;
            
            textoArchivo.style.color = "#28a745";
            document.querySelector('.upload-label-pdf').style.borderColor = "#28a745";
            document.querySelector('.upload-label-pdf').style.backgroundColor = "#f4fdf6";
        } else {
            textoArchivo.textContent = "Seleccionar Archivo PDF";
            textoArchivo.style.color = "#dc3545";
            document.querySelector('.upload-label-pdf').style.borderColor = "#dc3545";
            document.querySelector('.upload-label-pdf').style.backgroundColor = "#fff5f5";
        }
    });

    if (formulario && pantallaCarga) {
        formulario.addEventListener("submit", function() {
            pantallaCarga.style.display = "flex";
        });
    }
});
</script>

<?php include("template/footer.php"); ?>
