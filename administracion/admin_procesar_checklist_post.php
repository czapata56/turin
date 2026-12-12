<?php
include("../db/db.php");

function guardarFirmaPng($base64String, $prefijo) {
    if (empty($base64String) || strpos($base64String, 'data:image/png;base64,') !== 0) {
        return null;
    }

    $datos = substr($base64String, strlen('data:image/png;base64,'));
    $binario = base64_decode($datos);
    if ($binario === false) {
        return null;
    }

    $carpeta = "../images/firmas/";
    if (!file_exists($carpeta)) {
        mkdir($carpeta, 0755, true);
    }

    $nombreArchivo = $prefijo . "_" . uniqid() . ".png";
    if (file_put_contents($carpeta . $nombreArchivo, $binario) !== false) {
        return $nombreArchivo;
    }

    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_reserva'])) {
    $id_reserva = intval($_POST['id_reserva']);
    $elementos_aprobados = isset($_POST['inspeccion']) ? $_POST['inspeccion'] : [];

    $b_damas_limpio         = in_array('b_damas_limpio', $elementos_aprobados) ? 1 : 0;
    $b_damas_papel          = in_array('b_damas_papel', $elementos_aprobados) ? 1 : 0;
    $b_damas_funciona       = in_array('b_damas_funciona', $elementos_aprobados) ? 1 : 0;
    
    $b_caballeros_limpio    = in_array('b_caballeros_limpio', $elementos_aprobados) ? 1 : 0;
    $b_caballeros_papel     = in_array('b_caballeros_papel', $elementos_aprobados) ? 1 : 0;
    $b_caballeros_funciona  = in_array('b_caballeros_funciona', $elementos_aprobados) ? 1 : 0;
    
    $lavamanos_limpios      = in_array('lavamanos_limpios', $elementos_aprobados) ? 1 : 0;
    $lavamanos_funcionando  = in_array('lavamanos_funcionando', $elementos_aprobados) ? 1 : 0;
    $lavamanos_buen_estado  = in_array('lavamanos_buen_estado', $elementos_aprobados) ? 1 : 0;
    
    $dispensadores_jabon    = in_array('dispensadores_jabon', $elementos_aprobados) ? 1 : 0;
    $hay_jabon              = in_array('hay_jabon', $elementos_aprobados) ? 1 : 0;
    $dispensadores_papel    = in_array('dispensadores_papel', $elementos_aprobados) ? 1 : 0;

    $firmaPostBase64 = $_POST['firma_post_base64'] ?? '';
    $nombreFirmaPost = guardarFirmaPng($firmaPostBase64, "firma_post_" . $id_reserva);

    $queryInspeccion = "INSERT INTO inspecciones_reserva 
                        (id_reserva, tipo_evento, b_damas_limpio, b_damas_papel, b_damas_funciona, 
                         b_caballeros_limpio, b_caballeros_papel, b_caballeros_funciona, 
                         lavamanos_limpios, lavamanos_funcionando, lavamanos_buen_estado, 
                         dispensadores_jabon, hay_jabon, dispensadores_papel, firma) 
                        VALUES (?, 'POST', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                        
    $stmtIns = mysqli_prepare($conexion, $queryInspeccion);
    
    if ($stmtIns) {
        mysqli_stmt_bind_param($stmtIns, "iiiiiiiiiiiiis", 
            $id_reserva, 
            $b_damas_limpio, $b_damas_papel, $b_damas_funciona,
            $b_caballeros_limpio, $b_caballeros_papel, $b_caballeros_funciona,
            $lavamanos_limpios, $lavamanos_funcionando, $lavamanos_buen_estado,
            $dispensadores_jabon, $hay_jabon, $dispensadores_papel,
            $nombreFirmaPost
        );
        mysqli_stmt_execute($stmtIns);
        mysqli_stmt_close($stmtIns);
        
        $queryUpdate = "UPDATE reservas SET estado = 'Finalizado' WHERE id = ?";
        $stmtUpd = mysqli_prepare($conexion, $queryUpdate);
        
        if ($stmtUpd) {
            mysqli_stmt_bind_param($stmtUpd, "i", $id_reserva);
            mysqli_stmt_execute($stmtUpd);
            mysqli_stmt_close($stmtUpd);
        }
        
        header("Location: admin_reservas_acep.php"); 
        exit();
    } else {
        echo "Error al registrar el checklist de salida: " . mysqli_error($conexion);
    }
} else {
    header("Location: admin_reservas_acep.php");
    exit();
}
?>
