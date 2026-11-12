<?php 
include("template/header.php"); 

$txttitulo = (isset($_POST['titulo'])) ? $_POST['titulo'] : "sin valor"; 
$txtcontenido = (isset($_POST['contenido'])) ? $_POST['contenido'] : "sin valor"; 
$accion = (isset($_POST['accion'])) ? $_POST['accion'] : "sin valor"; 

if ($accion == "agregar") { 
    $txttitulo_esc = mysqli_real_escape_string($conexion, $txttitulo);
    $txtcontenido_esc = mysqli_real_escape_string($conexion, $txtcontenido);

    $consulta = "INSERT INTO avisos (id, titulo, contenido, estado, id_user) 
                 VALUES (NULL, '$txttitulo_esc', '$txtcontenido_esc', 'pendiente', '$iduser')"; 
    
    if (mysqli_query($conexion, $consulta)) {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        
        $_SESSION['notificacion_exito'] = " Aviso publicado con éxito.";
        
        header('Location:admin_avisos.php');
        exit();
    } else {
        echo "❌ Error al publicar en la base de datos: " . mysqli_error($conexion);
    }
} 
?>

<!-- PANTALLA DE CARGA -->
<div id="pantalla-carga" class="pantalla-carga" style="display: none;">
    <div class="spinner-contenedor">
        <div class="spinner"></div>
        <p>Procesando y subiendo ... Por favor espera.</p>
    </div>
</div>



<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_avisos.php">
            <img src="../images/regresar_cafe.png" alt="volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="avisos" />    
        <h2>Publicar Avisos</h2>
    </section>

    <div class="admin-contenedor">
        <h3>Formulario de Publicación</h3>
        <form method="POST" id="form-nuevo-aviso">
            <label class="label-admin">Título del Aviso:</label>
            <input type="text" name="titulo" class="form-control" placeholder="Ej: CORTE DE AGUA MANTENIMIENTO" required oninput="this.value = this.value.toUpperCase()">

            <label class="label-admin">Contenido / Descripción:</label>
            <textarea name="contenido" class="form-control" rows="5" placeholder="Escribe aquí los detalles del aviso..." required oninput="this.value = this.value.toUpperCase()"></textarea>

            <button type="submit" name="accion" value="agregar" class="btn-publicar-aviso">
                Publicar Aviso
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const formulario = document.getElementById("form-nuevo-aviso");
    const pantallaCarga = document.getElementById("pantalla-carga");

    if (formulario && pantallaCarga) {
        formulario.addEventListener("submit", function() {
            pantallaCarga.style.display = "flex";
        });
    }
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
