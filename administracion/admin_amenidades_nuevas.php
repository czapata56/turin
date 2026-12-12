<?php include("template/header.php"); 
$queryAdmin = "SELECT * FROM amenidades";
$resAdmin = mysqli_query($conexion, $queryAdmin);
?> 
<div class="contenido_sub">
        <section class="titulo">
        <a class="regresar" href="admin_reservas_menu.php">
            <img src="../images/regresar_cafe.png" alt="mas" />
        </a>
        <img src="../images/informacion_cafe.png" alt="informacion" />
        <h2>Amenidades</h2>
        </section>
            
        <section class="opciones_sub">          
            
            <a class="opcion_sub" href="admin_nueva_amenidad.php">
                    <img src="../images/informacion.png" alt="mas" />Nueva amenidad
            </a>

        </section>
        <div class="admin-tabla-container">
            <h4>Lista de amenidades</h4>
            <div class="tabla-scroll-contenedor-amenidades">
                <table class="tabla-responsiva">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>imagen</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($resAdmin) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($resAdmin)): ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                                    <td><img src="../imgup/<?php echo $row['imagen']; ?>" class="img-tabla" alt="amenidad"></td>
                                    <td>
                                        <a href="admin_modificacion_amenidad.php?id=<?php echo $row['id']; ?>" class="btn-gestionar">
                                        ver</a>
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
<script>
document.addEventListener('DOMContentLoaded', function() {
    const toast = document.getElementById('contenedor-notificaciones');

    function mostrarMensajeApp(texto, tipo) {
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;

        setTimeout(() => {
            toast.classList.remove('mostrar');
        }, 4000);
    }

    <?php 
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (isset($_SESSION['notificacion_exito'])): 
    ?>
        mostrarMensajeApp("<?php echo $_SESSION['notificacion_exito']; ?>", "exito");
    <?php 
        unset($_SESSION['notificacion_exito']);
    endif; 
    ?>
});
</script>


<?php include("template/footer.php"); ?> 