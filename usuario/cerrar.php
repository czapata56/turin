<?php
session_start();
session_destroy();
header('Location:../index.php');
?>
<div id="pantalla-carga" class="pantalla-carga-global">
    <div class="spinner-contenedor-global">
        <div class="spinner-global"></div>
        <p id="texto-carga-global">Cargando...</p>
    </div>
</div>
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
    </script>
