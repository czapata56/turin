<?php 
include("template/header.php"); 

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_amenidades_nuevas.php");
    exit();
}
$idamenidad = intval($_GET['id']);

$queryDetalle = "SELECT * FROM amenidades WHERE id = $idamenidad LIMIT 1";
$resultado = mysqli_query($conexion, $queryDetalle);
$user_data = mysqli_fetch_assoc($resultado);

function procesarFotoPerfil($file, $carpeta, $nombreExistente = "") { 
    if (isset($file) && $file['error'] == 0) { 
        $tmp = $file['tmp_name']; 
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)); 
        
        if (!empty($nombreExistente)) {
            $nuevoNombre = $nombreExistente;
        } else {
            $nuevoNombre = uniqid("perfil_", true) . ".jpg"; 
        }
        
        $rutaFinal = $carpeta . $nuevoNombre; 
        
        switch ($extension) { 
            case 'jpg': 
            case 'jpeg': $origen = imagecreatefromjpeg($tmp); break; 
            case 'png':  $origen = imagecreatefrompng($tmp); break; 
            case 'webp': $origen = imagecreatefromwebp($tmp); break; 
            default: return false; 
        } 

        if (!$origen) return false;

        if (($extension == 'jpg' || $extension == 'jpeg') && function_exists('exif_read_data')) {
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
        $nuevoAncho = 400;
        
        $nuevoAlto = round(($alto / $ancho) * $nuevoAncho); 
        
        $imagenReducida = imagecreatetruecolor($nuevoAncho, $nuevoAlto); 
        imagecopyresampled($imagenReducida, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto); 

        
        if (imagejpeg($imagenReducida, $rutaFinal, 85)) { 
            imagedestroy($origen); imagedestroy($imagenReducida); 
            return $nuevoNombre; 
        } 
    } 
    return false; 
} 

if (isset($_POST['guardar_perfil'])) {
    $nuevo_correo = mysqli_real_escape_string($conexion, $_POST['correo']);
    $nuevo_telefono = mysqli_real_escape_string($conexion, $_POST['telefono']);
    $subida_exitosa = true;
    $guardar_nombre_nuevo_bd = ""; 

    if (isset($_FILES['foto_perfil']) && ($_FILES['foto_perfil']['error'] == 0)) {
        $carpeta_destino = "../imgup/";
        if (!file_exists($carpeta_destino)) { mkdir($carpeta_destino, 0755, true); }
        
        $nombre_foto = procesarFotoPerfil($_FILES['foto_perfil'], $carpeta_destino, "");
        
        if ($nombre_foto) {

            if (!empty($user_data['imagen'])) {
                $foto_anterior = $carpeta_destino . $user_data['imagen'];
                if (file_exists($foto_anterior)) {
                    @unlink($foto_anterior);
                }
            }

            $guardar_nombre_nuevo_bd = ", imagen = '$nombre_foto'";
        } else {
            $subida_exitosa = false;
            $mensaje_toast = "mostrarMensajeApp('❌ Formato de imagen no soportado.', 'error');";
        }
    }

        if ($subida_exitosa) {
        $queryUpdate = "UPDATE amenidades SET nombre = '$nuevo_correo', descripcion = '$nuevo_telefono' $guardar_nombre_nuevo_bd WHERE id = $idamenidad";
        
        if (mysqli_query($conexion, $queryUpdate)) {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $_SESSION['notificacion_exito'] = "Amenidad guardada";
        
        header('Location:admin_amenidades_nuevas.php'); 
        exit();

        } else {
            $mensaje_toast = "mostrarMensajeApp('❌ Error al actualizar los datos en el servidor.', 'error');";
        }
    }

}

$foto_actual = (!empty($user_data['imagen'])) ? "../imgup/" . $user_data['imagen'] : "../images/perfil_verde.png";

?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_amenidades_nuevas.php">
            <img src="../images/regresar_cafe.png" alt="volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="perfil" />    
        <h2>Modificacion de amenidad</h2>
    </section>

<div class="admin-contenedor">
    <div class="perfil-contenedor">
        <form method="POST" enctype="multipart/form-data" style="margin-top: 15px;" id="form-perfil">
            

            <div class="avatar-seccion">
                <img src="<?php echo $foto_actual; ?>?v=<?php echo time(); ?>" id="preview-avatar" class="img-avatar-perfil" alt="Avatar">
                <br>
                <label class="label-cambiar-foto" for="foto_perfil">Cambiar Fotografía</label>
                <input type="file" name="foto_perfil" id="foto_perfil" accept="image/*" style="display:none;">
            </div>

            <div class="grupo-perfil">
                <label for="correo">Nombre:</label>
                <input type="text" name="correo" id="correo" class="input-editable" value="<?php echo htmlspecialchars($user_data['nombre']); ?>" required>
            </div>

            <div class="grupo-perfil">
                <label for="telefono">descripcion:</label>
                <input type="text" name="telefono" id="telefono" class="input-editable" value="<?php echo htmlspecialchars($user_data['descripcion'] ?? ''); ?>" placeholder="descripcion" required>
            </div>

            <button type="submit" name="guardar_perfil" class="btn-actualizar-perfil">Guardar Cambios</button>
        </form>
    </div>
</div>
</div>

<div id="contenedor-notificaciones" class="notificacion-toast"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('foto_perfil');
    const imgPreview = document.getElementById('preview-avatar');
    const toast = document.getElementById('contenedor-notificaciones');
    const formulario = document.getElementById('form-perfil');
    const pantallaCarga = document.getElementById('pantalla-carga');

    fileInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                imgPreview.src = e.target.result;
            }
            reader.readAsDataURL(this.files[0]);
        }
    });

    function mostrarMensajeApp(texto, tipo) {
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        
        setTimeout(() => { toast.classList.remove('mostrar'); }, 4000);
    }

    if (formulario) {
        formulario.addEventListener("submit", function() {
            pantallaCarga.style.display = "flex";
        });
    }

    <?php if(!empty($mensaje_toast)) echo $mensaje_toast; ?>
});
</script>



<?php 
include("template/footer.php"); 
?>
