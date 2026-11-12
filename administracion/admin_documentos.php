<?php include("template/header.php"); 

$queryPendientes = "SELECT * FROM avisos WHERE estado = 'pendiente' ORDER BY id DESC";
$resPendientes = mysqli_query($conexion, $queryPendientes);
?> 

<div class="contenido_sub">
    <section class="titulo">
            <a class="regresar" href="menu_admin.php">
                <img src="../images/regresar_cafe.png" alt="mas" />
            </a>
        <img src="../images/informacion_cafe.png" alt="informacion" />
        <h2>Documentos y Avisos</h2>    
    </section>
        
    <section class="opciones_sub">          
        <a class="opcion_sub" href="admin_actas_asamblea.php">
            <img src="../images/info.png" alt="mas" />Actas de asamblea
        </a>
        <br>
        <a class="opcion_sub" href="admin_actas_junta.php">
            <img src="../images/info.png" alt="mas" />Actas de junta directiva
        </a>
        <br>
        <a class="opcion_sub" href="admin_avisos.php">
            <img src="../images/info.png" alt="mas" />Avisos y circulares
        </a>
    </section>
    <div class="bloque-avisos">
        <h2><img src="../images/informacion_cafe.png" alt="icono" />Avisos publicados!</h2>
        
        <div class="avisos-scroll-contenedor">
            <?php if(mysqli_num_rows($resPendientes) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($resPendientes)): ?>
                    
                    <div class="card-aviso">
                        <h3><?php echo htmlspecialchars($row['titulo']); ?></h3>
                        <p><?php echo nl2br(htmlspecialchars($row['contenido'])); ?></p>
                    </div>

                <?php endwhile; ?>
            <?php else: ?>
                <span class="sin-avisos"> No hay avisos importantes publicados por el momento.</span>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include("template/footer.php"); ?>
