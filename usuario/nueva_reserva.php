<?php 
include("template/header.php"); 

$query = "SELECT * FROM amenidades";
$resultado = mysqli_query($conexion, $query);
?>
<div id="pantalla-carga" class="pantalla-carga" style="display: none;">
    <div class="spinner-contenedor">
        <div class="spinner"></div>
        <p>Procesando y agendando... Por favor espera.</p>
    </div>
</div>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="reservas.php">
            <img src="../images/regresar.png" alt="regresar" />
        </a>
        <img src="../images/reclamos_verde.png" alt="icono" />    
        <h2>Reserva de amenidades</h2>
    </section>

    <div class="formulario-reserva">
        <div class="campo-reserva">
            <label for="amenidad">Selecciona el Lugar:</label>
            <select id="amenidad" class="input-control">
                <?php while($row = mysqli_fetch_assoc($resultado)): ?>
                    <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['nombre']); ?></option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="campo-reserva">
            <label for="fecha-reserva">Fecha:</label>
            <input type="date" id="fecha-reserva" class="input-control" value="<?php echo date('Y-m-d'); ?>" min="<?php echo date('Y-m-d'); ?>">
        </div>

        <div class="fila-horas">
            <div class="campo-reserva">
                <label for="hora-inicio">Hora de Inicio:</label>
                <input type="time" id="hora-inicio" class="input-control" value="08:00">
            </div>
            <div class="campo-reserva">
                <label for="hora-fin">Hora de Fin:</label>
                <input type="time" id="hora-fin" class="input-control" value="10:00">
            </div>
        </div>

        <button type="button" id="btn-solicitar" class="btn-enviar-reserva">Agendar Reserva</button>
    </div>

    <div class="tabla-ocupados">
        <h3>🚫 Horarios Ocupados para esta Fecha:</h3>
        <ul id="lista-ocupados" class="lista-bloqueos">
        </ul>
    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    const amenidadSelect = document.getElementById('amenidad');
    const fechaInput = document.getElementById('fecha-reserva');
    const horaInicioInput = document.getElementById('hora-inicio');
    const horaFinInput = document.getElementById('hora-fin');
    const btnSolicitar = document.getElementById('btn-solicitar');
    const listaOcupados = document.getElementById('lista-ocupados');
    const toast = document.getElementById('contenedor-notificaciones');
    const pantallaCarga = document.getElementById('pantalla-carga');

    function mostrarMensajeApp(texto, tipo) {
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => { toast.classList.remove('mostrar'); }, 4000);
    }

    function actualizarHorariosOcupados() {
        const idAmenidad = amenidadSelect.value;
        const fecha = fechaInput.value;
        if(!fecha) return;

        fetch(`get_reservas.php?amenidad_id=${idAmenidad}`)
            .then(response => response.json())
            .then(reservas => {
                listaOcupados.innerHTML = "";
                const filtradas = reservas.filter(res => res.start.startsWith(fecha));

                if(filtradas.length === 0) {
                    listaOcupados.innerHTML = '<li class="sin-bloqueos">Todo el día se encuentra disponible.</li>';
                    return;
                }

                filtradas.forEach(res => {
                    const hInicio = res.start.substring(11, 16);
                    const hFin = res.end.substring(11, 16);
                    const li = document.createElement('li');
                    li.className = 'item-bloqueo';
                    li.textContent = `🚫 Reservado de ${hInicio} a ${hFin}`;
                    listaOcupados.appendChild(li);
                });
            })
            .catch(error => console.error("Error cargando ocupados:", error));
    }

    btnSolicitar.addEventListener('click', function() {
        const idAmenidad = amenidadSelect.value;
        const fecha = fechaInput.value;
        const horaInicio = horaInicioInput.value;
        const horaFin = horaFinInput.value;

        if(!fecha || !horaInicio || !horaFin) {
            mostrarMensajeApp("⚠️ Por favor, completa todos los campos.", "error");
            return;
        }

        if(horaInicio >= horaFin) {
            mostrarMensajeApp("❌ La hora de fin debe ser mayor a la de inicio.", "error");
            return;
        }

        pantallaCarga.style.display = "flex";

        const datos = new FormData();
        datos.append('amenidad_id', idAmenidad);
        datos.append('fecha', fecha);
        datos.append('hora_inicio', horaInicio + ':00');
        datos.append('hora_fin', horaFin + ':00');

        fetch('guardar_reserva.php', {
            method: 'POST',
            body: datos
        })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {

                if (data.redirect) {
                    window.location.href = data.redirect;
                }
            } else {
                pantallaCarga.style.display = "none";
                mostrarMensajeApp(data.message, "error");
            }
        })
        .catch(error => {
            console.error("Error:", error);
            pantallaCarga.style.display = "none";
            mostrarMensajeApp("💥 Ocurrió un problema al procesar la reserva.", "error");
        });
    });

    amenidadSelect.addEventListener('change', actualizarHorariosOcupados);
    fechaInput.addEventListener('change', actualizarHorariosOcupados);
    actualizarHorariosOcupados();
});
</script>

<?php include("template/footer.php"); ?>
