<?php 
include("template/header.php"); 

if (isset($_GET['cambiar_estado']) && !empty($_GET['cambiar_estado'])) {
    $idAvisoEstado = intval($_GET['cambiar_estado']);
    
    $passTemporal = password_hash('123456', PASSWORD_DEFAULT);
    
    $stmt = $conexion->prepare("UPDATE usuarios SET reset = 1, contrasena = ? WHERE id = ?");
    $stmt->bind_param("si", $passTemporal, $idAvisoEstado);
    
    if (session_status() === PHP_SESSION_NONE) { 
        session_start(); 
    }

    if ($stmt->execute()) {
        $stmt->close();
        $_SESSION['notificacion_exito'] = "La contraseña se ha reiniciado a 123456";
        header("Location: admin_usuarios.php");
        exit();
    } else {
        $stmt->close();
        $_SESSION['notificacion_error'] = "Ocurrió un problema al reiniciar";
        header("Location: admin_usuarios.php");
        exit();
    }
}

$queryPendientes = "SELECT id, nombre, apellido, usuario, rol FROM usuarios";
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
            <section class="opciones_sub">          
            
            <a class="opcion_sub" href="crear_usuario.php">
                    <img src="../images/info.png" alt="mas" />Nuevo usuario
            </a>

        </section>
        <br>

    <div class="tabla-contenedor">
        <h4>Usuarios</h4>
        
        <div class="contenedor-buscador-tabla">
            <input type="text" id="buscarCobro" class="input-buscar-tabla" placeholder="Buscar">
        </div>
        
        <div class="tabla-scroll-contenedor">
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
                                <td><?php echo htmlspecialchars($row['nombre'] ?? 'S/E', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['apellido'] ?? 'S/N', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['usuario'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['rol'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <a href="admin_usuarios.php?cambiar_estado=<?php echo (int)$row['id']; ?>" 
                                       class="btn-gestionar-pago"
                                       onclick="return confirm('¿Seguro que deseas reiniciar la contraseña de <?php echo htmlspecialchars($row['usuario'], ENT_QUOTES, 'UTF-8'); ?> a 123456?');">
                                        Reset
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        
                        <tr id="sinResultados" style="display: none;">
                            <td colspan="5" style="text-align: center; color: #6c757d; font-style: italic; padding: 20px;">
                                No se encontraron resultados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align: center; color: var(--color-verde); font-weight: bold; padding: 20px;">No existen usuarios</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputBuscar = document.getElementById('buscarCobro');
    const filasTabla = document.querySelectorAll('#tablaCuentas tr:not(#sinResultados)');
    const filaSinResultados = document.getElementById('sinResultados');

    inputBuscar.addEventListener('keyup', function() {
        const valorFiltro = this.value.toLowerCase().trim();
        let coincidencias = 0;

        filasTabla.forEach(fila => {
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
