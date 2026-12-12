<?php 
include("template/header.php"); 

$iduser = intval($iduser);

$stmtUser = $conexion->prepare(
    "SELECT u.id_casa, c.casa, c.eje 
     FROM usuarios u 
     LEFT JOIN casas c ON u.id_casa = c.id 
     WHERE u.id = ? LIMIT 1"
);
$stmtUser->bind_param("i", $iduser);
$stmtUser->execute();
$datosUser = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

$id_casa_usuario = isset($datosUser['id_casa']) ? intval($datosUser['id_casa']) : 0;

function guardarFotoMascota($file, $carpeta) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > 10 * 1024 * 1024) return false;

    $tmp = $file['tmp_name'];
    $info = @getimagesize($tmp);
    if ($info === false) return false;

    switch ($info['mime']) {
        case 'image/jpeg': $origen = @imagecreatefromjpeg($tmp); break;
        case 'image/png':  $origen = @imagecreatefrompng($tmp); break;
        case 'image/webp': $origen = @imagecreatefromwebp($tmp); break;
        default: return false;
    }
    if (!$origen) return false;

    if (!file_exists($carpeta)) mkdir($carpeta, 0755, true);

    $ancho = imagesx($origen);
    $alto = imagesy($origen);
    $maxAncho = 600;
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

    $nombreFinal = uniqid("mascota_", true) . ".jpg";
    $ok = imagejpeg($lienzo, $carpeta . $nombreFinal, 82);
    imagedestroy($origen);
    imagedestroy($lienzo);

    return $ok ? $nombreFinal : false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_vehiculo'])) {
    if (session_status() === PHP_SESSION_NONE) session_start();

    $placa  = strtoupper(trim($_POST['placa'] ?? ''));
    $marca  = trim($_POST['marca'] ?? '');
    $modelo = trim($_POST['modelo'] ?? '');
    $color  = trim($_POST['color'] ?? '');
    $tipo   = trim($_POST['tipo'] ?? 'Automovil');

    if ($id_casa_usuario <= 0) {
        $_SESSION['notificacion_error'] = "No tienes una casa asignada.";
    } elseif ($placa === '' || $marca === '' || $color === '') {
        $_SESSION['notificacion_error'] = "Placa, marca y color son obligatorios.";
    } else {
        $stmtV = $conexion->prepare(
            "INSERT INTO vehiculos (id_casa, id_usuario, placa, marca, modelo, color, tipo) 
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmtV->bind_param("iisssss", $id_casa_usuario, $iduser, $placa, $marca, $modelo, $color, $tipo);
        if ($stmtV->execute()) {
            $_SESSION['notificacion_exito'] = "Vehículo $placa registrado en tu propiedad.";
        } else {
            $_SESSION['notificacion_error'] = "Error al guardar el vehículo.";
        }
        $stmtV->close();
    }
    header("Location: censo_hogar.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_mascota'])) {
    if (session_status() === PHP_SESSION_NONE) session_start();

    $nombre  = trim($_POST['nombre'] ?? '');
    $especie = trim($_POST['especie'] ?? 'Perro');
    $raza    = trim($_POST['raza'] ?? '');
    $color   = trim($_POST['color'] ?? '');

    if ($id_casa_usuario <= 0) {
        $_SESSION['notificacion_error'] = "No tienes una casa asignada.";
    } elseif ($nombre === '' || $color === '') {
        $_SESSION['notificacion_error'] = "Nombre y color de la mascota son obligatorios.";
    } else {
        $carpetaMascotas = "../images/mascotas/";
        $nombreFoto = null;
        $errorFoto = false;

        if (isset($_FILES['foto_mascota']) && $_FILES['foto_mascota']['error'] === UPLOAD_ERR_OK) {
            $resFoto = guardarFotoMascota($_FILES['foto_mascota'], $carpetaMascotas);
            if ($resFoto === false) {
                $errorFoto = true;
            } else {
                $nombreFoto = $resFoto;
            }
        }

        if ($errorFoto) {
            $_SESSION['notificacion_error'] = "La foto debe ser JPG, PNG o WEBP menor a 10 MB.";
        } else {
            $stmtM = $conexion->prepare(
                "INSERT INTO mascotas (id_casa, id_usuario, nombre, especie, raza, color, foto) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmtM->bind_param("iisssss", $id_casa_usuario, $iduser, $nombre, $especie, $raza, $color, $nombreFoto);
            if ($stmtM->execute()) {
                $_SESSION['notificacion_exito'] = "Mascota \"$nombre\" registrada con éxito.";
            } else {
                $_SESSION['notificacion_error'] = "Error al guardar la mascota.";
            }
            $stmtM->close();
        }
    }
    header("Location: censo_hogar.php");
    exit();
}

if (isset($_GET['del_vehiculo']) && !empty($_GET['del_vehiculo'])) {
    $idDelV = intval($_GET['del_vehiculo']);
    $stmtDelV = $conexion->prepare("DELETE FROM vehiculos WHERE id = ? AND id_casa = ?");
    $stmtDelV->bind_param("ii", $idDelV, $id_casa_usuario);
    if ($stmtDelV->execute()) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['notificacion_exito'] = "Vehículo eliminado del registro.";
    }
    $stmtDelV->close();
    header("Location: censo_hogar.php");
    exit();
}

if (isset($_GET['del_mascota']) && !empty($_GET['del_mascota'])) {
    $idDelM = intval($_GET['del_mascota']);
    $stmtSelM = $conexion->prepare("SELECT foto FROM mascotas WHERE id = ? AND id_casa = ? LIMIT 1");
    $stmtSelM->bind_param("ii", $idDelM, $id_casa_usuario);
    $stmtSelM->execute();
    $rowM = $stmtSelM->get_result()->fetch_assoc();
    $stmtSelM->close();

    if ($rowM) {
        if (!empty($rowM['foto']) && file_exists("../images/mascotas/" . basename($rowM['foto']))) {
            @unlink("../images/mascotas/" . basename($rowM['foto']));
        }
        $stmtDelM = $conexion->prepare("DELETE FROM mascotas WHERE id = ? AND id_casa = ?");
        $stmtDelM->bind_param("ii", $idDelM, $id_casa_usuario);
        $stmtDelM->execute();
        $stmtDelM->close();

        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['notificacion_exito'] = "🗑️ Mascota eliminada del registro.";
    }
    header("Location: censo_hogar.php");
    exit();
}

$misVehiculos = array();
$misMascotas = array();

if ($id_casa_usuario > 0) {
    $resV = mysqli_query($conexion, "SELECT * FROM vehiculos WHERE id_casa = $id_casa_usuario ORDER BY id DESC");
    if ($resV) {
        while ($v = mysqli_fetch_assoc($resV)) $misVehiculos[] = $v;
    }

    $resM = mysqli_query($conexion, "SELECT * FROM mascotas WHERE id_casa = $id_casa_usuario ORDER BY id DESC");
    if ($resM) {
        while ($m = mysqli_fetch_assoc($resM)) $misMascotas[] = $m;
    }
}
?>
<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu.php">
            <img src="../images/regresar.png" alt="Regresar" />
        </a>
        <img src="../images/casa_verde.png" alt="Censo" />
        <h2>Vehículos y Mascotas</h2>    
    </section>

    <div class="bloque-pagos">
        <?php if ($id_casa_usuario === 0): ?>
            <div class="box-censo-card" style="text-align: center; color: #666;">
                No tienes una propiedad asignada en el sistema. Comunícate con administración para registrar tus vehículos y mascotas.
            </div>
        <?php else: ?>
            <div class="tabs-censo">
                <button type="button" class="tab-btn-cn activa" data-tab="vehiculos">Vehículos (<?php echo count($misVehiculos); ?>)</button>
                <button type="button" class="tab-btn-cn" data-tab="mascotas">Mascotas (<?php echo count($misMascotas); ?>)</button>
            </div>

            <!-- PANEL 1: VEHÍCULOS -->
            <div id="panel-vehiculos" class="panel-cn visible">
                <div class="box-censo-card">
                    <h3>Registrar Vehículo Autorizado</h3>
                    <form method="POST" class="form-censo-submit">
                        <div class="grid-2-cn">
                            <div>
                                <label class="lbl-cn" for="v_placa">Número de Placa:</label>
                                <input type="text" id="v_placa" name="placa" class="inp-cn" placeholder="Ej: P-123ABC" style="text-transform: uppercase;" required>
                            </div>
                            <div>
                                <label class="lbl-cn" for="v_tipo">Tipo:</label>
                                <select id="v_tipo" name="tipo" class="inp-cn" required>
                                    <option value="Automovil">Automóvil</option>
                                    <option value="Camioneta">Camioneta / SUV</option>
                                    <option value="Pick-up">Pick-up</option>
                                    <option value="Motocicleta">Motocicleta</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid-2-cn">
                            <div>
                                <label class="lbl-cn" for="v_marca">Marca:</label>
                                <input type="text" id="v_marca" name="marca" class="inp-cn" placeholder="Ej: Toyota" required>
                            </div>
                            <div>
                                <label class="lbl-cn" for="v_modelo">Línea / Modelo:</label>
                                <input type="text" id="v_modelo" name="modelo" class="inp-cn" placeholder="Ej: Yaris 2020">
                            </div>
                        </div>

                        <label class="lbl-cn" for="v_color">Color:</label>
                        <input type="text" id="v_color" name="color" class="inp-cn" placeholder="Ej: Gris oscuro" required>

                        <button type="submit" name="registrar_vehiculo" class="btn-guardar-cn">
                            Agregar Vehículo
                        </button>
                    </form>
                </div>

                <div class="box-censo-card">
                    <h3>Vehículos de Mi Propiedad</h3>
                    <div class="censo_contenedor">
                    <?php if (count($misVehiculos) > 0): ?>
                        <?php foreach ($misVehiculos as $v): ?>
                            <div class="item-registrado">
                                <div>
                                    <span class="placa-badge"><?php echo htmlspecialchars($v['placa'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <div style="font-size: 13px; font-weight: bold; color: #253022;">
                                        <?php echo htmlspecialchars($v['marca'] . ($v['modelo'] ? ' ' . $v['modelo'] : ''), ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: 12px; color: #666;">
                                        <?php echo htmlspecialchars($v['tipo'] . ' • Color ' . $v['color'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </div>
                                <button type="button"
                                        class="btn-del-cn btn-abrir-del-cn"
                                        data-tipo="vehiculo"
                                        data-id="<?php echo (int)$v['id']; ?>"
                                        data-nombre="el vehículo placa <?php echo htmlspecialchars($v['placa'], ENT_QUOTES, 'UTF-8'); ?>">
                                    Eliminar
                                </button>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align: center; color: #888; font-size: 13px; margin: 10px 0;">
                            No tienes vehículos registrados todavía.
                        </p>
                    <?php endif; ?>
                </div>
                </div>
            </div>
            <div id="panel-mascotas" class="panel-cn">
                <div class="box-censo-card">
                    <h3>Registrar Mascota del Hogar</h3>
                    <form method="POST" enctype="multipart/form-data" class="form-censo-submit">
                        <div class="grid-2-cn">
                            <div>
                                <label class="lbl-cn" for="m_nombre">Nombre:</label>
                                <input type="text" id="m_nombre" name="nombre" class="inp-cn" placeholder="Ej: Max" required>
                            </div>
                            <div>
                                <label class="lbl-cn" for="m_especie">Especie:</label>
                                <select id="m_especie" name="especie" class="inp-cn" required>
                                    <option value="Perro">Perro</option>
                                    <option value="Gato">Gato</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid-2-cn">
                            <div>
                                <label class="lbl-cn" for="m_raza">Raza (opcional):</label>
                                <input type="text" id="m_raza" name="raza" class="inp-cn" placeholder="Ej: Labrador">
                            </div>
                            <div>
                                <label class="lbl-cn" for="m_color">Color:</label>
                                <input type="text" id="m_color" name="color" class="inp-cn" placeholder="Ej: Dorado" required>
                            </div>
                        </div>

                        <label class="lbl-cn">Fotografía (ayuda si se extravía):</label>
                        <label for="foto_mascota_inp" class="upload-foto-cn" id="boxUploadMascota">
                            <span id="txtUploadMascota">Toca aquí para subir foto de tu mascota</span>
                            <img id="previewFotoMascota" class="preview-foto-cn" alt="Vista previa">
                        </label>
                        <input type="file" name="foto_mascota" id="foto_mascota_inp" accept="image/*" style="display: none;">

                        <button type="submit" name="registrar_mascota" class="btn-guardar-cn">
                            Registrar Mascota
                        </button>
                    </form>
                </div>

                <div class="box-censo-card">
                    <h3>Mascotas de Mi Propiedad</h3>
                    <div class="censo_contenedor">
                    <?php if (count($misMascotas) > 0): ?>
                        <?php foreach ($misMascotas as $m): ?>
                            <?php 
                                $fotoM = trim((string)($m['foto'] ?? ''));
                                $rutaFotoM = ($fotoM !== '' && file_exists("../images/mascotas/" . $fotoM))
                                    ? "../images/mascotas/" . rawurlencode($fotoM)
                                    : "../images/perfil_verde.png";
                            ?>
                            <div class="item-registrado">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <img src="<?php echo $rutaFotoM; ?>" class="img-mascota-thumb" alt="Mascota">
                                    <div>
                                        <strong style="font-size: 14px; color: #253022; display: block;">
                                            <?php echo htmlspecialchars($m['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                                        </strong>
                                        <span style="font-size: 12px; color: #555; display: block;">
                                            <?php echo htmlspecialchars($m['especie'] . ($m['raza'] ? ' (' . $m['raza'] . ')' : ''), ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                        <span style="font-size: 11px; color: #777;">
                                            Color: <?php echo htmlspecialchars($m['color'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </div>
                                </div>
                                <button type="button"
                                        class="btn-del-cn btn-abrir-del-cn"
                                        data-tipo="mascota"
                                        data-id="<?php echo (int)$m['id']; ?>"
                                        data-nombre="a <?php echo htmlspecialchars($m['nombre'], ENT_QUOTES, 'UTF-8'); ?>">
                                    Eliminar
                                </button>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align: center; color: #888; font-size: 13px; margin: 10px 0;">
                            No tienes mascotas registradas todavía.
                        </p>
                    <?php endif; ?>
                </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="modalEliminarCenso" class="modal-confirm-overlay">
    <div class="modal-confirm-card">
        <span style="font-size: 32px; margin-bottom: 8px; display: block;">🗑️</span>
        <h3 style="margin: 0 0 6px 0; color: #253022; font-size: 17px;">¿Eliminar registro?</h3>
        <p id="textoModalCenso" style="margin: 0 0 18px 0; color: #555; font-size: 13px; line-height: 1.4;">Se quitará de tu propiedad.</p>
        <div style="display: flex; gap: 10px;">
            <button type="button" id="btnCancelarCenso" style="flex:1; background:#e9e4da; color:#333; border:none; padding:10px; border-radius:8px; font-weight:bold; cursor:pointer;">Cancelar</button>
            <a id="btnConfirmarCenso" href="#" style="flex:1; background:#dc3545; color:#fff; border:none; padding:10px; border-radius:8px; font-weight:bold; text-decoration:none; display:flex; align-items:center; justify-content:center;">Sí, eliminar</a>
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
        setTimeout(() => { toast.classList.remove('mostrar'); }, 4000);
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

    // Cambio de pestañas Vehículos / Mascotas
    const tabs = document.querySelectorAll('.tab-btn-cn');
    const paneles = document.querySelectorAll('.panel-cn');
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            tabs.forEach(t => t.classList.remove('activa'));
            paneles.forEach(p => p.classList.remove('visible'));
            this.classList.add('activa');
            const objetivo = document.getElementById('panel-' + this.getAttribute('data-tab'));
            if (objetivo) objetivo.classList.add('visible');
        });
    });

    // Vista previa de foto de mascota
    const inputFotoM = document.getElementById('foto_mascota_inp');
    const previewFotoM = document.getElementById('previewFotoMascota');
    const txtUploadM = document.getElementById('txtUploadMascota');
    const boxUploadM = document.getElementById('boxUploadMascota');

    if (inputFotoM && previewFotoM) {
        inputFotoM.addEventListener('change', function() {
            const archivo = this.files ? this.files.item(0) : null;
            if (archivo) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewFotoM.src = e.target.result;
                    previewFotoM.style.display = 'block';
                    txtUploadM.textContent = 'Foto seleccionada (toca para cambiar)';
                    boxUploadM.style.borderColor = '#31412D';
                    boxUploadM.style.background = '#eef8f0';
                };
                reader.readAsDataURL(archivo);
            }
        });
    }

    // Modal confirmar eliminación
    const modal = document.getElementById('modalEliminarCenso');
    const textoModal = document.getElementById('textoModalCenso');
    const btnCancelar = document.getElementById('btnCancelarCenso');
    const btnConfirmar = document.getElementById('btnConfirmarCenso');

    document.querySelectorAll('.btn-abrir-del-cn').forEach(btn => {
        btn.addEventListener('click', function() {
            const tipo = this.getAttribute('data-tipo');
            const id = this.getAttribute('data-id');
            const nombre = this.getAttribute('data-nombre');
            textoModal.textContent = `¿Seguro que deseas eliminar ${nombre}?`;
            btnConfirmar.href = (tipo === 'vehiculo')
                ? `censo_hogar.php?del_vehiculo=${id}`
                : `censo_hogar.php?del_mascota=${id}`;
            modal.style.display = 'flex';
        });
    });

    if (btnCancelar) btnCancelar.addEventListener('click', () => { modal.style.display = 'none'; });
    if (modal) modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });

    document.querySelectorAll('.form-censo-submit').forEach(form => {
        form.addEventListener('submit', () => {
            if (pantallaCarga) pantallaCarga.style.display = 'flex';
        });
    });
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
