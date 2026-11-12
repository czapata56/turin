<?php
include ("../db/db.php");
if (!isset($_GET['id']) || empty($_GET['id'])) {
    exit("ID de reserva inválido.");
}

$id_reserva = intval($_GET['id']);

// 2. Consultas para extraer la información de la base de datos
$info = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT r.*, a.nombre AS lugar, u.nombre, u.apellido, c.casa FROM reservas r INNER JOIN amenidades a ON r.amenidad_id = a.id INNER JOIN usuarios u ON r.id_user = u.id LEFT JOIN casas c ON u.id_casa = c.id WHERE r.id = $id_reserva"));
$resCheck = mysqli_query($conexion, "SELECT * FROM inspecciones_reserva WHERE id_reserva = $id_reserva");

$pre = null; $post = null;
while($c = mysqli_fetch_assoc($resCheck)) {
    if($c['tipo_evento'] === 'PRE') $pre = $c;
    if($c['tipo_evento'] === 'POST') $post = $c;
}

$items = [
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
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Constancia de Inspección #<?php echo $id_reserva; ?></title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; color: #333; line-height: 1.5; padding: 30px; max-width: 800px; margin: 0 auto; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #8b5a16; padding-bottom: 15px; }
        .header h2 { color: #8b5a16; margin: 0; font-size: 1.6rem; }
        .header h3 { color: #555; margin: 5px 0 0 0; font-size: 1.1rem; font-weight: 500; }
        .meta-box { background: #f3efe9; padding: 20px; border-radius: 8px; margin-bottom: 25px; font-size: 0.95rem; border: 1px solid #e8e2d5; }
        .meta-box p { margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 0.95rem; }
        th { background-color: #8b5a16; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #e8e2d5; }
        .text-center { text-align: center; font-weight: bold; }
        .si { color: #28a745; }
        .no { color: #dc3545; }
        
        /* Estilos especiales que ocultan elementos innecesarios al momento de imprimir o guardar como PDF */
        @media print {
            body { padding: 0; }
            .btn-imprimir { display: none; }
        }
    </style>
</head>
<body>

    <!-- Botón flotante para activar la impresión manual si el auto-open se bloquea -->
    <div class="btn-imprimir" style="text-align: right; margin-bottom: 20px;">
        <button onclick="window.print()" style="background-color: #8b5a16; color: white; border: none; padding: 10px 20px; border-radius: 5px; font-weight: bold; cursor: pointer;">
            🖨️ Imprimir / Guardar PDF
        </button>
    </div>

    <div class="header">
        <h2>CONDOMINIO RESIDENCIAL</h2>
        <h3>Constancia de Inspección de Amenidades</h3>
    </div>
    
    <div class="meta-box">
        <p><strong>Código de Reserva:</strong> #<?php echo $id_reserva; ?></p>
        <p><strong>Vecino Asignado:</strong> <?php echo htmlspecialchars($info['nombre'] . ' ' . $info['apellido']); ?> (Casa #<?php echo htmlspecialchars($info['casa'] ?? 'S/N'); ?>)</p>
        <p><strong>Espacio / Amenidad:</strong> <?php echo htmlspecialchars($info['lugar']); ?></p>
        <p style="margin-top: 12px; color: #28a745;"><strong>📅 Horario de Entrada (PRE):</strong> <?php echo $pre ? date("d/m/Y H:i", strtotime($pre['creado_el'])) : 'No registrado'; ?></p>
        <p style="color: #dc3545;"><strong>📅 Horario de Salida (POST):</strong> <?php echo $post ? date("d/m/Y H:i", strtotime($post['creado_el'])) : 'No registrado'; ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Características Evaluadas</th>
                <th class="text-center">Pre-Evento (Entrega)</th>
                <th class="text-center">Post-Evento (Cierre)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($items as $key => $label): ?>
            <tr>
                <td><?php echo $label; ?></td>
                <td class="text-center <?php echo ($pre && $pre[$key] == 1) ? 'si' : 'no'; ?>">
                    <?php echo ($pre && $pre[$key] == 1) ? "SÍ" : "NO"; ?>
                </td>
                <td class="text-center <?php echo ($post && $post[$key] == 1) ? 'si' : 'no'; ?>">
                    <?php echo ($post && $post[$key] == 1) ? "SÍ" : "NO"; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- 3. SCRIPT MÁGICO: Abre automáticamente la ventana de guardado/impresión del sistema al cargar 
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                window.print();
            }, 500);
        });
    </script>-->
</body>
</html>