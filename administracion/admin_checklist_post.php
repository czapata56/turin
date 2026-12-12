<?php 
include("template/header.php"); 

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_reservas_acep.php");
    exit();
}

$id_reserva = intval($_GET['id']);

$stmtInfo = $conexion->prepare(
    "SELECT r.*, u.nombre, u.apellido 
     FROM reservas r 
     INNER JOIN usuarios u ON r.id_user = u.id 
     WHERE r.id = ? LIMIT 1"
);
$stmtInfo->bind_param("i", $id_reserva);
$stmtInfo->execute();
$info = $stmtInfo->get_result()->fetch_assoc();
$stmtInfo->close();
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_reservas_acep.php">
            <img src="../images/regresar_cafe.png" alt="volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="checklist" />    
        <h2>Control Post-Evento</h2>
    </section>

    <div class="box-container" style="max-width: 500px; margin: 0 auto;">
        <div style="background-color: var(--color-beige); border-radius: .5rem; padding: 20px;">
            <h4 style="color: var(--color-cafe); font-size: 12px; margin-bottom: 5px; font-weight: bold; margin-top: -7px;">
                Cierre de Reserva #<?php echo $id_reserva; ?>
            </h4>
            <p style="font-size: 10px; color: var(--color-cafe); margin-bottom: 5px;">
                Vecino: <strong><?php echo htmlspecialchars(($info['nombre'] ?? '') . " " . ($info['apellido'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong>
            </p>

            <form method="POST" action="admin_procesar_checklist.php" id="formChecklistPreEvento">
                <input type="hidden" name="id_reserva" value="<?php echo $id_reserva; ?>">
                <input type="hidden" name="firma_base64" id="firma_base64">

                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="b_damas_limpio" id="i1">
                    <label for="i1">Baños damas limpio?</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="b_damas_papel" id="i2">
                    <label for="i2">Papel higiénico? (Damas)</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="b_damas_funciona" id="i3">
                    <label for="i3">Funciona baño damas?</label>
                </div>

                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="b_caballeros_limpio" id="i4">
                    <label for="i4">Baño caballeros limpio?</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="b_caballeros_papel" id="i5">
                    <label for="i5">Papel higiénico? (Caballeros)</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="b_caballeros_funciona" id="i6">
                    <label for="i6">Funciona baño de caballeros?</label>
                </div>

                <div class="chk-fila"">
                    <input type="checkbox" name="inspeccion[]" value="lavamanos_limpios" id="i7">
                    <label for="i7">Lavamanos limpios?</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="lavamanos_funcionando" id="i8">
                    <label for="i8">Lavamanos funcionando?</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="lavamanos_buen_estado" id="i9">
                    <label for="i9">Lavamanos en buen estado?</label>
                </div>

                <div class="chk-fila"">
                    <input type="checkbox" name="inspeccion[]" value="dispensadores_jabon" id="i10">
                    <label for="i10">Dispensadores jabón en buen estado?</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="hay_jabon" id="i11">
                    <label for="i11">Hay jabón para manos?</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="dispensadores_papel" id="i12">
                    <label for="i12">Dispensadores papel en buen estado?</label>
                </div>

                <div class="caja-firma-wrapper">
                    <div class="header-firma">
                        <span>Firma de Conformidad</span>
                        <button type="button" id="btnLimpiarFirma" class="btn-limpiar-firma">Limpiar</button>
                    </div>
                    <canvas id="canvasFirma" class="canvas-firma"></canvas>
                    <small style="display: block; text-align: center; color: #777; font-size: 11px; margin-top: 5px;">
                        Firme con el dedo o puntero dentro del recuadro
                    </small>
                </div>

                <button type="submit" class="btn-gestionar-reserva" style="background-color: var(--color-cafe); color: white; width: 100%; border: none; padding: 13px; font-size: 10px; border-radius: 8px; font-weight: bold; margin-top: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); cursor: pointer;">
                    Finalizar
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const canvas = document.getElementById('canvasFirmaPost');
    const ctx = canvas.getContext('2d');
    const btnLimpiar = document.getElementById('btnLimpiarFirmaPost');
    const form = document.getElementById('formChecklistPostEvento');
    const inputFirma = document.getElementById('firma_post_base64');
    const toast = document.getElementById('contenedor-notificaciones');

    let dibujando = false;
    let tieneTrazos = false;

    function ajustarResolucionCanvas() {
        const rect = canvas.getBoundingClientRect();
        canvas.width = rect.width;
        canvas.height = rect.height;
        ctx.strokeStyle = '#222222';
        ctx.lineWidth = 2.5;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
    }

    ajustarResolucionCanvas();
    window.addEventListener('resize', function() {
        if (!tieneTrazos) ajustarResolucionCanvas();
    });

    function obtenerPosicion(e) {
        const rect = canvas.getBoundingClientRect();
        const punto = (e.touches && e.touches.length > 0) ? e.touches : e;
        return {
            x: punto.clientX - rect.left,
            y: punto.clientY - rect.top
        };
    }

    function iniciarTrazo(e) {
        dibujando = true;
        tieneTrazos = true;
        const pos = obtenerPosicion(e);
        ctx.beginPath();
        ctx.moveTo(pos.x, pos.y);
    }

    function moverTrazo(e) {
        if (!dibujando) return;
        e.preventDefault();
        const pos = obtenerPosicion(e);
        ctx.lineTo(pos.x, pos.y);
        ctx.stroke();
    }

    function terminarTrazo() {
        dibujando = false;
    }

    canvas.addEventListener('mousedown', iniciarTrazo);
    canvas.addEventListener('mousemove', moverTrazo);
    window.addEventListener('mouseup', terminarTrazo);

    canvas.addEventListener('touchstart', iniciarTrazo, { passive: false });
    canvas.addEventListener('touchmove', moverTrazo, { passive: false });
    canvas.addEventListener('touchend', terminarTrazo);

    btnLimpiar.addEventListener('click', function() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        tieneTrazos = false;
        inputFirma.value = '';
    });

    form.addEventListener('submit', function(e) {
        if (!tieneTrazos) {
            e.preventDefault();
            if (toast) {
                toast.textContent = 'Por favor firma en el recuadro antes de finalizar.';
                toast.className = 'notificacion-toast error mostrar';
                setTimeout(() => { toast.classList.remove('mostrar'); }, 3500);
            } else {
                alert('Por favor firma en el recuadro antes de finalizar.');
            }
            return;
        }
        inputFirma.value = canvas.toDataURL('image/png');
    });
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
