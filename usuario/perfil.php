<?php 
include ("../db/db.php");
    session_start();
    if(!isset($_SESSION['usuario'])){
        header('Location:../../index.php');
    }else{
        if($_SESSION['usuario']=="ok"){
            $nombreUsuario=$_SESSION["nombreUsuario"];
            $iduser=$_SESSION["iduser"];
            $imagenuser=$_SESSION["imagenuser"];
            $rol=$_SESSION["rol"];
        }
    }

$id_usuario_activo = intval($iduser);
$mensaje_toast = "";

$queryUsuario = "SELECT u.*, c.* FROM usuarios u 
                 LEFT JOIN casas c ON u.id_casa = c.id 
                 WHERE u.id = $id_usuario_activo LIMIT 1";
$resUsuario = mysqli_query($conexion, $queryUsuario);
$user_data = mysqli_fetch_assoc($resUsuario);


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
        $carpeta_destino = "../img_user/";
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
        $queryUpdate = "UPDATE usuarios SET correo = '$nuevo_correo', telefono = '$nuevo_telefono' $guardar_nombre_nuevo_bd WHERE id = $id_usuario_activo";
        
        if (mysqli_query($conexion, $queryUpdate)) {
            $mensaje_toast = "mostrarMensajeApp('Perfil actualizado con éxito.', 'exito');";

            $resUsuario = mysqli_query($conexion, $queryUsuario);
            $user_data = mysqli_fetch_assoc($resUsuario);

            if (!empty($nombre_foto)) {

                $_SESSION['imagenuser'] = $nombre_foto; 
            }

        } else {
            $mensaje_toast = "mostrarMensajeApp('❌ Error al actualizar los datos en el servidor.', 'error');";
        }
    }

}


$foto_actual = (!empty($user_data['imagen'])) ? "../img_user/" . $user_data['imagen'] : "../images/perfil_verde.png";

include("template/header.php"); 
?>


<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu.php">
            <img src="../images/regresar.png" alt="volver" />
        </a>
        <img src="../images/perfil_verde.png" alt="perfil" />    
        <h2>Perfil</h2>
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
                <label>Nombre Completo:</label>
                <input type="text" class="input-bloqueado" value="<?php echo htmlspecialchars($user_data['nombre'] . ' ' . $user_data['apellido']); ?>" disabled>
            </div>

            <div class="grupo-perfil">
                <label>Propiedad / Casa Asignada:</label>
                <input type="text" class="input-bloqueado" value="CASA #<?php echo htmlspecialchars($user_data['casa'] ?? $user_data['numero_casa'] ?? 'S/N'); ?> | EJE <?php echo htmlspecialchars($user_data['eje'] ?? 'N/A'); ?>" disabled>
            </div>

            <div class="grupo-perfil">
                <label>Rol de Sistema:</label>
                <input type="text" class="input-bloqueado" value="<?php echo strtoupper(htmlspecialchars($user_data['rol'] ?? 'Residente')); ?>" disabled>
            </div>

            <div class="grupo-perfil">
                <label for="correo">Correo Electrónico:</label>
                <input type="email" name="correo" id="correo" class="input-editable" value="<?php echo htmlspecialchars($user_data['correo']); ?>" required>
            </div>

            <div class="grupo-perfil">
                <label for="telefono">Teléfono de Contacto:</label>
                <input type="tel" name="telefono" id="telefono" class="input-editable" value="<?php echo htmlspecialchars($user_data['telefono'] ?? ''); ?>" placeholder="Ej: 5555-5555" required>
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

<?php include("template/footer.php"); ?>
