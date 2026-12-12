<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario']) || $_SESSION['usuario'] !== "ok") {
    header('Location: ../index.php');
    exit;
}

$nombreUsuario = $_SESSION["nombreUsuario"] ?? '';
$iduser        = $_SESSION["iduser"] ?? 0;
$imagenuser    = !empty($_SESSION["imagenuser"]) ? $_SESSION["imagenuser"] : 'default.png';
$rol           = $_SESSION["rol"] ?? '';

if (strtolower(trim((string)$rol)) !== 'admin') {
    header('Location: ../usuario/menu.php');
    exit;
}

require_once "../db/db.php";

function contarRegistrosMenu($conexion, $sql) {
    $res = @mysqli_query($conexion, $sql);
    if ($res && $fila = mysqli_fetch_assoc($res)) {
        return (int)($fila['total'] ?? 0);
    }
    return 0;
}

$chatsPendientes    = contarRegistrosMenu($conexion, "SELECT COUNT(*) AS total FROM mensajes_chat WHERE rol_emisor = 'user' AND leido = 0");
$reclamosActivos    = contarRegistrosMenu($conexion, "SELECT COUNT(*) AS total FROM quejas WHERE estado IN ('Pendiente', 'Proceso')");
$reservasPendientes = contarRegistrosMenu($conexion, "SELECT COUNT(*) AS total FROM reservas WHERE estado = 'Pendiente de Autorizacion'");
$pagosPorRevisar    = contarRegistrosMenu($conexion, "SELECT COUNT(*) AS total FROM estados WHERE estado = 'Pendiente'");
$clasificadosPend   = contarRegistrosMenu($conexion, "SELECT COUNT(*) AS total FROM market_tiendas WHERE estado = 'Pendiente'");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/admin.css">
    <title>VILLAS TURIN - Administración</title>
    <link rel="icon" href="../images/logo.ico">
    <link rel="manifest" href="../manifest.json">
    <meta name="theme-color" content="#5a3c07">
</head>
<body class="pagina-menu-admin">

    <header class="header">
        <section class="flex">
            <div id="menu-btn" class="fa-solid fa-bars"></div>

            <a href="#" class="logo">
                <img src="../img_user/<?php echo htmlspecialchars($imagenuser, ENT_QUOTES, 'UTF-8'); ?>" alt="Perfil">
            </a>

            <nav class="navbar">
                <a href="../usuario/menu.php"><img src="../images/perfil.png" alt="Usuario" />Usuario</a> 
            </nav>
        </section>

        <div id="pantalla-carga" class="pantalla-carga-global">
            <div class="spinner-contenedor-global">
                <div class="spinner-global"></div>
                <p id="texto-carga-global">Cargando...</p>
            </div>
        </div>
    </header>

    <div class="contenido">
        <span class="message-count">Hola, <?php echo htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8'); ?></span>
        <section class="imagen_titulo">
            <img src="../images/icono_logo.png" alt="Logo Villas Turín">
        </section>
        <section class="opciones">          
            <a class="opcion" href="admin_reclamos.php">
                <?php if ($reclamosActivos > 0): ?>
                    <span class="badge-notif-menu"><?php echo $reclamosActivos > 99 ? '99+' : $reclamosActivos; ?></span>
                <?php endif; ?>
                <img src="../images/reclamos.png" alt="Reclamos" />
                <span class="texto-opcion">Administrar reclamos</span>
            </a>

            <a class="opcion" href="admin_reservas_menu.php">
                <?php if ($reservasPendientes > 0): ?>
                    <span class="badge-notif-menu"><?php echo $reservasPendientes > 99 ? '99+' : $reservasPendientes; ?></span>
                <?php endif; ?>
                <img src="../images/reserva.png" alt="Reservas" />
                <span class="texto-opcion">Administrar reservas</span>
            </a>

            <a class="opcion" href="admin_estados.php">
                <?php if ($pagosPorRevisar > 0): ?>
                    <span class="badge-notif-menu"><?php echo $pagosPorRevisar > 99 ? '99+' : $pagosPorRevisar; ?></span>
                <?php endif; ?>
                <img src="../images/estado.png" alt="Estado de cuenta" />
                <span class="texto-opcion">Administrar estado de cuenta</span>
            </a>

            <a class="opcion" href="admin_documentos.php">
                <img src="../images/informacion.png" alt="Documentos" />
                <span class="texto-opcion">Documentos y avisos</span>
            </a>

            <a class="opcion" href="admin_usuarios.php">
                <img src="../images/perfil.png" alt="Usuarios" />
                <span class="texto-opcion">Usuarios</span>
            </a>

            <a class="opcion" href="chats.php">
                <span id="badgeChatsAdmin" class="badge-notif-menu" style="<?php echo $chatsPendientes > 0 ? '' : 'display: none;'; ?>">
                    <?php echo $chatsPendientes > 99 ? '99+' : $chatsPendientes; ?>
                </span>
                <img src="../images/chat.png" alt="Chats" />
                <span class="texto-opcion">Chats</span>
            </a>

            <a class="opcion" href="admin_casas.php">
                <img src="../images/casa.png" alt="Casas" />
                <span class="texto-opcion">Administrar casas</span>
            </a>

            <a class="opcion" href="admin_encuestas.php">
                <img src="../images/encuesta.png" alt="Encuestas" />
                <span class="texto-opcion">Administrar encuestas</span>
            </a>

            <a class="opcion" href="admin_clasificados.php">
                <?php if ($clasificadosPend > 0): ?>
                    <span class="badge-notif-menu"><?php echo $clasificadosPend > 99 ? '99+' : $clasificadosPend; ?></span>
                <?php endif; ?>
                <img src="../images/clasificados.png" alt="Clasificados" />
                <span class="texto-opcion">Administrar clasificados</span>
            </a>

            <a class="opcion" href="admin_censo.php">
                <img src="../images/encuesta.png" alt="Censo" />
                <span class="texto-opcion">Administrar censo del hogar</span>
            </a>
        </section>
    </div>

    <footer class="footer">
        <div class="credit"><span>Junta directiva</span> | 2026-2027</div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const pantallaCarga = document.getElementById("pantalla-carga");
            const textoCarga = document.getElementById("texto-carga-global");
            const badgeChats = document.getElementById("badgeChatsAdmin");

            if (pantallaCarga) {
                pantallaCarga.classList.add("ocultar-global");
            }

            document.addEventListener("submit", function() {
                if (pantallaCarga && textoCarga) {
                    textoCarga.textContent = "Procesando y subiendo... Por favor espera.";
                    pantallaCarga.classList.remove("ocultar-global");
                }
            });

            document.addEventListener("click", function(e) {
                const enlace = e.target.closest("a");
                if (!enlace || !enlace.href) return;
                if (
                    enlace.href.includes("whatsapp.com") ||
                    enlace.href.includes("wa.me") ||
                    enlace.href.startsWith("tel:") ||
                    enlace.href.startsWith("mailto:") ||
                    enlace.href.startsWith("javascript") ||
                    enlace.hash ||
                    enlace.target === "_blank"
                ) {
                    return;
                }
                if (pantallaCarga && textoCarga) {
                    textoCarga.textContent = "Cargando...";
                    pantallaCarga.classList.remove("ocultar-global");
                }
            });

            function revisarChatsSinLeer() {
                if (!badgeChats) return;
                fetch('../api_chat.php?accion=lista')
                    .then(res => res.json())
                    .then(data => {
                        if (!data || !Array.isArray(data.chats)) return;
                        let total = 0;
                        data.chats.forEach(c => { total += parseInt(c.sin_leer || 0, 10); });

                        if (total > 0) {
                            badgeChats.textContent = total > 99 ? '99+' : total;
                            badgeChats.style.display = 'flex';
                        } else {
                            badgeChats.style.display = 'none';
                        }
                    })
                    .catch(() => {});
            }

            setInterval(revisarChatsSinLeer, 8000);
        });
    </script>
    <script src="../js/script.js"></script>
</body>
</html>
