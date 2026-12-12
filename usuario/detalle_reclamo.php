<?php 
include("template/header.php"); 

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: reclamos.php");
    exit();
}
$idQueja = intval($_GET['id']);
$iduser = intval($iduser);

function guardarFotoComentarioUser($file, $carpeta) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > 10 * 1024 * 1024) return false;

    $tmp = $file['tmp_name'];
    $info = @getimagesize($tmp);
    if ($info === false) return false;

    switch ($info['mime']) {
        case 'image/jpeg':
            $origen = @imagecreatefromjpeg($tmp);
            if ($origen && function_exists('exif_read_data')) {
                $exif = @exif_read_data($tmp);
                if (!empty($exif['Orientation'])) {
                    switch ((int)$exif['Orientation']) {
                        case 3:
                            $origen = imagerotate($origen, 180, 0);
                            break;
                        case 6:
                            $origen = imagerotate($origen, -90, 0);
                            break;
                        case 8:
                            $origen = imagerotate($origen, 90, 0);
                            break;
                    }
                }
            }
            break;
        case 'image/png':
            $origen = @imagecreatefrompng($tmp);
            break;
        case 'image/webp':
            $origen = @imagecreatefromwebp($tmp);
            break;
        default:
            return false;
    }
    if (!$origen) return false;

    if (!file_exists($carpeta)) mkdir($carpeta, 0755, true);

    $ancho = imagesx($origen);
    $alto = imagesy($origen);
    $maxAncho = 900;
    if ($ancho > $maxAncho) {
        $nuevoAncho = $maxAncho;
        $nuevoAlto = (int)round(($alto / $ancho) * $nuevoAncho);
    } else {
        $nuevoAncho = $ancho;
        $nuevoAlto = $alto;
    }

    $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
    $blanco = imagecolorallocate($lienzo, 255, 255, 255);
    imagefill($lienzo, 0, 0, $blanco);
    imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

    $nombreFinal = uniqid("com_u_", true) . ".jpg";
    $ok = imagejpeg($lienzo, $carpeta . $nombreFinal, 82);
    imagedestroy($origen);
    imagedestroy($lienzo);

    return $ok ? $nombreFinal : false;
}


$stmtDet = $conexion->prepare("SELECT * FROM quejas WHERE id = ? AND iduser = ? LIMIT 1");
$stmtDet->bind_param("ii", $idQueja, $iduser);
$stmtDet->execute();
$resultado = $stmtDet->get_result();

if ($resultado->num_rows === 0) {
    $stmtDet->close();
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    $_SESSION['notificacion_error'] = "No se encontró el trámite o no tienes permisos para verlo.";
    header("Location: reclamos.php");
    exit();
}
$row = $resultado->fetch_assoc();
$stmtDet->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nuevo_comentario'])) {
    $textoComentario = trim($_POST['comentario'] ?? '');
    if ($textoComentario !== '' && trim($row['estado']) !== 'Finalizada') {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }

        $nombreFotoCom = null;
        $errorFotoCom = false;

        if (isset($_FILES['foto_comentario_user']) && $_FILES['foto_comentario_user']['error'] === UPLOAD_ERR_OK) {
            $resImg = guardarFotoComentarioUser($_FILES['foto_comentario_user'], "../imgup/");
            if ($resImg === false) {
                $errorFotoCom = true;
            } else {
                $nombreFotoCom = $resImg;
            }
        }

        if ($errorFotoCom) {
            $_SESSION['notificacion_error'] = "La imagen debe ser JPG, PNG o WEBP menor a 10 MB.";
        } else {
            $stmtIns = $conexion->prepare("INSERT INTO comentarios (id_queja, id_usuario, comentario, fotografia, fecha_registro) VALUES (?, ?, ?, ?, NOW())");
            $stmtIns->bind_param("iiss", $idQueja, $iduser, $textoComentario, $nombreFotoCom);
            $stmtIns->execute();
            $stmtIns->close();
            $_SESSION['notificacion_exito'] = "Comentario agregado.";
        }

        header("Location: detalle_reclamo.php?id=" . $idQueja);
        exit();
    }
}

$stmtCom = $conexion->prepare(
    "SELECT c.comentario, c.fotografia, c.fecha_registro, u.nombre, u.apellido, u.rol 
     FROM comentarios c 
     INNER JOIN usuarios u ON c.id_usuario = u.id 
     WHERE c.id_queja = ? 
     ORDER BY c.id DESC"
);
$stmtCom->bind_param("i", $idQueja);
$stmtCom->execute();
$resComentarios = $stmtCom->get_result();

$foto = trim((string)($row['fotografia'] ?? ''));
$tieneFoto = ($foto !== '' && strtolower($foto) !== 'ninguna' && strtolower($foto) !== 'ninguno.jpg' && strtolower($foto) !== 'ninguna.jpg');
?>

<div class="contenido_sub">
    <section class="titulo" style="margin-bottom: 8px;">
        <a class="regresar" href="reclamos.php">
            <img src="../images/regresar.png" alt="Regresar" />
        </a>
        <img src="../images/reclamos_verde.png" alt="Reclamos" />    
        <h2>Detalle #<?php echo (int)$row['id']; ?></h2>
    </section>

    <div class="detalle-compacto">
        <div class="fila-top-detalle">
            <span><strong>Tipo:</strong> <?php echo isset($row['tipo']) ? htmlspecialchars($row['tipo'], ENT_QUOTES, 'UTF-8') : 'N/A'; ?></span>
            <span class="badge <?php echo strtolower(str_replace(' ', '-', $row['estado'])); ?>">
                <?php echo htmlspecialchars($row['estado'], ENT_QUOTES, 'UTF-8'); ?>
            </span>
        </div>

        <div>
            <strong style="color: #253022; display: block; margin-bottom: 3px;"><?php echo htmlspecialchars($row['asunto'], ENT_QUOTES, 'UTF-8'); ?></strong>
            <div class="caja-texto-compacta">
                <?php echo nl2br(htmlspecialchars($row['descripcion'], ENT_QUOTES, 'UTF-8')); ?>
            </div>
        </div>

        <?php if ($tieneFoto): ?>
            <div class="foto-miniatura-wrap btn-ampliar-foto-user" data-src="../imgup/<?php echo htmlspecialchars($foto, ENT_QUOTES, 'UTF-8'); ?>">
                <img src="../imgup/<?php echo htmlspecialchars($foto, ENT_QUOTES, 'UTF-8'); ?>" alt="Evidencia">
                <span style="font-size: 12px; color: #253022; font-weight: bold;">Toca la foto para verla en pantalla completa</span>
            </div>
        <?php endif; ?>

        <div style="border-top: 1px solid #eee; padding-top: 6px;">
            <strong style="font-size: 13px; color: #253022; display: block; margin-bottom: 5px;">Seguimiento</strong>
            
            <div class="comentarios-compactos">
                <?php if ($resComentarios->num_rows > 0): ?>
                    <?php while ($com = $resComentarios->fetch_assoc()): ?>
                        <?php 
                            $fotoCom = trim((string)($com['fotografia'] ?? ''));
                            $tieneFotoCom = ($fotoCom !== '' && file_exists("../imgup/" . $fotoCom));
                        ?>
                        <div class="item-com-compacto <?php echo ($com['rol'] === 'admin') ? 'es-admin' : ''; ?>">
                            <div style="display: flex; justify-content: space-between; font-size: 11px; color: #666; margin-bottom: 2px;">
                                <strong><?php echo htmlspecialchars($com['nombre'] . " " . $com['apellido'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo $com['rol'] === 'admin' ? 'Admin' : 'Tú'; ?>)</strong>
                                <span><?php echo date("d/m H:i", strtotime($com['fecha_registro'])); ?></span>
                            </div>
                            <div style="color: #222;"><?php echo nl2br(htmlspecialchars($com['comentario'], ENT_QUOTES, 'UTF-8')); ?></div>

                            <?php if ($tieneFotoCom): ?>
                                <div class="mini-foto-com-user btn-ampliar-foto-user" data-src="../imgup/<?php echo htmlspecialchars($fotoCom, ENT_QUOTES, 'UTF-8'); ?>">
                                    <img src="../imgup/<?php echo htmlspecialchars($fotoCom, ENT_QUOTES, 'UTF-8'); ?>" alt="Foto comentario">
                                    <span style="font-size: 11px; color: #253022; font-weight: bold;">Toca para agrandar imagen</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="margin: 4px 0; font-size: 12px; color: #777;">Sin comentarios por el momento.</p>
                <?php endif; ?>
            </div>

            <?php if (trim($row['estado']) !== 'Finalizada'): ?>
                <form method="POST" enctype="multipart/form-data" class="form-com-linea">
                    <input type="text" name="comentario" required placeholder="Escribir respuesta...">
                    <label for="foto_com_user_inp" class="btn-camara-user" id="lblCamaraUser" title="Adjuntar imagen"><img src="../images/camara_icono_verde.png" alt="icono" class="imagen_dentro"></label>
                    <input type="file" name="foto_comentario_user" id="foto_com_user_inp" accept="image/*" style="display: none;">
                    <button type="submit" name="nuevo_comentario">Enviar</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="modalFoto" class="visor-foto-modal" onclick="this.style.display='none'">
    <img id="imgVisorModalUser" src="" alt="Evidencia ampliada">
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toast = document.getElementById('contenedor-notificaciones');
    function mostrarToastUser(msg, tipo) {
        if (!toast || !msg) return;
        toast.textContent = msg;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => { toast.classList.remove('mostrar'); }, 3000);
    }

    <?php 
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (isset($_SESSION['notificacion_exito'])): 
        $mEx = $_SESSION['notificacion_exito'];
        unset($_SESSION['notificacion_exito']); ?>
        mostrarToastUser(<?php echo json_encode($mEx); ?>, 'exito');
    <?php endif; ?>

    <?php if (isset($_SESSION['notificacion_error'])): 
        $mEr = $_SESSION['notificacion_error'];
        unset($_SESSION['notificacion_error']); ?>
        mostrarToastUser(<?php echo json_encode($mEr); ?>, 'error');
    <?php endif; ?>

    const inpCam = document.getElementById('foto_com_user_inp');
    const lblCam = document.getElementById('lblCamaraUser');
    if (inpCam && lblCam) {
        inpCam.addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                lblCam.classList.add('cargada');
                lblCam.textContent = '✔';
            }
        });
    }

    const modalVisor = document.getElementById('modalFoto');
    const imgVisor = document.getElementById('imgVisorModalUser');

    document.querySelectorAll('.btn-ampliar-foto-user').forEach(el => {
        el.addEventListener('click', function() {
            const ruta = this.getAttribute('data-src');
            if (ruta && modalVisor && imgVisor) {
                imgVisor.src = ruta;
                modalVisor.style.display = 'flex';
            }
        });
    });
});
</script>

<?php 
$stmtCom->close();
$conexion->close();
include("template/footer.php"); 
?>
