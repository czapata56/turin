<?php 
include("template/header.php"); 

$textoToast = "";
$tipoToast = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_casa'])) {
    $eje = intval($_POST['eje'] ?? 0);
    $numeroCasa = intval($_POST['casa'] ?? 0);

    if ($eje < 0 || $numeroCasa < 0) {
        $textoToast = "El número de Eje y el número de Casa no pueden ser negativos.";
        $tipoToast = "error";
    } else {
        // Verificamos si ya existe una casa en esa misma ubicación
        $stmtCheck = $conexion->prepare("SELECT id FROM casas WHERE eje = ? AND casa = ? LIMIT 1");
        $stmtCheck->bind_param("ii", $eje, $numeroCasa);
        $stmtCheck->execute();
        $existe = $stmtCheck->get_result()->num_rows > 0;
        $stmtCheck->close();

        if ($existe) {
            $textoToast = "Ya existe la Casa #$numeroCasa en el Eje $eje.";
            $tipoToast = "error";
        } else {
            $stmtIns = $conexion->prepare("INSERT INTO casas (casa, eje) VALUES (?, ?)");
            $stmtIns->bind_param("ii", $numeroCasa, $eje);

            if ($stmtIns->execute()) {
                $stmtIns->close();
                if (session_status() === PHP_SESSION_NONE) session_start();
                $_SESSION['notificacion_exito'] = "Propiedad Eje $eje - Casa #$numeroCasa creada con éxito.";
                header("Location: admin_casas.php");
                exit();
            } else {
                $stmtIns->close();
                $textoToast = "Error al guardar la propiedad en la base de datos.";
                $tipoToast = "error";
            }
        }
    }
}

if (isset($_GET['eliminar']) && !empty($_GET['eliminar'])) {
    $idEliminar = intval($_GET['eliminar']);

    if (session_status() === PHP_SESSION_NONE) session_start();

    $stmtUsoU = $conexion->prepare("SELECT COUNT(*) AS total FROM usuarios WHERE id_casa = ?");
    $stmtUsoU->bind_param("i", $idEliminar);
    $stmtUsoU->execute();
    $tieneUsuarios = (int)$stmtUsoU->get_result()->fetch_assoc()['total'] > 0;
    $stmtUsoU->close();

    $stmtUsoE = $conexion->prepare("SELECT COUNT(*) AS total FROM estados WHERE id_casa = ?");
    $stmtUsoE->bind_param("i", $idEliminar);
    $stmtUsoE->execute();
    $tieneEstados = (int)$stmtUsoE->get_result()->fetch_assoc()['total'] > 0;
    $stmtUsoE->close();

    if ($tieneUsuarios || $tieneEstados) {
        $_SESSION['notificacion_error'] = "No se puede eliminar: esta casa ya tiene residentes o cobros registrados.";
    } else {
        $stmtDel = $conexion->prepare("DELETE FROM casas WHERE id = ?");
        $stmtDel->bind_param("i", $idEliminar);
        if ($stmtDel->execute()) {
            $_SESSION['notificacion_exito'] = "Propiedad eliminada correctamente.";
        }
        $stmtDel->close();
    }

    header("Location: admin_casas.php");
    exit();
}

$queryCasas = "SELECT c.id, c.casa, c.eje,
                      (SELECT COUNT(*) FROM usuarios u WHERE u.id_casa = c.id) AS total_residentes
               FROM casas c 
               ORDER BY c.eje ASC, c.casa ASC";
$resCasas = mysqli_query($conexion, $queryCasas);
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu_admin.php">
            <img src="../images/regresar_cafe.png" alt="Volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Casas" />    
        <h2>Gestión de Casas</h2>
    </section>

    <div class="admin-contenedor" style="margin-bottom: 14px;">
        <h3 style="margin-top: 0;">Registrar Nueva Ubicación</h3>
        <form method="POST" class="form-casa-grid">
            <div class="campo-casa">
                <label for="eje">Número de Eje:</label>
                <input type="number" name="eje" id="eje" min="1" placeholder="Ej: 1" required>
            </div>
            <div class="campo-casa">
                <label for="casa">Número de Casa:</label>
                <input type="number" name="casa" id="casa" min="1" placeholder="Ej: 45" required>
            </div>
            <button type="submit" name="crear_casa" class="btn-crear-casa">
                Agregar Casa
            </button>
        </form>
    </div>

    <!-- LISTADO DE CASAS REGISTRADAS -->
    <div class="tabla-contenedor">
        <div class="contenedor-buscador-tabla" style="margin-bottom: 10px;">
            <input type="text" id="buscarCasa" class="input-buscar-tabla" placeholder="Buscar por eje o número de casa...">
        </div>

        <div class="tabla-scroll-contenedor">
            <table>
                <thead>
                    <tr>
                        <th>Eje</th>
                        <th>Casa</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody id="tablaCasasBody">
                    <?php if ($resCasas && mysqli_num_rows($resCasas) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($resCasas)): ?>
                            <?php $resAsignados = (int)$row['total_residentes']; ?>
                            <tr>
                                <td><strong>Eje <?php echo (int)$row['eje']; ?></strong></td>
                                <td>Casa #<?php echo (int)$row['casa']; ?></td>
                                <td>
                                    <?php if ($resAsignados > 0): ?>
                                        <span class="badge-ocupada"><?php echo $resAsignados; ?> residente(s)</span>
                                    <?php else: ?>
                                        <span class="badge-libre">Disponible</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($resAsignados === 0): ?>
                                        <button type="button"
                                                class="btn-abrir-modal-casa"
                                                data-id="<?php echo (int)$row['id']; ?>"
                                                data-ubicacion="Eje <?php echo (int)$row['eje']; ?> - Casa #<?php echo (int)$row['casa']; ?>"
                                                style="background: none; border: none; color: var(--color-cafe); font-size: 10px; cursor: pointer; padding: 0;">
                                            Eliminar
                                        </button>
                                    <?php else: ?>
                                        <span style="font-size: 11px; color: #999;">En uso</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        <tr id="sinResultadosCasas" style="display: none;">
                            <td colspan="4" style="text-align: center; color: #666; padding: 15px;">No se encontraron coincidencias.</td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: #888; padding: 20px;">No hay casas registradas todavía.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="modalEliminarCasa" class="modal-confirm-overlay">
    <div class="modal-confirm-card">
        <span style="font-size: 32px; margin-bottom: 8px; display: block;">Casa</span>
        <h3 style="margin: 0 0 6px 0; color: var(--color-cafe); font-size: 17px;">¿Eliminar propiedad?</h3>
        <p id="textoModalCasa" style="margin: 0 0 18px 0; color: #555; font-size: 13px; line-height: 1.4;">Esta acción eliminará la ubicación del catálogo.</p>
        <div style="display: flex; gap: 10px;">
            <button type="button" id="btnCancelarCasa" class="btn-modal-cancelar">Cancelar</button>
            <a id="btnConfirmarCasa" href="#" class="btn-modal-eliminar">Sí, eliminar</a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toast = document.getElementById('contenedor-notificaciones');
    const modal = document.getElementById('modalEliminarCasa');
    const textoModal = document.getElementById('textoModalCasa');
    const btnCancelar = document.getElementById('btnCancelarCasa');
    const btnConfirmar = document.getElementById('btnConfirmarCasa');

    function mostrarMensajeApp(texto, tipo) {
        if (!toast || !texto) return;
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => { toast.classList.remove('mostrar'); }, 4000);
    }

    <?php 
    if (session_status() === PHP_SESSION_NONE) session_start();
    if ($textoToast !== ""): ?>
        mostrarMensajeApp(<?php echo json_encode($textoToast); ?>, <?php echo json_encode($tipoToast); ?>);
    <?php endif; ?>

    <?php if (isset($_SESSION['notificacion_exito'])): 
        $mEx = $_SESSION['notificacion_exito'];
        unset($_SESSION['notificacion_exito']); ?>
        mostrarMensajeApp(<?php echo json_encode($mEx); ?>, 'exito');
    <?php endif; ?>

    <?php if (isset($_SESSION['notificacion_error'])): 
        $mEr = $_SESSION['notificacion_error'];
        unset($_SESSION['notificacion_error']); ?>
        mostrarMensajeApp(<?php echo json_encode($mEr); ?>, 'error');
    <?php endif; ?>

    document.querySelectorAll('.btn-abrir-modal-casa').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const ubicacion = this.getAttribute('data-ubicacion');
            textoModal.textContent = `¿Seguro que deseas eliminar ${ubicacion}?`;
            btnConfirmar.href = `admin_casas.php?eliminar=${id}`;
            modal.style.display = 'flex';
        });
    });

    if (btnCancelar) btnCancelar.addEventListener('click', () => { modal.style.display = 'none'; });
    if (modal) modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });

    const inputBuscar = document.getElementById('buscarCasa');
    const filas = document.querySelectorAll('#tablaCasasBody tr:not(#sinResultadosCasas)');
    const filaVacia = document.getElementById('sinResultadosCasas');

    if (inputBuscar && filas.length > 0) {
        inputBuscar.addEventListener('keyup', function() {
            const filtro = this.value.toLowerCase().trim();
            let visibles = 0;

            filas.forEach(fila => {
                if (fila.cells.length < 4) return;
                const coincide = fila.textContent.toLowerCase().includes(filtro);
                fila.style.display = coincide ? '' : 'none';
                if (coincide) visibles++;
            });

            if (filaVacia) {
                filaVacia.style.display = (visibles === 0 && filtro !== '') ? '' : 'none';
            }
        });
    }
});
</script>

<?php 
$conexion->close();
include("template/footer.php");
?>