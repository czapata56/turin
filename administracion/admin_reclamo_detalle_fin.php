<?php 
include("template/header.php"); 

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_reclamos.php");
    exit();
}
$idQueja = intval($_GET['id']);

$stmtDet = $conexion->prepare(
    "SELECT q.*, u.nombre, u.apellido, c.casa, c.eje 
     FROM quejas q 
     INNER JOIN usuarios u ON q.iduser = u.id 
     LEFT JOIN casas c ON u.id_casa = c.id
     WHERE q.id = ? LIMIT 1"
);
$stmtDet->bind_param("i", $idQueja);
$stmtDet->execute();
$resultado = $stmtDet->get_result();

if ($resultado->num_rows === 0) {
    $stmtDet->close();
    header("Location: admin_reclamos.php");
    exit();
}
$row = $resultado->fetch_assoc();
$stmtDet->close();

$stmtCom = $conexion->prepare(
    "SELECT c.comentario, c.fotografia ,c.fecha_registro, u.nombre, u.apellido, u.rol 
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
        <a class="regresar" href="admin_reclamos.php">
            <img src="../images/regresar_cafe.png" alt="Regresar" />
        </a>
        <img src="../images/reclamos_cafe.png" alt="Reclamos" />    
        <h2>Detalle #<?php echo (int)$row['id']; ?></h2>
    </section>

    <div class="fin-compacto">

        <div class="fila-meta-fin">
            <div>
                <strong style="color: #5c3d28;"><?php echo htmlspecialchars($row['nombre'] . " " . $row['apellido'], ENT_QUOTES, 'UTF-8'); ?></strong>
                <?php if (!empty($row['casa'])): ?>
                    <span style="color: #666; font-size: 12px;"> (Eje <?php echo (int)$row['eje']; ?> - Casa <?php echo (int)$row['casa']; ?>)</span>
                <?php endif; ?>
            </div>
            <span class="badge <?php echo strtolower(str_replace(' ', '-', $row['estado'])); ?>">
                <?php echo htmlspecialchars($row['estado'], ENT_QUOTES, 'UTF-8'); ?>
            </span>
        </div>

        <div>
            <small style="color: #8c5a2b; font-weight: bold;"><?php echo htmlspecialchars($row['tipo'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></small>
            <strong style="display: block; color: #333; margin-bottom: 3px;"><?php echo htmlspecialchars($row['asunto'], ENT_QUOTES, 'UTF-8'); ?></strong>
            <div class="caja-desc-fin">
                <?php echo nl2br(htmlspecialchars($row['descripcion'], ENT_QUOTES, 'UTF-8')); ?>
            </div>
        </div>

        <?php if ($tieneFoto): ?>
            <div class="foto-mini-fin" onclick="document.getElementById('modalFotoFin').style.display='flex'">
                <img src="../imgup/<?php echo htmlspecialchars($foto, ENT_QUOTES, 'UTF-8'); ?>" alt="Evidencia">
                <span style="font-size: 12px; color: #5c3d28; font-weight: bold;">Toca para ampliar evidencia</span>
            </div>
        <?php endif; ?>

        <div>
            <strong style="font-size: 12px; color: #5c3d28; display: block; margin-bottom: 4px;">Historial de Seguimiento</strong>
            <div class="historial-compacto">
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

<?php if ($tieneFoto): ?>
<div id="modalFotoFin" class="visor-foto-modal" onclick="this.style.display='none'">
    <img src="../imgup/<?php echo htmlspecialchars($foto, ENT_QUOTES, 'UTF-8'); ?>" alt="Evidencia ampliada">
</div>
<?php endif; ?>

<div id="modalFotoAdmin" class="visor-foto-modal" onclick="this.style.display='none'">
    <img id="imgVisorModalAdmin" src="" alt="Evidencia ampliada">
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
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
