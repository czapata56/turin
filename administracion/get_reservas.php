<?php
include("../db/db.php");
$amenidad_id = intval($_GET['amenidad_id']);

// Modificación: Solo extrae los horarios cuyas solicitudes ya estén completamente 'Autorizadas'
$query = "SELECT start, end FROM reservas 
          WHERE amenidad_id = $amenidad_id AND estado = 'Autorizado'";
$resultado = mysqli_query($conexion, $query);

$reservas = [];
while($row = mysqli_fetch_assoc($resultado)) {
    $reservas[] = [
        'start' => $row['start'],
        'end' => $row['end']
    ];
}

header('Content-Type: application/json');
echo json_encode($reservas);
?>
