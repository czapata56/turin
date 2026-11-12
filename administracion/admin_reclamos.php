<?php include("template/header.php"); 
$queryAdmin = "SELECT q.*, u.nombre, u.apellido FROM quejas q 
               INNER JOIN usuarios u ON q.iduser = u.id 
               WHERE q.estado IN ('Finalizada')
               ORDER BY q.id DESC";
$resAdmin = mysqli_query($conexion, $queryAdmin);
?> 
<div class="contenido_sub">
        <section class="titulo">
        <a class="regresar" href="menu_admin.php">
            <img src="../images/regresar_cafe.png" alt="mas" />
        </a>
        <img src="../images/reclamos_cafe.png" alt="informacion" />
        <h2>solicitudes y reclamos</h2>
        </section>
            
        <section class="opciones_sub">          
            
            <a class="opcion_sub" href="admin_reclamos_gestion.php">
                    <img src="../images/info.png" alt="mas" />Pendientes y en proceso.
            </a>

        </section>
        <div class="admin-tabla-container">
            <h4> Gestiones finalizadas</h4>
            <div class="tabla-scroll-contenedor">
                <table class="tabla-responsiva">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tipo</th>
                            <th>Asunto</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($resAdmin) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($resAdmin)): ?>
                                <tr>
                                    <td>#<?php echo $row['id']; ?></td>

                                    <td><?php echo isset($row['tipo']) ? htmlspecialchars($row['tipo']) : 'N/A'; ?></td>
                                    <td><?php echo htmlspecialchars($row['asunto']); ?></td>
                                    <td>
                                        <span class="badge <?php echo strtolower(str_replace(' ', '-', $row['estado'])); ?>">
                                            <?php echo htmlspecialchars($row['estado']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="admin_reclamo_detalle_fin.php?id=<?php echo $row['id']; ?>" class="btn-gestionar">
                                            Ver
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="padding: 20px; text-align: center; background: #fff;">No hay solicitudes registradas en el sistema.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
</div>


<?php include("template/footer.php"); ?> 