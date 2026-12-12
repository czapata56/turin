<?php 
include("template/header.php"); 

$queryPendientes = "SELECT * FROM avisos WHERE estado = 'pendiente' ORDER BY id DESC";
$resPendientes = mysqli_query($conexion, $queryPendientes);
?> 

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu_admin.php">
            <img src="../images/regresar_cafe.png" alt="Regresar" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Información" />
        <h2>Documentos y Avisos</h2>    
    </section>
        
    <section class="opciones_sub">          
        <a class="opcion_sub" href="admin_actas_asamblea.php">
            <img src="../images/info.png" alt="Actas" />Actas de asamblea
        </a>
        <br>
        <a class="opcion_sub" href="admin_actas_junta.php">
            <img src="../images/info.png" alt="Actas" />Actas de junta directiva
        </a>
        <br>
        <a class="opcion_sub" href="admin_avisos.php">
            <img src="../images/info.png" alt="Avisos" />Avisos y circulares
        </a>
    </section>

    <div class="bloque-avisos">
        <h2><img src="../images/informacion_cafe.png" alt="Avisos" />Avisos publicados!</h2>
        
        <div class="avisos-scroll-contenedor">
            <?php if ($resPendientes && mysqli_num_rows($resPendientes) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($resPendientes)): ?>
                    <?php 
                        $fechaAviso = $row['fecha'] ?? $row['fecha_registro'] ?? $row['created_at'] ?? '';
                    ?>
                    <div class="card-aviso">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;">
                            <h3 style="margin-bottom: 6px;"><?php echo htmlspecialchars($row['titulo'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <?php if ($fechaAviso !== ''): ?>
                                <small style="font-size: 11px; color: #777; white-space: nowrap;">
                                    <?php echo date("d/m/Y", strtotime($fechaAviso)); ?>
                                </small>
                            <?php endif; ?>
                        </div>
                        <p><?php echo nl2br(htmlspecialchars($row['contenido'], ENT_QUOTES, 'UTF-8')); ?></p>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <span class="sin-avisos">No hay avisos importantes publicados por el momento.</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include("template/footer.php"); ?>
