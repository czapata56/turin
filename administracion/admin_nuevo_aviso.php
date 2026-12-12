<?php 
include("template/header.php"); 

$errorAviso = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'agregar') { 
    $txttitulo = trim($_POST['titulo'] ?? ''); 
    $txtcontenido = trim($_POST['contenido'] ?? ''); 

    if ($txttitulo === '' || $txtcontenido === '') {
        $errorAviso = "Por favor, completa el título y el contenido del aviso.";
    } else {
        $iduser = intval($iduser);
        $estado = 'pendiente';

        $stmt = $conexion->prepare(
            "INSERT INTO avisos (titulo, contenido, estado, id_user) 
             VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("sssi", $txttitulo, $txtcontenido, $estado, $iduser);
        
        if ($stmt->execute()) {
            $stmt->close();
            if (session_status() === PHP_SESSION_NONE) { session_start(); }
            $_SESSION['notificacion_exito'] = "Aviso publicado con éxito.";
            header('Location: admin_avisos.php');
            exit();
        } else {
            $stmt->close();
            $errorAviso = "Error al publicar el aviso en la base de datos.";
        }
    }
} 
?>

<div id="pantalla-carga" class="pantalla-carga" style="display: none;">
    <div class="spinner-contenedor">
        <div class="spinner"></div>
        <p>Procesando y publicando... Por favor espera.</p>
    </div>
</div>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_avisos.php">
            <img src="../images/regresar_cafe.png" alt="Volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Avisos" />    
        <h2>Publicar Avisos</h2>
    </section>

    <div class="admin-contenedor">
        <h4>Formulario de Publicación</h4>

        <?php if ($errorAviso !== ""): ?>
            <div style="background: var(--color-cafe); color: var(--color-claro); padding: 10px 14px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; font-weight: bold;">
                <?php echo htmlspecialchars($errorAviso, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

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
