<?php 
include("template/header.php"); 

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_reservas_finalizadas.php");
    exit();
}

$id_reserva = intval($_GET['id']);

// 1. Consulta para obtener los datos generales de la reserva y el vecino
$queryInfo = "SELECT r.*, a.nombre AS lugar, u.nombre, u.apellido, c.casa, c.eje 
              FROM reservas r 
              INNER JOIN amenidades a ON r.amenidad_id = a.id
              INNER JOIN usuarios u ON r.id_user = u.id 
              LEFT JOIN casas c ON u.id_casa = c.id
              WHERE r.id = $id_reserva";
$resInfo = mysqli_query($conexion, $queryInfo);
$info = mysqli_fetch_assoc($resInfo);

// 2. Consulta para obtener las dos inspecciones guardadas
$queryChecklists = "SELECT * FROM inspecciones_reserva WHERE id_reserva = $id_reserva";
$resChecklists = mysqli_query($conexion, $queryChecklists);

$checklist_pre = null;
$checklist_post = null;

while ($chk = mysqli_fetch_assoc($resChecklists)) {
    if ($chk['tipo_evento'] === 'PRE') $checklist_pre = $chk;
    if ($chk['tipo_evento'] === 'POST') $checklist_post = $chk;
}

// Lista ordenada de los ítems de tu documento físico para mapearlos fácilmente
$items_evaluar = [
    'b_damas_limpio' => 'Baños damas limpio?',
    'b_damas_papel' => 'Papel higiénico? (Damas)',
    'b_damas_funciona' => 'Funciona baño damas?',
    'b_caballeros_limpio' => 'Baño caballeros limpio?',
    'b_caballeros_papel' => 'Papel higiénico? (Caballeros)',
    'b_caballeros_funciona' => 'Funciona baño de caballeros?',
    'lavamanos_limpios' => 'Lavamanos limpios?',
    'lavamanos_funcionando' => 'Lavamanos funcionando?',
    'lavamanos_buen_estado' => 'Lavamanos en buen estado?',
    'dispensadores_jabon' => 'Dispensadores jabón en buen estado?',
    'hay_jabon' => 'Hay jabón para manos?',
    'dispensadores_papel' => 'Dispensadores papel en buen estado?'
];
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_reservas_menu.php">
            <img src="../images/regresar_cafe.png" alt="volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="resumen" />    
        <h2>Resumen de Inspección</h2>
    </section>

    <div class="box-container" style="max-width: 700px; margin: 0 auto; padding: 15px;">
        
        <!-- Botón de descarga PDF -->
        <div style="text-align: right; margin-bottom: 15px;">
            <a href="generar_pdf_reserva.php?id=<?php echo $id_reserva; ?>" target="_blank" style="background-color: #d9534f; color: white; padding: 10px 16px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 8px;">
                📄 Descargar documento PDF
            </a>
        </div>

        <!-- Ficha de Datos Generales -->
        <div style="background-color: #f3efe9; border-radius: 12px; padding: 15px; margin-bottom: 20px; color: #5d5345; font-size: 0.95rem;">
            <p style="margin: 4px 0;"><strong>Vecino:</strong> <?php echo htmlspecialchars($info['nombre'] . ' ' . $info['apellido']); ?></p>
            <p style="margin: 4px 0;"><strong>Propiedad:</strong> Casa #<?php echo htmlspecialchars($info['casa'] ?? 'S/N'); ?> | Eje <?php echo htmlspecialchars($info['eje'] ?? 'S/N'); ?></p>
            <p style="margin: 4px 0;"><strong>Amenidad Usada:</strong> <?php echo htmlspecialchars($info['lugar']); ?></p>
            <hr style="border: 0; border-top: 1px solid #e2dacb; margin: 10px 0;">
            <p style="margin: 4px 0; color: #28a745;"><strong>📅 Entrega (PRE):</strong> <?php echo $checklist_pre ? date("d/m/Y H:i", strtotime($checklist_pre['creado_el'])) : 'No registrada'; ?></p>
            <p style="margin: 4px 0; color: #d9534f;"><strong>📅 Devolución (POST):</strong> <?php echo $checklist_post ? date("d/m/Y H:i", strtotime($checklist_post['creado_el'])) : 'No registrada'; ?></p>
        </div>

        <!-- Tabla Comparativa -->
        <div class="tabla-scrolls" style="background: white; border-radius: 12px; padding: 10px; border: 1px solid #e8e2d5;">
            <table class="tabla-movil-tarjeta" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                <thead>
                    <tr style="background-color: #8b5a16; color: white;">
                        <th style="padding: 10px;">Característica Evaluada</th>
                        <th style="padding: 10px; text-align: center;">Pre-Evento (Entrega)</th>
                        <th style="padding: 10px; text-align: center;">Post-Evento (Cierre)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items_evaluar as $campo => $label): ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 10px; font-weight: 500;"><?php echo $label; ?></td>
                            
                            <!-- Estado Pre -->
                            <td style="padding: 10px; text-align: center;">
                                <?php if ($checklist_pre): ?>
                                    <?php echo $checklist_pre[$campo] == 1 ? '<span style="color: green; font-weight: bold;">✔️ SÍ</span>' : '<span style="color: red; font-weight: bold;">❌ NO</span>'; ?>
                                <?php else: ?> - <?php endif; ?>
                            </td>

                            <!-- Estado Post -->
                            <td style="padding: 10px; text-align: center;">
                                <?php if ($checklist_post): ?>
                                    <?php echo $checklist_post[$campo] == 1 ? '<span style="color: green; font-weight: bold;">✔️ SÍ</span>' : '<span style="color: red; font-weight: bold;">❌ NO</span>'; ?>
                                <?php else: ?> - <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<?php include("template/footer.php"); ?>
