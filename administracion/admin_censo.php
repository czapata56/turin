<?php 
include("template/header.php"); 

$queryVehiculos = "SELECT v.*, c.casa, c.eje,
                          (SELECT CONCAT(u.nombre, ' ', u.apellido) FROM usuarios u WHERE u.id_casa = c.id LIMIT 1) AS residente,
                          (SELECT u.telefono FROM usuarios u WHERE u.id_casa = c.id LIMIT 1) AS telefono
                   FROM vehiculos v
                   INNER JOIN casas c ON v.id_casa = c.id
                   ORDER BY c.eje ASC, c.casa ASC, v.id DESC";
$resVehiculos = mysqli_query($conexion, $queryVehiculos);
$listaVehiculos = array();
if ($resVehiculos) {
    while ($v = mysqli_fetch_assoc($resVehiculos)) $listaVehiculos[] = $v;
}

$queryMascotas = "SELECT m.*, c.casa, c.eje,
                         (SELECT CONCAT(u.nombre, ' ', u.apellido) FROM usuarios u WHERE u.id_casa = c.id LIMIT 1) AS residente,
                         (SELECT u.telefono FROM usuarios u WHERE u.id_casa = c.id LIMIT 1) AS telefono
                  FROM mascotas m
                  INNER JOIN casas c ON m.id_casa = c.id
                  ORDER BY c.eje ASC, c.casa ASC, m.id DESC";
$resMascotas = mysqli_query($conexion, $queryMascotas);
$listaMascotas = array();
if ($resMascotas) {
    while ($m = mysqli_fetch_assoc($resMascotas)) $listaMascotas[] = $m;
}
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu_admin.php">
            <img src="../images/regresar_cafe.png" alt="Volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Censo" />    
        <h2>Censo Vehículos y Mascotas</h2>
    </section>

    <div class="tabs-admin-cn">
        <button type="button" class="btn-tab-adm-cn activo" data-tab="vehiculos">
            Vehículos (<?php echo count($listaVehiculos); ?>)
        </button>
        <button type="button" class="btn-tab-adm-cn" data-tab="mascotas">
            Mascotas (<?php echo count($listaMascotas); ?>)
        </button>
    </div>

    <div id="panel-adm-vehiculos" class="panel-adm-cn visible">
        <div class="tabla-contenedor">
            <div class="contenedor-buscador-tabla" style="margin-bottom: 10px;">
                <input type="text" id="buscarVehiculoAdm" class="input-buscar-tabla" placeholder="Buscar por placa, marca, color, eje o casa...">
            </div>

            <div class="tabla-scroll-censo">
                <table>
                    <thead>
                        <tr>
                            <th>Placa / Vehículo</th>
                            <th>Casa / Propietario</th>
                            <th>Contactar</th>
                        </tr>
                    </thead>
                    <tbody id="bodyVehiculosAdm">
                        <?php if (count($listaVehiculos) > 0): ?>
                            <?php foreach ($listaVehiculos as $v): ?>
                                <?php 
                                    $telLimpio = preg_replace('/[^0-9]/', '', (string)($v['telefono'] ?? ''));
                                    if (strpos($telLimpio, '00502') === 0) $telLimpio = substr($telLimpio, 2);
                                    if (strlen($telLimpio) === 8) $telLimpio = '502' . $telLimpio;
                                    $msgWa = "Hola, le saludamos de Administración de Residencial Villas Turín respecto al vehículo placa " . $v['placa'] . " (" . $v['marca'] . " " . $v['color'] . ") registrado en Eje " . $v['eje'] . " - Casa #" . $v['casa'] . ".";
                                ?>
                                <tr class="fila-vehiculo-adm">
                                    <td>
                                        <span class="placa-adm-tag"><?php echo htmlspecialchars($v['placa'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <div style="font-size: 12px; font-weight: bold; color: #333;">
                                            <?php echo htmlspecialchars($v['marca'] . ($v['modelo'] ? ' ' . $v['modelo'] : ''), ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <small style="color: #666; font-size: 11px;">
                                            <?php echo htmlspecialchars($v['tipo'] . ' • ' . $v['color'], ENT_QUOTES, 'UTF-8'); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <strong>Eje <?php echo (int)$v['eje']; ?> - #<?php echo (int)$v['casa']; ?></strong>
                                        <br><small style="color: #555;"><?php echo htmlspecialchars($v['residente'] ?: 'Sin residente', ENT_QUOTES, 'UTF-8'); ?></small>
                                    </td>
                                    <td>
                                        <?php if ($telLimpio !== ''): ?>
                                            <button type="button" 
                                                    class="btn-wa-adm-cn btn-abrir-wa-censo" 
                                                    data-tel="<?php echo htmlspecialchars($telLimpio, ENT_QUOTES, 'UTF-8'); ?>" 
                                                    data-msg="<?php echo htmlspecialchars($msgWa, ENT_QUOTES, 'UTF-8'); ?>"
                                                    style="border: none; cursor: pointer;">
                                                WhatsApp
                                            </button>
                                        <?php else: ?>
                                            <span style="font-size: 11px; color: #999;">Sin tel.</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="vacioVehiculosAdm" style="display: none;">
                                <td colspan="3" style="text-align: center; color: #666; padding: 15px;">No se encontraron vehículos con esa búsqueda.</td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: #888; padding: 20px;">No hay vehículos registrados todavía.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="panel-adm-mascotas" class="panel-adm-cn">
        <div class="tabla-contenedor">
            <div class="contenedor-buscador-tabla" style="margin-bottom: 10px;">
                <input type="text" id="buscarMascotaAdm" class="input-buscar-tabla" placeholder="Buscar por nombre, especie, color, eje o casa...">
            </div>

            <div class="tabla-scroll-censo">
                <table>
                    <thead>
                        <tr>
                            <th>Mascota</th>
                            <th>Casa / Propietario</th>
                            <th>Contactar</th>
                        </tr>
                    </thead>
                    <tbody id="bodyMascotasAdm">
                        <?php if (count($listaMascotas) > 0): ?>
                            <?php foreach ($listaMascotas as $m): ?>
                                <?php 
                                    $fotoM = trim((string)($m['foto'] ?? ''));
                                    $rutaFotoM = ($fotoM !== '' && file_exists("../images/mascotas/" . $fotoM))
                                        ? "../images/mascotas/" . rawurlencode($fotoM)
                                        : "../images/perfil_cafe.png";

                                    $telLimpio = preg_replace('/[^0-9]/', '', (string)($m['telefono'] ?? ''));
                                    if (strpos($telLimpio, '00502') === 0) $telLimpio = substr($telLimpio, 2);
                                    if (strlen($telLimpio) === 8) $telLimpio = '502' . $telLimpio;
                                    $msgWa = "Hola, le saludamos de Administración de Residencial Villas Turín respecto a su mascota \"" . $m['nombre'] . "\" (" . $m['especie'] . " " . $m['color'] . ") de Eje " . $m['eje'] . " - Casa #" . $m['casa'] . ".";
                                ?>
                                <tr class="fila-mascota-adm">
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <img src="<?php echo $rutaFotoM; ?>" class="foto-mascota-adm" alt="Mascota">
                                            <div>
                                                <strong style="font-size: 13px; color: #5c3d28; display: block;">
                                                    <?php echo htmlspecialchars($m['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                                                </strong>
                                                <small style="color: #555; font-size: 11px; display: block;">
                                                    <?php echo htmlspecialchars($m['especie'] . ($m['raza'] ? ' (' . $m['raza'] . ')' : ''), ENT_QUOTES, 'UTF-8'); ?>
                                                </small>
                                                <small style="color: #777; font-size: 10px;">
                                                    Color: <?php echo htmlspecialchars($m['color'], ENT_QUOTES, 'UTF-8'); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong>Eje <?php echo (int)$m['eje']; ?> - #<?php echo (int)$m['casa']; ?></strong>
                                        <br><small style="color: #555;"><?php echo htmlspecialchars($m['residente'] ?: 'Sin residente', ENT_QUOTES, 'UTF-8'); ?></small>
                                    </td>
                                    <td>
                                        <?php if ($telLimpio !== ''): ?>
                                            <button type="button" 
                                                    class="btn-wa-adm-cn btn-abrir-wa-censo" 
                                                    data-tel="<?php echo htmlspecialchars($telLimpio, ENT_QUOTES, 'UTF-8'); ?>" 
                                                    data-msg="<?php echo htmlspecialchars($msgWa, ENT_QUOTES, 'UTF-8'); ?>"
                                                    style="border: none; cursor: pointer;">
                                                WhatsApp
                                            </button>
                                        <?php else: ?>
                                            <span style="font-size: 11px; color: #999;">Sin tel.</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="vacioMascotasAdm" style="display: none;">
                                <td colspan="3" style="text-align: center; color: #666; padding: 15px;">No se encontraron mascotas con esa búsqueda.</td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: #888; padding: 20px;">No hay mascotas registradas todavía.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div id="modalVisorFotoMascota" class="visor-comp-overlay">
    <div class="visor-comp-card" style="max-width: 560px;">
        <div class="visor-comp-header">
            <h5 id="tituloVisorMascota">Fotografía de Mascota</h5>
            <div class="visor-comp-acciones">
                <a id="btnDescargarFotoMascota" href="#" download class="btn-visor-comp-descargar">Descargar</a>
                <button type="button" id="btnCerrarFotoMascota" class="btn-visor-comp-cerrar" title="Cerrar">✖</button>
            </div>
        </div>
        <div id="cuerpoFotoMascota" class="visor-comp-body"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {

    const modalMascota = document.getElementById('modalVisorFotoMascota');
    const tituloMascota = document.getElementById('tituloVisorMascota');
    const cuerpoMascota = document.getElementById('cuerpoFotoMascota');
    const btnDescMascota = document.getElementById('btnDescargarFotoMascota');
    const btnCerrarMascota = document.getElementById('btnCerrarFotoMascota');

    const toast = document.getElementById('contenedor-notificaciones');

    function mostrarAvisoCenso(msg) {
        if (!toast) { alert(msg); return; }
        toast.textContent = msg;
        toast.className = 'notificacion-toast error mostrar';
        setTimeout(() => { toast.classList.remove('mostrar'); }, 3500);
    }

    const tabs = document.querySelectorAll('.btn-tab-adm-cn');
    const paneles = document.querySelectorAll('.panel-adm-cn');

    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            tabs.forEach(t => t.classList.remove('activo'));
            paneles.forEach(p => p.classList.remove('visible'));
            this.classList.add('activo');
            const objetivo = document.getElementById('panel-adm-' + this.getAttribute('data-tab'));
            if (objetivo) objetivo.classList.add('visible');
        });
    });


    const inputV = document.getElementById('buscarVehiculoAdm');
    const filasV = document.querySelectorAll('.fila-vehiculo-adm');
    const vacioV = document.getElementById('vacioVehiculosAdm');

    if (inputV && filasV.length > 0) {
        inputV.addEventListener('keyup', function() {
            const filtro = this.value.toLowerCase().trim();
            let visibles = 0;
            filasV.forEach(f => {
                const ok = f.textContent.toLowerCase().includes(filtro);
                f.style.display = ok ? '' : 'none';
                if (ok) visibles++;
            });
            if (vacioV) vacioV.style.display = (visibles === 0 && filtro !== '') ? '' : 'none';
        });
    }

    const inputM = document.getElementById('buscarMascotaAdm');
    const filasM = document.querySelectorAll('.fila-mascota-adm');
    const vacioM = document.getElementById('vacioMascotasAdm');

    if (inputM && filasM.length > 0) {
        inputM.addEventListener('keyup', function() {
            const filtro = this.value.toLowerCase().trim();
            let visibles = 0;
            filasM.forEach(f => {
                const ok = f.textContent.toLowerCase().includes(filtro);
                f.style.display = ok ? '' : 'none';
                if (ok) visibles++;
            });
            if (vacioM) vacioM.style.display = (visibles === 0 && filtro !== '') ? '' : 'none';
        });
    }

    document.querySelectorAll('.btn-abrir-wa-censo').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            let tel = (this.getAttribute('data-tel') || '').replace(/[^0-9]/g, '');
            if (tel.startsWith('00502')) tel = tel.substring(2);
            if (tel.length === 8) tel = '502' + tel;

            if (!tel || tel.length < 11) {
                mostrarAvisoCenso('Esta casa no tiene un teléfono válido de 8 dígitos registrado.');
                return;
            }

            const msg = encodeURIComponent(this.getAttribute('data-msg') || '');
            window.location.href = `whatsapp://send?phone=${tel}&text=${msg}`;
        });
    });

    function abrirModalMascota(src, titulo) {
        if (!modalMascota || !cuerpoMascota || !src) return;
        if (tituloMascota) tituloMascota.textContent = titulo || 'Fotografía de Mascota';
        if (btnDescMascota) btnDescMascota.href = src;
        
        cuerpoMascota.innerHTML = '';
        const img = document.createElement('img');
        img.src = src;
        img.alt = titulo || 'Mascota';
        cuerpoMascota.appendChild(img);

        modalMascota.style.display = 'flex';
    }

    function cerrarModalMascota() {
        if (!modalMascota) return;
        modalMascota.style.display = 'none';
        if (cuerpoMascota) cuerpoMascota.innerHTML = '';
    }

    document.querySelectorAll('.foto-mascota, img[src*="imgup/"], img[src*="mascota"]').forEach(img => {
        img.style.cursor = 'zoom-in';
        img.title = 'Toca para ampliar foto';
        img.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const src = this.getAttribute('data-full') || this.getAttribute('src');
            const nombre = this.getAttribute('alt') || 'Fotografía de Mascota';
            abrirModalMascota(src, nombre);
        });
    });

    if (btnCerrarMascota) btnCerrarMascota.addEventListener('click', cerrarModalMascota);
    if (modalMascota) {
        modalMascota.addEventListener('click', function(e) {
            if (e.target === modalMascota) cerrarModalMascota();
        });
    }
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
