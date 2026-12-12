<?php 
include("template/header.php"); 

$iduser = intval($iduser);

$stmtUser = $conexion->prepare("SELECT id_casa FROM usuarios WHERE id = ? LIMIT 1");
$stmtUser->bind_param("i", $iduser);
$stmtUser->execute();
$resUser = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

$id_casa_usuario = isset($resUser['id_casa']) ? intval($resUser['id_casa']) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['emitir_voto'])) {
    $idEncuesta = intval($_POST['id_encuesta'] ?? 0);
    $idOpcion   = intval($_POST['id_opcion'] ?? 0);

    if (session_status() === PHP_SESSION_NONE) session_start();

    if ($id_casa_usuario <= 0) {
        $_SESSION['notificacion_error'] = "No tienes una casa asignada para votar.";
    } elseif ($idEncuesta <= 0 || $idOpcion <= 0) {
        $_SESSION['notificacion_error'] = "Selecciona una opción válida antes de votar.";
    } else {

        $stmtVal = $conexion->prepare(
            "SELECT e.estado 
             FROM encuestas e 
             INNER JOIN encuesta_opciones o ON o.id_encuesta = e.id 
             WHERE e.id = ? AND o.id = ? LIMIT 1"
        );
        $stmtVal->bind_param("ii", $idEncuesta, $idOpcion);
        $stmtVal->execute();
        $rowVal = $stmtVal->get_result()->fetch_assoc();
        $stmtVal->close();

        if (!$rowVal || $rowVal['estado'] !== 'Activa') {
            $_SESSION['notificacion_error'] = "Esta votación ya se encuentra cerrada.";
        } else {
            $stmtVoto = $conexion->prepare(
                "INSERT INTO encuesta_votos (id_encuesta, id_opcion, id_casa, id_usuario) 
                 VALUES (?, ?, ?, ?)"
            );
            $stmtVoto->bind_param("iiii", $idEncuesta, $idOpcion, $id_casa_usuario, $iduser);

            try {
                if ($stmtVoto->execute()) {
                    $_SESSION['notificacion_exito'] = "¡Gracias! El voto de tu casa ha sido registrado.";
                } else {
                    $_SESSION['notificacion_error'] = "Tu casa ya emitió su voto en esta encuesta.";
                }
            } catch (Exception $e) {
                $_SESSION['notificacion_error'] = "Tu casa ya emitió su voto en esta encuesta.";
            }
            $stmtVoto->close();
        }
    }

    header("Location: encuestas.php");
    exit();
}


$queryEnc = "SELECT * FROM encuestas ORDER BY FIELD(estado, 'Activa', 'Cerrada'), id DESC";
$resEnc = mysqli_query($conexion, $queryEnc);
$encuestas = array();

if ($resEnc) {
    while ($e = mysqli_fetch_assoc($resEnc)) {
        $idE = (int)$e['id'];

        $votoCasaOpcion = 0;
        if ($id_casa_usuario > 0) {
            $stmtCheckVoto = $conexion->prepare("SELECT id_opcion FROM encuesta_votos WHERE id_encuesta = ? AND id_casa = ? LIMIT 1");
            $stmtCheckVoto->bind_param("ii", $idE, $id_casa_usuario);
            $stmtCheckVoto->execute();
            $rowVoto = $stmtCheckVoto->get_result()->fetch_assoc();
            $stmtCheckVoto->close();
            if ($rowVoto) {
                $votoCasaOpcion = (int)$rowVoto['id_opcion'];
            }
        }

        $qOps = "SELECT o.id, o.texto_opcion, COUNT(v.id) AS votos 
                 FROM encuesta_opciones o 
                 LEFT JOIN encuesta_votos v ON o.id = v.id_opcion 
                 WHERE o.id_encuesta = $idE 
                 GROUP BY o.id 
                 ORDER BY o.id ASC";
        $resOps = mysqli_query($conexion, $qOps);
        $ops = array();
        $totalVotos = 0;

        if ($resOps) {
            while ($o = mysqli_fetch_assoc($resOps)) {
                $v = (int)$o['votos'];
                $totalVotos += $v;
                $ops[] = array(
                    'id'    => (int)$o['id'],
                    'texto' => $o['texto_opcion'],
                    'votos' => $v
                );
            }
        }

        $e['opciones'] = $ops;
        $e['total_votos'] = $totalVotos;
        $e['voto_casa_opcion'] = $votoCasaOpcion;
        $encuestas[] = $e;
    }
}
?>


<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu.php">
            <img src="../images/regresar.png" alt="Regresar" />
        </a>
        <img src="../images/encuestas_verde.png" alt="Encuestas" />
        <h2>Votaciones y Encuestas</h2>    
    </section>
    <div class="encuestas-scroll-contenedor">
    <div class="bloque-pagos">
        <?php if ($id_casa_usuario === 0): ?>
            <div class="card-encuesta-user" style="text-align: center; color: #666;">
                Tu usuario no tiene una casa asignada en el sistema. Comunícate con administración para poder votar.
            </div>
        <?php elseif (count($encuestas) > 0): ?>
            <?php foreach ($encuestas as $enc): ?>
                <?php 
                    $estaActiva = ($enc['estado'] === 'Activa');
                    $miOpcion   = (int)$enc['voto_casa_opcion'];
                    $yaVoto     = ($miOpcion > 0);
                    $totalV     = (int)$enc['total_votos'];
                ?>
                <div class="card-encuesta-user">
                    <div class="enc-user-top">
                        <h3 class="enc-user-titulo"><?php echo htmlspecialchars($enc['titulo'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <?php if ($estaActiva): ?>
                            <span class="badge-u-activa">Activa</span>
                        <?php else: ?>
                            <span class="badge-u-cerrada">Cerrada</span>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($enc['descripcion'])): ?>
                        <p style="font-size: 13px; color: #555; margin: 0 0 12px 0; line-height: 1.4;">
                            <?php echo htmlspecialchars($enc['descripcion'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($estaActiva && !$yaVoto): ?>
                        <form method="POST" class="form-votacion-user">
                            <input type="hidden" name="id_encuesta" value="<?php echo (int)$enc['id']; ?>">
                            <input type="hidden" name="emitir_voto" value="1">

                            <?php foreach ($enc['opciones'] as $op): ?>
                                <label class="opcion-radio-box">
                                    <input type="radio" name="id_opcion" value="<?php echo (int)$op['id']; ?>" required>
                                    <span><?php echo htmlspecialchars($op['texto'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </label>
                            <?php endforeach; ?>

                            <button type="submit" class="btn-votar-user">Aceptar y votar</button>
                        </form>

                    <?php else: ?>
                        <?php foreach ($enc['opciones'] as $op): ?>
                            <?php 
                                $votosOp = (int)$op['votos'];
                                $porc = ($totalV > 0) ? round(($votosOp / $totalV) * 100) : 0;
                                $esMiEleccion = ((int)$op['id'] === $miOpcion);
                            ?>
                            <div class="res-item-user">
                                <div class="res-item-texto">
                                    <span>
                                        <?php echo htmlspecialchars($op['texto'], ENT_QUOTES, 'UTF-8'); ?>
                                        <?php if ($esMiEleccion): ?>
                                            <strong style="color: var(--color-verde);"> (Tu voto)</strong>
                                        <?php endif; ?>
                                    </span>
                                    <strong><?php echo $porc; ?>% (<?php echo $votosOp; ?>)</strong>
                                </div>
                                <div class="res-barra-bg">
                                    <div class="res-barra-fill <?php echo $esMiEleccion ? 'mi-voto' : ''; ?>" style="width: <?php echo $porc; ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php if ($yaVoto): ?>
                            <div class="nota-voto-casa">
                                Tu propiedad ya participó en esta votación (1 voto por casa).
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div style="font-size: 11px; color: #888; margin-top: 10px; text-align: right;">
                        Participación total: <?php echo $totalV; ?> casa(s)
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="card-encuesta-user" style="text-align: center; color: #888; padding: 25px;">
                No hay encuestas o votaciones disponibles en este momento.
            </div>
        <?php endif; ?>
    </div>
</div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const toast = document.getElementById('contenedor-notificaciones');
    const pantallaCarga = document.getElementById('pantalla-carga');

    function mostrarMensajeApp(texto, tipo) {
        if (!toast || !texto) return;
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => { toast.classList.remove('mostrar'); }, 4000);
    }

    document.querySelectorAll('.form-votacion-user').forEach(form => {
        form.addEventListener('submit', function() {
            if (pantallaCarga) pantallaCarga.style.display = 'flex';
        });
    });

    <?php 
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (isset($_SESSION['notificacion_exito'])): 
        $mEx = $_SESSION['notificacion_exito'];
        unset($_SESSION['notificacion_exito']); ?>
        mostrarMensajeApp(<?php echo json_encode($mEx); ?>, 'exito');
    <?php endif; ?>

    <?php if (isset($_SESSION['notificacion_error'])): 
        $mEr = $_SESSION['notificacion_error'];
        unset($_SESSION['notificacion_error']); ?>
        mostrarMensajeApp(<?php echo json_encode($mEr); ?>, 'error');
    <?php endif; ?>
});
</script>

<?php 
$conexion->close();
include("template/footer.php"); 
?>
