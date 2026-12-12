<?php 
include("template/header.php"); 

$queryActas = "SELECT id, nombre, archivo_pdf, fecha_registro FROM actas_junta ORDER BY id DESC";
$resActas = mysqli_query($conexion, $queryActas);
?> 

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="informacion.php">
            <img src="../images/regresar.png" alt="Regresar" />
        </a>
        <img src="../images/informacion_verde.png" alt="Información" />
        <h2>Actas de junta directiva</h2>    
    </section>

    <div class="contenedor-buscador-tabla" style="margin-bottom: 12px;">
        <input type="text" id="buscarActaJunta" class="input-buscar-tabla" placeholder="Buscar acta por título o fecha...">
    </div>
        
    <div class="actas-scroll-contenedor" id="listaActasJunta">
        <?php if ($resActas && mysqli_num_rows($resActas) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($resActas)): ?>
                <?php 
                    $archivo = trim((string)($row['archivo_pdf'] ?? ''));
                    $rutaFisica = "../documentos/actas/junta/" . $archivo;
                    $existeArchivo = ($archivo !== '' && file_exists($rutaFisica));
                ?>
                <div class="card-acta item-acta-junta">
                    <div class="info-acta">
                        <img src="../images/documento_verde.png" alt="PDF Icon" />
                        <div class="detalles">
                            <h4><?php echo htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8'); ?></h4>
                            <span>Publicado el: <?php echo date("d/m/Y", strtotime($row['fecha_registro'])); ?></span>
                        </div>
                    </div>

                    <?php if ($existeArchivo): ?>
                        <button type="button" 
                                class="btn-recibo-pdf abrir-visor-acta-user" 
                                data-url="../documentos/actas/junta/<?php echo rawurlencode($archivo); ?>"
                                data-titulo="<?php echo htmlspecialchars($tituloActa, ENT_QUOTES, 'UTF-8'); ?>"
                                style="border: none; cursor: pointer;">
                            Ver Acta
                        </button>
                    <?php else: ?>
                        <span style="font-size: 12px; color: #888; font-style: italic;">Archivo no disponible</span>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
            <p id="sinResultadosJunta" style="display: none; text-align: center; color: #666; padding: 15px;">
                No se encontraron actas con esa búsqueda.
            </p>
        <?php else: ?>
            <span class="sin-actas">📂 No se han cargado actas de junta directiva en el sistema todavía.</span>
        <?php endif; ?>
    </div>
</div>
<div id="modalVisorActaUser" class="visor-doc-user-overlay">
    <div class="visor-doc-user-card">
        <div class="visor-doc-user-header">
            <h5 id="tituloVisorActaUser">Acta de Junta Directiva</h5>
            <div class="visor-doc-user-acciones">
                <a id="btnDescargarActaUser" href="#" download class="btn-visor-user-descargar">Guardar</a>
                <button type="button" id="btnCerrarActaUser" class="btn-visor-user-cerrar" title="Cerrar">✖</button>
            </div>
        </div>
        <div id="cuerpoVisorActaUser" class="visor-doc-user-body"></div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputBuscar = document.getElementById('buscarActaJunta');
    const tarjetas = document.querySelectorAll('.item-acta-junta');
    const msgVacio = document.getElementById('sinResultadosJunta');

    if (inputBuscar && tarjetas.length > 0) {
        inputBuscar.addEventListener('keyup', function() {
            const filtro = this.value.toLowerCase().trim();
            let visibles = 0;

            tarjetas.forEach(card => {
                const coincide = card.textContent.toLowerCase().includes(filtro);
                card.style.display = coincide ? '' : 'none';
                if (coincide) visibles++;
            });

            if (msgVacio) {
                msgVacio.style.display = (visibles === 0 && filtro !== '') ? 'block' : 'none';
            }
        });
    }
    const modalActa = document.getElementById('modalVisorActaUser');
    const tituloActa = document.getElementById('tituloVisorActaUser');
    const cuerpoActa = document.getElementById('cuerpoVisorActaUser');
    const btnDescActa = document.getElementById('btnDescargarActaUser');
    const btnCerrarActa = document.getElementById('btnCerrarActaUser');

    function cerrarVisorActa() {
        if (!modalActa) return;
        modalActa.style.display = 'none';
        if (cuerpoActa) cuerpoActa.innerHTML = '';
    }

    document.querySelectorAll('.abrir-visor-acta-user').forEach(btn => {
        btn.addEventListener('click', function() {
            const url = this.getAttribute('data-url') || '';
            const titulo = this.getAttribute('data-titulo') || 'Acta de Junta Directiva';
            if (!url || !modalActa) return;

            if (tituloActa) tituloActa.textContent = titulo;
            if (btnDescActa) btnDescActa.href = url;

            modalActa.style.display = 'flex';
            if (typeof renderizarDocumentoEnModal === 'function') {
                renderizarDocumentoEnModal(url, cuerpoActa);
            }
        });
    });

    if (btnCerrarActa) btnCerrarActa.addEventListener('click', cerrarVisorActa);
    if (modalActa) {
        modalActa.addEventListener('click', function(e) {
            if (e.target === modalActa) cerrarVisorActa();
        });
    }
});
</script>

<?php include("template/footer.php"); ?>
