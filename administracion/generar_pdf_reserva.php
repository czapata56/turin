<?php
include("../db/db.php");
if (!isset($_GET['id']) || empty($_GET['id'])) {
    exit("ID de reserva inválido.");
}

$id_reserva = intval($_GET['id']);

$stmtInfo = $conexion->prepare(
    "SELECT r.*, a.nombre AS lugar, u.nombre, u.apellido, c.casa, c.eje 
     FROM reservas r 
     INNER JOIN amenidades a ON r.amenidad_id = a.id 
     INNER JOIN usuarios u ON r.id_user = u.id 
     LEFT JOIN casas c ON u.id_casa = c.id 
     WHERE r.id = ? LIMIT 1"
);
$stmtInfo->bind_param("i", $id_reserva);
$stmtInfo->execute();
$info = $stmtInfo->get_result()->fetch_assoc();
$stmtInfo->close();

$stmtCheck = $conexion->prepare("SELECT * FROM inspecciones_reserva WHERE id_reserva = ? ORDER BY id ASC");
$stmtCheck->bind_param("i", $id_reserva);
$stmtCheck->execute();
$resCheck = $stmtCheck->get_result();

$pre = null;
$post = null;
while ($c = $resCheck->fetch_assoc()) {
    if ($c['tipo_evento'] === 'PRE') $pre = $c;
    if ($c['tipo_evento'] === 'POST') $post = $c;
}
$stmtCheck->close();

$firmaPreFile  = ($pre && !empty($pre['firma'])) ? basename($pre['firma']) : '';
$firmaPostFile = ($post && !empty($post['firma'])) ? basename($post['firma']) : '';

$tieneFirmaPre  = ($firmaPreFile !== '' && file_exists("../images/firmas/" . $firmaPreFile));
$tieneFirmaPost = ($firmaPostFile !== '' && file_exists("../images/firmas/" . $firmaPostFile));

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
        @import url('https://fonts.googleapis.com/css2?family=Comfortaa:wght@300;400;500;600;700&display=swap');

        body { font-family: 'Comfortaa', cursive; color: #333; line-height: 1.5; padding: 30px; max-width: 800px; margin: 0 auto; }
        .header { text-align: center; margin-bottom: 24px; border-bottom: 3px solid #8D5E0B; padding-bottom: 12px; }
        .header h2 { color: #8D5E0B; margin: 0; font-size: 1rem; }
        .header h3 { color: #555; margin: 4px 0 0 0; font-size: 0.8rem; font-weight: 500; }
        .meta-box { background: #e6e3d6; padding: 16px 20px; border-radius: 8px; margin-bottom: 20px; font-size: 0.7rem; border: 1px solid #e8e2d5; }
        .meta-box p { margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 0.7rem; }
        th { background-color: #8D5E0B; color: white; padding: 10px 12px; text-align: left; }
        td { padding: 9px 12px; border-bottom: 1px solid #e8e2d5; }
        .text-center { text-align: center; font-weight: bold; }
        .si { color: #31412D; }
        .no { color: #31412D; }

        .firmas-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 28px;
            page-break-inside: avoid;
        }
        .firma-card {
            border: 1px solid #e6e3d6;
            background: #e6e3d6;
            border-radius: 8px;
            padding: 12px 15px;
            text-align: center;
        }
        .firma-img-box {
            height: 110px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 1px solid #8b5a16;
            margin-bottom: 8px;
        }
        .firma-img-box img {
            max-height: 100px;
            max-width: 100%;
            object-fit: contain;
        }
        .firma-vacia {
            color: #999;
            font-size: 0.6rem;
            font-style: italic;
        }
        .firma-titulo {
            font-weight: bold;
            color: #8D5E0B;
            font-size: 0.6rem;
            display: block;
        }
        .firma-sub {
            font-size: 0.78rem;
            color: #666;
        }

        @media print {
            body { padding: 10px; }
            .btn-imprimir { display: none; }
        }
    </style>
</head>
<body>

    <div class="header">
        <h2>RESIDENCIAL VILLAS TURÍN</h2>
        <h3>Constancia de Inspección de Amenidades</h3>
    </div>
    
    <div class="meta-box">
        <p><strong>Código de Reserva:</strong> #<?php echo $id_reserva; ?></p>
        <p><strong>Vecino Asignado:</strong> <?php echo htmlspecialchars(($info['nombre'] ?? '') . ' ' . ($info['apellido'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> (<?php echo !empty($info['eje']) ? 'Eje ' . (int)$info['eje'] . ' - ' : ''; ?>Casa #<?php echo htmlspecialchars($info['casa'] ?? 'S/N', ENT_QUOTES, 'UTF-8'); ?>)</p>
        <p><strong>Espacio / Amenidad:</strong> <?php echo htmlspecialchars($info['lugar'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
        <p style="margin-top: 10px; color: #31412D;"><strong>Horario de Entrada (PRE):</strong> <?php echo !empty($pre['creado_el']) ? date("d/m/Y H:i", strtotime($pre['creado_el'])) : 'No registrado'; ?></p>
        <p style="color: #8D5E0B;"><strong>Horario de Salida (POST):</strong> <?php echo !empty($post['creado_el']) ? date("d/m/Y H:i", strtotime($post['creado_el'])) : 'No registrado'; ?></p>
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

    <div class="firmas-grid">
        <div class="firma-card">
            <div class="firma-img-box">
                <?php if ($tieneFirmaPre): ?>
                    <img src="../images/firmas/<?php echo rawurlencode($firmaPreFile); ?>" alt="Firma Pre-Evento">
                <?php else: ?>
                    <span class="firma-vacia">Sin firma registrada</span>
                <?php endif; ?>
            </div>
            <span class="firma-titulo">Firma de Entrega (Pre-Evento)</span>
            <span class="firma-sub"><?php echo htmlspecialchars(($info['nombre'] ?? '') . ' ' . ($info['apellido'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
        </div>

        <div class="firma-card">
            <div class="firma-img-box">
                <?php if ($tieneFirmaPost): ?>
                    <img src="../images/firmas/<?php echo rawurlencode($firmaPostFile); ?>" alt="Firma Post-Evento">
                <?php else: ?>
                    <span class="firma-vacia">Pendiente de cierre</span>
                <?php endif; ?>
            </div>
            <span class="firma-titulo">Firma de Devolución (Post-Evento)</span>
            <span class="firma-sub"><?php echo htmlspecialchars(($info['nombre'] ?? '') . ' ' . ($info['apellido'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    </div>

</body>
</html>
