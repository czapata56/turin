<?php 
include("template/header.php"); 

$queryListado = "SELECT * FROM actas_junta ORDER BY id DESC";
$resListado = mysqli_query($conexion, $queryListado);
?>

<div id="contenedor-notificaciones" class="notificacion-toast"></div>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_documentos.php">
            <img src="../images/regresar_cafe.png" alt="mas" />
        </a>
        <img src="../images/informacion_cafe.png" alt="reclamos" />    
        <h2>Actas de Junta</h2>
    </section>

    <section class="opciones_sub">          
        <a class="opcion_sub" href="admin_nueva_acta_junta.php">
            <img src="../images/info.png" alt="mas" />nueva acta de junta
        </a>
    </section>
    <div class="contenedor-historial">
        <div class="admin-tabla-container">
        <h4>Actas Publicadas</h4>
        <div class="tabla-scroll-contenedor">
            <table class="tabla-responsiva">
                <thead>
                    <tr>
                        <th>Título del Acta</th>
                        <th>Fecha</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($resListado) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($resListado)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                                <td><?php echo date("d/m/Y", strtotime($row['fecha_registro'])); ?></td>
                                <td>
                                    <a href="../documentos/actas/junta/<?php echo $row['archivo_pdf']; ?>" target="_blank" style="color: #dc3545; font-weight: bold; text-decoration: none;">
                                        📄 Ver
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3" style="text-align: center; color: #888;">No hay actas registradas.</td></tr>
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
