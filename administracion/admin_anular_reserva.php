<?php
 include("../db/db.php"); 

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_reserva'])) {
    $id_reserva = mysqli_real_escape_string($conexion, $_POST['id_reserva']);
    
    $queryAnular = "UPDATE reservas SET estado = 'Anulada' WHERE id = '$id_reserva'";
    
    if (mysqli_query($conexion, $queryAnular)) {

        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        
        $_SESSION['notificacion_exito'] = " Eliminado con exito.";

        echo "<script>
                window.location.href = 'admin_reservas.php'; 
              </script>";
    } else {
        echo "Error al actualizar el registro: " . mysqli_error($conexion);
    }
} else {

    header("Location: admin_reservas.php");
    exit();
}
?>
