<?php 
include("template/header.php"); 

if (isset($_GET['accion']) && isset($_GET['id'])) {
    $accion = $_GET['accion'];
    $idEnc = intval($_GET['id']);
    if (session_status() === PHP_SESSION_NONE) session_start();

    if ($accion === 'cerrar') {
        $stmtC = $conexion->prepare("UPDATE encuestas SET estado = 'Cerrada' WHERE id = ?");
        $stmtC->bind_param("i", $idEnc);
        if ($stmtC->execute()) {
            $_SESSION['notificacion_exito'] = "🔒 Encuesta cerrada. Ya no se reciben más votos.";
        }
        $stmtC->close();
    } elseif ($accion === 'eliminar') {
        $stmtDel = $conexion->prepare("DELETE FROM encuestas WHERE id = ?");
        $stmtDel->bind_param("i", $idEnc);
        if ($stmtDel->execute()) {
            $_SESSION['notificacion_exito'] = "🗑️ Encuesta eliminada.";
        }
        $stmtDel->close();
    }
    header("Location: admin_encuestas.php");
    exit();
}

$tieneColUsuario = false;
$colFechaVoto = null;
$resColsV = mysqli_query($conexion, "SHOW COLUMNS FROM encuesta_votos");
if ($resColsV) {
    while ($c = mysqli_fetch_assoc($resColsV)) {
        if ($c['Field'] === 'id_usuario') $tieneColUsuario = true;
        if (in_array($c['Field'], ['fecha_voto', 'fecha', 'fecha_registro', 'creado_el'], true)) {
            $colFechaVoto = $c['Field'];
        }
    }
}

$colTextoOpList = 'texto_opcion';
$resColsOList = mysqli_query($conexion, "SHOW COLUMNS FROM encuesta_opciones");
if ($resColsOList) {
    while ($c = mysqli_fetch_assoc($resColsOList)) {
        if (in_array($c['Field'], ['texto_opcion', 'opcion', 'nombre', 'descripcion'], true)) {
            $colTextoOpList = $c['Field'];
            break;
        }
    }
}

$resEncuestas = mysqli_query($conexion, "SELECT * FROM encuestas ORDER BY id DESC");
$encuestas = array();

if ($resEncuestas) {
    while ($enc = mysqli_fetch_assoc($resEncuestas)) {
        $idE = (int)$enc['id'];
        $qOps = "SELECT eo.id, eo.`$colTextoOpList` AS texto_opcion, COUNT(ev.id) AS votos 
                 FROM encuesta_opciones eo 
                 LEFT JOIN encuesta_votos ev ON eo.id = ev.id_opcion 
                 WHERE eo.id_encuesta = $idE 
                 GROUP BY eo.id ORDER BY eo.id ASC";
        $resOps = mysqli_query($conexion, $qOps);
        $ops = array();
        $totalVotos = 0;
        if ($resOps) {
            while ($o = mysqli_fetch_assoc($resOps)) {
                $o['votos'] = (int)$o['votos'];
                $totalVotos += $o['votos'];
                $ops[] = $o;
            }
        }
        $enc['opciones'] = $ops;
        $enc['total_votos'] = $totalVotos;

        $campoFechaSQL = $colFechaVoto ? "ev.`$colFechaVoto` AS fecha_voto" : "NULL AS fecha_voto";

        if ($tieneColUsuario) {
            $qVotantes = "SELECT c.eje, c.casa, eo.`$colTextoOpList` AS texto_opcion, $campoFechaSQL,
                                 COALESCE(CONCAT(u.nombre, ' ', u.apellido), (SELECT CONCAT(u2.nombre, ' ', u2.apellido) FROM usuarios u2 WHERE u2.id_casa = c.id LIMIT 1)) AS votante
                          FROM encuesta_votos ev
                          INNER JOIN casas c ON ev.id_casa = c.id
                          INNER JOIN encuesta_opciones eo ON ev.id_opcion = eo.id
                          LEFT JOIN usuarios u ON ev.id_usuario = u.id
                          WHERE ev.id_encuesta = $idE
                          ORDER BY c.eje ASC, c.casa ASC";
        } else {
            $qVotantes = "SELECT c.eje, c.casa, eo.`$colTextoOpList` AS texto_opcion, $campoFechaSQL,
                                 (SELECT CONCAT(u2.nombre, ' ', u2.apellido) FROM usuarios u2 WHERE u2.id_casa = c.id LIMIT 1) AS votante
                          FROM encuesta_votos ev
                          INNER JOIN casas c ON ev.id_casa = c.id
                          INNER JOIN encuesta_opciones eo ON ev.id_opcion = eo.id
                          WHERE ev.id_encuesta = $idE
                          ORDER BY c.eje ASC, c.casa ASC";
        }

        $resVot = mysqli_query($conexion, $qVotantes);
        $votantes = array();
        if ($resVot) {
            while ($v = mysqli_fetch_assoc($resVot)) {
                $votantes[] = array(
                    'casa'   => 'Eje ' . (int)$v['eje'] . ' - Casa #' . (int)$v['casa'],
                    'nombre' => trim((string)($v['votante'] ?? '')) !== '' ? $v['votante'] : 'Residente registrado',
                    'opcion' => $v['texto_opcion'],
                    'fecha'  => !empty($v['fecha_voto']) ? date('d/m/Y H:i', strtotime($v['fecha_voto'])) : ''
                );
            }
        }
        $enc['votantes'] = $votantes;
        $encuestas[] = $enc;
    }
}
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu_admin.php">
            <img src="../images/regresar_cafe.png" alt="Volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Encuestas" />    
        <h2>Encuestas y Votaciones</h2>
    </section>
    <section class="opciones_sub">          
        <a class="opcion_sub" href="admin_encuesta_nueva.php">
            <img src="../images/estado.png" alt="Generar" />Encuesta nueva
        </a>
        <br>
    </section>


    <h4 style="color: var(--color-cafe); margin-bottom: 10px;">Resultados en Tiempo Real</h4>
    <div class="scroll-encuestas">
    <?php if (count($encuestas) > 0): ?>
        <?php foreach ($encuestas as $enc): ?>
            <div class="card-encuesta-admin">
                <div class="encuesta-header">
                    <h4 class="encuesta-titulo"><?php echo htmlspecialchars($enc['titulo'], ENT_QUOTES, 'UTF-8'); ?></h4>
                    <?php if ($enc['estado'] === 'Activa'): ?>
                        <span class="badge-enc-activa">Activa</span>
                    <?php else: ?>
                        <span class="badge-enc-cerrada">Cerrada</span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($enc['descripcion'])): ?>
                    <p style="font-size: 12px; color: #666; margin: 0 0 10px 0;"><?php echo htmlspecialchars($enc['descripcion'], ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>

                <?php foreach ($enc['opciones'] as $op): ?>
                    <?php $pct = $enc['total_votos'] > 0 ? round(($op['votos'] / $enc['total_votos']) * 100) : 0; ?>
                    <div class="barra-resultado-item">
                        <div class="barra-texto">
                            <span><?php echo htmlspecialchars($op['texto_opcion'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <strong><?php echo $op['votos']; ?> voto(s) (<?php echo $pct; ?>%)</strong>
                        </div>
                        <div class="barra-fondo">
                            <div class="barra-relleno" style="width: <?php echo $pct; ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div style="font-size: 11px; color: #777; margin-top: 6px;">
                    Total participación: <strong><?php echo $enc['total_votos']; ?> casa(s)</strong>
                    <?php if (!empty($enc['fecha_cierre'])): ?>
                        • Cierra: <?php echo date("d/m/Y", strtotime($enc['fecha_cierre'])); ?>
                    <?php endif; ?>
                </div>

                <div class="acciones-encuesta">
                    <button type="button" 
                            class="btn-enc-votantes btn-ver-votantes" 
                            data-titulo="<?php echo htmlspecialchars($enc['titulo'], ENT_QUOTES, 'UTF-8'); ?>"
                            data-votantes="<?php echo htmlspecialchars(json_encode($enc['votantes']), ENT_QUOTES, 'UTF-8'); ?>">
                        Ver votantes (<?php echo $enc['total_votos']; ?>)
                    </button>

                    <?php if ($enc['estado'] === 'Activa'): ?>
                        <button type="button" class="btn-enc-cerrar btn-accion-encuesta" data-accion="cerrar" data-id="<?php echo (int)$enc['id']; ?>" data-titulo="<?php echo htmlspecialchars($enc['titulo'], ENT_QUOTES, 'UTF-8'); ?>">
                            Cerrar
                        </button>
                    <?php endif; ?>

                    <button type="button" class="btn-enc-eliminar btn-accion-encuesta" data-accion="eliminar" data-id="<?php echo (int)$enc['id']; ?>" data-titulo="<?php echo htmlspecialchars($enc['titulo'], ENT_QUOTES, 'UTF-8'); ?>">
                        Eliminar
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="admin-contenedor" style="text-align: center; color: #888;">
            No hay encuestas creadas todavía.
        </div>
    <?php endif; ?>
    </div>
</div>

<div id="modalListaVotantes" class="modal-confirm-overlay">
    <div class="modal-confirm-card">
        <span style="font-size: 28px; margin-bottom: 4px; display: block;">Votantes</span>
        <h3 style="margin: 0 0 4px 0; color: var(--colo-cafe); font-size: 16px;">Detalle de Participación</h3>
        <p id="subtituloModalVotantes" style="margin: 0 0 10px 0; color: #666; font-size: 12px; line-height: 1.3;"></p>

        <input type="text" id="buscarVotanteModal" placeholder="Filtrar por eje, casa, vecino u opción..." style="width: 100%; padding: 8px 10px; border: 1px solid #cbbba0; border-radius: 8px; font-size: 12px; background: #fdfbf7; box-sizing: border-box;">

        <div id="contenedorListaVotantes" class="lista-votantes-modal"></div>

        <div style="display: flex; gap: 10px;">
            <button type="button" id="btnCerrarModalVotantes" class="btn-modal-cancelar">Cerrar</button>
        </div>
    </div>
</div>

<div id="modalAccionEncuesta" class="modal-confirm-overlay">
    <div class="modal-confirm-card">
        <span id="iconoModalEnc" style="font-size: 32px; margin-bottom: 8px; display: block;">Votacion</span>
        <h3 id="tituloModalEnc" style="margin: 0 0 6px 0; color: var(--color-cafe); font-size: 17px;">Confirmar acción</h3>
        <p id="textoModalEnc" style="margin: 0 0 18px 0; color: #555; font-size: 13px; line-height: 1.4;">¿Deseas continuar?</p>
        <div style="display: flex; gap: 10px;">
            <button type="button" id="btnCancelarModalEnc" class="btn-modal-cancelar">Cancelar</button>
            <a id="btnConfirmarModalEnc" href="#" class="btn-modal-confirmar">Confirmar</a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toast = document.getElementById('contenedor-notificaciones');
    const pantallaCarga = document.getElementById('pantalla-carga');

    function mostrarMensajeApp(texto, tipo) {
        if (!toast || !texto) return;
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => { toast.classList.remove('mostrar'); }, 3500);
    }

    <?php 
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (isset($_SESSION['notificacion_exito'])): 
        $mEx = $_SESSION['notificacion_exito'];
        unset($_SESSION['notificacion_exito']); ?>
        mostrarMensajeApp(<?php echo json_encode($mEx); ?>, 'exito');
    <?php endif; ?>

    <?php if (isset($_SESSION['notificacion_error'])): 
        $mEr = $_SESSION['notificacion_error'];
        unset($_SESSION['notificacion_error']); ?>
        mostrarMensajeApp(<?php echo json_encode($mEr); ?>, 'error');
    <?php endif; ?>

    const modalVotantes = document.getElementById('modalListaVotantes');
    const subtituloVotantes = document.getElementById('subtituloModalVotantes');
    const listaVotantesDiv = document.getElementById('contenedorListaVotantes');
    const inputBuscarVot = document.getElementById('buscarVotanteModal');
    const btnCerrarVot = document.getElementById('btnCerrarModalVotantes');

    document.querySelectorAll('.btn-ver-votantes').forEach(btn => {
        btn.addEventListener('click', function() {
            const tituloEnc = this.getAttribute('data-titulo') || '';
            const votantes = JSON.parse(this.getAttribute('data-votantes') || '[]');

            subtituloVotantes.textContent = tituloEnc;
            listaVotantesDiv.innerHTML = '';
            if (inputBuscarVot) inputBuscarVot.value = '';

            if (votantes.length === 0) {
                listaVotantesDiv.innerHTML = '<p style="text-align:center; color:#888; font-size:12px; padding:15px 0;">Ninguna casa ha emitido su voto todavía.</p>';
            } else {
                votantes.forEach(v => {
                    const item = document.createElement('div');
                    item.className = 'item-votante-box';
                    item.innerHTML = `
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2px;">
                            <strong style="color:#5c3d28;">${v.casa}</strong>
                            <small style="color:#888; font-size:10px;">${v.fecha}</small>
                        </div>
                        <div style="color:#444; font-size:11px; margin-bottom:3px;"> ${v.nombre}</div>
                        <div style="background:var(--color-tan); color:var(--color-cafe-oscuro); padding:3px 7px; border-radius:5px; font-weight:bold; font-size:11px; display:inline-block;">
                            ${v.opcion}
                        </div>
                    `;
                    listaVotantesDiv.appendChild(item);
                });
            }

            modalVotantes.style.display = 'flex';
        });
    });

    if (inputBuscarVot) {
        inputBuscarVot.addEventListener('keyup', function() {
            const filtro = this.value.toLowerCase().trim();
            listaVotantesDiv.querySelectorAll('.item-votante-box').forEach(box => {
                box.style.display = box.textContent.toLowerCase().includes(filtro) ? '' : 'none';
            });
        });
    }

    if (btnCerrarVot) btnCerrarVot.addEventListener('click', () => { modalVotantes.style.display = 'none'; });
    if (modalVotantes) modalVotantes.addEventListener('click', (e) => { if (e.target === modalVotantes) modalVotantes.style.display = 'none'; });

    const modal = document.getElementById('modalAccionEncuesta');
    const iconoModal = document.getElementById('iconoModalEnc');
    const tituloModal = document.getElementById('tituloModalEnc');
    const textoModal = document.getElementById('textoModalEnc');
    const btnCancelar = document.getElementById('btnCancelarModalEnc');
    const btnConfirmar = document.getElementById('btnConfirmarModalEnc');

    document.querySelectorAll('.btn-accion-encuesta').forEach(btn => {
        btn.addEventListener('click', function() {
            const accion = this.getAttribute('data-accion');
            const id = this.getAttribute('data-id');
            const titulo = this.getAttribute('data-titulo');

            if (accion === 'cerrar') {
                iconoModal.textContent = 'Cerrar';
                tituloModal.textContent = '¿Cerrar encuesta?';
                textoModal.textContent = `Los vecinos ya no podrán emitir votos en "${titulo}".`;
                btnConfirmar.style.background = 'var(--color-cafe)';
                btnConfirmar.textContent = 'Sí, cerrar';
            } else {
                iconoModal.textContent = 'Eliminar';
                tituloModal.textContent = '¿Eliminar encuesta?';
                textoModal.textContent = `Se borrará "${titulo}" y todos sus votos de forma permanente.`;
                btnConfirmar.style.background = 'var(--color-gris)';
                btnConfirmar.textContent = 'Sí, eliminar';
            }

            btnConfirmar.href = `admin_encuestas.php?accion=${accion}&id=${id}`;
            modal.style.display = 'flex';
        });
    });

    if (btnCancelar) btnCancelar.addEventListener('click', () => { modal.style.display = 'none'; });
    if (modal) modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });

    const formCrear = document.getElementById('formCrearEncuesta');
    if (formCrear && pantallaCarga) {
        formCrear.addEventListener('submit', () => { pantallaCarga.style.display = 'flex'; });
    }
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>

