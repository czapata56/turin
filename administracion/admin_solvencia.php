<?php 
include("template/header.php"); 

// 1. Consultamos las casas y sus residentes
$queryCasas = "SELECT c.id, c.casa, c.eje,
                      (SELECT CONCAT(u.nombre, ' ', u.apellido) FROM usuarios u WHERE u.id_casa = c.id LIMIT 1) AS residente,
                      (SELECT u.telefono FROM usuarios u WHERE u.id_casa = c.id LIMIT 1) AS telefono
               FROM casas c
               ORDER BY c.eje ASC, c.casa ASC";
$resCasas = mysqli_query($conexion, $queryCasas);

// 2. Consultamos todos los cobros pendientes agrupados por id_casa para el detalle del modal
$cobrosPorCasa = array();
$queryPendientes = "SELECT id_casa, descripcion, cantidad, fecha_emision, 
                           GREATEST(0, DATEDIFF(CURDATE(), DATE(fecha_emision))) AS dias
                    FROM estados 
                    WHERE estado = 'Pendiente' 
                    ORDER BY fecha_emision ASC, id ASC";
$resPend = mysqli_query($conexion, $queryPendientes);
if ($resPend) {
    while ($p = mysqli_fetch_assoc($resPend)) {
        $idC = (int)$p['id_casa'];
        if (!isset($cobrosPorCasa[$idC])) {
            $cobrosPorCasa[$idC] = array();
        }
        $cobrosPorCasa[$idC][] = array(
            'concepto' => $p['descripcion'],
            'monto'    => number_format((float)$p['cantidad'], 2),
            'montoRaw' => (float)$p['cantidad'],
            'fecha'    => !empty($p['fecha_emision']) ? date('d/m/Y', strtotime($p['fecha_emision'])) : 'Sin fecha',
            'dias'     => (int)$p['dias']
        );
    }
}

$listaCasas = array();
$totalSolventes = 0;
$totalMorosas = 0;
$montoGlobalPendiente = 0.0;

if ($resCasas) {
    while ($row = mysqli_fetch_assoc($resCasas)) {
        $idC = (int)$row['id'];
        $items = $cobrosPorCasa[$idC] ?? array();
        $deuda = 0.0;
        foreach ($items as $it) {
            $deuda += $it['montoRaw'];
        }
        $row['deuda_total'] = $deuda;
        $row['items'] = $items;

        if ($deuda > 0) {
            $totalMorosas++;
            $montoGlobalPendiente += $deuda;
        } else {
            $totalSolventes++;
        }
        $listaCasas[] = $row;
    }
}
?>
<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_estados.php">
            <img src="../images/regresar_cafe.png" alt="Volver" />
        </a>
        <img src="../images/estado_cafe.png" alt="Solvencia" />    
        <h2>Solvencia por Casa</h2>
    </section>

    <div class="resumen-solv-grid">
        <div class="card-solv" style="border-top: 3px solid #31412D;">
            <small>Solventes</small>
            <strong style="color: #31412D;"><?php echo $totalSolventes; ?></strong>
        </div>
        <div class="card-solv" style="border-top: 3px solid #8D5E0B;">
            <small>Con Saldo</small>
            <strong style="color: #8D5E0B;"><?php echo $totalMorosas; ?></strong>
        </div>
        <div class="card-solv" style="border-top: 3px solid var(--color-beige); background: var(--color-gris);">
            <small style="color: var(--color-claro);">Por Cobrar</small>
            <strong style="color: var(--color-claro);">Q.<?php echo number_format($montoGlobalPendiente, 2); ?></strong>
        </div>
    </div>

    <div class="filtros-solv">
        <button type="button" class="btn-filtro-solv activo" data-estado="todos">Todas (<?php echo count($listaCasas); ?>)</button>
        <button type="button" class="btn-filtro-solv" data-estado="moroso">Con Saldo (<?php echo $totalMorosas; ?>)</button>
        <button type="button" class="btn-filtro-solv" data-estado="solvente">Al Día (<?php echo $totalSolventes; ?>)</button>
    </div>

    <div class="tabla-contenedor">
        <div class="contenedor-buscador-tabla" style="margin-bottom: 10px;">
            <input type="text" id="buscarSolvencia" class="input-buscar-tabla" placeholder="Buscar por casa, eje o residente...">
        </div>

        <div class="tabla-scroll-solvencia">
            <table>
                <thead>
                    <tr>
                        <th>Casa / Residente</th>
                        <th>Estado / Total</th>
                        <th>Detalle</th>
                    </tr>
                </thead>
                <tbody id="tablaSolvenciaBody">
                    <?php if (count($listaCasas) > 0): ?>
                        <?php foreach ($listaCasas as $c): ?>
                            <?php 
                                $deuda = (float)$c['deuda_total'];
                                $esMoroso = ($deuda > 0);
                                $estadoAttr = $esMoroso ? 'moroso' : 'solvente';
                                $tituloCasa = "Eje " . (int)$c['eje'] . " - Casa #" . (int)$c['casa'];
                                $residenteNombre = !empty($c['residente']) ? $c['residente'] : 'Sin asignar';

                                $telLimpio = preg_replace('/[^0-9]/', '', (string)($c['telefono'] ?? ''));
                                if (strlen($telLimpio) === 8) {
                                    $telLimpio = '502' . $telLimpio;
                                }
                            ?>
                            <tr class="fila-solvencia" data-estado="<?php echo $estadoAttr; ?>">
                                <td>
                                    <strong><?php echo $tituloCasa; ?></strong>
                                    <br><small style="color: #555;"><?php echo htmlspecialchars($residenteNombre, ENT_QUOTES, 'UTF-8'); ?></small>
                                </td>
                                <td>
                                    <?php if ($esMoroso): ?>
                                        <span class="badge-moroso">Con saldo: Q.<?php echo number_format($deuda, 2); ?></span>
                                    <?php else: ?>
                                        <span class="badge-solvente">Solvente</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($esMoroso): ?>
                                        <button type="button"
                                                class="btn-ver-detalle-solv"
                                                data-casa="<?php echo htmlspecialchars($tituloCasa, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-residente="<?php echo htmlspecialchars($residenteNombre, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-total="Q.<?php echo number_format($deuda, 2); ?>"
                                                data-tel="<?php echo htmlspecialchars($telLimpio, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-items='<?php echo htmlspecialchars(json_encode($c['items']), ENT_QUOTES, 'UTF-8'); ?>'>
                                            Ver
                                        </button>
                                    <?php else: ?>
                                        <span style="font-size: 12px; color: var(--color-verde);">Al día</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="sinResultadosSolv" style="display: none;">
                            <td colspan="3" style="text-align: center; color: #666; padding: 15px;">No se encontraron coincidencias.</td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align: center; color: #888; padding: 20px;">No hay casas registradas en el sistema.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div id="modalDetalleSolvencia" class="modal-solv-overlay">
    <div class="modal-solv-card">
        <h3 id="modalSolvTitulo" style="margin: 0 0 2px 0; color: #5c3d28; font-size: 17px;">Eje 1 - Casa #1</h3>
        <p id="modalSolvResidente" style="margin: 0; font-size: 12px; color: #666;">Residente</p>

        <div id="modalSolvLista" class="lista-items-modal"></div>

        <div style="background: var(--color-beige); padding: 8px 12px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center;">
            <strong style="font-size: 13px; color: var(--color-cafe);">Total Pendiente:</strong>
            <strong id="modalSolvTotal" style="font-size: 16px; color: var(--color-cafe-oscuro);">Q.0.00</strong>
        </div>

        <div class="modal-solv-footer">
            <button type="button" id="btnCerrarModalSolv" class="btn-cerrar-solv">Cerrar</button>
            <button type="button" id="btnWaModalSolv" class="btn-wa-modal" style="border: none; cursor: pointer;">
                Recordar por WhatsApp
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const botonesFiltro = document.querySelectorAll('.btn-filtro-solv');
    const inputBuscar = document.getElementById('buscarSolvencia');
    const filas = document.querySelectorAll('.fila-solvencia');
    const filaVacia = document.getElementById('sinResultadosSolv');
    const toast = document.getElementById('contenedor-notificaciones');

    function mostrarAvisoSolv(msg) {
        if (!toast) { alert(msg); return; }
        toast.textContent = msg;
        toast.className = 'notificacion-toast error mostrar';
        setTimeout(() => { toast.classList.remove('mostrar'); }, 3500);
    }

    let filtroEstadoActual = 'todos';

    function aplicarFiltros() {
        const texto = inputBuscar ? inputBuscar.value.toLowerCase().trim() : '';
        let visibles = 0;

        filas.forEach(fila => {
            const estadoFila = fila.getAttribute('data-estado');
            const coincideEstado = (filtroEstadoActual === 'todos' || estadoFila === filtroEstadoActual);
            const coincideTexto = fila.textContent.toLowerCase().includes(texto);

            if (coincideEstado && coincideTexto) {
                fila.style.display = '';
                visibles++;
            } else {
                fila.style.display = 'none';
            }
        });

        if (filaVacia) {
            filaVacia.style.display = (visibles === 0 && filas.length > 0) ? '' : 'none';
        }
    }

    botonesFiltro.forEach(btn => {
        btn.addEventListener('click', function() {
            botonesFiltro.forEach(b => b.classList.remove('activo'));
            this.classList.add('activo');
            filtroEstadoActual = this.getAttribute('data-estado');
            aplicarFiltros();
        });
    });

    if (inputBuscar) {
        inputBuscar.addEventListener('keyup', aplicarFiltros);
    }

    const modal = document.getElementById('modalDetalleSolvencia');
    const mTitulo = document.getElementById('modalSolvTitulo');
    const mResidente = document.getElementById('modalSolvResidente');
    const mLista = document.getElementById('modalSolvLista');
    const mTotal = document.getElementById('modalSolvTotal');
    const btnCerrar = document.getElementById('btnCerrarModalSolv');
    const btnWa = document.getElementById('btnWaModalSolv');

    let telActualWa = "";
    let msgActualWa = "";

    document.querySelectorAll('.btn-ver-detalle-solv').forEach(btn => {
        btn.addEventListener('click', function() {
            const casa = this.getAttribute('data-casa');
            const residente = this.getAttribute('data-residente');
            const total = this.getAttribute('data-total');
            let tel = (this.getAttribute('data-tel') || '').replace(/[^0-9]/g, '');

            if (tel.startsWith('00502')) tel = tel.substring(2);
            if (tel.length === 8) tel = '502' + tel;

            const items = JSON.parse(this.getAttribute('data-items') || '[]');

            mTitulo.textContent = casa;
            mResidente.textContent = `Residente: ${residente}`;
            mTotal.textContent = total;
            mLista.innerHTML = '';

            let textoConceptosWa = [];

            items.forEach(it => {
                const diasTexto = it.dias === 0 ? 'Emitido hoy' : `${it.dias} día(s) de atraso`;
                textoConceptosWa.push(`- ${it.concepto} (Q.${it.monto})`);

                const div = document.createElement('div');
                div.className = 'item-deuda-box';
                div.innerHTML = `
                    <div style="display:flex; justify-content:space-between; font-weight:bold; color:#333; margin-bottom:3px;">
                        <span>${it.concepto}</span>
                        <span style="color:#5a3c07;">Q.${it.monto}</span>
                    </div>
                    <div style="font-size:11px; color:#666;">
                        Emitido: ${it.fecha} • <strong style="color:#856404;">${diasTexto}</strong>
                    </div>
                `;
                mLista.appendChild(div);
            });

            telActualWa = tel;
            msgActualWa = `Estimado vecino de Residencial Villas Turín (${casa}), le recordamos amablemente que presenta un saldo pendiente de ${total} por:\n${textoConceptosWa.join('\n')}\n\nPuede subir su comprobante de pago desde la aplicación.`;

            modal.style.display = 'flex';
        });
    });

    if (btnWa) {
        btnWa.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            if (!telActualWa || telActualWa.length < 11) {
                mostrarAvisoSolv("Esta casa no tiene un teléfono válido de 8 dígitos registrado.");
                return;
            }

            const textoCod = encodeURIComponent(msgActualWa);
            window.location.href = `whatsapp://send?phone=${telActualWa}&text=${textoCod}`;
        });
    }

    if (btnCerrar) btnCerrar.addEventListener('click', () => { modal.style.display = 'none'; });
    if (modal) modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
