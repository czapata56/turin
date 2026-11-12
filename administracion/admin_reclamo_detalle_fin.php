<?php 
include("template/header.php"); 

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: reclamos.php");
    exit();
}
$idQueja = intval($_GET['id']);

$queryDetalle = "SELECT * FROM quejas WHERE id = $idQueja LIMIT 1";
$resultado = mysqli_query($conexion, $queryDetalle);

if (mysqli_num_rows($resultado) === 0) {
    echo "<div class='contenido_reclamos'><p>❌ No se encontró el trámite o no tienes permisos para verlo.</p><br><a href='reclamos.php' class='opcion_reclamo'>Volver</a></div>";
    include("template/footer.php");
    exit();
}
$row = mysqli_fetch_assoc($resultado);

$queryComentarios = "SELECT c.*, u.nombre, u.apellido, u.rol FROM comentarios c 
                     INNER JOIN usuarios u ON c.id_usuario = u.id 
                     WHERE c.id_queja = $idQueja 
                     ORDER BY c.id DESC";
$resComentarios = mysqli_query($conexion, $queryComentarios);
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_reclamos.php">
            <img src="../images/regresar_cafe.png" alt="mas" />
        </a>
        <img src="../images/reclamos_cafe.png" alt="reclamos" />    
        <h2>Detalle #<?php echo $row['id']; ?></h2>
    </section>

    <div class="detalle-contenedor">
        <div class="detalle-grupo">
            <span class="detalle-label">Tipo de Trámite:</span>
            <span class="detalle-valor"><strong><?php echo isset($row['tipo']) ? htmlspecialchars($row['tipo']) : 'No especificado'; ?></strong></span>
        </div>

        <div class="detalle-grupo">
            <span class="detalle-label">Asunto:</span>
            <div class="detalle-valor"><?php echo htmlspecialchars($row['asunto']); ?></div>
        </div>

        <div class="detalle-grupo">
            <span class="detalle-label">Estado Actual:</span>
            <span class="badge <?php echo strtolower(str_replace(' ', '-', $row['estado'])); ?>">
                <?php echo htmlspecialchars($row['estado']); ?>
            </span>
        </div>

        <div class="detalle-grupo">
            <span class="detalle-label">Descripción Completa:</span>
            <div class="detalle-valor"><?php echo nl2br(htmlspecialchars($row['descripcion'])); ?></div>
        </div>

        <div class="detalle-grupo-foto">
            <span class="detalle-label">Evidencia Fotográfica:</span>
            <?php if (!empty($row['fotografia'])): ?>
                <img src="../imgup/<?php echo $row['fotografia']; ?>" class="img-detalle" alt="Fotografía del reclamo">
            <?php else: ?>
                <div class="detalle-valor" style="color: #888; font-style: italic;">No se subió ninguna fotografía.</div>
            <?php endif; ?>
        </div>

        <div style="margin-top: 20px;">
            <h3>Respuestas y Seguimiento</h3>
            
            <div class="comentarios-scroll-box">
                <?php if(mysqli_num_rows($resComentarios) > 0): ?>
                    <?php while($com = mysqli_fetch_assoc($resComentarios)): ?>
                        <div class="bloque-comentario">
                            <div class="meta-comentario">
                                <span><strong><?php echo htmlspecialchars($com['nombre'] . " " . $com['apellido']); ?></strong> (<?php echo htmlspecialchars($com['rol']); ?>)</span>
                                <span><?php echo date("d/m/Y H:i", strtotime($com['fecha_registro'])); ?></span>
                            </div>
                            <p><?php echo nl2br(htmlspecialchars($com['comentario'])); ?></p>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>Su solicitud está siendo revisada. Sin comentarios por el momento.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
