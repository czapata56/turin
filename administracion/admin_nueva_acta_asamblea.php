<?php 
include("template/header.php"); 

$txtnombre = (isset($_POST['nombre'])) ? $_POST['nombre'] : "sin valor"; 
$accion = (isset($_POST['accion'])) ? $_POST['accion'] : "sin valor"; 

function procesarPDF($file, $carpeta) { 
    if (isset($file) && $file['error'] == 0) { 
        $tmp = $file['tmp_name']; 
        $nombreOriginal = $file['name']; 
        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION)); 
        
        if ($extension !== 'pdf') {
            return false;
        }

        $nuevoNombre = uniqid("acta_", true) . ".pdf"; 
        $rutaFinal = $carpeta . $nuevoNombre; 
        
        if (move_uploaded_file($tmp, $rutaFinal)) {
            return $nuevoNombre;
        }
        return false; 
    } 
    return false; 
} 

if ($accion == "agregar") { 
    $carpeta = "../documentos/actas/asamblea/"; 
    
    if (!file_exists($carpeta)) { 
        mkdir($carpeta, 0755, true); 
    } 
    
    $archivoPDF = procesarPDF($_FILES['archivo_pdf'], $carpeta); 
    
    if ($archivoPDF) { 
        $consulta = "INSERT INTO actas_asamblea (id, nombre, archivo_pdf, fecha_registro, id_user) 
                     VALUES (NULL, '$txtnombre', '$archivoPDF', CURRENT_TIMESTAMP, '$iduser')"; 
        
        $resultado = mysqli_query($conexion, $consulta); 
        
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $_SESSION['notificacion_exito'] = "Solicitud guardada con éxito. Ya puedes verla en tu historial.";
        
        header('Location:admin_actas_asamblea.php'); 
        exit();
    } else { 
        echo "❌ Error al subir una de las imágenes."; 
    } 
} 
?>


<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_actas_asamblea.php">
            <img src="../images/regresar_cafe.png" alt="volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="actas" />    
        <h2>Nueva Acta de Asamblea</h2>
    </section>

    <div class="admin-contenedor-formulario">
        <h2 style="margin-bottom: 20px;">Subir Nueva Acta de Asamblea</h2>
        
        <form method="POST" enctype="multipart/form-data" id="form-actas">
            <label class="label-admin">Nombre o Título del Acta:</label>
            <input type="text" name="nombre" class="form-control" placeholder="Ej: ACTA DE ASAMBLEA GENERAL ORDINARIA 2026" required oninput="this.value = this.value.toUpperCase()">

            <label class="upload-label-pdf" for="archivo_pdf">
                <img src="../images/archivo.png" alt="PDF icon" id="icono-pdf">
                <span id="texto-archivo">Seleccionar Archivo PDF</span>
            </label>
            <input type="file" name="archivo_pdf" id="archivo_pdf" accept=".pdf" required style="display: none;">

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
