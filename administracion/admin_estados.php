<?php 
include("template/header.php"); 
$queryPendientes = "SELECT e.*, e.id AS id_cobro, c.* FROM estados e 
                      INNER JOIN casas c ON e.id_casa = c.id 
                      WHERE e.estado = 'Pagado' ORDER BY e.id DESC";
$resPendientes = mysqli_query($conexion, $queryPendientes);
?> 

<div id="contenedor-notificaciones" class="notificacion-toast"></div>


<div class="contenido_sub">

    <section class="titulo">
        <a class="regresar" href="menu_admin.php">
            <img src="../images/regresar_cafe.png" alt="volver" />
        </a>
        <img src="../images/estado_cafe.png" alt="avisos" />    
        <h2>Cobros de estados</h2>
    </section>

    <section class="opciones_sub">          
        <a class="opcion_sub" href="admin_crear_cobro.php">
            <img src="../images/estado.png" alt="mas" />Generar cobro
        </a>
        <br>
        <a class="opcion_sub" href="admin_control_pagos.php">
            <img src="../images/estado.png" alt="mas" />Control de pagos
        </a>
    </section>
    <br>
    <div class="tabla-contenedor">
    <div class="tabla-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Casa</th>
                        <th>Eje</th>
                        <th>Concepto</th>
                        <th>Monto</th>
                        <th>Documento</th>
                    </tr>
                </thead>
                <tbody id="tablaCuentas">
                    <?php if(mysqli_num_rows($resPendientes) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($resPendientes)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['casa'] ?? 'S/E'); ?></td>
                                
                                <td><?php echo htmlspecialchars($row['eje'] ?? 'S/N'); ?></td>
                                <td><?php echo htmlspecialchars($row['descripcion']); ?></td>
                                <td style="color: #8D5E0B; font-weight: bold;">Q.<?php echo number_format($row['cantidad'], 2); ?></td>
                                <td>
                                    <a href="../documentos/recibos/<?php echo $row['documento']; ?>" target="_blank" style="color: #dc3545; font-weight: bold; text-decoration: none;">
                                        📄 Ver
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        
                        <!-- FILA COMODÍN OCULTA POR SI LA BÚSQUEDA NO ENCUENTRA COINCIDENCIAS -->
                        <tr id="sinResultados" style="display: none;">
                            <td colspan="5" style="text-align: center; color: #6c757d; font-style: italic; padding: 20px;">
                                ❌ No se encontraron cuentas.
                            </td>
                        </tr>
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
        unset($_SESSION['notificacion_exito']); // Vaciamos la memoria temporal para evitar repeticiones accidentales
    endif; 
    ?>
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
