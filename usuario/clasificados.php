<?php 
include("template/header.php"); 

$iduser = intval($iduser);

$id_casa_user = 0;
$stmtCasa = $conexion->prepare("SELECT id_casa FROM usuarios WHERE id = ? LIMIT 1");
if ($stmtCasa) {
    $stmtCasa->bind_param("i", $iduser);
    $stmtCasa->execute();
    $resC = $stmtCasa->get_result()->fetch_assoc();
    $id_casa_user = intval($resC['id_casa'] ?? 0);
    $stmtCasa->close();
}

function guardarLogoTienda($file, $carpeta) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return 'tienda_default.png';
    if ($file['size'] > 10 * 1024 * 1024) return false;

    $tmp = $file['tmp_name'];
    $info = @getimagesize($tmp);
    if ($info === false) return false;

    switch ($info['mime']) {
        case 'image/jpeg':
            $origen = @imagecreatefromjpeg($tmp);
            if ($origen && function_exists('exif_read_data')) {
                $exif = @exif_read_data($tmp);
                if (!empty($exif['Orientation'])) {
                    switch ((int)$exif['Orientation']) {
                        case 3: $origen = imagerotate($origen, 180, 0); break;
                        case 6: $origen = imagerotate($origen, -90, 0); break;
                        case 8: $origen = imagerotate($origen, 90, 0); break;
                    }
                }
            }
            break;
        case 'image/png':  $origen = @imagecreatefrompng($tmp); break;
        case 'image/webp': $origen = @imagecreatefromwebp($tmp); break;
        default: return false;
    }
    if (!$origen) return false;

    if (!file_exists($carpeta)) mkdir($carpeta, 0755, true);

    $ancho = imagesx($origen);
    $alto = imagesy($origen);
    $maxAncho = 800;
    if ($ancho > $maxAncho) {
        $nuevoAncho = $maxAncho;
        $nuevoAlto = (int)round(($alto / $ancho) * $nuevoAncho);
    } else {
        $nuevoAncho = $ancho;
        $nuevoAlto = $alto;
    }

    $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
    $blanco = imagecolorallocate($lienzo, 255, 255, 255);
    imagefill($lienzo, 0, 0, $blanco);
    imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

    $nombreFinal = uniqid("tienda_", true) . ".jpg";
    $ok = imagejpeg($lienzo, $carpeta . $nombreFinal, 82);
    imagedestroy($origen);
    imagedestroy($lienzo);

    return $ok ? $nombreFinal : false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_tienda_market'])) {
    if (session_status() === PHP_SESSION_NONE) session_start();

    $nombreTienda = trim($_POST['nombre_tienda'] ?? '');
    $categoria    = trim($_POST['categoria'] ?? 'General');
    $descripcion  = trim($_POST['descripcion'] ?? '');
    $whatsapp     = preg_replace('/[^0-9]/', '', $_POST['telefono_whatsapp'] ?? '');
    $horario      = trim($_POST['horario'] ?? '');

    if ($nombreTienda === '' || strlen($whatsapp) < 8) {
        $_SESSION['notificacion_error'] = "Ingresa el nombre de la tienda y un número de WhatsApp válido.";
    } else {
        $logoArchivo = guardarLogoTienda($_FILES['logo_tienda'] ?? null, "../imgup/");
        if ($logoArchivo === false) {
            $_SESSION['notificacion_error'] = "La imagen debe ser JPG, PNG o WEBP menor a 10 MB.";
        } else {
            $stmtIns = $conexion->prepare(
                "INSERT INTO market_tiendas (id_usuario, id_casa, nombre_tienda, categoria, descripcion, telefono_whatsapp, horario, logo, estado) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pendiente')"
            );
            $stmtIns->bind_param("iissssss", $iduser, $id_casa_user, $nombreTienda, $categoria, $descripcion, $whatsapp, $horario, $logoArchivo);
            if ($stmtIns->execute()) {
                $idNuevaTienda = $stmtIns->insert_id;
                $stmtIns->close();
                $_SESSION['notificacion_exito'] = "Tienda creada. Agrega tus productos mientras administración la aprueba.";
                header("Location: tienda_detalle.php?id=" . $idNuevaTienda);
                exit();
            }
            $stmtIns->close();
            $_SESSION['notificacion_error'] = "Error al registrar la tienda.";
        }
    }
    header("Location: clasificados.php");
    exit();
}

$qAprobadas = "SELECT t.*, u.nombre, u.apellido, c.eje, c.casa,
                      (SELECT COUNT(*) FROM market_productos p WHERE p.id_tienda = t.id AND p.disponible = 1) AS total_productos,
                      (SELECT GROUP_CONCAT(p.nombre_producto SEPARATOR ' ') FROM market_productos p WHERE p.id_tienda = t.id) AS lista_productos
               FROM market_tiendas t
               INNER JOIN usuarios u ON t.id_usuario = u.id
               LEFT JOIN casas c ON t.id_casa = c.id
               WHERE t.estado = 'Aprobada'
               ORDER BY t.id DESC";
$resAprobadas = mysqli_query($conexion, $qAprobadas);

$qMisTiendas = "SELECT t.*,
                       (SELECT COUNT(*) FROM market_productos p WHERE p.id_tienda = t.id) AS total_productos
                FROM market_tiendas t
                WHERE t.id_usuario = $iduser
                ORDER BY t.id DESC";
$resMisTiendas = mysqli_query($conexion, $qMisTiendas);
$totalMisTiendas = $resMisTiendas ? mysqli_num_rows($resMisTiendas) : 0;
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu.php">
            <img src="../images/regresar.png" alt="Regresar" />
        </a>
        <img src="../images/market_verde.png" alt="Market" />    
        <h2>Market Vecinal</h2>
    </section>

    <div class="tabs-market">
        <button type="button" class="btn-tab-market activa" data-panel="explorar">
            Explorar Tiendas
        </button>
        <button type="button" class="btn-tab-market" data-panel="mistiendas">
            Mis Tiendas (<?php echo $totalMisTiendas; ?>)
        </button>
    </div>
    <div id="panel-market-explorar" class="panel-market visible">
        <div class="filtros-market">
            <input type="text" id="buscarTiendaMarket" placeholder="Buscar tienda o producto (ej: pasteles, plomería)...">
            <select id="filtroCatMarket">
                <option value="">Todas las categorías</option>
                <option value="Comida y Repostería">Comida y Repostería</option>
                <option value="Servicios y Mantenimiento">Servicios y Mantenimiento</option>
                <option value="Ropa y Accesorios">Ropa y Accesorios</option>
                <option value="Hogar y Jardín">Hogar y Jardín</option>
                <option value="Tecnología y Otros">Tecnología y Otros</option>
            </select>
        </div>

        <div class="grid-tiendas" id="contenedorTiendasAprobadas">
            <?php if ($resAprobadas && mysqli_num_rows($resAprobadas) > 0): ?>
                <?php while ($t = mysqli_fetch_assoc($resAprobadas)): ?>
                    <?php 
                        $logoT = trim((string)($t['logo'] ?? ''));
                        $tieneLogoT = ($logoT !== '' && $logoT !== 'tienda_default.png' && file_exists("../imgup/" . $logoT));
                        $busquedaData = mb_strtolower($t['nombre_tienda'] . ' ' . $t['descripcion'] . ' ' . ($t['lista_productos'] ?? ''), 'UTF-8');
                        $waMsg = rawurlencode("Hola, vi tu tienda *" . $t['nombre_tienda'] . "* en el Market de Villas Turín.");
                    ?>
                    <div class="card-tienda item-tienda-card" 
                         data-cat="<?php echo htmlspecialchars($t['categoria'], ENT_QUOTES, 'UTF-8'); ?>"
                         data-search="<?php echo htmlspecialchars($busquedaData, ENT_QUOTES, 'UTF-8'); ?>">
                        <div>
                            <div class="tienda-banner-wrap">
                                <?php if ($tieneLogoT): ?>
                                    <img src="../imgup/<?php echo htmlspecialchars($logoT, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($t['nombre_tienda'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php else: ?>
                                    <span class="tienda-placeholder-ico">🏪</span>
                                <?php endif; ?>
                                <span class="badge-cat-tienda"><?php echo htmlspecialchars($t['categoria'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="badge-prods-tienda"><?php echo (int)$t['total_productos']; ?> prod.</span>
                            </div>

                            <div class="tienda-body">
                                <h3 class="tienda-nombre"><?php echo htmlspecialchars($t['nombre_tienda'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <span class="tienda-meta">
                                    <?php echo htmlspecialchars(trim($t['nombre'] . ' ' . $t['apellido']), ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if (!empty($t['casa'])): ?>
                                        • Eje <?php echo (int)$t['eje']; ?> Casa #<?php echo (int)$t['casa']; ?>
                                    <?php endif; ?>
                                </span>
                                <?php if (!empty($t['horario'])): ?>
                                    <span class="tienda-meta" style="color: #253022;"><?php echo htmlspecialchars($t['horario'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endif; ?>
                                <p class="tienda-desc"><?php echo htmlspecialchars($t['descripcion'] ?: 'Catálogo disponible para vecinos del residencial.', ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        </div>

                        <div class="tienda-footer">
                            <a href="tienda_detalle.php?id=<?php echo (int)$t['id']; ?>" class="btn-ver-catalogo">
                                Ver Catálogo
                            </a>
                            <?php 
                                $telWaTienda = preg_replace('/[^0-9]/', '', (string)($t['telefono_whatsapp'] ?? ''));
                                if (strlen($telWaTienda) === 8) {
                                    $telWaTienda = '502' . $telWaTienda;
                                }
                                $msgWaTienda = "Hola, vi tu tienda *" . $t['nombre_tienda'] . "* en el Market de Villas Turín.";
                            ?>
                            <button type="button" 
                                    class="btn-wa-tienda btn-abrir-whatsapp-market" 
                                    data-telefono="<?php echo htmlspecialchars($telWaTienda, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-mensaje="<?php echo htmlspecialchars($msgWaTienda, ENT_QUOTES, 'UTF-8'); ?>"
                                    style="border: none; cursor: pointer;"
                                    title="Contactar por WhatsApp">
                                WhatsApp
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; background: #fff; padding: 25px; border-radius: 12px; text-align: center; color: #666; border: 1px solid #d5dfd2;">
                    Aún no hay tiendas publicadas en el residencial. ¡Sé el primero en abrir la tuya en la pestaña <strong>Mis Tiendas</strong>!
                </div>
            <?php endif; ?>
        </div>

        <div id="sinResultadosTiendas" style="display: none; background: #fff; padding: 20px; border-radius: 12px; text-align: center; color: #666; margin-top: 10px;">
            No se encontraron tiendas ni productos con esa búsqueda.
        </div>
    </div>

    <div id="panel-market-mistiendas" class="panel-market">
        <button type="button" id="btnAbrirModalNuevaTienda" class="btn-nueva-tienda-top">
            Crear Nueva Tienda
        </button>

        <div class="grid-tiendas">
            <?php if ($resMisTiendas && mysqli_num_rows($resMisTiendas) > 0): ?>
                <?php while ($mt = mysqli_fetch_assoc($resMisTiendas)): ?>
                    <?php 
                        $logoM = trim((string)($mt['logo'] ?? ''));
                        $tieneLogoM = ($logoM !== '' && $logoM !== 'tienda_default.png' && file_exists("../imgup/" . $logoM));
                        $claseEst = 'est-pendiente';
                        if ($mt['estado'] === 'Aprobada') $claseEst = 'est-aprobada';
                        elseif ($mt['estado'] === 'Rechazada') $claseEst = 'est-rechazada';
                    ?>
                    <div class="card-tienda">
                        <div>
                            <div class="tienda-banner-wrap">
                                <?php if ($tieneLogoM): ?>
                                    <img src="../imgup/<?php echo htmlspecialchars($logoM, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo tienda">
                                <?php else: ?>
                                    <span class="tienda-placeholder-ico"></span>
                                <?php endif; ?>
                                <span class="badge-cat-tienda"><?php echo htmlspecialchars($mt['categoria'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="badge-prods-tienda"><?php echo (int)$mt['total_productos']; ?> prod.</span>
                            </div>

                            <div class="tienda-body">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 6px; margin-bottom: 4px;">
                                    <h3 class="tienda-nombre" style="margin: 0;"><?php echo htmlspecialchars($mt['nombre_tienda'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <span class="badge-estado-tienda <?php echo $claseEst; ?>">
                                        <?php echo htmlspecialchars($mt['estado'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </div>
                                <span class="tienda-meta">WhatsApp: <?php echo htmlspecialchars($mt['telefono_whatsapp'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <p class="tienda-desc"><?php echo htmlspecialchars($mt['descripcion'] ?: 'Sin descripción.', ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        </div>

                        <div class="tienda-footer">
                            <a href="tienda_detalle.php?id=<?php echo (int)$mt['id']; ?>" class="btn-ver-catalogo">
                                Gestionar Productos
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; background: #fff; padding: 25px; border-radius: 12px; text-align: center; color: #666; border: 1px solid #d5dfd2;">
                    Todavía no has creado ninguna tienda. Presiona <strong>Crear Nueva Tienda</strong> para empezar a ofrecer tus productos o servicios.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="modalNuevaTienda" class="modal-tienda-overlay">
    <div class="modal-tienda-card">
        <h3 style="margin: 0 0 12px 0; color: #253022; font-size: 17px; text-align: center;">Abrir Nueva Tienda</h3>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="crear_tienda_market" value="1">

            <div class="campo-tienda">
                <label>Nombre de la tienda o emprendimiento *</label>
                <input type="text" name="nombre_tienda" required maxlength="100" placeholder="Ej: Repostería Dulce Hogar">
            </div>

            <div class="campo-tienda">
                <label>Categoría *</label>
                <select name="categoria" required>
                    <option value="Comida y Repostería">Comida y Repostería</option>
                    <option value="Servicios y Mantenimiento">Servicios y Mantenimiento</option>
                    <option value="Ropa y Accesorios">Ropa y Accesorios</option>
                    <option value="Hogar y Jardín">Hogar y Jardín</option>
                    <option value="Tecnología y Otros">Tecnología y Otros</option>
                </select>
            </div>

            <div class="campo-tienda">
                <label>WhatsApp para pedidos (8 dígitos) *</label>
                <input type="tel" name="telefono_whatsapp" required maxlength="15" placeholder="Ej: 55123456">
            </div>

            <div class="campo-tienda">
                <label>Horario de atención (opcional)</label>
                <input type="text" name="horario" maxlength="100" placeholder="Ej: Lun a Sáb de 8:00 AM a 6:00 PM">
            </div>

            <div class="campo-tienda">
                <label>Descripción breve</label>
                <textarea name="descripcion" rows="2" placeholder="Describe qué productos o servicios ofreces..."></textarea>
            </div>

            <div class="campo-tienda">
                <label>Logo o foto de portada (opcional)</label>
                <label for="inpLogoTienda" id="lblLogoTienda" style="display: flex; align-items: center; justify-content: center; gap: 8px; padding: 11px; border: 2px dashed #253022; border-radius: 8px; background: #f6f8f5; color: #253022; font-weight: bold; font-size: 13px; cursor: pointer;">
                    Seleccionar imagen o tomar foto...
                </label>
                <input type="file" name="logo_tienda" id="inpLogoTienda" accept="image/*" style="display: none;" onchange="if(this.files && this.files[0]){ const l=document.getElementById('lblLogoTienda'); l.textContent=''+this.files[0].name; l.style.borderColor='#1e7e34'; l.style.background='#e6f4ea'; }">
            </div>



            <div style="display: flex; gap: 10px; margin-top: 14px;">
                <button type="button" id="btnCerrarModalTienda" style="flex: 1; background: #e9e4da; color: #333; border: none; padding: 10px; border-radius: 8px; font-weight: bold; cursor: pointer;">
                    Cancelar
                </button>
                <button type="submit" style="flex: 1.3; background: #253022; color: #fff; border: none; padding: 10px; border-radius: 8px; font-weight: bold; cursor: pointer;">
                    Crear Tienda
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const botonesTab = document.querySelectorAll('.btn-tab-market');
    const paneles = document.querySelectorAll('.panel-market');
    const modalTienda = document.getElementById('modalNuevaTienda');
    const btnAbrirTienda = document.getElementById('btnAbrirModalNuevaTienda');
    const btnCerrarTienda = document.getElementById('btnCerrarModalTienda');
    const btnWa = document.getElementById('btnWaModalSolv');

    botonesTab.forEach(btn => {
        btn.addEventListener('click', function() {
            botonesTab.forEach(b => b.classList.remove('activa'));
            paneles.forEach(p => p.classList.remove('visible'));
            this.classList.add('activa');
            const obj = document.getElementById('panel-market-' + this.getAttribute('data-panel'));
            if (obj) obj.classList.add('visible');
        });
    });

    if (btnAbrirTienda && modalTienda) {
        btnAbrirTienda.addEventListener('click', () => { modalTienda.style.display = 'flex'; });
    }
    if (btnCerrarTienda && modalTienda) {
        btnCerrarTienda.addEventListener('click', () => { modalTienda.style.display = 'none'; });
    }
    if (modalTienda) {
        modalTienda.addEventListener('click', (e) => { if (e.target === modalTienda) modalTienda.style.display = 'none'; });
    }

    const inputBuscar = document.getElementById('buscarTiendaMarket');
    const selectCat = document.getElementById('filtroCatMarket');
    const tarjetas = document.querySelectorAll('.item-tienda-card');
    const msgVacio = document.getElementById('sinResultadosTiendas');

    function filtrarTiendas() {
        const txt = (inputBuscar ? inputBuscar.value : '').toLowerCase().trim();
        const cat = selectCat ? selectCat.value : '';
        let visibles = 0;

        tarjetas.forEach(card => {
            const cCat = card.getAttribute('data-cat') || '';
            const cSearch = card.getAttribute('data-search') || '';
            const okCat = (cat === '' || cCat === cat);
            const okTxt = (txt === '' || cSearch.includes(txt));

            if (okCat && okTxt) {
                card.style.display = 'flex';
                visibles++;
            } else {
                card.style.display = 'none';
            }
        });

        if (msgVacio) {
            msgVacio.style.display = (visibles === 0 && tarjetas.length > 0) ? 'block' : 'none';
        }
    }

    if (inputBuscar) inputBuscar.addEventListener('keyup', filtrarTiendas);
    if (selectCat) selectCat.addEventListener('change', filtrarTiendas);

    // Notificaciones toast
    const toast = document.getElementById('contenedor-notificaciones');
    function mostrarToastMarket(msg, tipo) {
        if (!toast || !msg) return;
        toast.textContent = msg;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => { toast.classList.remove('mostrar'); }, 4000);
    }

    <?php 
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (isset($_SESSION['notificacion_exito'])): 
        $mEx = $_SESSION['notificacion_exito']; unset($_SESSION['notificacion_exito']); ?>
        mostrarToastMarket(<?php echo json_encode($mEx); ?>, 'exito');
    <?php endif; ?>
    <?php if (isset($_SESSION['notificacion_error'])): 
        $mEr = $_SESSION['notificacion_error']; unset($_SESSION['notificacion_error']); ?>
        mostrarToastMarket(<?php echo json_encode($mEr); ?>, 'error');
    <?php endif; ?>
});
document.querySelectorAll('.btn-abrir-whatsapp-market').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            let tel = (this.getAttribute('data-telefono') || '').replace(/[^0-9]/g, '');
            if (tel.startsWith('00502')) tel = tel.substring(2);
            if (tel.length === 8) tel = '502' + tel;

            const msg = this.getAttribute('data-mensaje') || '';
            if (!tel || tel.length < 11) {
                mostrarToastMarket("Esta tienda no tiene un número de WhatsApp válido.", "error");
                return;
            }

            const textoCod = encodeURIComponent(msg);
            window.location.href = `whatsapp://send?phone=${tel}&text=${textoCod}`;
        });
    });
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
