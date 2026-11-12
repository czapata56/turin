<?php
session_start();
include("../db/db.php"); 

$iduser = isset($_SESSION['iduser']) ? intval($_SESSION['iduser']) : (isset($_SESSION['id']) ? intval($_SESSION['id']) : 0);

header('Content-Type: application/json');

if ($iduser === 0) {
    echo json_encode(['status' => 'error', 'message' => '❌ Sesión expirada. Por favor vuelve a iniciar sesión.']);
    exit();
}

if (!isset($_POST['amenidad_id']) || !isset($_POST['fecha']) || !isset($_POST['hora_inicio']) || !isset($_POST['hora_fin'])) {
    echo json_encode(['status' => 'error', 'message' => '⚠️ Faltan parámetros requeridos.']);
    exit();
}

$idAmenidad  = intval($_POST['amenidad_id']);
$fecha       = mysqli_real_escape_string($conexion, $_POST['fecha']);
$horaInicio  = mysqli_real_escape_string($conexion, $_POST['hora_inicio']);
$horaFin     = mysqli_real_escape_string($conexion, $_POST['hora_fin']);

$queryValidar = "SELECT id FROM reservas 
                 WHERE amenidad_id = $idAmenidad 
                 AND fecha_reserva = '$fecha' 
                 AND hora_inicio = '$horaInicio' 
                 AND hora_fin = '$horaFin' 
                 AND estado != 'Cancelado'";
$resValidar = mysqli_query($conexion, $queryValidar);

if (mysqli_num_rows($resValidar) > 0) {
    echo json_encode(['status' => 'error', 'message' => '❌ Este horario ya ha sido solicitado o reservado por alguien más.']);
    $conexion->close();
    exit();
}

$queryInsert = "INSERT INTO reservas (id, amenidad_id, fecha_reserva, hora_inicio, hora_fin, estado, id_user, id_estado_cobro) 
                VALUES (NULL, $idAmenidad, '$fecha', '$horaInicio', '$horaFin', 'Pendiente de Autorizacion', $iduser, NULL)";

if (mysqli_query($conexion, $queryInsert)) {
    
    $_SESSION['notificacion_exito'] = "Solicitud de reserva enviada con éxito. Quedará confirmada al liquidar la cuota.";

    echo json_encode([
        'status' => 'success', 
        'redirect' => 'reservas.php'
    ]);
} else {
    echo json_encode([
        'status' => 'error', 
        'message' => 'Error al procesar el registro: ' . mysqli_error($conexion)
    ]);
}

$conexion->close();
?>
