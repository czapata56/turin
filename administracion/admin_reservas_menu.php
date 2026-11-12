<?php include("template/header.php"); 
$queryAdmin = "SELECT r.*, u.nombre, u.apellido ,a.nombre as amenidad FROM reservas r 
               INNER JOIN usuarios u ON r.id_user = u.id 
               INNER JOIN amenidades a ON a.id = r.amenidad_id
               WHERE r.estado IN ('Finalizado')
               ORDER BY r.id DESC";
$resAdmin = mysqli_query($conexion, $queryAdmin);
?> 
<div class="contenido_sub">
        <section class="titulo">
        <a class="regresar" href="menu_admin.php">
            <img src="../images/regresar_cafe.png" alt="mas" />
        </a>
        <img src="../images/informacion_cafe.png" alt="informacion" />
        <h2>Reservas</h2>
        </section>
            
        <section class="opciones_sub">          
            
            <a class="opcion_sub" href="admin_reservas.php">
                    <img src="../images/informacion.png" alt="mas" />Pendientes y expiradas
            </a>
            <br>
            <a class="opcion_sub" href="admin_reservas_acep.php">
                    <img src="../images/informacion.png" alt="mas" />Autorizadas y en curso
            </a>
            <br>
            <a class="opcion_sub" href="admin_amenidades_nuevas.php">
                    <img src="../images/informacion.png" alt="mas" />Amenidades
            </a>

        </section>
        <div class="admin-tabla-container">
            <h4>Reservas finalizadas</h4>
            <div class="tabla-scroll-contenedor">
                <table class="tabla-responsiva">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Fecha</th>
                            <th>Nombre</th>
                            <th>Amenidad</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($resAdmin) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($resAdmin)): ?>
                                <tr>
                                    <td>#<?php echo $row['id']; ?></td>

                                    <td><?php echo isset($row['fecha_reserva']) ? htmlspecialchars($row['fecha_reserva']) : 'N/A'; ?></td>
                                    <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($row['amenidad']); ?></td>
                                    <td>
                                        <a href="admin_resumen_reserva.php?id=<?php echo $row['id']; ?>" class="btn-gestionar">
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