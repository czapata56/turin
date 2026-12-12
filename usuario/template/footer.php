    <footer class="footer">

        <div class="credit"><span>Junta directiva</span>
            | 2026-2027
        </div>

    </footer>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
        const pantallaCarga = document.getElementById("pantalla-carga");
        const textoCarga = document.getElementById("texto-carga-global");

        if (pantallaCarga) {
            setTimeout(() => {
                pantallaCarga.classList.add("ocultar-global");
            }, 100);
        }

        document.addEventListener("submit", function() {
            if (pantallaCarga && textoCarga) {
                textoCarga.textContent = "Procesando y subiendo... Por favor espera.";
                pantallaCarga.classList.remove("ocultar-global");
            }
        });

        document.addEventListener("click", function(e) {
            const enlace = e.target.closest("a");
            
            if (enlace && enlace.href && !enlace.href.startsWith("javascript") && !enlace.hash && enlace.target !== "_blank") {
                if (pantallaCarga && textoCarga) {
                    textoCarga.textContent = "Cargando...";
                    pantallaCarga.classList.remove("ocultar-global");
                }
            }
        });
    });

    document.addEventListener('DOMContentLoaded', function() {
    const toast = document.getElementById('contenedor-notificaciones');

    function mostrarMensajeApp(texto, tipo) {
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;

        setTimeout(() => {
            toast.classList.remove('mostrar');
        }, 4000);
    }

    <?php 
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (isset($_SESSION['notificacion_exito'])): 
    ?>
        mostrarMensajeApp("<?php echo $_SESSION['notificacion_exito']; ?>", "exito");
    <?php 
        unset($_SESSION['notificacion_exito']); 
    endif; 
    ?>

    <?php 
    if (isset($_SESSION['notificacion_error'])): 
    ?>
        mostrarMensajeApp("<?php echo $_SESSION['notificacion_error']; ?>", "error");
    <?php 
        unset($_SESSION['notificacion_error']); 
    endif; 
    ?>

    });


    </script>
    
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script src="../js/visor_pdf.js"></script>
</body>
</html>