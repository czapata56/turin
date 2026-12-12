<?php 
include("template/header.php"); 

function procesarImagen($file, $carpeta) { 
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $tmp = $file['tmp_name']; 
    $infoImg = @getimagesize($tmp);
    if ($infoImg === false) {
        return false;
    }

    $mime = $infoImg['mime'];
    $nuevoNombre = uniqid("img_", true) . ".jpg"; 
    $rutaFinal = $carpeta . $nuevoNombre; 
    
    switch ($mime) { 
        case 'image/jpeg': $origen = @imagecreatefromjpeg($tmp); break; 
        case 'image/png':  $origen = @imagecreatefrompng($tmp); break; 
        case 'image/gif':  $origen = @imagecreatefromgif($tmp); break; 
        case 'image/webp': $origen = @imagecreatefromwebp($tmp); break; 
        default: return false; 
    } 

    if (!$origen) return false;

    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($tmp);
        if (!empty($exif['Orientation'])) {
            switch ($exif['Orientation']) {
                case 3: $origen = imagerotate($origen, 180, 0); break;
                case 6: $origen = imagerotate($origen, 270, 0); break;
                case 8: $origen = imagerotate($origen, 90, 0); break;
            }
        }
    }

    $ancho = imagesx($origen);
    $alto = imagesy($origen);
    
    $nuevoAncho = ($ancho < 800) ? $ancho : 800; 
    $nuevoAlto = (int)round(($alto / $ancho) * $nuevoAncho); 
    
    $imagenReducida = imagecreatetruecolor((int)$nuevoAncho, $nuevoAlto); 
    
    $blanco = imagecolorallocate($imagenReducida, 255, 255, 255);
    imagefill($imagenReducida, 0, 0, $blanco);
    
    imagecopyresampled($imagenReducida, $origen, 0, 0, 0, 0, (int)$nuevoAncho, $nuevoAlto, $ancho, $alto); 
    
    $guardado = imagejpeg($imagenReducida, $rutaFinal, 80);
    imagedestroy($origen); 
    imagedestroy($imagenReducida); 

    return $guardado ? $nuevoNombre : false; 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'agregar') { 
    $txttipo = trim($_POST['tipo_tramite'] ?? ''); 
    $txtasunto = trim($_POST['asunto'] ?? ''); 
    $txtdescripcion = trim($_POST['descripcion'] ?? ''); 

    if (session_status() === PHP_SESSION_NONE) { 
        session_start(); 
    }

    if (!in_array($txttipo, ['SOLICITUD', 'RECLAMO'], true) || $txtasunto === '' || $txtdescripcion === '') {
        $_SESSION['notificacion_error'] = "⚠️ Completa todos los campos obligatorios.";
        header('Location: nuevo_reclamo.php');
        exit();
    }

    $carpeta = "../imgup/"; 
    if (!file_exists($carpeta)) { 
        mkdir($carpeta, 0755, true); 
    } 
    
    $imagen1 = procesarImagen($_FILES['imagen1'] ?? null, $carpeta); 

    if ($imagen1) { 
        $estadoInicial = 'Pendiente';
        $stmt = $conexion->prepare(
            "INSERT INTO quejas (descripcion, fotografia, estado, asunto, iduser, tipo) 
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssssis", $txtdescripcion, $imagen1, $estadoInicial, $txtasunto, $iduser, $txttipo);
        
        if ($stmt->execute()) {
            $stmt->close();
            $_SESSION['notificacion_exito'] = "Solicitud guardada con éxito. Ya puedes verla en tu historial.";
        } else {
            $stmt->close();
            $_SESSION['notificacion_error'] = "Error al guardar la solicitud en la base de datos.";
        }
        
        header('Location: reclamos.php'); 
        exit();
    } else { 
        $_SESSION['notificacion_error'] = "Formato de imagen no válido o archivo dañado.";
        header('Location: nuevo_reclamo.php'); 
        exit();
    } 
} 
?> 

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="reclamos.php">
            <img src="../images/regresar.png" alt="Regresar" />
        </a>
        <img src="../images/reclamos_verde.png" alt="Reclamos" />    
        <h2>Nueva gestión</h2>
    </section>

    <section class="form_pred">
        <form method="POST" enctype="multipart/form-data">
            <select name="tipo_tramite" id="tipo_tramite" class="input" required>
                <option value="" disabled selected>Seleccione Tipo de Trámite</option>
                <option value="SOLICITUD">Solicitud</option>
                <option value="RECLAMO">Reclamo</option>
            </select>
                    
            <input type="text" required name="asunto" id="asunto" maxlength="50" placeholder="Asunto" class="input">
            <textarea placeholder="Descripción" required name="descripcion" id="descripcion"></textarea>
            
            <label for="archivo1">Fotografía</label>
            <label for="archivo1" class="upload-label">
                <img src="../images/camara.png" alt="Ícono cámara" />
                Subir fotografía
            </label>
            <input type="file" name="imagen1" id="archivo1" accept="image/*" required>  
            
            <button type="submit" class="submit-button" name="accion" value="agregar">Enviar</button>
            <img id="preview1" class="imagen_f" alt="Vista previa" style="display: none;">
        </form>
    </section>
    <br>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const archivoInput = document.getElementById("archivo1");
    const previewImg = document.getElementById("preview1");
    const formulario = document.querySelector(".form_pred form");
    const pantallaCarga = document.getElementById("pantalla-carga");

    if (archivoInput && previewImg) {
        archivoInput.addEventListener("change", function() {
            const file = this.files.item(0);
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    previewImg.style.display = "block";
                };
                reader.readAsDataURL(file);
            } else {
                previewImg.src = "";
                previewImg.style.display = "none";
            }
        });
    }

    if (formulario && pantallaCarga) {
        formulario.addEventListener("submit", function() {
            pantallaCarga.style.display = "flex";
        });
    }
});
</script>

<?php include("template/footer.php"); ?>
