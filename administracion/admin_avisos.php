<?php 
include("template/header.php"); 

if (isset($_GET['cambiar_estado']) && !empty($_GET['cambiar_estado'])) {
    $idAvisoEstado = intval($_GET['cambiar_estado']);
    
    $updateEstado = "UPDATE avisos SET estado = 'terminado' WHERE id = $idAvisoEstado AND estado = 'pendiente'";
    
    if (mysqli_query($conexion, $updateEstado)) {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $_SESSION['notificacion_exito'] = "✅ El aviso ha sido finalizado con éxito.";
        
        header("Location: admin_avisos.php");
        exit();
    } else {
        $_SESSION['notificacion_error'] = "ocurrio un problema";
        
        header("Location: admin_avisos.php");
        exit();
    }
}

$queryAvisos = "SELECT * FROM avisos ORDER BY id DESC";
$resAvisos = mysqli_query($conexion, $queryAvisos);
?> 

<div id="contenedor-notificaciones" class="notificacion-toast"></div>


<div class="contenido_sub">

    <section class="titulo">
        <a class="regresar" href="admin_documentos.php">
            <img src="../images/regresar_cafe.png" alt="volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="avisos" />    
        <h2>Avisos</h2>
    </section>

    <section class="opciones_sub">          
        <a class="opcion_sub" href="admin_nuevo_aviso.php">
            <img src="../images/info.png" alt="mas" />Nuevo aviso
        </a>
    </section>

    <div class="contenedor-historial">
        <div class="admin-tabla-container">
            <h4> Historial de Avisos</h4>
            <div class="tabla-scroll-contenedor">
            <table class="tabla-responsiva">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Fecha</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($resAvisos) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($resAvisos)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['titulo']); ?></td>
                                <td><?php echo date("d/m/Y", strtotime($row['fecha_registro'])); ?></td>
                                <td>
                                <?php if ($row['estado'] == 'pendiente'): ?>
                                    <a href="admin_avisos.php?cambiar_estado=<?php echo $row['id']; ?>" 
                                    style="text-decoration: none;" 
                                    title="Haga clic aquí para marcar como terminado">
                                        <span class="badge <?php echo strtolower(str_replace(' ', '-', $row['estado'])); ?>" style="cursor: pointer;">
                                            ⏳ <?php echo htmlspecialchars($row['estado']); ?>
                                        </span>
                                    </a>
                                <?php else: ?>
                                    <span class="badge <?php echo strtolower(str_replace(' ', '-', $row['estado'])); ?>">
                                        ✅ <?php echo htmlspecialchars($row['estado']); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3" style="text-align: center; color: #888;">No hay avisos publicados.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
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

    // Receptor seguro de mensajes persistentes mediante variables de sesión
    <?php 
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (isset($_SESSION['notificacion_exito'])): 
    ?>
        mostrarMensajeApp("<?php echo $_SESSION['notificacion_exito']; ?>", "exito");
    <?php 
        unset($_SESSION['notificacion_exito']); 
    endif; 
    ?>

    <?php 
    if (isset($_SESSION['notificacion_error'])): 
    ?>
        mostrarMensajeApp("<?php echo $_SESSION['notificacion_error']; ?>", "error");
    <?php 
        unset($_SESSION['notificacion_error']); 
    endif; 
    ?>

    });
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
