<?php 
include("template/header.php"); // Tu cabecera de estilos

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_reservas_acep.php");
    exit();
}

$id_reserva = intval($_GET['id']);

// Traemos la información básica del vecino para mostrarla en el encabezado
$queryInfo = "SELECT r.*, u.nombre, u.apellido FROM reservas r 
              INNER JOIN usuarios u ON r.id_user = u.id WHERE r.id = $id_reserva";
$resInfo = mysqli_query($conexion, $queryInfo);
$info = mysqli_fetch_assoc($resInfo);
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="javascript:history.back()">
            <img src="../images/regresar_cafe.png" alt="volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="checklist" />    
        <h2>Control Post-Evento</h2>
    </section>

    <div class="box-container" style="max-width: 500px; margin: 0 auto; padding: 15px;">
        
        <div style="background-color: #f3efe9; border-radius: 15px; padding: 20px;">
            <h4 style="color: #8b5a16; font-size: 1.1rem; margin-bottom: 5px; font-weight: bold;">
                Cierre de Reserva #<?php echo $id_reserva; ?>
            </h4>
            <p style="font-size: 0.9rem; color: #5d5345; margin-bottom: 20px;">
                Vecino: <strong><?php echo htmlspecialchars(($info['nombre'] ?? '') . " " . ($info['apellido'] ?? '')); ?></strong>
            </p>

            <!-- Formulario de Inspección de Salida -->
            <form method="POST" action="admin_procesar_checklist_post.php">
                <input type="hidden" name="id_reserva" value="<?php echo $id_reserva; ?>">

                <p style="font-weight: bold; color: #d9534f; margin-bottom: 15px; font-size: 0.85rem; border-bottom: 1px solid #e2dacb; padding-bottom: 5px; text-transform: uppercase;">
                    VERIFICACIÓN DE ENTREGA (POST EVENTO)
                </p>

                <style>
                    .chk-fila { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; background: #fff; padding: 10px; border-radius: 8px; border: 1px solid #e8e2d5; }
                    .chk-fila input[type="checkbox"] { transform: scale(1.3); cursor: pointer; }
                    .chk-fila label { margin: 0; font-size: 0.9rem; color: #4a4238; cursor: pointer; flex: 1; font-weight: 500; }
                </style>

                <!-- Mismos ítems exactos evaluados al recibir la amenidad -->
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="b_damas_limpio" id="out1">
                    <label for="out1">Baños damas limpio?</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="b_damas_papel" id="out2">
                    <label for="out2">Papel higiénico? (Damas)</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="b_damas_funciona" id="out3">
                    <label for="out3">Funciona baño damas?</label>
                </div>

                <div class="chk-fila" style="margin-top: 20px;">
                    <input type="checkbox" name="inspeccion[]" value="b_caballeros_limpio" id="out4">
                    <label for="out4">Baño caballeros limpio?</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="b_caballeros_papel" id="out5">
                    <label for="out5">Papel higiénico? (Caballeros)</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="b_caballeros_funciona" id="out6">
                    <label for="out6">Funciona baño de caballeros?</label>
                </div>

                <div class="chk-fila" style="margin-top: 20px;">
                    <input type="checkbox" name="inspeccion[]" value="lavamanos_limpios" id="out7">
                    <label for="out7">Lavamanos limpios?</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="lavamanos_funcionando" id="out8">
                    <label for="out8">Lavamanos funcionando?</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="lavamanos_buen_estado" id="out9">
                    <label for="out9">Lavamanos en buen estado?</label>
                </div>

                <div class="chk-fila" style="margin-top: 20px;">
                    <input type="checkbox" name="inspeccion[]" value="dispensadores_jabon" id="out10">
                    <label for="out10">Dispensadores jabón en buen estado?</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="hay_jabon" id="out11">
                    <label for="out11">Hay jabón para manos?</label>
                </div>
                <div class="chk-fila">
                    <input type="checkbox" name="inspeccion[]" value="dispensadores_papel" id="out12">
                    <label for="out12">Dispensadores papel en buen estado?</label>
                </div>

                <!-- Botón de guardado y cierre definitivo -->
                <button type="submit" class="btn-gestionar-reserva" style="background-color: #d9534f; color: white; width: 100%; border: none; padding: 12px; font-size: 0.95rem; border-radius: 8px; font-weight: bold; margin-top: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); cursor: pointer;">
                    💾 Guardar y Finalizar Evento
                </button>
            </form>
        </div>

    </div>
</div>

<?php include("template/footer.php"); ?>
