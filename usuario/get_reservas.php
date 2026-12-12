<?php
include("../db/db.php");
$amenidad_id = intval($_GET['amenidad_id']);

$query = "SELECT fecha_reserva, hora_inicio, hora_fin FROM reservas 
          WHERE amenidad_id = $amenidad_id AND estado = 'Confirmado' OR estado = 'Pendiente de Autorizacion' OR estado = 'Por pagar'";
$resultado = mysqli_query($conexion, $query);

$reservas = [];
while($row = mysqli_fetch_assoc($resultado)) {

    $reservas[] = [
        'start' => $row['fecha_reserva'] . 'T' . $row['hora_inicio'],
        'end'   => $row['fecha_reserva'] . 'T' . $row['hora_fin']
    ];
}

header('Content-Type: application/json');
echo json_encode($reservas);
?>
