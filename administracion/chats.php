<?php
include("template/header.php");

$sql = "SELECT c.id AS id_casa, c.casa, c.eje,
               (SELECT mensaje FROM mensajes_chat WHERE id_casa = c.id ORDER BY id DESC LIMIT 1) AS ultimo_msg,
               (SELECT DATE_FORMAT(fecha_envio, '%d/%m %H:%i') FROM mensajes_chat WHERE id_casa = c.id ORDER BY id DESC LIMIT 1) AS ultima_fecha,
               (SELECT COUNT(*) FROM mensajes_chat WHERE id_casa = c.id AND rol_emisor = 'user' AND leido = 0) AS sin_leer
        FROM casas c
        ORDER BY sin_leer DESC, (SELECT MAX(id) FROM mensajes_chat WHERE id_casa = c.id) DESC, c.eje ASC, c.casa ASC";

$resCasas = mysqli_query($conexion, $sql);
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu_admin.php">
            <img src="../images/regresar_cafe.png" alt="Regresar" />
        </a>
        <img src="../images/informacion_cafe.png" alt="Mensajes" />    
        <h2>Mensajes por Casa</h2>
    </section>

    <div id="banner-notificaciones" style="display: none; background: var(--color-beige); padding: 10px 14px; border-radius: 10px; margin-bottom: 12px; justify-content: space-between; align-items: center; gap: 10px;">
        <span style="font-size: 13px; color: var(--color-cafe);">Activa los avisos para recibir mensajes de vecinos en tu celular.</span>
        <button type="button" id="btn-activar-notif" style="background: var(--color-cafe); color: #fff; border: none; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: pointer; white-space: nowrap;">
            Activar
        </button>
    </div>

    <div class="tabla-contenedor-scroll">
        <div class="contenedor-buscador-tabla">
            <input type="text" id="buscarChat" class="input-buscar-tabla" placeholder="Buscar eje o casa...">
        </div>

        <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 12px;" id="listaChats">
            <?php if ($resCasas && mysqli_num_rows($resCasas) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($resCasas)): ?>
                    <?php $sinLeer = (int)$row['sin_leer']; ?>
                    <a href="ver_chat.php?casa=<?php echo (int)$row['id_casa']; ?>" 
                       class="item-chat"
                       style="display: flex; justify-content: space-between; align-items: center; padding: 12px 15px; background: <?php echo $sinLeer > 0 ? 'var(--color-tan)' : 'var(--color-beige)'; ?>; border: 1px solid <?php echo $sinLeer > 0 ? 'var(--color-tan)' : 'var(--color-beige)'; ?>; border-radius: 10px; text-decoration: none; color: var(--color-cafe);">
                        
                        <div style="overflow: hidden; padding-right: 10px;">
                            <strong style="font-size: 15px; display: block; color: var(--color-cafe);">
                                Eje <?php echo (int)$row['eje']; ?> - Casa <?php echo (int)$row['casa']; ?>
                            </strong>
                            <span style="font-size: 13px; color: #666; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?php echo $row['ultimo_msg'] ? htmlspecialchars($row['ultimo_msg'], ENT_QUOTES, 'UTF-8') : 'Sin mensajes aún'; ?>
                            </span>
                        </div>

                        <div style="text-align: right; min-width: 75px;">
                            <?php if ($row['ultima_fecha']): ?>
                                <small style="display: block; font-size: 11px; color: #888;"><?php echo $row['ultima_fecha']; ?></small>
                            <?php endif; ?>
                            <?php if ($sinLeer > 0): ?>
                                <span style="display: inline-block; background: var(--color-rojo); color: #fff; font-size: 11px; font-weight: bold; padding: 2px 8px; border-radius: 12px; margin-top: 4px;">
                                    <?php echo $sinLeer; ?> nuevo(s)
                                </span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputBuscar = document.getElementById('buscarChat');
    const listaChats = document.getElementById('listaChats');
    const bannerNotif = document.getElementById('banner-notificaciones');
    const btnActivarNotif = document.getElementById('btn-activar-notif');

    let totalSinLeerAnterior = null;

    if ('Notification' in window && Notification.permission === 'default' && bannerNotif) {
        bannerNotif.style.display = 'flex';
    }

    if (btnActivarNotif) {
        btnActivarNotif.addEventListener('click', function() {
            Notification.requestPermission().then(permiso => {
                if (permiso === 'granted') {
                    bannerNotif.style.display = 'none';
                    mostrarNotificacionTelefono('Villas Turín Admin', '¡Alertas de chat activadas!');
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
                    tag: 'chat-admin-turin',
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

    function aplicarFiltro() {
        const filtro = inputBuscar.value.toLowerCase().trim();
        document.querySelectorAll('.item-chat').forEach(item => {
            item.style.display = item.textContent.toLowerCase().includes(filtro) ? 'flex' : 'none';
        });
    }

    inputBuscar.addEventListener('keyup', aplicarFiltro);

    function actualizarBandeja() {
        fetch('../api_chat.php?accion=lista')
            .then(res => res.json())
            .then(data => {
                if (!data.chats) return;

                let totalSinLeerActual = 0;
                let casaConNuevo = null;

                listaChats.innerHTML = data.chats.map(c => {
                    totalSinLeerActual += c.sin_leer;
                    if (c.sin_leer > 0 && !casaConNuevo) {
                        casaConNuevo = c;
                    }

                    const bg = c.sin_leer > 0 ? 'var(--color-tan)' : 'var(--color-beige)';
                    const border = c.sin_leer > 0 ? 'var(--color-tan)' : 'var(--color-beige)';
                    const ultimo = c.ultimo_msg ? escaparHTML(c.ultimo_msg) : 'Sin mensajes aún';
                    const fechaHTML = c.ultima_fecha ? `<small style="display: block; font-size: 11px; color: #888;">${c.ultima_fecha}</small>` : '';
                    const badgeHTML = c.sin_leer > 0 ? `<span style="display: inline-block; background: var(--color-rojo); color: #fff; font-size: 11px; font-weight: bold; padding: 2px 8px; border-radius: 12px; margin-top: 4px;">${c.sin_leer} nuevo(s)</span>` : '';

                    return `
                        <a href="ver_chat.php?casa=${c.id_casa}" 
                           class="item-chat"
                           style="display: flex; justify-content: space-between; align-items: center; padding: 12px 15px; background: ${bg}; border: 1px solid ${border}; border-radius: 10px; text-decoration: none; color: #333;">
                            <div style="overflow: hidden; padding-right: 10px;">
                                <strong style="font-size: 15px; display: block; color: #5c3d28;">
                                    Eje ${c.eje} - Casa ${c.casa}
                                </strong>
                                <span style="font-size: 13px; color: #666; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    ${ultimo}
                                </span>
                            </div>
                            <div style="text-align: right; min-width: 75px;">
                                ${fechaHTML}
                                ${badgeHTML}
                            </div>
                        </a>
                    `;
                }).join('');

                if (totalSinLeerAnterior !== null && totalSinLeerActual > totalSinLeerAnterior && casaConNuevo) {
                    if (document.hidden) {
                        mostrarNotificacionTelefono(
                            `Nuevo mensaje - Eje ${casaConNuevo.eje} Casa ${casaConNuevo.casa}`,
                            casaConNuevo.ultimo_msg
                        );
                    }
                }
                totalSinLeerAnterior = totalSinLeerActual;

                aplicarFiltro();
            })
            .catch(err => console.error('Error actualizando bandeja:', err));
    }

    setInterval(actualizarBandeja, 3000);
});
</script>

<?php include("template/footer.php"); ?>
