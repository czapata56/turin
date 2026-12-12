<?php
session_start();
require_once "db/db.php";

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario']) || $_SESSION['usuario'] !== "ok" || !isset($_SESSION['iduser'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$iduser = (int)$_SESSION['iduser'];
$rol = strtolower(trim((string)($_SESSION['rol'] ?? 'user')));

// NUEVO: Si el administrador pide la lista completa de chats (para la bandeja en tiempo real)
if ($rol === 'admin' && isset($_GET['accion']) && $_GET['accion'] === 'lista') {
    $sqlLista = "SELECT c.id AS id_casa, c.casa, c.eje,
                   (SELECT mensaje FROM mensajes_chat WHERE id_casa = c.id ORDER BY id DESC LIMIT 1) AS ultimo_msg,
                   (SELECT DATE_FORMAT(fecha_envio, '%d/%m %H:%i') FROM mensajes_chat WHERE id_casa = c.id ORDER BY id DESC LIMIT 1) AS ultima_fecha,
                   (SELECT COUNT(*) FROM mensajes_chat WHERE id_casa = c.id AND rol_emisor = 'user' AND leido = 0) AS sin_leer
            FROM casas c
            ORDER BY sin_leer DESC, (SELECT MAX(id) FROM mensajes_chat WHERE id_casa = c.id) DESC, c.eje ASC, c.casa ASC";
    
    $resLista = mysqli_query($conexion, $sqlLista);
    $chats = [];
    if ($resLista) {
        while ($row = mysqli_fetch_assoc($resLista)) {
            $chats[] = [
                'id_casa' => (int)$row['id_casa'],
                'casa' => (int)$row['casa'],
                'eje' => (int)$row['eje'],
                'ultimo_msg' => $row['ultimo_msg'] ?? '',
                'ultima_fecha' => $row['ultima_fecha'] ?? '',
                'sin_leer' => (int)$row['sin_leer']
            ];
        }
    }
    $conexion->close();
    echo json_encode(['chats' => $chats]);
    exit;
}

// Obtenemos el id_casa del usuario actual desde la BD
$stmtUser = $conexion->prepare("SELECT id_casa FROM usuarios WHERE id = ? LIMIT 1");
$stmtUser->bind_param("i", $iduser);
$stmtUser->execute();
$resUser = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

$miCasa = (int)($resUser['id_casa'] ?? 0);
$idCasaObjetivo = ($rol === 'admin') ? (int)($_REQUEST['id_casa'] ?? 0) : $miCasa;

if ($idCasaObjetivo <= 0) {
    echo json_encode(['error' => 'Casa no válida']);
    exit;
}

// 1. ENVIAR MENSAJE (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mensaje = trim($_POST['mensaje'] ?? '');

    if ($mensaje !== '') {
        $stmt = $conexion->prepare("INSERT INTO mensajes_chat (id_casa, id_emisor, rol_emisor, mensaje) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $idCasaObjetivo, $iduser, $rol, $mensaje);
        $ok = $stmt->execute();
        $stmt->close();

        echo json_encode(['ok' => $ok]);
    } else {
        echo json_encode(['ok' => false]);
    }
    $conexion->close();
    exit;
}

// 2. LEER MENSAJES (GET)
$rolOpuesto = ($rol === 'admin') ? 'user' : 'admin';
$stmtLeido = $conexion->prepare("UPDATE mensajes_chat SET leido = 1 WHERE id_casa = ? AND rol_emisor = ? AND leido = 0");
$stmtLeido->bind_param("is", $idCasaObjetivo, $rolOpuesto);
$stmtLeido->execute();
$stmtLeido->close();

$sql = "SELECT m.id, m.id_emisor, m.rol_emisor, m.mensaje, 
               DATE_FORMAT(m.fecha_envio, '%d/%m %H:%i') AS hora,
               CONCAT(u.nombre, ' ', u.apellido) AS nombre_emisor
        FROM mensajes_chat m
        INNER JOIN usuarios u ON m.id_emisor = u.id
        WHERE m.id_casa = ?
        ORDER BY m.id ASC";

$stmtChat = $conexion->prepare($sql);
$stmtChat->bind_param("i", $idCasaObjetivo);
$stmtChat->execute();
$resChat = $stmtChat->get_result();

$mensajes = [];
while ($row = $resChat->fetch_assoc()) {
    $mensajes[] = [
        'id' => (int)$row['id'],
        'es_mio' => ((int)$row['id_emisor'] === $iduser),
        'rol' => $row['rol_emisor'],
        'nombre' => trim($row['nombre_emisor']),
        'mensaje' => $row['mensaje'],
        'hora' => $row['hora']
    ];
}
$stmtChat->close();
$conexion->close();

echo json_encode(['mensajes' => $mensajes]);
