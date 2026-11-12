<?php
// Usamos el include que ya confirmamos que funciona
include ("../db/db.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_reserva'])) {
    $id_reserva = intval($_POST['id_reserva']);
    
    // Capturamos los valores enviados por el formulario post-evento
    $elementos_aprobados = isset($_POST['inspeccion']) ? $_POST['inspeccion'] : [];

    // Verificamos si cada elemento fue marcado en el array (1 = SÍ, 0 = NO)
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

    // 1. PASO: Insertar el registro de la inspección física de salida usando 'POST'
    $queryInspeccion = "INSERT INTO inspecciones_reserva 
                        (id_reserva, tipo_evento, b_damas_limpio, b_damas_papel, b_damas_funciona, 
                         b_caballeros_limpio, b_caballeros_papel, b_caballeros_funciona, 
                         lavamanos_limpios, lavamanos_funcionando, lavamanos_buen_estado, 
                         dispensadores_jabon, hay_jabon, dispensadores_papel) 
                        VALUES (?, 'POST', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                        
    $stmtIns = mysqli_prepare($conexion, $queryInspeccion);
    
    if ($stmtIns) {
        // Enlazamos de manera exacta los 13 parámetros numéricos correspondientes
        mysqli_stmt_bind_param($stmtIns, "iiiiiiiiiiiii", 
            $id_reserva, 
            $b_damas_limpio, $b_damas_papel, $b_damas_funciona,
            $b_caballeros_limpio, $b_caballeros_papel, $b_caballeros_funciona,
            $lavamanos_limpios, $lavamanos_funcionando, $lavamanos_buen_estado,
            $dispensadores_jabon, $hay_jabon, $dispensadores_papel
        );
        mysqli_stmt_execute($stmtIns);
        mysqli_stmt_close($stmtIns);
        
        // 2. PASO: Modificar el estado de la reserva original a 'Finalizado'
        $queryUpdate = "UPDATE reservas SET estado = 'Finalizado' WHERE id = ?";
        $stmtUpd = mysqli_prepare($conexion, $queryUpdate);
        
        if ($stmtUpd) {
            mysqli_stmt_bind_param($stmtUpd, "i", $id_reserva);
            mysqli_stmt_execute($stmtUpd);
            mysqli_stmt_close($stmtUpd);
        }
        
        // Redireccionamos sin errores al panel principal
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
