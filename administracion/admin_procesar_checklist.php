<?php
include ("../db/db.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_reserva'])) {
    $id_reserva = intval($_POST['id_reserva']);
    
    // Capturamos los valores enviados por el formulario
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

    // 1. PASO: Insertar el registro de la inspección física
    // Quitamos 'tipo_evento' de los parámetros preparados y lo dejamos directo como 'PRE' en el VALUES
    $queryInspeccion = "INSERT INTO inspecciones_reserva 
                        (id_reserva, tipo_evento, b_damas_limpio, b_damas_papel, b_damas_funciona, 
                         b_caballeros_limpio, b_caballeros_papel, b_caballeros_funciona, 
                         lavamanos_limpios, lavamanos_funcionando, lavamanos_buen_estado, 
                         dispensadores_jabon, hay_jabon, dispensadores_papel) 
                        VALUES (?, 'PRE', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                        
    $stmtIns = mysqli_prepare($conexion, $queryInspeccion);
    
    if ($stmtIns) {
        // Ahora tenemos exactamente 13 letras 'i' para 13 variables numéricas reales
        mysqli_stmt_bind_param($stmtIns, "iiiiiiiiiiiii", 
            $id_reserva, 
            $b_damas_limpio, $b_damas_papel, $b_damas_funciona,
            $b_caballeros_limpio, $b_caballeros_papel, $b_caballeros_funciona,
            $lavamanos_limpios, $lavamanos_funcionando, $lavamanos_buen_estado,
            $dispensadores_jabon, $hay_jabon, $dispensadores_papel
        );
        mysqli_stmt_execute($stmtIns);
        mysqli_stmt_close($stmtIns);
        
        // 2. PASO: Modificar el estado de la reserva original a 'En curso'
        $queryUpdate = "UPDATE reservas SET estado = 'En curso' WHERE id = ?";
        $stmtUpd = mysqli_prepare($conexion, $queryUpdate);
        
        if ($stmtUpd) {
            mysqli_stmt_bind_param($stmtUpd, "i", $id_reserva);
            mysqli_stmt_execute($stmtUpd);
            mysqli_stmt_close($stmtUpd);
        }
        
        // Redirección exitosa a tu panel original
        header("Location: admin_reservas_activas.php"); 
        exit();
    } else {
        echo "Error al preparar la consulta: " . mysqli_error($conexion);
    }
} else {
    header("Location: admin_reservas_acep.php");
    exit();
}
?>