<?php 
include("template/header.php"); 

$queryPendientes = "SELECT e.id AS id_cobro, e.descripcion, e.cantidad, e.documento, c.casa, c.eje 
                    FROM estados e 
                    INNER JOIN casas c ON e.id_casa = c.id 
                    WHERE e.estado = 'Pendiente' 
                    ORDER BY id_cobro DESC";
$resPendientes = mysqli_query($conexion, $queryPendientes);
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_estados.php">
            <img src="../images/regresar_cafe.png" alt="Regresar" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Cobros" />    
        <h2>Cobros</h2>
    </section>

    <div class="tabla-contenedor">
        <h4>Cuentas por Cobrar Activas (Pendientes)</h4>
        
        <div class="contenedor-buscador-tabla">
            <input type="text" id="buscarCobro" class="input-buscar-tabla" placeholder="Buscar por casa, eje, concepto o monto...">
        </div>
        
        <div class="tabla-scroll-control">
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
                    <?php if ($resPendientes && mysqli_num_rows($resPendientes) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($resPendientes)): ?>
                            <?php 
                                $doc = trim((string)($row['documento'] ?? ''));
                                $tieneComprobante = ($doc !== '' && strtolower($doc) !== 'ninguno');
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['eje'] ?? 'S/E', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['casa'] ?? 'S/N', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($row['descripcion'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if ($tieneComprobante): ?>
                                        <br><small style="color: var(--color-cafe); font-weight: bold;">📎 Comprobante adjunto</small>
                                    <?php endif; ?>
                                </td>
                                <td style="color: var(--color-cafe-oscuro); font-weight: bold;">Q.<?php echo number_format((float)$row['cantidad'], 2); ?></td>
                                <td>
                                    <a href="admin_procesar_pago.php?id=<?php echo (int)$row['id_cobro']; ?>" class="btn-gestionar-pago">
                                        Pago
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        
                        <tr id="sinResultados" style="display: none;">
                            <td colspan="5" style="text-align: center; color: #6c757d; font-style: italic; padding: 20px;">
                                No se encontraron cuentas pendientes que coincidan con la búsqueda.
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--color-verde); font-weight: bold; padding: 20px;">Al día: No existen cuentas pendientes de pago.</td>
                        </tr>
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

    if (inputBuscar && filasTabla.length > 0) {
        inputBuscar.addEventListener('keyup', function() {
            const valorFiltro = this.value.toLowerCase().trim();
            let coincidencias = 0;

            filasTabla.forEach(fila => {
                if (fila.cells.length < 5) return;
                const textoFila = fila.textContent.toLowerCase();
                
                if (textoFila.includes(valorFiltro)) {
                    fila.style.display = ''; 
                    coincidencias++;
                } else {
                    fila.style.display = 'none'; 
                }
            });

            if (filaSinResultados) {
                filaSinResultados.style.display = (coincidencias === 0 && valorFiltro !== "") ? '' : 'none';
            }
        });
    }
});
</script>

<?php include("template/footer.php"); ?>
