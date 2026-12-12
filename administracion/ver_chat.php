<?php
include("template/header.php");

$idCasa = intval($_GET['casa'] ?? 0);
if ($idCasa <= 0) {
    header("Location: chats.php");
    exit;
}

$stmtCasa = $conexion->prepare("SELECT casa, eje FROM casas WHERE id = ? LIMIT 1");
$stmtCasa->bind_param("i", $idCasa);
$stmtCasa->execute();
$infoCasa = $stmtCasa->get_result()->fetch_assoc();
$stmtCasa->close();

if (!$infoCasa) {
    header("Location: chats.php");
    exit;
}
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="chats.php">
            <img src="../images/regresar_cafe.png" alt="Regresar" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Chat" />    
        <h2>Eje <?php echo (int)$infoCasa['eje']; ?> - Casa <?php echo (int)$infoCasa['casa']; ?></h2>
    </section>

    <div class="chat-box">
        <div id="contenedorMensajes" class="chat-mensajes">
            <p style="text-align: center; color: #888;">Cargando conversación...</p>
        </div>

        <div id="formChat" class="chat-form">
            <input type="text" id="inputMensaje" class="chat-input" placeholder="Responder como <?php echo htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8'); ?>..." autocomplete="off">
            <button type="button" id="btnEnviarChat" class="chat-btn">Enviar</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const contenedor = document.getElementById('contenedorMensajes');
    const input = document.getElementById('inputMensaje');
    const btnEnviar = document.getElementById('btnEnviarChat');
    const idCasa = <?php echo $idCasa; ?>;
    
    let ultimoConteo = 0;
    let ultimoIdNotificado = 0;

    function mostrarNotificacionTelefono(titulo, cuerpo) {
        if (!('Notification' in window) || Notification.permission !== 'granted') return;

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.ready.then(reg => {
                reg.showNotification(titulo, {
                    body: cuerpo,
                    icon: '../images/icono_logo.png',
                    badge: '../images/icono_logo.png',
                    tag: 'chat-admin-sala',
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
                    contenedor.innerHTML = '<p style="text-align:center; color:#777; margin-top:20px;">No hay mensajes con esta casa todavía.</p>';
                    return;
                }

                if (data.mensajes.length !== ultimoConteo || forzarScroll) {
                    const estabaAbajo = (contenedor.scrollHeight - contenedor.scrollTop - contenedor.clientHeight) < 60;

                    contenedor.innerHTML = data.mensajes.map(m => {
                        let clase = 'burbuja-residente';
                        let etiqueta = `Residente: ${escaparHTML(m.nombre)}`;

                        if (m.rol === 'admin') {
                            clase = m.es_mio ? 'burbuja-mia' : 'burbuja-admin-otro';
                            etiqueta = m.es_mio ? `Tú (${escaparHTML(m.nombre)})` : `Admin: ${escaparHTML(m.nombre)}`;
                        }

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
                                `Eje <?php echo (int)$infoCasa['eje']; ?> Casa <?php echo (int)$infoCasa['casa']; ?> (${ultimoMsg.nombre})`,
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
