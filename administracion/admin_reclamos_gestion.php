<?php 
include("template/header.php");

$mensaje_toast = "";
if (isset($_SESSION['alerta_texto'])) {
    $texto = $_SESSION['alerta_texto'];
    $tipo_alerta = (strpos($texto, '❌') !== false) ? 'error' : 'exito';
    $mensaje_toast = "mostrarMensajeApp('$texto', '$tipo_alerta');";
    
    unset($_SESSION['alerta_texto']);
}

$queryAdmin = "SELECT q.*, u.nombre, u.apellido FROM quejas q 
               INNER JOIN usuarios u ON q.iduser = u.id 
               WHERE q.estado IN ('Pendiente', 'Proceso')
               ORDER BY q.id DESC";
$resAdmin = mysqli_query($conexion, $queryAdmin);
?> 
<div class="contenido_sub">
        <section class="titulo">
        <a class="regresar" href="admin_reclamos.php">
            <img src="../images/regresar_cafe.png" alt="mas" />
        </a>
        <img src="../images/reclamos_cafe.png" alt="informacion" />
        <h2>solicitudes y reclamos</h2>
        </section>

    <div class="contenedor-historial">
        <div class="admin-tabla-container">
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
                                        <a href="admin_reclamos_detalle.php?id=<?php echo $row['id']; ?>" class="btn-gestionar">
                                            Gestion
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
</div>

<script>
    if (window.innerWidth <= 768) {
        document.querySelector('.indicador-movil').style.display = 'block';
    }
    document.addEventListener('DOMContentLoaded', function() {
    const toast = document.getElementById('contenedor-notificaciones');

    function mostrarMensajeApp(texto, tipo) {
        if (!toast) return;
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;

        setTimeout(() => {
            toast.classList.remove('mostrar');
        }, 2000);
    }

    <?php if(!empty($mensaje_toast)) echo $mensaje_toast; ?>
});
</script>

<?php include("template/footer.php"); ?>
