<?php 
include("template/header.php"); 

$resConteo = mysqli_query($conexion, "SELECT COUNT(*) AS total FROM reservas WHERE estado = 'Pendiente de Autorizacion'");
$totalPendientes = ($resConteo && $rowC = mysqli_fetch_assoc($resConteo)) ? (int)$rowC['total'] : 0;

$queryAdmin = "SELECT r.id, r.fecha_reserva, u.nombre, u.apellido, a.nombre AS amenidad, c.eje, c.casa
               FROM reservas r 
               INNER JOIN usuarios u ON r.id_user = u.id 
               INNER JOIN amenidades a ON a.id = r.amenidad_id
               LEFT JOIN casas c ON u.id_casa = c.id
               WHERE r.estado = 'Finalizado'
               ORDER BY r.id DESC";
$resAdmin = mysqli_query($conexion, $queryAdmin);
?> 

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu_admin.php">
            <img src="../images/regresar_cafe.png" alt="Regresar" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Reservas" />
        <h2>Reservas</h2>
    </section>
            
        <section class="opciones_sub">          
        <a class="opcion_sub" href="admin_reservas.php" style="position: relative;">
            <img src="../images/informacion.png" alt="Pendientes" />Pendientes y expiradas
            <?php if ($totalPendientes > 0): ?>
                <span style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%); background: var(--color-rojo); color: var(--color-claro) !important; font-size: 12px; font-weight: bold; padding: 3px 9px; border-radius: 12px; border: 2px solid var(--color-beige); ">
                    <?php echo $totalPendientes; ?>
                </span>
            <?php endif; ?>
        </a>
        <br>
        <a class="opcion_sub" href="admin_reservas_acep.php">
            <img src="../images/informacion.png" alt="Autorizadas" />Autorizadas y en curso
        </a>
        <br>
        <a class="opcion_sub" href="admin_amenidades_nuevas.php">
            <img src="../images/informacion.png" alt="Amenidades" />Amenidades
        </a>
    </section>


    <div class="admin-tabla-container">
        <h4>Reservas finalizadas</h4>

        <div class="contenedor-buscador-tabla" style="margin-bottom: 10px;">
            <input type="text" id="buscarFinalizadas" class="input-buscar-tabla" placeholder="Buscar por vecino, casa, fecha o lugar...">
        </div>

        <div class="tabla-scroll-reservas">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Fecha</th>
                        <th>Vecino / Casa</th>
                        <th>Amenidad</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody id="tablaFinalizadas">
                    <?php if ($resAdmin && mysqli_num_rows($resAdmin) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($resAdmin)): ?>
                            <tr>
                                <td>#<?php echo (int)$row['id']; ?></td>
                                <td><?php echo isset($row['fecha_reserva']) ? htmlspecialchars($row['fecha_reserva'], ENT_QUOTES, 'UTF-8') : 'N/A'; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars(trim($row['nombre']), ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <?php if (!empty($row['casa'])): ?>
                                        <br><small style="color: #666;">Eje <?php echo (int)$row['eje']; ?>-Casa <?php echo (int)$row['casa']; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="max-width: 60px; white-space: normal; line-height: 1.2; font-size: 8px;">
                                        <?php echo htmlspecialchars($row['amenidad'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    </div>
                                <td>
                                    <a href="admin_resumen_reserva.php?id=<?php echo (int)$row['id']; ?>" class="btn-gestionar">
                                        Ver
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        <tr id="sinResultadosRes" style="display: none;">
                            <td colspan="5" style="padding: 15px; text-align: center; color: #666;">No se encontraron coincidencias.</td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="padding: 20px; text-align: center; background: #fff;">No hay solicitudes finalizadas registradas en el sistema.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputBuscar = document.getElementById('buscarFinalizadas');
    const filas = document.querySelectorAll('#tablaFinalizadas tr:not(#sinResultadosRes)');
    const filaVacia = document.getElementById('sinResultadosRes');

    if (inputBuscar && filas.length > 0) {
        inputBuscar.addEventListener('keyup', function() {
            const filtro = this.value.toLowerCase().trim();
            let visibles = 0;

            filas.forEach(fila => {
                if (fila.cells.length < 5) return;
                const coincide = fila.textContent.toLowerCase().includes(filtro);
                fila.style.display = coincide ? '' : 'none';
                if (coincide) visibles++;
            });

            if (filaVacia) {
                filaVacia.style.display = (visibles === 0 && filtro !== '') ? '' : 'none';
            }
        });
    }
});
</script>

<?php include("template/footer.php"); ?>
