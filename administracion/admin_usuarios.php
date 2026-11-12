<?php 
include("template/header.php"); 

if (isset($_GET['cambiar_estado']) && !empty($_GET['cambiar_estado'])) {
    $idAvisoEstado = intval($_GET['cambiar_estado']);
    
    $updateEstado = "UPDATE usuarios SET reset = '1', contraseña = '123456' WHERE id = $idAvisoEstado";
    
    if (mysqli_query($conexion, $updateEstado)) {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $_SESSION['notificacion_exito'] = "✅ la contraseña se ha reiniciado";
        
        header("Location: admin_usuarios.php");
        exit();
    } else {
        $_SESSION['notificacion_error'] = "ocurrio un problema";
        
        header("Location: admin_usuarios.php");
        exit();
    }
}

$queryPendientes = "SELECT * FROM usuarios";
$resPendientes = mysqli_query($conexion, $queryPendientes);
?>


<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu_admin.php">
            <img src="../images/regresar_cafe.png" alt="mas" />
        </a>
        <img src="../images/informacion_cafe.png" alt="reclamos" />    
        <h2>Reinicio de contraseñas</h2>
    </section>

    <div class="tabla-contenedor">
        <h3">Usuarios</h3>
        
        <!-- INPUT DE BÚSQUEDA GLOBAL -->
        <div class="contenedor-buscador-tabla">
            <input type="text" id="buscarCobro" class="input-buscar-tabla" placeholder="🔍 Buscar">
        </div>
        
        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Apellido</th>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody id="tablaCuentas">
                    <?php if(mysqli_num_rows($resPendientes) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($resPendientes)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['nombre'] ?? 'S/E'); ?></td>
                                
                                <td><?php echo htmlspecialchars($row['apellido'] ?? 'S/N'); ?></td>
                                <td><?php echo htmlspecialchars($row['usuario']); ?></td>
                                <td><?php echo htmlspecialchars($row['rol']); ?></td>
                                <td>
                                    <a href="admin_usuarios.php?cambiar_estado=<?php echo $row['id']; ?>"  class="btn-gestionar-pago">
                                        Reset
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        
                        <tr id="sinResultados" style="display: none;">
                            <td colspan="5" style="text-align: center; color: #6c757d; font-style: italic; padding: 20px;">
                                ❌ No se encontraron resultados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align: center; color: #28a745; font-weight: bold; padding: 20px;">No existen usuarios</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MOTOR JAVASCRIPT PARA FILTRADO EN TIEMPO REAL -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputBuscar = document.getElementById('buscarCobro');
    const filasTabla = document.querySelectorAll('#tablaCuentas tr:not(#sinResultados)');
    const filaSinResultados = document.getElementById('sinResultados');

    inputBuscar.addEventListener('keyup', function() {
        const valorFiltro = this.value.toLowerCase().trim();
        let coincidencias = 0;

        filasTabla.forEach(fila => {
            // Evaluamos todo el texto de la fila, incluyendo la nueva celda del Eje
            const textoFila = fila.textContent.toLowerCase();
            
            if (textoFila.includes(valorFiltro)) {
                fila.style.display = ''; 
                coincidencias++;
            } else {
                fila.style.display = 'none'; 
            }
        });

        if (coincidencias === 0 && valorFiltro !== "") {
            filaSinResultados.style.display = '';
        } else {
            filaSinResultados.style.display = 'none';
        }
    });
});
</script>

<?php include("template/footer.php"); ?>
