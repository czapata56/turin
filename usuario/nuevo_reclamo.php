<?php 
include("template/header.php"); 

$txttipo =(isset($_POST['tipo_tramite']))?$_POST['tipo_tramite']:"sin valor"; 
$txtdescripcion =(isset($_POST['descripcion']))?$_POST['descripcion']:"sin valor"; 
$txtasunto =(isset($_POST['asunto']))?$_POST['asunto']:"sin valor"; 
$txtimagen =(isset($_POST['imagen']))?$_POST['imagen']:"ninguno.jpg"; 
$accion =(isset($_POST['accion']))?$_POST['accion']:"sin valor"; 

function procesarImagen($file, $carpeta) { 
    if (isset($file) && $file['error'] == 0) { 
        $tmp = $file['tmp_name']; 
        $nombreOriginal = $file['name']; 
        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION)); 
        $nuevoNombre = uniqid("img_", true) . ".jpg"; 
        $rutaFinal = $carpeta . $nuevoNombre; 
        
        switch ($extension) { 
            case 'jpg': 
            case 'jpeg': $origen = imagecreatefromjpeg($tmp); break; 
            case 'png':  $origen = imagecreatefrompng($tmp); break; 
            case 'gif':  $origen = imagecreatefromgif($tmp); break; 
            case 'webp': $origen = imagecreatefromwebp($tmp); break; 
            default: return false; 
        } 

        if (!$origen) return false;

        if (($extension == 'jpg' || $extension == 'jpeg') && function_exists('exif_read_data')) {
            $exif = @exif_read_data($tmp);
            if (!empty($exif['Orientation'])) {
                switch ($exif['Orientation']) {
                    case 3:
                        $origen = imagerotate($origen, 180, 0);
                        break;
                    case 6:
                        $origen = imagerotate($origen, 270, 0);
                        break;
                    case 8:
                        $origen = imagerotate($origen, 90, 0);
                        break;
                }
            }
        }

        $ancho = imagesx($origen);
        $alto = imagesy($origen);
        
        $nuevoAncho = 800; 
        if ($ancho < $nuevoAncho) { 
            $nuevoAncho = $ancho; 
        } 
        $nuevoAlto = ($alto / $ancho) * $nuevoAncho; 
        
        $imagenReducida = imagecreatetruecolor($nuevoAncho, $nuevoAlto); 
        
        if ($extension == "png" || $extension == "gif") { 
            imagecolortransparent($imagenReducida, imagecolorallocatealpha($imagenReducida, 0, 0, 0, 127)); 
            imagealphablending($imagenReducida, false); 
            imagesavealpha($imagenReducida, true); 
        } 
        
        imagecopyresampled($imagenReducida, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto); 
        
        if (imagejpeg($imagenReducida, $rutaFinal, 80)) { 
            imagedestroy($origen); 
            imagedestroy($imagenReducida); 
            return $nuevoNombre; 
        } 
        imagedestroy($origen);
        imagedestroy($imagenReducida);
        return false; 
    } 
    return false; 
}


if($accion == "agregar"){ 
    $carpeta = "../imgup/"; 
    if (!file_exists($carpeta)) { 
        mkdir($carpeta, 0755, true); 
    } 
    
    $imagen1 = procesarImagen($_FILES['imagen1'], $carpeta); 
    if ($imagen1) { 
        $consulta = "INSERT INTO quejas (id, descripcion, fotografia, estado, asunto, iduser, tipo) VALUES (NULL,'$txtdescripcion','$imagen1','Pendiente','$txtasunto','$iduser', '$txttipo')"; 
        $resultado = mysqli_query($conexion, $consulta); 
        
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $_SESSION['notificacion_exito'] = "Solicitud guardada con éxito. Ya puedes verla en tu historial.";
        
        header('Location:reclamos.php'); 
        exit();
    } else { 
        $_SESSION['notificacion_error'] = "❌ Error al subir una de las imágenes.";
        header('Location:reclamos.php'); 
    } 
} 
$conexion->close(); 
?> 
<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="reclamos.php">
            <img src="../images/regresar.png" alt="mas" />
        </a>
        <img src="../images/reclamos_verde.png" alt="reclamos" />    
        <h2>Nueva gestion</h2>
    </section>
        <section class="form_pred">

            <form method="POST" enctype="multipart/form-data">
                    <select name="tipo_tramite" id="tipo_tramite" class="input">
                        <option value="" disabled selected>Seleccione Tipo de Trámite</option>
                        <option value="SOLICITUD">Solicitud</option>
                        <option value="RECLAMO">Reclamo</option>
                    </select>
                            
                    <input type="text" oninput="this.value = this.value.toUpperCase()" required name="asunto" id="asunto" maxlength="50" placeholder="Asunto" class="input">
                    <textarea oninput="this.value = this.value.toUpperCase()" placeholder="Descripción" required type="text" name="descripcion" id="descripcion"></textarea>
                    <label for="foto">Fotografias</label>

                    <label for="archivo1" class="upload-label">
                    <img src="../images/camara.png" alt="Ícono cámara" />
                        Subir fotografía
                    </label>
                    <input type="file" name="imagen1" id="archivo1" accept="image/*" required>  
                    
                    <button type="submit" class="submit-button" name="accion" value="agregar">Enviar</button>
                    <img id="preview1" class="imagen_f">
            </form>
        </section>
        <br>
         
</div>
<script>
// MOSTRAR FOTOGRAFIA DE RECLAMO O SOLICITUD

    function previewImagen(input, previewId) {
        const file = input.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.getElementById(previewId);
                img.src = e.target.result;
                img.style.display = "block";
            };
            reader.readAsDataURL(file);
        }
    }

    document.getElementById("archivo1").addEventListener("change", function() {
        previewImagen(this, "preview1");
    });

    function previewImagen(input, previewId) {
        const file = input.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.getElementById(previewId);
                img.src = e.target.result;
                img.style.display = "block";
            };
            reader.readAsDataURL(file);
        }
    }

    document.getElementById("archivo1").addEventListener("change", function() {
        previewImagen(this, "preview1");
    });
// FINAL DE MOSTRAR FOTOGRAFIA DE RECLAMO O SOLICITUD

// PANTALLA DE CARGA
    const formulario = document.querySelector(".form_pred form");
    const pantallaCarga = document.getElementById("pantalla-carga");

    if (formulario) {
        formulario.addEventListener("submit", function() {
            pantallaCarga.style.display = "flex";
        });
    }
// FINALIZA PANTALLA DE CARGA
</script>
<?php include("template/footer.php"); ?> 