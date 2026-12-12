<?php 
include("template/header.php"); 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_tienda'])) {
    if (session_status() === PHP_SESSION_NONE) session_start();

    $idTienda = intval($_POST['id_tienda'] ?? 0);
    $accion = $_POST['accion_tienda'];

    if ($idTienda > 0) {
        if ($accion === 'aprobar') {
            $stmt = $conexion->prepare("UPDATE market_tiendas SET estado = 'Aprobada' WHERE id = ?");
            $stmt->bind_param("i", $idTienda);
            if ($stmt->execute()) {
                $_SESSION['notificacion_exito'] = "Tienda aprobada y visible en el Market.";
            }
            $stmt->close();
        } elseif ($accion === 'rechazar') {
            $stmt = $conexion->prepare("UPDATE market_tiendas SET estado = 'Rechazada' WHERE id = ?");
            $stmt->bind_param("i", $idTienda);
            if ($stmt->execute()) {
                $_SESSION['notificacion_exito'] = "Tienda rechazada / suspendida.";
            }
            $stmt->close();
        } elseif ($accion === 'eliminar') {

            $resLogo = mysqli_query($conexion, "SELECT logo FROM market_tiendas WHERE id = $idTienda LIMIT 1");
            if ($resLogo && $fL = mysqli_fetch_assoc($resLogo)) {
                $logoFile = trim((string)($fL['logo'] ?? ''));
                if ($logoFile !== '' && $logoFile !== 'tienda_default.png') {
                    @unlink("../imgup/" . basename($logoFile));
                }
            }

            $resImgs = mysqli_query($conexion, "SELECT imagen FROM market_productos WHERE id_tienda = $idTienda");
            if ($resImgs) {
                while ($fI = mysqli_fetch_assoc($resImgs)) {
                    $imgProd = trim((string)($fI['imagen'] ?? ''));
                    if ($imgProd !== '' && $imgProd !== 'prod_default.png') {
                        @unlink("../imgup/" . basename($imgProd));
                    }
                }
            }

            $stmtDel = $conexion->prepare("DELETE FROM market_tiendas WHERE id = ?");
            $stmtDel->bind_param("i", $idTienda);
            if ($stmtDel->execute()) {
                $_SESSION['notificacion_exito'] = "Tienda y su catálogo eliminados.";
            }
            $stmtDel->close();
        }
    }

    header("Location: admin_clasificados.php");
    exit();
}

$qTiendas = "SELECT t.*, u.nombre, u.apellido, c.eje, c.casa
             FROM market_tiendas t
             INNER JOIN usuarios u ON t.id_usuario = u.id
             LEFT JOIN casas c ON t.id_casa = c.id
             ORDER BY t.id DESC";
$resTiendas = mysqli_query($conexion, $qTiendas);

$tiendasPendientes = array();
$tiendasAprobadas  = array();

if ($resTiendas) {
    while ($t = mysqli_fetch_assoc($resTiendas)) {
        $idT = (int)$t['id'];
        $productosT = array();
        $resP = mysqli_query($conexion, "SELECT nombre_producto, precio, descripcion, imagen, disponible FROM market_productos WHERE id_tienda = $idT ORDER BY id DESC");
        if ($resP) {
            while ($p = mysqli_fetch_assoc($resP)) {
                $productosT[] = $p;
            }
        }
        $t['productos'] = $productosT;

        if ($t['estado'] === 'Pendiente') {
            $tiendasPendientes[] = $t;
        } else {
            $tiendasAprobadas[] = $t;
        }
    }
}
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu_admin.php">
            <img src="../images/regresar_cafe.png" alt="Volver" />
        </a>
        <img src="../images/market.png" alt="Market" />    
        <h2>Administrar Market</h2>
    </section>

    <div class="contenedor-buscador-tabla" style="margin-bottom: 12px;">
        <input type="text" id="buscarAdminTienda" class="input-buscar-tabla" placeholder="Buscar tienda por nombre, categoría, vecino o casa...">
    </div>

    <div class="tabs-admin-market">
        <button type="button" class="btn-tab-amk activo" data-panel="pendientes">
            Por Aprobar (<?php echo count($tiendasPendientes); ?>)
        </button>
        <button type="button" class="btn-tab-amk" data-panel="historial">
            Activas / Historial (<?php echo count($tiendasAprobadas); ?>)
        </button>
    </div>

    <div class="grid-escritorio-amk">

        <div id="panel-amk-pendientes" class="panel-amk visible">
            <h4 class="titulo-col-amk">Tiendas Pendientes de Autorización (<?php echo count($tiendasPendientes); ?>)</h4>

            <?php if (count($tiendasPendientes) > 0): ?>
                <?php foreach ($tiendasPendientes as $t): ?>
                    <?php 
                        $logo = trim((string)($t['logo'] ?? ''));
                        $tieneLogo = ($logo !== '' && $logo !== 'tienda_default.png' && file_exists("../imgup/" . $logo));
                        $jsonProds = htmlspecialchars(json_encode($t['productos'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                    ?>
                    <div class="card-tienda-admin item-card-amk">
                        <div class="header-tienda-admin">
                            <?php if ($tieneLogo): ?>
                                <img src="../imgup/<?php echo htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>" class="logo-tienda-admin" alt="Logo">
                            <?php else: ?>
                                <div class="logo-tienda-admin">🏪</div>
                            <?php endif; ?>
                            <div class="info-tienda-admin">
                                <h4><?php echo htmlspecialchars($t['nombre_tienda'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                <small><strong>Categoría:</strong> <?php echo htmlspecialchars($t['categoria'], ENT_QUOTES, 'UTF-8'); ?></small>
                                <small><strong>Dueño:</strong> <?php echo htmlspecialchars(trim($t['nombre'] . ' ' . $t['apellido']), ENT_QUOTES, 'UTF-8'); ?> (Eje <?php echo (int)$t['eje']; ?> Casa #<?php echo (int)$t['casa']; ?>)</small>
                                <small><strong>WhatsApp:</strong> <?php echo htmlspecialchars($t['telefono_whatsapp'], ENT_QUOTES, 'UTF-8'); ?></small>
                            </div>
                        </div>

                        <?php if (!empty($t['descripcion'])): ?>
                            <p style="margin: 0 0 6px 0; font-size: 12.5px; color: #444;"><?php echo htmlspecialchars($t['descripcion'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php endif; ?>

                        <div class="acciones-tienda-admin">
                            <button type="button" class="btn-amk btn-amk-ver btn-inspeccionar-prods" 
                                    data-nombre="<?php echo htmlspecialchars($t['nombre_tienda'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-prods="<?php echo $jsonProds; ?>">
                                Ver Productos (<?php echo count($t['productos']); ?>)
                            </button>

                            <form method="POST" style="display: flex; gap: 6px; flex: 1;">
                                <input type="hidden" name="id_tienda" value="<?php echo (int)$t['id']; ?>">
                                <button type="submit" name="accion_tienda" value="aprobar" class="btn-amk btn-amk-aprobar">
                                    Aprobar
                                </button>
                                <button type="submit" name="accion_tienda" value="rechazar" class="btn-amk btn-amk-rechazar">
                                    Rechazar
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="background: #fff; padding: 20px; border-radius: 10px; text-align: center; color: #777; font-size: 13px;">
                    No hay tiendas nuevas pendientes de revisión.
                </div>
            <?php endif; ?>
        </div>

        <div id="panel-amk-historial" class="panel-amk">
            <h4 class="titulo-col-amk">Tiendas Aprobadas e Historial (<?php echo count($tiendasAprobadas); ?>)</h4>

            <?php if (count($tiendasAprobadas) > 0): ?>
                <?php foreach ($tiendasAprobadas as $t): ?>
                    <?php 
                        $logo = trim((string)($t['logo'] ?? ''));
                        $tieneLogo = ($logo !== '' && $logo !== 'tienda_default.png' && file_exists("../imgup/" . $logo));
                        $jsonProds = htmlspecialchars(json_encode($t['productos'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        $esAprobada = ($t['estado'] === 'Aprobada');
                    ?>
                    <div class="card-tienda-admin item-card-amk">
                        <div class="header-tienda-admin">
                            <?php if ($tieneLogo): ?>
                                <img src="../imgup/<?php echo htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>" class="logo-tienda-admin" alt="Logo">
                            <?php else: ?>
                                <div class="logo-tienda-admin">🏪</div>
                            <?php endif; ?>
                            <div class="info-tienda-admin" style="flex: 1;">
                                <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px;">
                                    <h4><?php echo htmlspecialchars($t['nombre_tienda'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                    <span style="font-size: 11px; font-weight: bold; padding: 2px 7px; border-radius: 6px; background: <?php echo $esAprobada ? 'var(--color-verde)' : 'var(--color-rojo)'; ?>; color: <?php echo $esAprobada ? 'var(--color-claro)' : 'var(--color-claro)'; ?>;">
                                        <?php echo htmlspecialchars($t['estado'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </div>
                                <small><strong>Categoría:</strong> <?php echo htmlspecialchars($t['categoria'], ENT_QUOTES, 'UTF-8'); ?></small>
                                <small><strong>Dueño:</strong> <?php echo htmlspecialchars(trim($t['nombre'] . ' ' . $t['apellido']), ENT_QUOTES, 'UTF-8'); ?> (Eje <?php echo (int)$t['eje']; ?> Casa #<?php echo (int)$t['casa']; ?>)</small>
                            </div>
                        </div>

                        <div class="acciones-tienda-admin">
                            <button type="button" class="btn-amk btn-amk-ver btn-inspeccionar-prods" 
                                    data-nombre="<?php echo htmlspecialchars($t['nombre_tienda'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-prods="<?php echo $jsonProds; ?>">
                                Productos (<?php echo count($t['productos']); ?>)
                            </button>

                            <form method="POST" style="display: flex; gap: 6px; margin-left: auto;">
                                <input type="hidden" name="id_tienda" value="<?php echo (int)$t['id']; ?>">
                                <?php if ($esAprobada): ?>
                                    <button type="submit" name="accion_tienda" value="rechazar" class="btn-amk btn-amk-rechazar" title="Suspender tienda">
                                        Suspender
                                    </button>
                                <?php else: ?>
                                    <button type="submit" name="accion_tienda" value="aprobar" class="btn-amk btn-amk-aprobar">
                                        Reactivar
                                    </button>
                                <?php endif; ?>
                                <button type="button" 
                                        class="btn-amk btn-amk-eliminar btn-abrir-del-tienda"
                                        data-id="<?php echo (int)$t['id']; ?>"
                                        data-nombre="<?php echo htmlspecialchars($t['nombre_tienda'], ENT_QUOTES, 'UTF-8'); ?>"
                                        title="Eliminar tienda">
                                    Eliminar
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="background: #fff; padding: 20px; border-radius: 10px; text-align: center; color: #777; font-size: 13px;">
                    No hay tiendas aprobadas todavía.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="modalInspeccionProds" class="modal-amk-overlay">
    <div class="modal-amk-card">
        <div class="modal-amk-head">
            <h5 id="tituloModalInspeccion" style="margin: 0; font-size: 15px;">Catálogo de Tienda</h5>
            <button type="button" id="btnCerrarModalInspeccion" style="background: var(--color-rojo); color: #fff; border: none; width: 26px; height: 26px; border-radius: 50%; font-weight: bold; cursor: pointer;">✖</button>
        </div>
        <div id="listaProdsInspeccion" class="modal-amk-body"></div>
    </div>
</div>
<div id="modalConfirmarDelTienda" class="modal-amk-overlay">
    <div class="modal-amk-card" style="max-width: 340px; padding: 20px 18px; text-align: center;">
        <span style="font-size: 32px; display: block; margin-bottom: 6px;">Eliminar</span>
        <h3 style="margin: 0 0 6px 0; color: var(--color-cafe); font-size: 17px;">¿Eliminar tienda?</h3>
        <p style="margin: 0 0 16px 0; color: #555; font-size: 13px; line-height: 1.4;">
            Se eliminará permanentemente la tienda <strong id="nombreTiendaEliminar">seleccionada</strong> junto con todos sus productos.
        </p>

        <form method="POST" style="display: flex; gap: 10px;">
            <input type="hidden" name="id_tienda" id="inputDelTiendaId" value="">
            <input type="hidden" name="accion_tienda" value="eliminar">
            <button type="button" id="btnCancelarDelTienda" style="flex: 1; background: #e9e4da; color: var(--color-cafe); border: none; padding: 10px; border-radius: 8px; font-weight: bold; cursor: pointer;">
                Cancelar
            </button>
            <button type="submit" style="flex: 1; background: var(--color-cafe-oscuro); color: #fff; border: none; padding: 10px; border-radius: 8px; font-weight: bold; cursor: pointer;">
                Sí, eliminar
            </button>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const botonesTab = document.querySelectorAll('.btn-tab-amk');
    const paneles = document.querySelectorAll('.panel-amk');
    const inputBuscar = document.getElementById('buscarAdminTienda');

    botonesTab.forEach(btn => {
        btn.addEventListener('click', function() {
            botonesTab.forEach(b => b.classList.remove('activo'));
            paneles.forEach(p => p.classList.remove('visible'));
            this.classList.add('activo');
            const obj = document.getElementById('panel-amk-' + this.getAttribute('data-panel'));
            if (obj) obj.classList.add('visible');
        });
    });

    if (inputBuscar) {
        inputBuscar.addEventListener('keyup', function() {
            const filtro = this.value.toLowerCase().trim();
            document.querySelectorAll('.item-card-amk').forEach(card => {
                const ok = card.textContent.toLowerCase().includes(filtro);
                card.style.display = ok ? 'block' : 'none';
            });
        });
    }

    const modalInsp = document.getElementById('modalInspeccionProds');
    const tituloInsp = document.getElementById('tituloModalInspeccion');
    const listaInsp = document.getElementById('listaProdsInspeccion');
    const btnCerrarInsp = document.getElementById('btnCerrarModalInspeccion');

    document.querySelectorAll('.btn-inspeccionar-prods').forEach(btn => {
        btn.addEventListener('click', function() {
            const nombre = this.getAttribute('data-nombre') || 'Tienda';
            let prods = [];
            try { prods = JSON.parse(this.getAttribute('data-prods') || '[]'); } catch (e) {}

            tituloInsp.textContent = 'Catálogo: ' + nombre;
            listaInsp.innerHTML = '';

            if (!prods.length) {
                listaInsp.innerHTML = '<p style="text-align:center; color:#777; font-size:13px; margin:15px 0;">Esta tienda aún no ha subido productos.</p>';
            } else {
                prods.forEach(p => {
                    const div = document.createElement('div');
                    div.className = 'item-prod-inspeccion';

                    const imgSrc = (p.imagen && p.imagen !== 'prod_default.png') ? '../imgup/' + encodeURIComponent(p.imagen) : '../images/prod_default.png';
                    const precioFmt = parseFloat(p.precio || 0).toFixed(2);
                    const estDisp = parseInt(p.disponible || 0, 10) === 1 ? 'Disponible' : 'Agotado';

                    div.innerHTML = `
                        <img src="${imgSrc}" alt="Producto">
                        <div style="flex:1; min-width:0;">
                            <strong style="display:block; font-size:13.5px; color:#253022;">${p.nombre_producto}</strong>
                            <span style="font-size:12.5px; font-weight:bold; color:#8D5E0B;">Q.${precioFmt}</span>
                            <span style="font-size:11px; color:#555; margin-left:6px;">${estDisp}</span>
                            ${p.descripcion ? `<p style="margin:3px 0 0 0; font-size:11.5px; color:#666;">${p.descripcion}</p>` : ''}
                        </div>
                    `;
                    listaInsp.appendChild(div);
                });
            }

            modalInsp.style.display = 'flex';
        });
    });

    if (btnCerrarInsp && modalInsp) {
        btnCerrarInsp.addEventListener('click', () => { modalInsp.style.display = 'none'; });
        modalInsp.addEventListener('click', (e) => { if (e.target === modalInsp) modalInsp.style.display = 'none'; });
    }

    const toast = document.getElementById('contenedor-notificaciones');
    function mostrarToastAmk(msg, tipo) {
        if (!toast || !msg) return;
        toast.textContent = msg;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => { toast.classList.remove('mostrar'); }, 4000);
    }

    <?php 
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (isset($_SESSION['notificacion_exito'])): 
        $mEx = $_SESSION['notificacion_exito']; unset($_SESSION['notificacion_exito']); ?>
        mostrarToastAmk(<?php echo json_encode($mEx); ?>, 'exito');
    <?php endif; ?>


    const modalDelTienda = document.getElementById('modalConfirmarDelTienda');
    const txtNomDelTienda = document.getElementById('nombreTiendaEliminar');
    const inpIdDelTienda = document.getElementById('inputDelTiendaId');
    const btnCancelDelTienda = document.getElementById('btnCancelarDelTienda');

    document.querySelectorAll('.btn-abrir-del-tienda').forEach(btn => {
        btn.addEventListener('click', function() {
            if (inpIdDelTienda) inpIdDelTienda.value = this.getAttribute('data-id') || '';
            if (txtNomDelTienda) txtNomDelTienda.textContent = this.getAttribute('data-nombre') || 'seleccionada';
            if (modalDelTienda) modalDelTienda.style.display = 'flex';
        });
    });

    if (btnCancelDelTienda && modalDelTienda) {
        btnCancelDelTienda.addEventListener('click', () => { modalDelTienda.style.display = 'none'; });
        modalDelTienda.addEventListener('click', (e) => { if (e.target === modalDelTienda) modalDelTienda.style.display = 'none'; });
    }


});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
