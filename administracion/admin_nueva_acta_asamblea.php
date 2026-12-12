<?php 
include("template/header.php"); 

function procesarPDF($file, $carpeta) { 
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $maxBytes = 15 * 1024 * 1024;
    if ($file['size'] > $maxBytes) {
        return false;
    }

    $tmp = $file['tmp_name']; 
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)); 
    if ($extension !== 'pdf') {
        return false;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeReal = finfo_file($finfo, $tmp);
    finfo_close($finfo);

    if ($mimeReal !== 'application/pdf') {
        return false;
    }

    $nuevoNombre = uniqid("acta_", true) . ".pdf"; 
    $rutaFinal = $carpeta . $nuevoNombre; 
    
    if (move_uploaded_file($tmp, $rutaFinal)) {
        return $nuevoNombre;
    }
    return false; 
} 

$errorSubida = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'agregar') { 
    $txtnombre = trim($_POST['nombre'] ?? ''); 
    $carpeta = "../documentos/actas/asamblea/"; 
    
    if ($txtnombre === '') {
        $errorSubida = "Debes escribir un título para el acta.";
    } else {
        if (!file_exists($carpeta)) { 
            mkdir($carpeta, 0755, true); 
        } 
        
        $archivoPDF = procesarPDF($_FILES['archivo_pdf'] ?? null, $carpeta); 
        
        if ($archivoPDF) { 
            $iduser = intval($iduser);
            $stmt = $conexion->prepare(
                "INSERT INTO actas_asamblea (nombre, archivo_pdf, fecha_registro, id_user) 
                 VALUES (?, ?, CURRENT_TIMESTAMP, ?)"
            );
            $stmt->bind_param("ssi", $txtnombre, $archivoPDF, $iduser);
            
            if ($stmt->execute()) {
                $stmt->close();
                if (session_status() === PHP_SESSION_NONE) { session_start(); }
                $_SESSION['notificacion_exito'] = "Acta publicada con éxito.";
                header('Location: admin_actas_asamblea.php'); 
                exit();
            } else {
                $stmt->close();
                @unlink($carpeta . $archivoPDF);
                $errorSubida = "Error al guardar el registro en la base de datos.";
            }
        } else { 
            $errorSubida = "El archivo debe ser un PDF válido y pesar menos de 15 MB."; 
        }
    }
} 
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_actas_asamblea.php">
            <img src="../images/regresar_cafe.png" alt="Volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Actas" />    
        <h2>Nueva Acta de Asamblea</h2>
    </section>

    <div class="admin-contenedor-formulario">
        <h2 style="margin-bottom: 20px;">Subir Nueva Acta de Asamblea</h2>

        <?php if ($errorSubida !== ""): ?>
            <div style="background: var(--color-claro); color: var(--color-cafe);  padding: 10px 14px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; font-weight: bold;">
                <?php echo htmlspecialchars($errorSubida, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" id="form-actas">
            <label class="label-admin">Nombre o Título del Acta:</label>
            <input type="text" name="nombre" style="background: var(--color-claro);" class="form-control" placeholder="Ej: ACTA DE ASAMBLEA GENERAL ORDINARIA 2026" required oninput="this.value = this.value.toUpperCase()">

            <label class="upload-label-pdf" for="archivo_pdf">
                <img src="../images/archivo.png" alt="PDF icon" id="icono-pdf">
                <span id="texto-archivo">Seleccionar Archivo PDF</span>
            </label>
            <input type="file" name="archivo_pdf" id="archivo_pdf" accept="application/pdf,.pdf" required style="display: none;">

            <button type="submit" name="accion" value="agregar" class="btn-guardar-acta">
                Publicar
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
    const labelPdf = document.querySelector('.upload-label-pdf');

    fileInput.addEventListener('change', function() {
        const archivo = this.files ? this.files.item(0) : null;
        if (archivo) {
            textoArchivo.textContent = "📄 " + archivo.name;
            textoArchivo.style.color = "var(--color-claro)";
            if (labelPdf) {
                labelPdf.style.borderColor = "var(--color-verde-claro)";
                labelPdf.style.backgroundColor = "var(--color-verde)";
            }
        } else {
            textoArchivo.textContent = "Seleccionar Archivo PDF";
            textoArchivo.style.color = "var(--color-claro)";
            if (labelPdf) {
                labelPdf.style.borderColor = "var(--color-tan)";
                labelPdf.style.backgroundColor = "var(--color-cafe)";
            }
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
