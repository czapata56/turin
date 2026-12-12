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
        <img src="../images/amenidades_verde.png" alt="icono" />    
        <h2>Reserva de amenidades</h2>
    </section>

    <div class="formulario-reserva">
        <div class="campo-reserva">
            <label for="amenidad">Selecciona el Lugar:</label>
            <select id="amenidad" class="input-control">
                <?php while($row = mysqli_fetch_assoc($resultado)): ?>
                    <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8'); ?></option>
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

    <div class="calendario-contenedor">
        <div class="cal-header">
            <button type="button" id="cal-prev" class="cal-btn-nav">◀</button>
            <h4 id="cal-mes-titulo">Mes Año</h4>
            <button type="button" id="cal-next" class="cal-btn-nav">▶</button>
        </div>

        <div class="cal-dias-semana">
            <div>Dom</div>
            <div>Lun</div>
            <div>Mar</div>
            <div>Mié</div>
            <div>Jue</div>
            <div>Vie</div>
            <div>Sáb</div>
        </div>

        <div id="cal-grid" class="cal-grid"></div>

        <div class="cal-leyenda">
            <div class="leyenda-item">
                <span class="leyenda-color" style="background: #fff3cd; border: 1px solid #ffc107;"></span> Con reservas
            </div>
            <div class="leyenda-item">
                <span class="leyenda-color" style="background: #253022;"></span> Seleccionado
            </div>
        </div>
    </div>
</div>

<div id="modal-horarios" class="modal-horarios-overlay">
    <div class="modal-horarios-card">
        <div class="modal-horarios-header">
            <h4 id="modal-titulo-fecha">Horarios Reservados</h4>
            <button type="button" id="modal-cerrar-x" class="modal-btn-cerrar">&times;</button>
        </div>
        <ul id="modal-lista-horas" class="modal-lista-horas"></ul>
        <button type="button" id="modal-cerrar-btn" class="modal-btn-ok">Entendido</button>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const amenidadSelect = document.getElementById('amenidad');
    const fechaInput = document.getElementById('fecha-reserva');
    const horaInicioInput = document.getElementById('hora-inicio');
    const horaFinInput = document.getElementById('hora-fin');
    const btnSolicitar = document.getElementById('btn-solicitar');
    const toast = document.getElementById('contenedor-notificaciones');
    const pantallaCarga = document.getElementById('pantalla-carga');

    const calGrid = document.getElementById('cal-grid');
    const calMesTitulo = document.getElementById('cal-mes-titulo');
    const btnPrevMes = document.getElementById('cal-prev');
    const btnNextMes = document.getElementById('cal-next');

    const modalHorarios = document.getElementById('modal-horarios');
    const modalTituloFecha = document.getElementById('modal-titulo-fecha');
    const modalListaHoras = document.getElementById('modal-lista-horas');
    const modalCerrarX = document.getElementById('modal-cerrar-x');
    const modalCerrarBtn = document.getElementById('modal-cerrar-btn');

    let reservasActuales = [];
    const hoyStr = "<?php echo date('Y-m-d'); ?>";
    let fechaVista = new Date(hoyStr + "T00:00:00");

    const nombresMeses = [
        "Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio",
        "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"
    ];

    function mostrarMensajeApp(texto, tipo) {
        toast.textContent = texto;
        toast.className = `notificacion-toast ${tipo} mostrar`;
        setTimeout(() => { toast.classList.remove('mostrar'); }, 4000);
    }

    function abrirModalHorarios(fechaStr, reservasDia) {
        const partes = fechaStr.split('-');
        const fechaBonita = `${partes}`;
        modalTituloFecha.textContent = `Ocupado el ${fechaBonita}`;
        modalListaHoras.innerHTML = "";

        reservasDia.forEach(res => {
            const hInicio = res.start.substring(11, 16);
            const hFin = res.end.substring(11, 16);
            const li = document.createElement('li');
            li.textContent = `De ${hInicio} a ${hFin}`;
            modalListaHoras.appendChild(li);
        });

        modalHorarios.style.display = "flex";
    }

    function cerrarModalHorarios() {
        modalHorarios.style.display = "none";
    }

    modalCerrarX.addEventListener('click', cerrarModalHorarios);
    modalCerrarBtn.addEventListener('click', cerrarModalHorarios);
    modalHorarios.addEventListener('click', function(e) {
        if (e.target === modalHorarios) cerrarModalHorarios();
    });

    function renderizarCalendario() {
        const anio = fechaVista.getFullYear();
        const mes = fechaVista.getMonth();

        calMesTitulo.textContent = `${nombresMeses[mes]} ${anio}`;
        calGrid.innerHTML = "";

        const primerDiaSemana = new Date(anio, mes, 1).getDay();
        const diasEnMes = new Date(anio, mes + 1, 0).getDate();

        for (let i = 0; i < primerDiaSemana; i++) {
            const celdaVacia = document.createElement('div');
            celdaVacia.className = 'cal-dia vacio';
            calGrid.appendChild(celdaVacia);
        }

        for (let dia = 1; dia <= diasEnMes; dia++) {
            const mesFormat = String(mes + 1).padStart(2, '0');
            const diaFormat = String(dia).padStart(2, '0');
            const fechaCelda = `${anio}-${mesFormat}-${diaFormat}`;

            const celda = document.createElement('div');
            celda.className = 'cal-dia';
            celda.textContent = dia;

            const reservasDia = reservasActuales.filter(res => res.start.startsWith(fechaCelda));
            if (reservasDia.length > 0) {
                celda.classList.add('ocupado');
            }

            if (fechaCelda < hoyStr) {
                celda.classList.add('pasado');
            }

            if (fechaCelda === fechaInput.value) {
                celda.classList.add('seleccionado');
            }

            celda.addEventListener('click', function() {
                if (fechaCelda < hoyStr) {
                    mostrarMensajeApp("No puedes seleccionar una fecha pasada.", "error");
                    return;
                }
                fechaInput.value = fechaCelda;
                renderizarCalendario();

                if (reservasDia.length > 0) {
                    abrirModalHorarios(fechaCelda, reservasDia);
                }
            });

            calGrid.appendChild(celda);
        }
    }

    function cargarReservasAmenidad() {
        const idAmenidad = amenidadSelect.value;

        fetch(`get_reservas.php?amenidad_id=${idAmenidad}`)
            .then(response => response.json())
            .then(reservas => {
                reservasActuales = Array.isArray(reservas) ? reservas : [];
                renderizarCalendario();
            })
            .catch(error => console.error("Error cargando ocupados:", error));
    }

    btnPrevMes.addEventListener('click', function() {
        fechaVista.setMonth(fechaVista.getMonth() - 1);
        renderizarCalendario();
    });

    btnNextMes.addEventListener('click', function() {
        fechaVista.setMonth(fechaVista.getMonth() + 1);
        renderizarCalendario();
    });

    fechaInput.addEventListener('change', function() {
        if (this.value) {
            fechaVista = new Date(this.value + "T00:00:00");
        }
        renderizarCalendario();
    });

    btnSolicitar.addEventListener('click', function() {
        const idAmenidad = amenidadSelect.value;
        const fecha = fechaInput.value;
        const horaInicio = horaInicioInput.value;
        const horaFin = horaFinInput.value;

        if (!fecha || !horaInicio || !horaFin) {
            mostrarMensajeApp("Por favor, completa todos los campos.", "error");
            return;
        }

        if (horaInicio >= horaFin) {
            mostrarMensajeApp("La hora de fin debe ser mayor a la de inicio.", "error");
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
            if (data.status === 'success') {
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
            mostrarMensajeApp("Ocurrió un problema al procesar la reserva.", "error");
        });
    });

    amenidadSelect.addEventListener('change', cargarReservasAmenidad);
    cargarReservasAmenidad();
});
</script>

<?php include("template/footer.php"); ?>
