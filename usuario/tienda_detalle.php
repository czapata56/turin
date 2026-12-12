<?php 
include("template/header.php"); 

$iduser = intval($iduser);
$idTienda = intval($_GET['id'] ?? 0);

if ($idTienda <= 0) {
    header("Location: clasificados.php");
    exit();
}

function guardarFotoProducto($file, $carpeta) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return 'prod_default.png';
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

    $nombreFinal = uniqid("prod_", true) . ".jpg";
    $ok = imagejpeg($lienzo, $carpeta . $nombreFinal, 82);
    imagedestroy($origen);
    imagedestroy($lienzo);

    return $ok ? $nombreFinal : false;
}

$stmtT = $conexion->prepare(
    "SELECT t.*, u.nombre, u.apellido, c.eje, c.casa 
     FROM market_tiendas t
     INNER JOIN usuarios u ON t.id_usuario = u.id
     LEFT JOIN casas c ON t.id_casa = c.id
     WHERE t.id = ? LIMIT 1"
);
$stmtT->bind_param("i", $idTienda);
$stmtT->execute();
$tienda = $stmtT->get_result()->fetch_assoc();
$stmtT->close();

if (!$tienda) {
    header("Location: clasificados.php");
    exit();
}

$esDueno = (intval($tienda['id_usuario']) === $iduser);

if ($tienda['estado'] !== 'Aprobada' && !$esDueno) {
    header("Location: clasificados.php");
    exit();
}

if ($esDueno && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (session_status() === PHP_SESSION_NONE) session_start();

    if (isset($_POST['agregar_producto_tienda'])) {
        $nomProd  = trim($_POST['nombre_producto'] ?? '');
        $descProd = trim($_POST['descripcion_producto'] ?? '');
        $precio   = floatval($_POST['precio_producto'] ?? 0);

        if ($nomProd === '' || $precio < 0) {
            $_SESSION['notificacion_error'] = "Ingresa el nombre del producto y un precio válido.";
        } else {
            $imgProd = guardarFotoProducto($_FILES['imagen_producto'] ?? null, "../imgup/");
            if ($imgProd === false) {
                $_SESSION['notificacion_error'] = "La foto debe ser JPG, PNG o WEBP menor a 10 MB.";
            } else {
                $stmtP = $conexion->prepare("INSERT INTO market_productos (id_tienda, nombre_producto, descripcion, precio, imagen, disponible) VALUES (?, ?, ?, ?, ?, 1)");
                $stmtP->bind_param("issds", $idTienda, $nomProd, $descProd, $precio, $imgProd);
                if ($stmtP->execute()) {
                    $_SESSION['notificacion_exito'] = "Producto agregado al catálogo.";
                } else {
                    $_SESSION['notificacion_error'] = "Error al guardar el producto.";
                }
                $stmtP->close();
            }
        }
        header("Location: tienda_detalle.php?id=" . $idTienda);
        exit();
    }

    if (isset($_POST['toggle_disponible_id'])) {
        $idProd = intval($_POST['toggle_disponible_id']);
        $nuevoEst = intval($_POST['nuevo_estado_disp'] ?? 1) === 1 ? 1 : 0;
        $stmtDisp = $conexion->prepare("UPDATE market_productos SET disponible = ? WHERE id = ? AND id_tienda = ?");
        $stmtDisp->bind_param("iii", $nuevoEst, $idProd, $idTienda);
        $stmtDisp->execute();
        $stmtDisp->close();
        $_SESSION['notificacion_exito'] = $nuevoEst === 1 ? "Producto marcado como disponible." : "⏸️ Producto marcado como agotado.";
        header("Location: tienda_detalle.php?id=" . $idTienda);
        exit();
    }

    if (isset($_POST['eliminar_producto_id'])) {
        $idProd = intval($_POST['eliminar_producto_id']);
        $resImg = mysqli_query($conexion, "SELECT imagen FROM market_productos WHERE id = $idProd AND id_tienda = $idTienda LIMIT 1");
        if ($resImg && $fI = mysqli_fetch_assoc($resImg)) {
            $archivoImg = trim((string)($fI['imagen'] ?? ''));
            if ($archivoImg !== '' && $archivoImg !== 'prod_default.png') {
                @unlink("../imgup/" . basename($archivoImg));
            }
        }
        $stmtDel = $conexion->prepare("DELETE FROM market_productos WHERE id = ? AND id_tienda = ?");
        $stmtDel->bind_param("ii", $idProd, $idTienda);
        $stmtDel->execute();
        $stmtDel->close();
        $_SESSION['notificacion_exito'] = "Producto eliminado del catálogo.";
        header("Location: tienda_detalle.php?id=" . $idTienda);
        exit();
    }
}

$resProductos = mysqli_query($conexion, "SELECT * FROM market_productos WHERE id_tienda = $idTienda ORDER BY disponible DESC, id DESC");
$waTiendaClean = preg_replace('/^502/', '', preg_replace('/[^0-9]/', '', $tienda['telefono_whatsapp']));
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="clasificados.php">
            <img src="../images/regresar.png" alt="Regresar" />
        </a>
        <img src="../images/market_verde.png" alt="Tienda" />    
        <h2>Catálogo de Tienda</h2>
    </section>

    <div class="perfil-tienda-box">
        <?php 
            $logoT = trim((string)($tienda['logo'] ?? ''));
            $tieneLogoT = ($logoT !== '' && $logoT !== 'tienda_default.png' && file_exists("../imgup/" . $logoT));
        ?>
        <div class="banner-detalle-tienda">
            <?php if ($tieneLogoT): ?>
                <img src="../imgup/<?php echo htmlspecialchars($logoT, ENT_QUOTES, 'UTF-8'); ?>" alt="Portada tienda">
            <?php else: ?>
                <span style="font-size: 48px;">🏪</span>
            <?php endif; ?>
        </div>

        <div class="info-detalle-tienda">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                <h3><?php echo htmlspecialchars($tienda['nombre_tienda'], ENT_QUOTES, 'UTF-8'); ?></h3>
                <span style="background: var(--color-verde); color: var(--color-claro); padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: bold;">
                    <?php echo htmlspecialchars($tienda['categoria'], ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </div>

            <?php if ($esDueno && $tienda['estado'] !== 'Aprobada'): ?>
                <div style="background: var(--color-tan); color: var(--color-cafe); padding: 7px 10px; border-radius: 8px; font-size: 12px; margin: 8px 0;">
                    Tu tienda está en estado <strong><?php echo htmlspecialchars($tienda['estado'], ENT_QUOTES, 'UTF-8'); ?></strong>. Ya puedes cargar tus productos; será visible para los vecinos en cuanto administración la apruebe.
                </div>
            <?php endif; ?>

            <span class="meta-detalle-tienda">
                <?php echo htmlspecialchars(trim($tienda['nombre'] . ' ' . $tienda['apellido']), ENT_QUOTES, 'UTF-8'); ?>
                <?php if (!empty($tienda['casa'])): ?>
                    • Eje <?php echo (int)$tienda['eje']; ?> Casa #<?php echo (int)$tienda['casa']; ?>
                <?php endif; ?>
            </span>

            <?php if (!empty($tienda['horario'])): ?>
                <span class="meta-detalle-tienda">Horario: <?php echo htmlspecialchars($tienda['horario'], ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>

            <?php if (!empty($tienda['descripcion'])): ?>
                <p style="margin: 8px 0 0 0; font-size: 13px; color: #444; line-height: 1.4;">
                    <?php echo nl2br(htmlspecialchars($tienda['descripcion'], ENT_QUOTES, 'UTF-8')); ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($esDueno): ?>
        <button type="button" id="btnAbrirModalProducto" class="btn-agregar-prod-top">
            Agregar Producto o Servicio
        </button>
    <?php endif; ?>

    <div class="grid-productos-tienda">
        <?php if ($resProductos && mysqli_num_rows($resProductos) > 0): ?>
            <?php while ($p = mysqli_fetch_assoc($resProductos)): ?>
                <?php 
                    $imgP = trim((string)($p['imagen'] ?? ''));
                    $tieneImgP = ($imgP !== '' && $imgP !== 'prod_default.png' && file_exists("../imgup/" . $imgP));
                    $disp = ((int)$p['disponible'] === 1);
                    $msgPedido = rawurlencode("Hola, me interesa pedir *" . $p['nombre_producto'] . "* (Q." . number_format((float)$p['precio'], 2) . ") de tu tienda *" . $tienda['nombre_tienda'] . "* en Villas Turín.");
                ?>
                <div class="card-producto-item <?php echo $disp ? '' : 'agotado'; ?>">
                    <?php if ($tieneImgP): ?>
                        <img src="../imgup/<?php echo htmlspecialchars($imgP, ENT_QUOTES, 'UTF-8'); ?>" 
                             class="img-producto-thumb btn-zoom-prod" 
                             data-src="../imgup/<?php echo htmlspecialchars($imgP, ENT_QUOTES, 'UTF-8'); ?>"
                             alt="<?php echo htmlspecialchars($p['nombre_producto'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php else: ?>
                        <div class="img-producto-thumb">📦</div>
                    <?php endif; ?>

                    <div class="info-producto-item">
                        <span class="nombre-prod-txt"><?php echo htmlspecialchars($p['nombre_producto'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="precio-prod-txt">
                            Q.<?php echo number_format((float)$p['precio'], 2); ?>
                            <?php if (!$disp): ?>
                                <span style="background: var(--color-cafe); color: #fff; font-size: 10px; padding: 2px 6px; border-radius: 5px; margin-left: 4px;">AGOTADO</span>
                            <?php endif; ?>
                        </span>

                        <?php if (!empty($p['descripcion'])): ?>
                            <p class="desc-prod-txt"><?php echo htmlspecialchars($p['descripcion'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php endif; ?>

                        <?php if ($esDueno): ?>
                            <div class="acciones-dueno-prod">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="toggle_disponible_id" value="<?php echo (int)$p['id']; ?>">
                                    <input type="hidden" name="nuevo_estado_disp" value="<?php echo $disp ? 0 : 1; ?>">
                                    <button type="submit" class="btn-mini-prod <?php echo $disp ? 'btn-disp-off' : 'btn-disp-on'; ?>">
                                        <?php echo $disp ? ' Marcar Agotado' : 'Marcar Disponible'; ?>
                                    </button>
                                </form>

                                <form method="POST" style="display: inline;" onsubmit="return confirm('¿Eliminar este producto del catálogo?');">
                                    <input type="hidden" name="eliminar_producto_id" value="<?php echo (int)$p['id']; ?>">
                                    <button type="submit" class="btn-mini-prod btn-del-prod">
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        <?php elseif ($disp): ?>
                            <?php 
                                $telWaDueno = preg_replace('/[^0-9]/', '', (string)($tienda['telefono_whatsapp'] ?? ''));
                                if (strlen($telWaDueno) === 8) {
                                    $telWaDueno = '502' . $telWaDueno;
                                }
                                $msgPedidoProd = "Hola, me interesa pedir *" . $p['nombre_producto'] . "* (Q." . number_format((float)$p['precio'], 2) . ") de tu tienda *" . $tienda['nombre_tienda'] . "* en Villas Turín.";
                            ?>
                            <button type="button" 
                                    class="btn-pedir-wa-prod btn-abrir-whatsapp-prod"
                                    data-telefono="<?php echo htmlspecialchars($telWaDueno, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-mensaje="<?php echo htmlspecialchars($msgPedidoProd, ENT_QUOTES, 'UTF-8'); ?>"
                                    style="border: none; cursor: pointer;">
                                Pedir por WhatsApp
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1 / -1; background: #fff; padding: 22px; border-radius: 12px; text-align: center; color: #666; border: 1px solid #d5dfd2;">
                <?php echo $esDueno ? 'Aún no has agregado productos. Toca <strong>Agregar Producto o Servicio</strong> arriba para empezar.' : 'Esta tienda aún no tiene productos publicados.'; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($esDueno): ?>
<div id="modalNuevoProducto" class="modal-prod-overlay">
    <div class="modal-prod-card">
        <h3 style="margin: 0 0 12px 0; color: #253022; font-size: 17px; text-align: center;">Agregar al Catálogo</h3>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="agregar_producto_tienda" value="1">

            <div class="campo-prod">
                <label>Nombre del producto o servicio *</label>
                <input type="text" name="nombre_producto" required maxlength="120" placeholder="Ej: Pastel de tres leches">
            </div>

            <div class="campo-prod">
                <label>Precio (Q.) *</label>
                <input type="number" step="0.01" min="0" name="precio_producto" required placeholder="0.00">
            </div>

            <div class="campo-prod">
                <label>Descripción / Detalles</label>
                <textarea name="descripcion_producto" rows="2" placeholder="Tamaño, sabor, ingredientes o condiciones..."></textarea>
            </div>

            <div class="campo-prod">
                <label>Fotografía del producto (opcional)</label>
                <label for="inpImgProducto" id="lblImgProducto" style="display: flex; align-items: center; justify-content: center; gap: 8px; padding: 11px; border: 2px dashed #253022; border-radius: 8px; background: #f6f8f5; color: #253022; font-weight: bold; font-size: 13px; cursor: pointer;">
                    Seleccionar foto del producto...
                </label>
                <input type="file" name="imagen_producto" id="inpImgProducto" accept="image/*" style="display: none;" onchange="if(this.files && this.files[0]){ const l=document.getElementById('lblImgProducto'); l.textContent=' '+this.files[0].name; l.style.borderColor='#1e7e34'; l.style.background='#e6f4ea'; }">
            </div>


            <div style="display: flex; gap: 10px; margin-top: 14px;">
                <button type="button" id="btnCerrarModalProd" style="flex: 1; background: #e9e4da; color: #333; border: none; padding: 10px; border-radius: 8px; font-weight: bold; cursor: pointer;">
                    Cancelar
                </button>
                <button type="submit" style="flex: 1.3; background: #253022; color: #fff; border: none; padding: 10px; border-radius: 8px; font-weight: bold; cursor: pointer;">
                    Guardar Producto
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div id="modalZoomProd" class="modal-prod-overlay" onclick="this.style.display='none'">
    <img id="imgZoomProd" src="" alt="Producto ampliado" style="max-width: 95%; max-height: 85vh; border-radius: 12px; box-shadow: 0 8px 25px rgba(0,0,0,0.5);">
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalProd = document.getElementById('modalNuevoProducto');
    const btnAbrirProd = document.getElementById('btnAbrirModalProducto');
    const btnCerrarProd = document.getElementById('btnCerrarModalProd');

    if (btnAbrirProd && modalProd) {
        btnAbrirProd.addEventListener('click', () => { modalProd.style.display = 'flex'; });
    }
    if (btnCerrarProd && modalProd) {
        btnCerrarProd.addEventListener('click', () => { modalProd.style.display = 'none'; });
    }
    if (modalProd) {
        modalProd.addEventListener('click', (e) => { if (e.target === modalProd) modalProd.style.display = 'none'; });
    }

    // Zoom en foto de producto
    const modalZoom = document.getElementById('modalZoomProd');
    const imgZoom = document.getElementById('imgZoomProd');
    document.querySelectorAll('.btn-zoom-prod').forEach(img => {
        img.addEventListener('click', function() {
            const src = this.getAttribute('data-src');
            if (src && modalZoom && imgZoom) {
                imgZoom.src = src;
                modalZoom.style.display = 'flex';
            }
        });
    });

    // Notificaciones Toast
    const toast = document.getElementById('contenedor-notificaciones');
    function mostrarToastTienda(msg, tipo) {
        if (!toast || !msg) return;
        toast.textContent = msg;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => { toast.classList.remove('mostrar'); }, 4000);
    }

    <?php 
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (isset($_SESSION['notificacion_exito'])): 
        $mEx = $_SESSION['notificacion_exito']; unset($_SESSION['notificacion_exito']); ?>
        mostrarToastTienda(<?php echo json_encode($mEx); ?>, 'exito');
    <?php endif; ?>
    <?php if (isset($_SESSION['notificacion_error'])): 
        $mEr = $_SESSION['notificacion_error']; unset($_SESSION['notificacion_error']); ?>
        mostrarToastTienda(<?php echo json_encode($mEr); ?>, 'error');
    <?php endif; ?>
});
    document.querySelectorAll('.btn-abrir-whatsapp-prod').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            let tel = (this.getAttribute('data-telefono') || '').replace(/[^0-9]/g, '');
            if (tel.startsWith('00502')) tel = tel.substring(2);
            if (tel.length === 8) tel = '502' + tel;

            const msg = this.getAttribute('data-mensaje') || '';
            if (!tel || tel.length < 11) {
                mostrarToastTienda("Esta tienda no tiene un número de WhatsApp válido.", "error");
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
