<?php
include("template/header.php");

$stmt = $conexion->prepare("SELECT id_casa FROM usuarios WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $iduser);
$stmt->execute();
$datosUser = $stmt->get_result()->fetch_assoc();
$stmt->close();

$idCasa = (int)($datosUser['id_casa'] ?? 0);
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu.php">
            <img src="../images/regresar.png" alt="Regresar" />
        </a>
        <img src="../images/chat_verde.png" alt="Chat" />    
        <h2>Chat Administración</h2>
    </section>

    <div id="banner-notificaciones" style="display: none; background: var(--color-beige); padding: 10px 14px; border-radius: 10px; margin-bottom: 10px; justify-content: space-between; align-items: center; gap: 10px;">
        <span style="font-size: 13px; color: var(--color-verde);">Activa los avisos para recibir mensajes en la barra de tu celular.</span>
        <button type="button" id="btn-activar-notif" style="background: var(--color-verde); color: #fff; border: none; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: pointer; white-space: nowrap;">
            Activar
        </button>
    </div>

    <div class="chat-box">
        <div id="contenedorMensajes" class="chat-mensajes">
            <p style="text-align: center; color: #888;">Cargando mensajes...</p>
        </div>

        <div id="formChat" class="chat-form">
            <input type="text" id="inputMensaje" class="chat-input" placeholder="Escribe un mensaje..." autocomplete="off">
            <button type="button" id="btnEnviarChat" class="chat-btn">Enviar</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const contenedor = document.getElementById('contenedorMensajes');
    const input = document.getElementById('inputMensaje');
    const btnEnviar = document.getElementById('btnEnviarChat');
    const bannerNotif = document.getElementById('banner-notificaciones');
    const btnActivarNotif = document.getElementById('btn-activar-notif');
    const idCasa = <?php echo $idCasa; ?>;
    
    let ultimoConteo = 0;
    let ultimoIdNotificado = 0;

    if ('Notification' in window && Notification.permission === 'default' && bannerNotif) {
        bannerNotif.style.display = 'flex';
    }

    if (btnActivarNotif) {
        btnActivarNotif.addEventListener('click', function() {
            Notification.requestPermission().then(permiso => {
                if (permiso === 'granted') {
                    bannerNotif.style.display = 'none';
                    mostrarNotificacionTelefono('Villas Turín', '¡Notificaciones de chat activadas!');
                }
            });
        });
    }

    function mostrarNotificacionTelefono(titulo, cuerpo) {
        if (!('Notification' in window) || Notification.permission !== 'granted') return;

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.ready.then(reg => {
                reg.showNotification(titulo, {
                    body: cuerpo,
                    icon: '../images/icono_logo.png',
                    badge: '../images/icono_logo.png',
                    tag: 'chat-villas-turin',
                    renotify: true
                });
            }).catch(err => console.warn('Error SW notif:', err));
        } else {
            new Notification(titulo, { body: cuerpo, icon: '../images/icono_logo.png' });
        }
    }

    function escaparHTML(texto) {
        const div = document.createElement('div');
        div.textContent = texto;
        return div.innerHTML;
    }

    function cargarMensajes(forzarScroll = false) {
        fetch(`../api_chat.php?id_casa=${idCasa}`)
            .then(res => res.json())
            .then(data => {
                if (!data.mensajes) return;
                
                if (data.mensajes.length === 0) {
                    contenedor.innerHTML = '<p style="text-align:center; color:#777; margin-top:20px;">Aún no hay mensajes. Escribe para iniciar una consulta.</p>';
                    return;
                }

                if (data.mensajes.length !== ultimoConteo || forzarScroll) {
                    const estabaAbajo = (contenedor.scrollHeight - contenedor.scrollTop - contenedor.clientHeight) < 60;
                    
                    contenedor.innerHTML = data.mensajes.map(m => {
                        const clase = m.es_mio ? 'burbuja-mia' : 'burbuja-otro';
                        const etiqueta = m.es_mio ? 'Tú' : (m.rol === 'admin' ? `Admin: ${escaparHTML(m.nombre)}` : escaparHTML(m.nombre));
                        return `
                            <div class="burbuja ${clase}">
                                <span class="burbuja-autor">${etiqueta}</span>
                                <div>${escaparHTML(m.mensaje)}</div>
                                <span class="burbuja-hora">${m.hora}</span>
                            </div>
                        `;
                    }).join('');

                    if (estabaAbajo || ultimoConteo === 0 || forzarScroll) {
                        contenedor.scrollTop = contenedor.scrollHeight;
                    }
                    ultimoConteo = data.mensajes.length;

                    const ultimoMsg = data.mensajes.at(-1);
                    if (ultimoMsg && ultimoIdNotificado !== 0 && ultimoMsg.id > ultimoIdNotificado && !ultimoMsg.es_mio) {
                        if (document.hidden) {
                            mostrarNotificacionTelefono(
                                `Mensaje de ${ultimoMsg.nombre}`,
                                ultimoMsg.mensaje
                            );
                        }
                    }
                    if (ultimoMsg) {
                        ultimoIdNotificado = ultimoMsg.id;
                    }
                }
            })
            .catch(err => console.error('Error cargando chat:', err));
    }

    function enviarMensaje() {
        const texto = input.value.trim();
        if (!texto) return;

        input.value = '';
        const formData = new FormData();
        formData.append('id_casa', idCasa);
        formData.append('mensaje', texto);

        fetch('../api_chat.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(() => cargarMensajes(true))
            .catch(err => console.error('Error enviando mensaje:', err));
    }

    btnEnviar.addEventListener('click', enviarMensaje);

    input.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            enviarMensaje();
        }
    });

    cargarMensajes(true);
    setInterval(cargarMensajes, 3000);
});
</script>

<?php include("template/footer.php"); ?>
