<?php 
include("template/header.php"); 

$queryPendientes = "SELECT e.*, e.id AS id_cobro, c.casa, c.eje FROM estados e 
                    INNER JOIN casas c ON e.id_casa = c.id 
                    WHERE e.estado = 'Pendiente' ORDER BY c.eje ASC, c.casa ASC";
$resPendientes = mysqli_query($conexion, $queryPendientes);
?>


<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_estados.php">
            <img src="../images/regresar_cafe.png" alt="mas" />
        </a>
        <img src="../images/informacion_cafe.png" alt="reclamos" />    
        <h2>Cobros</h2>
    </section>

    <div class="tabla-contenedor">
        <h3">Cuentas por Cobrar Activas (Pendientes)</h3>
        
        <!-- INPUT DE BÚSQUEDA GLOBAL -->
        <div class="contenedor-buscador-tabla">
            <input type="text" id="buscarCobro" class="input-buscar-tabla" placeholder="🔍 Buscar por casa, eje, concepto o monto... (Ej: #45, Eje 3 o Mantenimiento)">
        </div>
        
        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Eje</th>
                        <th>Casa</th>
                        <th>Concepto</th>
                        <th>Monto</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody id="tablaCuentas">
                    <?php if(mysqli_num_rows($resPendientes) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($resPendientes)): ?>
                            <tr>
                                <!-- 🌟 NUEVA COLUMNA VISUAL DEL EJE -->
                                <td><?php echo htmlspecialchars($row['eje'] ?? 'S/E'); ?></td>
                                
                                <td><?php echo htmlspecialchars($row['casa'] ?? 'S/N'); ?></td>
                                <td><?php echo htmlspecialchars($row['descripcion']); ?></td>
                                <td style="color: #8D5E0B; font-weight: bold;">Q.<?php echo number_format($row['cantidad'], 2); ?></td>
                                <td>
                                    <a href="admin_procesar_pago.php?id=<?php echo $row['id_cobro']; ?>" class="btn-gestionar-pago">
                                        Pago
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        
                        <!-- FILA COMODÍN OCULTA POR SI LA BÚSQUEDA NO ENCUENTRA COINCIDENCIAS -->
                        <tr id="sinResultados" style="display: none;">
                            <td colspan="5" style="text-align: center; color: #6c757d; font-style: italic; padding: 20px;">
                                ❌ No se encontraron cuentas pendientes que coincidan con la búsqueda.
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align: center; color: #28a745; font-weight: bold; padding: 20px;">🟢 Al día: No existen cuentas pendientes de pago.</td></tr>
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
