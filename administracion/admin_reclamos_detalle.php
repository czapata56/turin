<?php
include("template/header.php");

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_reclamos.php");
    exit();
}

$idQueja = intval($_GET['id']);
$iduser = intval($iduser);

function guardarFotoComentario($file, $carpeta) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > 10 * 1024 * 1024) return false;

    $tmp = $file['tmp_name'];
    $info = @getimagesize($tmp);
    if ($info === false) return false;

    switch ($info['mime']) {
        case 'image/jpeg': $origen = @imagecreatefromjpeg($tmp); break;
        case 'image/png':  $origen = @imagecreatefrompng($tmp); break;
        case 'image/webp': $origen = @imagecreatefromwebp($tmp); break;
        default: return false;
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

    $nombreFinal = uniqid("com_", true) . ".jpg";
    $ok = imagejpeg($lienzo, $carpeta . $nombreFinal, 82);
    imagedestroy($origen);
    imagedestroy($lienzo);

    return $ok ? $nombreFinal : false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_tramite'])) {
    $nuevoEstado = trim($_POST['nuevo_estado'] ?? '');
    $comentario = trim($_POST['comentario'] ?? '');

    if (in_array($nuevoEstado, ['Pendiente', 'Proceso', 'Finalizada'], true) && $comentario !== '') {
        $nombreFotoCom = null;
        $errorFotoCom = false;

        if (isset($_FILES['foto_comentario']) && $_FILES['foto_comentario']['error'] === UPLOAD_ERR_OK) {
            $resImg = guardarFotoComentario($_FILES['foto_comentario'], "../imgup/");
            if ($resImg === false) {
                $errorFotoCom = true;
            } else {
                $nombreFotoCom = $resImg;
            }
        }

        if ($errorFotoCom) {
            $_SESSION['notificacion_exito'] = "La imagen debe ser JPG, PNG o WEBP menor a 10 MB.";
            header("Location: admin_reclamos_detalle.php?id=" . $idQueja);
            exit();
        }

        mysqli_begin_transaction($conexion);
        try {
            $stmtUpd = $conexion->prepare("UPDATE quejas SET estado = ? WHERE id = ?");
            $stmtUpd->bind_param("si", $nuevoEstado, $idQueja);
            $stmtUpd->execute();
            $stmtUpd->close();

            $stmtIns = $conexion->prepare(
                "INSERT INTO comentarios (id_queja, id_usuario, comentario, fotografia, fecha_registro) 
                 VALUES (?, ?, ?, ?, NOW())"
            );
            $stmtIns->bind_param("iiss", $idQueja, $iduser, $comentario, $nombreFotoCom);
            $stmtIns->execute();
            $stmtIns->close();

            mysqli_commit($conexion);
            $_SESSION['notificacion_exito'] = "Gestión actualizada correctamente.";

            if ($nuevoEstado === 'Finalizada') {
                $_SESSION['alerta_texto'] = "Trámite #$idQueja finalizado con éxito.";
                header("Location: admin_reclamos_gestion.php");
            } else {
                header("Location: admin_reclamos_detalle.php?id=" . $idQueja);
            }
            exit();
        } catch (Exception $e) {
            mysqli_rollback($conexion);
            $_SESSION['notificacion_exito'] = "Error al actualizar la gestión.";
            header("Location: admin_reclamos_detalle.php?id=" . $idQueja);
            exit();
        }
    }
}

$textoToast = "";
$tipoToast = "";
if (isset($_SESSION['notificacion_exito'])) {
    $textoToast = $_SESSION['notificacion_exito'];
    $tipoToast = (strpos($textoToast, 'Error') !== false) ? 'error' : 'exito';
    unset($_SESSION['notificacion_exito']);
}

$stmtDet = $conexion->prepare(
    "SELECT q.*, u.nombre, u.apellido, c.casa, c.eje 
     FROM quejas q 
     INNER JOIN usuarios u ON q.iduser = u.id 
     LEFT JOIN casas c ON u.id_casa = c.id
     WHERE q.id = ? LIMIT 1"
);
$stmtDet->bind_param("i", $idQueja);
$stmtDet->execute();
$queja = $stmtDet->get_result()->fetch_assoc();
$stmtDet->close();

if (!$queja) {
    header("Location: admin_reclamos_gestion.php");
    exit();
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

$foto = trim((string)($queja['fotografia'] ?? ''));
$tieneFoto = ($foto !== '' && strtolower($foto) !== 'ninguna' && strtolower($foto) !== 'ninguno.jpg' && strtolower($foto) !== 'ninguna.jpg');
?>

<div class="contenido_sub">
    <section class="titulo" style="margin-bottom: 8px;">
        <a class="regresar" href="admin_reclamos_gestion.php">
            <img src="../images/regresar_cafe.png" alt="Regresar" />
        </a>
        <img src="../images/reclamos_cafe.png" alt="Reclamos" />    
        <h2>Gestionar #<?php echo (int)$queja['id']; ?></h2>
    </section>

    <div class="admin-compacto">
        <div class="fila-meta-admin">
            <div>
                <strong style="color: #5c3d28;"><?php echo htmlspecialchars($queja['nombre'] . " " . $queja['apellido'], ENT_QUOTES, 'UTF-8'); ?></strong>
                <?php if (!empty($queja['casa'])): ?>
                    <span style="color: #666; font-size: 12px;"> (Eje <?php echo (int)$queja['eje']; ?> - Casa <?php echo (int)$queja['casa']; ?>)</span>
                <?php endif; ?>
            </div>
            <span class="badge <?php echo strtolower(str_replace(' ', '-', $queja['estado'])); ?>">
                <?php echo htmlspecialchars($queja['tipo'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?>
            </span>
        </div>

        <div>
            <strong style="display: block; color: #333; margin-bottom: 2px;"><?php echo htmlspecialchars($queja['asunto'], ENT_QUOTES, 'UTF-8'); ?></strong>
            <div class="caja-desc-admin">
                <?php echo nl2br(htmlspecialchars($queja['descripcion'], ENT_QUOTES, 'UTF-8')); ?>
            </div>
        </div>

        <?php if ($tieneFoto): ?>
            <div class="foto-mini-admin btn-ampliar-evidencia" data-src="../imgup/<?php echo htmlspecialchars($foto, ENT_QUOTES, 'UTF-8'); ?>">
                <img src="../imgup/<?php echo htmlspecialchars($foto, ENT_QUOTES, 'UTF-8'); ?>" alt="Evidencia">
                <span style="font-size: 12px; color: #5c3d28; font-weight: bold;">Toca para ampliar evidencia inicial</span>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form-gestion-compacto">
            <textarea name="comentario" rows="2" placeholder="Escribe respuesta o avance para el vecino..." required></textarea>

            <label for="foto_comentario_inp" class="btn-adjuntar-com" id="lblAdjuntarCom">
                <span id="txtAdjuntarCom">Adjuntar imagen de respaldo (opcional)</span>
                <span id="badgeAdjuntarCom" style="font-size: 11px; color: #888;">Elegir</span>
            </label>
            <input type="file" name="foto_comentario" id="foto_comentario_inp" accept="image/*" style="display: none;">

            <div class="fila-estado-btn">
                <select name="nuevo_estado" required>
                    <option value="Pendiente" <?php echo ($queja['estado'] === 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                    <option value="Proceso" <?php echo ($queja['estado'] === 'Proceso') ? 'selected' : ''; ?>>En Proceso</option>
                    <option value="Finalizada" <?php echo ($queja['estado'] === 'Finalizada') ? 'selected' : ''; ?>>Finalizada</option>
                </select>
                <button type="submit" name="actualizar_tramite">Guardar Avance</button>
            </div>
        </form>

        <div>
            <strong style="font-size: 12px; color: #5c3d28; display: block; margin-bottom: 4px;">Historial de Seguimiento</strong>
            <div class="historial-compacto_detalle">
                <?php if ($resComentarios->num_rows > 0): ?>
                    <?php while ($com = $resComentarios->fetch_assoc()): ?>
                        <?php 
                            $fotoCom = trim((string)($com['fotografia'] ?? ''));
                            $tieneFotoCom = ($fotoCom !== '' && file_exists("../imgup/" . $fotoCom));
                        ?>
                        <div class="item-com-admin <?php echo ($com['rol'] === 'admin') ? 'es-admin' : ''; ?>">
                            <div style="display: flex; justify-content: space-between; font-size: 11px; color: #666; margin-bottom: 2px;">
                                <strong><?php echo htmlspecialchars($com['nombre'] . " " . $com['apellido'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo $com['rol'] === 'admin' ? 'Admin' : 'Vecino'; ?>)</strong>
                                <span><?php echo date("d/m H:i", strtotime($com['fecha_registro'])); ?></span>
                            </div>
                            <div style="color: #222;"><?php echo nl2br(htmlspecialchars($com['comentario'], ENT_QUOTES, 'UTF-8')); ?></div>

                            <?php if ($tieneFotoCom): ?>
                                <div class="mini-foto-com btn-ampliar-evidencia" data-src="../imgup/<?php echo htmlspecialchars($fotoCom, ENT_QUOTES, 'UTF-8'); ?>">
                                    <img src="../imgup/<?php echo htmlspecialchars($fotoCom, ENT_QUOTES, 'UTF-8'); ?>" alt="Foto comentario">
                                    <span style="font-size: 11px; color: #5c3d28; font-weight: bold;">Toca para agrandar imagen</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="margin: 2px 0; color: #888; font-size: 12px; font-style: italic;">Sin comentarios aún.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div id="modalFotoAdmin" class="visor-foto-modal" onclick="this.style.display='none'">
    <img id="imgVisorModalAdmin" src="" alt="Evidencia ampliada">
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toast = document.getElementById('contenedor-notificaciones');

    function mostrarMensajeApp(texto, tipo) {
        if (!toast || !texto) return;
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => { toast.classList.remove('mostrar'); }, 2500);
    }

    <?php if ($textoToast !== ""): ?>
        mostrarMensajeApp(<?php echo json_encode($textoToast); ?>, <?php echo json_encode($tipoToast); ?>);
    <?php endif; ?>

    const inputFotoCom = document.getElementById('foto_comentario_inp');
    const lblAdjuntar = document.getElementById('lblAdjuntarCom');
    const txtAdjuntar = document.getElementById('txtAdjuntarCom');
    const badgeAdjuntar = document.getElementById('badgeAdjuntarCom');

    if (inputFotoCom && lblAdjuntar) {
        inputFotoCom.addEventListener('change', function() {
            const archivo = this.files ? this.files.item(0) : null;
            if (archivo) {
                lblAdjuntar.classList.add('cargada');
                txtAdjuntar.textContent = 'Imagen lista para enviar';
                badgeAdjuntar.textContent = 'Cambiar';
                badgeAdjuntar.style.color = '#31412D';
            }
        });
    }

    const modalVisor = document.getElementById('modalFotoAdmin');
    const imgVisor = document.getElementById('imgVisorModalAdmin');

    document.querySelectorAll('.btn-ampliar-evidencia').forEach(el => {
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
