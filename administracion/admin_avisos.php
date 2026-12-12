<?php 
include("template/header.php"); 

if (isset($_GET['cambiar_estado']) && !empty($_GET['cambiar_estado'])) {
    $idAvisoEstado = intval($_GET['cambiar_estado']);
    
    $stmtUpd = $conexion->prepare("UPDATE avisos SET estado = 'terminado' WHERE id = ? AND estado = 'pendiente'");
    $stmtUpd->bind_param("i", $idAvisoEstado);
    
    if (session_status() === PHP_SESSION_NONE) { 
        session_start(); 
    }

    if ($stmtUpd->execute()) {
        $stmtUpd->close();
        $_SESSION['notificacion_exito'] = "El aviso ha sido finalizado con éxito.";
    } else {
        $stmtUpd->close();
        $_SESSION['notificacion_error'] = "Ocurrió un problema al finalizar el aviso.";
    }
    
    header("Location: admin_avisos.php");
    exit();
}

$queryAvisos = "SELECT id, titulo, fecha_registro, estado FROM avisos ORDER BY id DESC";
$resAvisos = mysqli_query($conexion, $queryAvisos);
?> 

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_documentos.php">
            <img src="../images/regresar_cafe.png" alt="Volver" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Avisos" />    
        <h2>Avisos</h2>
    </section>

    <section class="opciones_sub">          
        <a class="opcion_sub" href="admin_nuevo_aviso.php">
            <img src="../images/info.png" alt="Nuevo" />Nuevo aviso
        </a>
    </section>

    <div class="contenedor-historial">
        <div class="admin-tabla-container">
            <h4>Historial de Avisos</h4>

            <div class="contenedor-buscador-tabla" style="margin-bottom: 10px;">
                <input type="text" id="buscarAvisos" class="input-buscar-tabla" placeholder="Buscar aviso por título o estado...">
            </div>

            <div class="tabla-scroll-contenedor">
                <table class="tabla-responsiva">
                    <thead>
                        <tr>
                            <th>Título</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody id="tablaAvisos">
                        <?php if ($resAvisos && mysqli_num_rows($resAvisos) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($resAvisos)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['titulo'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo date("d/m/Y", strtotime($row['fecha_registro'])); ?></td>
                                    <td>
                                        <?php if ($row['estado'] === 'pendiente'): ?>
                                            <button type="button"
                                                    class="btn-abrir-modal-aviso"
                                                    data-id="<?php echo (int)$row['id']; ?>"
                                                    data-titulo="<?php echo htmlspecialchars($row['titulo'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    style="background: none; border: none; padding: 0; cursor: pointer;"
                                                    title="Toca para finalizar este aviso">
                                                <span class="badge pendiente">
                                                    <?php echo htmlspecialchars($row['estado'], ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            </button>
                                        <?php else: ?>
                                            <span class="badge <?php echo strtolower(str_replace(' ', '-', $row['estado'])); ?>">
                                                <?php echo htmlspecialchars($row['estado'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            <tr id="sinResultadosAvisos" style="display: none;">
                                <td colspan="3" style="text-align: center; color: #666; padding: 15px;">No se encontraron avisos.</td>
                            </tr>
                        <?php else: ?>
                            <tr><td colspan="3" style="text-align: center; color: #888;">No hay avisos publicados.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>


<div id="modalConfirmarAviso" class="modal-confirm-overlay">
    <div class="modal-confirm-card">
        <span class="modal-confirm-icono">Avis</span>
        <h3 class="modal-confirm-titulo">¿Finalizar aviso?</h3>
        <p id="textoModalAviso" class="modal-confirm-texto">El aviso dejará de mostrarse como activo para los vecinos.</p>
        <div class="modal-confirm-acciones">
            <button type="button" id="btnCancelarAviso" class="btn-modal-cancelar">Cancelar</button>
            <a id="btnConfirmarAviso" href="#" class="btn-modal-confirmar">Sí, finalizar</a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toast = document.getElementById('contenedor-notificaciones');
    const modal = document.getElementById('modalConfirmarAviso');
    const textoModal = document.getElementById('textoModalAviso');
    const btnCancelar = document.getElementById('btnCancelarAviso');
    const btnConfirmar = document.getElementById('btnConfirmarAviso');

    document.querySelectorAll('.btn-abrir-modal-aviso').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const titulo = this.getAttribute('data-titulo');
            textoModal.textContent = `¿Deseas marcar como terminado el aviso "${titulo}"? Ya no aparecerá en el muro de los residentes.`;
            btnConfirmar.href = `admin_avisos.php?cambiar_estado=${id}`;
            modal.style.display = 'flex';
        });
    });

    btnCancelar.addEventListener('click', () => { modal.style.display = 'none'; });
    modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });

    function mostrarMensajeApp(texto, tipo) {
        if (!toast || !texto) return;
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => { toast.classList.remove('mostrar'); }, 4000);
    }

    <?php 
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (isset($_SESSION['notificacion_exito'])): 
        $msgExito = $_SESSION['notificacion_exito'];
        unset($_SESSION['notificacion_exito']);
    ?>
        mostrarMensajeApp(<?php echo json_encode($msgExito); ?>, "exito");
    <?php endif; ?>

    <?php 
    if (isset($_SESSION['notificacion_error'])): 
        $msgError = $_SESSION['notificacion_error'];
        unset($_SESSION['notificacion_error']);
    ?>
        mostrarMensajeApp(<?php echo json_encode($msgError); ?>, "error");
    <?php endif; ?>

    // Buscador instantáneo
    const inputBuscar = document.getElementById('buscarAvisos');
    const filas = document.querySelectorAll('#tablaAvisos tr:not(#sinResultadosAvisos)');
    const filaVacia = document.getElementById('sinResultadosAvisos');

    if (inputBuscar && filas.length > 0) {
        inputBuscar.addEventListener('keyup', function() {
            const filtro = this.value.toLowerCase().trim();
            let visibles = 0;

            filas.forEach(fila => {
                if (fila.cells.length < 3) return;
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
