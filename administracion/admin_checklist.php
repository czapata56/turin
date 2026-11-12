<?php 
include("template/header.php"); 

// Validamos que venga el ID de la reserva por la URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_reservas_activas.php"); // Cambia por el nombre de tu archivo principal si varía
    exit();
}

$id_reserva = intval($_GET['id']);

// Opcional: Puedes hacer una consulta rápida aquí si quieres mostrar el nombre del vecino en el encabezado
$queryInfo = "SELECT r.*, u.nombre, u.apellido FROM reservas r 
              INNER JOIN usuarios u ON r.id_user = u.id WHERE r.id = $id_reserva";
$resInfo = mysqli_query($conexion, $queryInfo);
$info = mysqli_fetch_assoc($resInfo);
?>

<div class="contenido_sub">
    <!-- Encabezado de navegación idéntico a tu estilo -->
    <section class="titulo">
        <a class="regresar" href="javascript:history.back()">
            <img src="../images/regresar_cafe.png" alt="volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="checklist" />    
        <h2>Control Pre-Evento</h2>
    </section>

    <div class="box-container" style="max-width: 500px; margin: 0 auto; padding: 15px;">
        
        <div style="background-color: #f3efe9; border-radius: 15px; padding: 20px;">
            <h4 style="color: #8b5a16; font-size: 1.1rem; margin-bottom: 5px; font-weight: bold;">
                Reserva #<?php echo $id_reserva; ?>
            </h4>
            <p style="font-size: 0.9rem; color: #5d5345; margin-bottom: 20px;">
                Vecino: <strong><?php echo htmlspecialchars(($info['nombre'] ?? '') . " " . ($info['apellido'] ?? '')); ?></strong>
            </p>

            <!-- Formulario de Inspección Física -->
            <form method="POST" action="admin_procesar_checklist.php">
                <input type="hidden" name="id_reserva" value="<?php echo $id_reserva; ?>">

                <p style="font-weight: bold; color: #8b5a16; margin-bottom: 15px; font-size: 0.85rem; border-bottom: 1px solid #e2dacb; padding-bottom: 5px; text-transform: uppercase;">
                    CARACTERÍSTICAS A EVALUAR (PRE EVENTO)
                </p>

                <!-- Estilos en línea para asegurar correcta visualización móvil -->
                <style>
                    .chk-fila { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; background: #fff; padding: 10px; border-radius: 8px; border: 1px solid #e8e2d5; }
                    .chk-fila input[type="checkbox"] { transform: scale(1.3); cursor: pointer; }
                    .chk-fila label { margin: 0; font-size: 0.9rem; color: #4a4238; cursor: pointer; flex: 1; font-weight: 500; }
                </style>

                <!-- Ítems extraídos rigurosamente de tu hoja impresa -->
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

                <div class="chk-fila" style="margin-top: 20px;">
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

                <div class="chk-fila" style="margin-top: 20px;">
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

                <div class="chk-fila" style="margin-top: 20px;">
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

                <!-- Botón de Envío y Activación Automática -->
                <button type="submit" class="btn-gestionar-reserva" style="background-color: #28a745; color: white; width: 100%; border: none; padding: 12px; font-size: 0.95rem; border-radius: 8px; font-weight: bold; margin-top: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); cursor: pointer;">
                    💾 Guardar y Pasar En Curso
                </button>
            </form>
        </div>

    </div>
</div>

<?php include("template/footer.php"); ?>
