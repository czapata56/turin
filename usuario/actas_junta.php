<?php 
include("template/header.php"); 

$queryActas = "SELECT * FROM actas_junta ORDER BY id DESC";
$resActas = mysqli_query($conexion, $queryActas);
?> 

<div class="contenido_sub">

    <section class="titulo">
            <a class="regresar" href="informacion.php">
                <img src="../images/regresar.png" alt="mas" />
            </a>
        <img src="../images/informacion_verde.png" alt="informacion" />
        <h2>Actas de junta directiva</h2>    
    </section>
        
        <div class="actas-scroll-contenedor">
            <?php if(mysqli_num_rows($resActas) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($resActas)): ?>
                    
                    <div class="card-acta">
                        <div class="info-acta">
                            <img src="../images/documento_verde.png" alt="PDF Icon" />
                            <div class="detalles">
                                <h4><?php echo htmlspecialchars($row['nombre']); ?></h4>
                                <span>Publicado el: <?php echo date("d/m/Y", strtotime($row['fecha_registro'])); ?></span>
                            </div>
                        </div>
                        <a href="../documentos/actas/junta/<?php echo $row['archivo_pdf']; ?>" target="_blank" class="btn-ver-pdf">
                            📄 Ver Documento
                        </a>
                    </div>

                <?php endwhile; ?>
            <?php else: ?>
                <span class="sin-actas">📂 No se han cargado actas de asamblea en el sistema todavía.</span>
            <?php endif; ?>
    </div>
</div>

<?php include("template/footer.php"); ?>
