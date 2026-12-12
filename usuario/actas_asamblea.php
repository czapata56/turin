<?php 
include("template/header.php"); 

$queryActas = "SELECT id, nombre, archivo_pdf, fecha_registro FROM actas_asamblea ORDER BY id DESC";
$resActas = mysqli_query($conexion, $queryActas);
?> 

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="informacion.php">
            <img src="../images/regresar.png" alt="Regresar" />
        </a>
        <img src="../images/informacion_verde.png" alt="Información" />
        <h2>Actas de asamblea</h2>    
    </section>

    <div class="contenedor-buscador-tabla" style="margin-bottom: 12px;">
        <input type="text" id="buscarActa" class="input-buscar-tabla" placeholder="Buscar acta por título o fecha...">
    </div>
        
    <div class="actas-scroll-contenedor" id="listaActas">
        <?php if ($resActas && mysqli_num_rows($resActas) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($resActas)): ?>
                <?php 
                    $archivo = trim((string)($row['archivo_pdf'] ?? ''));
                    $rutaFisica = "../documentos/actas/asamblea/" . $archivo;
                    $existeArchivo = ($archivo !== '' && file_exists($rutaFisica));
                ?>
                <div class="card-acta item-acta">
                    <div class="info-acta">
                        <img src="../images/documento_verde.png" alt="PDF Icon" />
                        <div class="detalles">
                            <h4><?php echo htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8'); ?></h4>
                            <span>Publicado el: <?php echo date("d/m/Y", strtotime($row['fecha_registro'])); ?></span>
                        </div>
                    </div>

                    <?php if ($existeArchivo): ?>
                        <button type="button" 
                                class="btn-recibo-pdf abrir-visor-asamblea-user" 
                                data-url="../documentos/actas/asamblea/<?php echo rawurlencode($archivo); ?>"
                                data-titulo="<?php echo htmlspecialchars($tituloActa, ENT_QUOTES, 'UTF-8'); ?>"
                                style="border: none; cursor: pointer;">
                            Ver Acta
                        </button>
                    <?php else: ?>
                        <span style="font-size: 12px; color: #888; font-style: italic;">Archivo no disponible</span>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
            <p id="sinResultadosActas" style="display: none; text-align: center; color: #666; padding: 15px;">
                No se encontraron actas con esa búsqueda.
            </p>
        <?php else: ?>
            <span class="sin-actas">📂 No se han cargado actas de asamblea en el sistema todavía.</span>
        <?php endif; ?>
    </div>
</div>
<div id="modalVisorAsambleaUser" class="visor-doc-user-overlay">
    <div class="visor-doc-user-card">
        <div class="visor-doc-user-header">
            <h5 id="tituloVisorAsambleaUser">Acta de Asamblea</h5>
            <div class="visor-doc-user-acciones">
                <a id="btnDescargarAsambleaUser" href="#" download class="btn-visor-user-descargar">Guardar</a>
                <button type="button" id="btnCerrarAsambleaUser" class="btn-visor-user-cerrar" title="Cerrar">✖</button>
            </div>
        </div>
        <div id="cuerpoVisorAsambleaUser" class="visor-doc-user-body"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputBuscar = document.getElementById('buscarActa');
    const tarjetas = document.querySelectorAll('.item-acta');
    const msgVacio = document.getElementById('sinResultadosActas');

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
    const modalAsam = document.getElementById('modalVisorAsambleaUser');
    const tituloAsam = document.getElementById('tituloVisorAsambleaUser');
    const cuerpoAsam = document.getElementById('cuerpoVisorAsambleaUser');
    const btnDescAsam = document.getElementById('btnDescargarAsambleaUser');
    const btnCerrarAsam = document.getElementById('btnCerrarAsambleaUser');

    function cerrarVisorAsamblea() {
        if (!modalAsam) return;
        modalAsam.style.display = 'none';
        if (cuerpoAsam) cuerpoAsam.innerHTML = '';
    }

    document.querySelectorAll('.abrir-visor-asamblea-user').forEach(btn => {
        btn.addEventListener('click', function() {
            const url = this.getAttribute('data-url') || '';
            const titulo = this.getAttribute('data-titulo') || 'Acta de Asamblea';
            if (!url || !modalAsam) return;

            if (tituloAsam) tituloAsam.textContent = titulo;
            if (btnDescAsam) btnDescAsam.href = url;

            modalAsam.style.display = 'flex';
            if (typeof renderizarDocumentoEnModal === 'function') {
                renderizarDocumentoEnModal(url, cuerpoAsam);
            }
        });
    });

    if (btnCerrarAsam) btnCerrarAsam.addEventListener('click', cerrarVisorAsamblea);
    if (modalAsam) {
        modalAsam.addEventListener('click', function(e) {
            if (e.target === modalAsam) cerrarVisorAsamblea();
        });
    }
});
</script>

<?php include("template/footer.php"); ?>
